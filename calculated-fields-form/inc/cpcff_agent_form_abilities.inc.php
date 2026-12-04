<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/cpcff_agent_form_texts.inc.php';

if ( ! class_exists( 'CPCFF_AGENT_FORM_BOOTSTRAP_ABILITY' ) ) :

	class CPCFF_AGENT_FORM_BOOTSTRAP_ABILITY {

		const ID = 'cff/ai-form-bootstrap';
		const MAX_FIELD_TYPES = 64;

		public static function check_permission( $input = null ) {
			if ( ! current_user_can( apply_filters( 'cpcff_forms_edition_capability', 'manage_options' ) ) ) {
				return new WP_Error(
					'cff/unauthorized',
					__( 'You do not have permission to generate CFF forms via the agent API.', 'calculated-fields-form' ),
					array( 'status' => 403 )
				);
			}
			return true;
		}

		public static function execute( $input = null ) {
			$response = array(
				'prompt'      => CPCFF_AGENT_FORM_PROMPT::get_template(),
				'schema_url'  => plugins_url( 'js/schema.min.json', defined( 'CP_CALCULATEDFIELDSF_BASE_PATH' ) ? CP_CALCULATEDFIELDSF_BASE_PATH . '/cp_calculatedfieldsf_platinum.php' : __DIR__ . '/../cp_calculatedfieldsf_platinum.php' ),
				'instructions' => CPCFF_AGENT_FORM_PROMPT::get_instructions(),
				'text_schema'  => CPCFF_AGENT_FORM_TEXTS::get_schema(),
			);

			if ( isset( $input['field_types'] ) ) {
				$schema = self::schema_for_field_types( $input['field_types'] );
				if ( is_wp_error( $schema ) ) {
					return $schema;
				}
				$response['schema'] = $schema;
			}

			return $response;
		}

		private static function schema_for_field_types( $field_types ) {
			if ( ! is_array( $field_types ) || empty( $field_types ) || count( $field_types ) > self::MAX_FIELD_TYPES ) {
				return new WP_Error(
					'cff/invalid-field-types',
					sprintf(
						/* translators: %d: maximum number of field types. */
						__( 'field_types must be a list of 1 to %d field identifiers.', 'calculated-fields-form' ),
						self::MAX_FIELD_TYPES
					),
					array( 'status' => 400, 'path' => 'field_types' )
				);
			}

			$catalog = self::get_schema_catalog();
			if ( is_wp_error( $catalog ) ) {
				return $catalog;
			}
			list( $schema, $supported ) = $catalog;
			$definitions = $schema->definitions;

			$selected = array();
			foreach ( array_values( $field_types ) as $index => $field_type ) {
				if ( ! is_string( $field_type ) || ! isset( $supported[ $field_type ] ) ) {
					$path = "field_types[$index]";
					return new WP_Error(
						'cff/unsupported-field-type',
						sprintf( __( '%s must be a supported CFF field type. Identifiers are case-sensitive.', 'calculated-fields-form' ), $path ),
						array( 'status' => 400, 'path' => $path, 'available_field_types' => array_keys( $supported ) )
					);
				}
				$selected[ $field_type ] = $supported[ $field_type ];
			}

			$schema->items[0]->items->anyOf = array_values( $selected );
			$schema->definitions = new stdClass();
			if ( ! self::collect_schema_definitions( $schema->items, $definitions, $schema->definitions ) ) {
				return self::schema_unavailable();
			}

			return $schema;
		}

		/**
		 * Read the installed schema and index its field definitions by type.
		 */
		public static function get_schema_catalog() {
			$json   = @file_get_contents( dirname( __DIR__ ) . '/js/schema.min.json' );
			$schema = false === $json ? null : json_decode( $json );
			if ( ! is_object( $schema->definitions ?? null ) || ! is_array( $schema->items[0]->items->anyOf ?? null ) || ! isset( $schema->items[1] ) ) {
				return self::schema_unavailable();
			}

			$definitions = $schema->definitions;
			$supported   = array();
			foreach ( $schema->items[0]->items->anyOf as $branch ) {
				$ref = $branch->{'$ref'} ?? null;
				if ( ! is_string( $ref ) || ! preg_match( '~\A#/definitions/([A-Za-z][A-Za-z0-9_]*)\z~', $ref, $matches ) ) {
					return self::schema_unavailable();
				}
				$field_type = $definitions->{$matches[1]}->properties->ftype->const ?? null;
				if ( ! is_string( $field_type ) ) {
					return self::schema_unavailable();
				}
				$supported[ $field_type ] = $branch;
			}

			return array( $schema, $supported );
		}

		private static function collect_schema_definitions( $node, $source, $selected ) {
			if ( is_object( $node ) ) {
				unset( $node->example, $node->examples );
				if ( isset( $node->{'$ref'} ) ) {
					// Follow only references into the installed schema's definitions.
					$ref = $node->{'$ref'};
					if ( ! is_string( $ref ) || ! preg_match( '~\A#/definitions/([A-Za-z][A-Za-z0-9_]*)(?:/([A-Za-z0-9_-]+)(?:/([A-Za-z0-9_-]+))?)?\z~', $ref, $matches ) ) {
						return false;
					}

					$name   = $matches[1];
					$target = $selected;
					if ( 'common' === $name && 'definitions' === ( $matches[2] ?? null ) && isset( $matches[3] ) ) {
						$name       = $matches[3];
						$definition = $source->common->definitions->$name ?? null;
						// Keep property names such as "title" and "required" inside a definitions map.
						if ( ! isset( $selected->common ) ) {
							$selected->common = (object) array( 'definitions' => new stdClass() );
						}
						$target = $selected->common->definitions;
					} elseif ( 'datasource' === $name && 'properties' === ( $matches[2] ?? null ) && in_array( $matches[3] ?? null, array( 'list', 'defaultSelection' ), true ) ) {
						$definition = $source->datasource ?? null;
						if ( ! is_object( $definition->properties->{$matches[3]} ?? null ) ) {
							return false;
						}
					} elseif ( ! isset( $matches[2] ) ) {
						$definition = $source->$name ?? null;
					} else {
						return false;
					}

					if ( ! is_object( $definition ) ) {
						return false;
					}
					if ( ! isset( $target->$name ) ) {
						$target->$name = $definition;
						if ( ! self::collect_schema_definitions( $definition, $source, $selected ) ) {
							return false;
						}
					}
				}
			} elseif ( ! is_array( $node ) ) {
				return true;
			}

			foreach ( $node as $child ) {
				if ( ! self::collect_schema_definitions( $child, $source, $selected ) ) {
					return false;
				}
			}
			return true;
		}

		private static function schema_unavailable() {
			return new WP_Error(
				'cff/schema-unavailable',
				__( 'The CFF form schema is unavailable.', 'calculated-fields-form' ),
				array( 'status' => 500 )
			);
		}
	}

