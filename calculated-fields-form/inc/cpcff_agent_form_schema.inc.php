<?php
/** Validate saved CFF forms against the edition's form schema. */

if ( ! defined( 'ABSPATH' ) ) exit;

final class CPCFF_AGENT_FORM_SCHEMA {

	public static function validate( $candidate, $original, $legacy_settings ) {
		$catalog = CPCFF_AGENT_FORM_BOOTSTRAP_ABILITY::get_schema_catalog();
		if ( is_wp_error( $catalog ) ) return $catalog;
		list( $schema, $types ) = $catalog;
		$fields = $candidate[0];
		$original_fields = $original[0];
		$preserved = array();

		foreach ( $original_fields as $index => $field ) {
			if ( ! isset( $types[ $field->ftype ] ) &&
				( ! isset( $fields[ $index ] ) || self::encode( $field ) !== self::encode( $fields[ $index ] ) ) ) {
				return self::invalid( "structure[0][$index]", 'const' );
			}
		}

		if ( ! $fields ) return self::invalid( 'structure[0]', 'minItems' );
		foreach ( $fields as $index => $field ) {
			$path = "structure[0][$index]";
			if ( ! isset( $types[ $field->ftype ] ) ) {
				if ( ! isset( $original_fields[ $index ] ) || self::encode( $field ) !== self::encode( $original_fields[ $index ] ) ) {
					return self::invalid( $path, 'const' );
				}
				$preserved[] = $field->name;
				continue;
			}

			$error = self::check( self::field_for_validation( $field ), $types[ $field->ftype ], $schema, $path );
			if ( $error ) return self::invalid( $error[0], $error[1] );
		}

		// The frontend accepts the historical settings object and supplies these defaults.
		$settings = clone ( $legacy_settings ? $candidate[1] : $candidate[1][0] );
		foreach ( array( 'evalequations', 'evalequationsevent' ) as $key ) {
			if ( ! property_exists( $settings, $key ) ) $settings->$key = $schema->items[1]->items->properties->$key->default;
		}
		// The builder reads the selected event radio value as a string.
		if ( in_array( $settings->evalequationsevent, array( '1', '2' ), true ) ) {
			$settings->evalequationsevent = (int) $settings->evalequationsevent;
		}
		if ( property_exists( $settings, 'request_cost' ) && null === $settings->request_cost ) unset( $settings->request_cost );
		$error = self::check( array( $settings ), $schema->items[1], $schema, 'structure[1]' );
		return $error ? self::invalid( $error[0], $error[1] ) : $preserved;
	}

	public static function encode( $value ) {
		return json_encode( $value, JSON_PRESERVE_ZERO_FRACTION | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	}

	private static function field_for_validation( $field ) {
		$value = clone $field;
		if ( '' === ( $value->csslayout ?? null ) ) unset( $value->csslayout );
		if ( 'fSectionBreak' === $value->ftype && preg_match( '/\Aseparator[0-9]+\z/', $value->name ) ) {
			$value->name = 'fieldname1';
		}
		if ( in_array( $value->ftype, array( 'fcheck', 'fradio', 'fdropdown' ), true ) ) {
			if ( ! property_exists( $value, 'choicesVal' ) && is_array( $value->choices ?? null ) ) $value->choicesVal = $value->choices;
			if ( ! property_exists( $value, 'choicesDep' ) ) $value->choicesDep = array();
		}
		if ( 'fdate' === $value->ftype ) {
			if ( ! property_exists( $value, 'working_dates' ) ) $value->working_dates = array_fill( 0, 7, true );
			if ( ! property_exists( $value, 'showDatepicker' ) ) $value->showDatepicker = true;
			if ( ! property_exists( $value, 'showTimepicker' ) ) $value->showTimepicker = false;
		}
		if ( in_array( $value->ftype, array( 'fdiv', 'ffieldset' ), true ) ) {
			if ( is_string( $value->columns ?? null ) && ctype_digit( $value->columns ) ) $value->columns = (int) $value->columns;
			if ( in_array( $value->rearrange ?? null, array( 0, 1 ), true ) ) $value->rearrange = (bool) $value->rearrange;
		}

		// These checkbox controls are saved as numeric flags by the builder.
		$type = in_array( $value->ftype, array( 'fhtmlds', 'fcheckds', 'fradiods', 'fdropdownds' ), true ) ? substr( $value->ftype, 0, -2 ) : $value->ftype;
		$flags = array(
			'fhtml' => array( 'allowscript', 'replaceShortcodes' ),
			'fcheck' => array( 'merge', 'onoff', 'quantity', 'quantity_when_ticked' ),
			'fradio' => array( 'onoff' ),
			'fdropdown' => array( 'merge' ),
			'facceptance' => array( 'onoff' ),
		);
		foreach ( $flags[ $type ] ?? array() as $key ) {
			if ( in_array( $value->$key ?? null, array( 0, 1 ), true ) ) $value->$key = (bool) $value->$key;
		}
		// A radio or dropdown can also have the original boolean default for nextPage.
		if ( in_array( $type, array( 'fradio', 'fdropdown' ), true ) && is_bool( $value->nextPage ?? null ) ) {
			$value->nextPage = (int) $value->nextPage;
		}

		// Text inputs and textareas use an empty string for an unset length limit.
		if ( in_array( $value->ftype, array( 'ftext', 'ftextarea', 'fpassword', 'ftextds', 'ftextareads' ), true ) ) {
			foreach ( array( 'minlength', 'maxlength' ) as $key ) {
				$length = $value->$key ?? null;
				if ( '' === $length ) {
					unset( $value->$key );
				} elseif ( is_string( $length ) && ctype_digit( $length ) ) {
					$value->$key = $length + 0;
				}
			}
		}

		// The builder stores the numeric inputs of these controls as text.
		$numeric = array(
			'fnumber'     => array( 'min', 'max', 'step' ),
			'fcurrency'   => array( 'min', 'max', 'step' ),
			'fCalculated' => array( 'min', 'max' ),
		);
		foreach ( $numeric[ $value->ftype ] ?? array() as $key ) {
			if ( ! is_string( $value->$key ?? null ) ) continue;
			if ( '' === $value->$key ) {
				unset( $value->$key );
			} elseif ( is_numeric( $value->$key ) ) {
				$value->$key = (float) $value->$key;
			}
		}
		return $value;
	}

	private static function matches_type( $value, $type ) {
		switch ( $type ) {
			case 'object': return is_object( $value );
			case 'array': return is_array( $value );
			case 'string': return is_string( $value );
			case 'boolean': return is_bool( $value );
			case 'null': return null === $value;
			case 'integer': return is_int( $value ) || ( is_float( $value ) && is_finite( $value ) && floor( $value ) === $value );
			case 'number': return is_int( $value ) || ( is_float( $value ) && is_finite( $value ) );
		}
		return false;
	}

	// This implements the assertions used by js/schema.min.json, including local
	// references and Draft 7 tuple items. Defaults and format are annotations.
	private static function check( $value, $rule, $root, $path, $depth = 0 ) {
		if ( true === $rule ) return null;
		if ( false === $rule || ! is_object( $rule ) || $depth > 100 ) return array( $path, 'schema' );
		if ( isset( $rule->{'$ref'} ) ) {
			$reference = $rule->{'$ref'};
			if ( ! is_string( $reference ) || 0 !== strpos( $reference, '#/' ) ) return array( $path, '$ref' );
			$target = $root;
			foreach ( explode( '/', substr( $reference, 2 ) ) as $part ) {
				$part = str_replace( array( '~1', '~0' ), array( '/', '~' ), $part );
				$target = is_object( $target ) ? ( $target->$part ?? null ) : ( $target[ $part ] ?? null );
			}
			return self::check( $value, $target, $root, $path, $depth + 1 );
		}

		if ( isset( $rule->type ) ) {
			$matches = false;
			foreach ( (array) $rule->type as $type ) {
				if ( self::matches_type( $value, $type ) ) { $matches = true; break; }
			}
			if ( ! $matches ) return array( $path, 'type' );
		}
		if ( property_exists( $rule, 'const' ) && ! self::equal( $value, $rule->const ) ) return array( $path, 'const' );
		if ( isset( $rule->enum ) ) {
			$matches = false;
			foreach ( $rule->enum as $choice ) {
				if ( self::equal( $value, $choice ) ) { $matches = true; break; }
			}
			if ( ! $matches ) return array( $path, 'enum' );
		}
		foreach ( array( 'anyOf', 'oneOf' ) as $keyword ) {
			if ( ! isset( $rule->$keyword ) ) continue;
			$matches = 0;
			$detail = null;
			foreach ( $rule->$keyword as $alternative ) {
				$error = self::check( $value, $alternative, $root, $path, $depth + 1 );
				if ( ! $error ) {
					++$matches;
					if ( 'anyOf' === $keyword ) break;
				} elseif ( null === $detail || strlen( $error[0] ) > strlen( $detail[0] ) ) {
					$detail = $error;
				}
			}
			if ( ! $matches ) return $detail ?? array( $path, $keyword );
			if ( 'oneOf' === $keyword && 1 !== $matches ) return array( $path, $keyword );
		}

		if ( is_string( $value ) && isset( $rule->pattern ) && 1 !== preg_match( '~' . str_replace( '~', '\\~', $rule->pattern ) . '~u', $value ) ) return array( $path, 'pattern' );
		if ( is_int( $value ) || is_float( $value ) ) {
			if ( isset( $rule->minimum ) && $value < $rule->minimum ) return array( $path, 'minimum' );
			if ( isset( $rule->maximum ) && $value > $rule->maximum ) return array( $path, 'maximum' );
		}
		if ( is_array( $value ) ) {
			if ( isset( $rule->minItems ) && count( $value ) < $rule->minItems ) return array( $path, 'minItems' );
			if ( isset( $rule->maxItems ) && count( $value ) > $rule->maxItems ) return array( $path, 'maxItems' );
			foreach ( $value as $index => $item ) {
				$items = $rule->items ?? true;
				$child = is_array( $items ) ? ( $items[ $index ] ?? $rule->additionalItems ?? true ) : $items;
				$error = self::check( $item, $child, $root, $path . '[' . $index . ']', $depth + 1 );
				if ( $error ) return $error;
			}
		}
		if ( is_object( $value ) ) {
			foreach ( $rule->required ?? array() as $key ) {
				if ( ! property_exists( $value, $key ) ) return array( "$path.$key", 'required' );
			}
			foreach ( $value as $key => $item ) {
				$child = $rule->properties->$key ?? $rule->additionalProperties ?? true;
				if ( false === $child ) return array( "$path.$key", 'additionalProperties' );
				$error = self::check( $item, $child, $root, "$path.$key", $depth + 1 );
				if ( $error ) return $error;
			}
		}
		return null;
	}

	private static function equal( $left, $right ) {
		if ( self::matches_type( $left, 'number' ) && self::matches_type( $right, 'number' ) ) return $left == $right;
		return $left === $right || self::encode( $left ) === self::encode( $right );
	}

	private static function invalid( $path, $rule ) {
		return new WP_Error( 'cff/form-schema-invalid', __( 'The resulting form does not satisfy the saved-form schema.', 'calculated-fields-form' ), array( 'status' => 400, 'path' => $path, 'rule' => $rule ) );
	}
}