endif;

if ( ! class_exists( 'CPCFF_AGENT_FORM_ISSUE_PREVIEW_URL_ABILITY' ) ) :

	class CPCFF_AGENT_FORM_ISSUE_PREVIEW_URL_ABILITY {

		const ID = 'cff/issue-preview-url';
		const TRANSIENT_PREFIX = 'cff_agent_form_preview_';
		const DEFAULT_TTL      = 1800; // 30 minutes

		public static function check_permission( $input = null ) {
			if ( ! current_user_can( apply_filters( 'cpcff_forms_edition_capability', 'manage_options' ) ) ) {
				return new WP_Error(
					'cff/unauthorized',
					__( 'You do not have permission to issue CFF form preview URLs.', 'calculated-fields-form' ),
					array( 'status' => 403 )
				);
			}
			return true;
		}

		public static function execute( $input = null ) {
			if ( empty( $input['structure'] ) || ! is_string( $input['structure'] ) ) {
				return new WP_Error(
					'cff/invalid-input',
					__( 'A non-empty form structure string is required.', 'calculated-fields-form' ),
					array( 'status' => 400, 'path' => 'structure' )
				);
			}

			$structure_str = (string) $input['structure'];
			$decoded       = json_decode( $structure_str );

			if ( null === $decoded && JSON_ERROR_NONE !== json_last_error() ) {
				return new WP_Error(
					'cff/invalid-json',
					sprintf(
						/* translators: %s: json_last_error_msg() */
						__( 'The string received in "structure" is not valid JSON. Resend the exact JSON produced by your serializer. MCP clients can also send the form as a JSON array. The JSON parser reported %s.', 'calculated-fields-form' ),
						json_last_error_msg()
					),
					array( 'status' => 400, 'path' => 'structure', 'json_error' => json_last_error_msg() )
				);
			}

			if ( ! is_array( $decoded ) || count( $decoded ) !== 2 ) {
				return self::invalid_structure( 'structure', __( 'Expected a JSON array of exactly two elements: fields and settings.', 'calculated-fields-form' ) );
			}

			list( $fields, $settings ) = $decoded;

			if ( ! is_array( $fields ) || empty( $fields ) ) {
				return self::invalid_structure( 'structure[0]', __( 'Expected a non-empty JSON array of field objects.', 'calculated-fields-form' ) );
			}

			foreach ( $fields as $index => $field ) {
				if ( ! is_object( $field ) || ! get_object_vars( $field ) ) {
					return self::invalid_structure( "structure[0][$index]", __( 'Expected a non-empty JSON object for this field.', 'calculated-fields-form' ) );
				}
			}

			if ( ! is_array( $settings ) || count( $settings ) !== 1 ) {
				return self::invalid_structure( 'structure[1]', __( 'Expected a JSON array containing exactly one settings object.', 'calculated-fields-form' ) );
			}

			if ( ! is_object( $settings[0] ) || ! get_object_vars( $settings[0] ) ) {
				return self::invalid_structure( 'structure[1][0]', __( 'Expected a non-empty JSON object for the form settings.', 'calculated-fields-form' ) );
			}

			$catalog = CPCFF_AGENT_FORM_BOOTSTRAP_ABILITY::get_schema_catalog();
			if ( is_wp_error( $catalog ) ) {
				return $catalog;
			}
			$supported = $catalog[1];

			foreach ( $fields as $index => $field ) {
				$name = $field->name ?? null;
				if ( ! is_string( $name ) || ! preg_match( '/\Afieldname[1-9][0-9]*\z/', $name ) ) {
					return self::invalid_structure( "structure[0][$index].name", __( 'Expected "fieldname" followed by a positive integer.', 'calculated-fields-form' ) );
				}
				$type = $field->ftype ?? null;
				if ( ! is_string( $type ) || ! isset( $supported[ $type ] ) ) {
					return self::invalid_structure(
						"structure[0][$index].ftype",
						__( 'Expected a field type supported by this edition of Calculated Fields Form. Identifiers are case-sensitive.', 'calculated-fields-form' ),
						array( 'available_field_types' => array_keys( $supported ) )
					);
				}

				$error = self::validate_advanced_css( $field, "structure[0][$index]" );
				if ( is_wp_error( $error ) ) {
					return $error;
				}
			}

			$error = self::validate_advanced_css( $settings[0], 'structure[1][0]' );
			if ( is_wp_error( $error ) ) {
				return $error;
			}

			$text_options = CPCFF_AGENT_FORM_TEXTS::sanitize( $input );
			if ( is_wp_error( $text_options ) ) {
				return $text_options;
			}

			$raw_name  = is_string( $input['form_name'] ?? null ) ? $input['form_name'] : '';
			$form_name = sanitize_text_field( wp_unslash( $raw_name ) );

			$token = strtolower( wp_generate_password( 32, false ) );
			$stored = set_transient(
				self::TRANSIENT_PREFIX . $token,
				array(
					'structure' => $structure_str,
					'form_name' => $form_name,
					'text_options' => $text_options,
					'expires_at' => time() + self::DEFAULT_TTL,
				),
				self::DEFAULT_TTL
			);
			if ( ! $stored ) {
				return new WP_Error(
					'cff/preview-storage-failed',
					__( 'Could not store the form preview.', 'calculated-fields-form' ),
					array( 'status' => 500 )
				);
			}

			return array(
				'preview_url' => CPCFF_AGENT_FORM_PREVIEW::public_preview_url( $token ),
				'expires_in'  => self::DEFAULT_TTL,
			);
		}

		private static function validate_advanced_css( $value, $path ) {
			foreach ( array( 'advanced', 'css' ) as $key ) {
				if ( ! property_exists( $value, $key ) ) {
					return null;
				}

				$value = $value->$key;
				$path .= '.' . $key;

				if ( ! is_object( $value ) ) {
					return self::invalid_structure( $path, __( 'Expected a JSON object.', 'calculated-fields-form' ) );
				}
			}

			foreach ( $value as $component => $style ) {
				$component_path = $path . '.' . $component;

				if ( ! is_object( $style ) ) {
					return self::invalid_structure( $component_path, __( 'Expected a JSON object.', 'calculated-fields-form' ) );
				}

				if ( property_exists( $style, 'rules' ) && ! is_object( $style->rules ) ) {
					return self::invalid_structure( $component_path . '.rules', __( 'Expected a JSON object.', 'calculated-fields-form' ) );
				}
			}

			return null;
		}

		private static function invalid_structure( $path, $message, $details = array() ) {
			return new WP_Error( 'cff/invalid-shape', $path . ': ' . $message, array( 'status' => 400, 'path' => $path ) + $details );
		}
	}

endif;
