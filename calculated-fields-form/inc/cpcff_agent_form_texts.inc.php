<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'CPCFF_AGENT_FORM_TEXTS' ) ) :

	class CPCFF_AGENT_FORM_TEXTS {

		private static function catalog() {
			global $cpcff_default_texts_array;

			$controls = array(
				'submit'   => array( 'vs_text_submitbtn', 'Submit', 'Submit button label' ),
				'previous' => array( 'vs_text_previousbtn', 'Previous', 'Previous page button label' ),
				'next'     => array( 'vs_text_nextbtn', 'Next', 'Next page button label' ),
			);
			$errors = array(
				'required'      => array( 'vs_text_is_required', CP_CALCULATEDFIELDSF_DEFAULT_vs_text_is_required, 'Required field' ),
				'email'         => array( 'vs_text_is_email', CP_CALCULATEDFIELDSF_DEFAULT_vs_text_is_email, 'Invalid email address' ),
				'captcha_invalid' => array( 'cv_text_enter_valid_captcha', CP_CALCULATEDFIELDSF_DEFAULT_cv_text_enter_valid_captcha, 'Invalid security code', 200 ),
				'date_mmddyyyy' => array( 'vs_text_datemmddyyyy', CP_CALCULATEDFIELDSF_DEFAULT_vs_text_datemmddyyyy, 'Invalid date in month/day/year format' ),
				'date_ddmmyyyy' => array( 'vs_text_dateddmmyyyy', CP_CALCULATEDFIELDSF_DEFAULT_vs_text_dateddmmyyyy, 'Invalid date in day/month/year format' ),
				'number'        => array( 'vs_text_number', CP_CALCULATEDFIELDSF_DEFAULT_vs_text_number, 'Invalid number' ),
				'digits'        => array( 'vs_text_digits', CP_CALCULATEDFIELDSF_DEFAULT_vs_text_digits, 'Only digits are allowed' ),
				'max'           => array( 'vs_text_max', CP_CALCULATEDFIELDSF_DEFAULT_vs_text_max, 'Number above the maximum' ),
				'min'           => array( 'vs_text_min', CP_CALCULATEDFIELDSF_DEFAULT_vs_text_min, 'Number below the minimum' ),
			);

			foreach ( $cpcff_default_texts_array as $key => $definition ) {
				if ( ! isset( $definition['label'], $definition['text'] ) ) {
					continue;
				}
				$entry = array( array( $key ), $definition['text'], $definition['label'] );
				if ( 'captcha_required_text' === $key ) {
					$errors['captcha_required'] = $entry;
				} elseif ( 'incorrect_captcha_text' === $key ) {
					$errors['captcha_incorrect'] = $entry;
				} else {
					$name = 'captcha_text' === $key ? 'captcha_label' : preg_replace( '/_text$/', '', $key );
					$controls[ $name ] = $entry;
				}
			}
			foreach ( $cpcff_default_texts_array['errors'] as $key => $definition ) {
				$name = 'equalTo' === $key ? 'equal_to' : $key;
				$errors[ $name ] = array( array( 'errors', $key ), $definition['text'], $definition['label'] );
			}

			return array( 'control_texts' => $controls, 'error_texts' => $errors );
		}

		public static function get_schema() {
			$schema = array();
			foreach ( self::catalog() as $group => $entries ) {
				$properties = array();
				foreach ( $entries as $name => $entry ) {
					$description = $entry[2] . '. Default: ' . $entry[1];
					if ( preg_match( '/\{\d+\}/', $entry[1] ) ) {
						$description .= ' Keep the replacement markers from the default, in the same order.';
					}
					$properties[ $name ] = array(
						'type'        => 'string',
						'description' => $description,
						'maxLength'   => $entry[3] ?? 250,
					);
				}
				$schema[ $group ] = array(
					'type'                 => 'object',
					'description'          => 'control_texts' === $group ? 'Optional form control labels in plain text.' : 'Optional form validation and error messages in plain text.',
					'properties'           => $properties,
					'additionalProperties' => false,
				);
			}
			return $schema;
		}

		public static function sanitize( $input ) {
			$options = array();
			foreach ( self::catalog() as $group => $entries ) {
				if ( ! array_key_exists( $group, $input ) ) {
					continue;
				}
				$values = $input[ $group ];
				if ( ! is_array( $values ) && ! ( $values instanceof stdClass ) ) {
					return self::invalid_text( $group, __( 'Expected an object of text overrides.', 'calculated-fields-form' ) );
				}
				foreach ( $values as $name => $value ) {
					$path = $group . '.' . $name;
					if ( ! isset( $entries[ $name ] ) ) {
						return self::invalid_text( $path, __( 'This text key is unavailable in this group. Use a key from the tool schema.', 'calculated-fields-form' ) );
					}
					$entry = $entries[ $name ];
					$limit = $entry[3] ?? 250;
					$length = is_string( $value ) && strlen( $value ) <= 4 * $limit ? preg_match_all( '/./us', $value ) : false;
					if ( false === $length || $length > $limit || preg_match( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F-\x9F]/u', $value ) ) {
						return self::invalid_text( $path, sprintf( __( 'Expected valid plain text of at most %d characters.', 'calculated-fields-form' ), $limit ) );
					}
					$text = sanitize_text_field( $value );
					if ( preg_match_all( '/./us', $text ) > $limit ) {
						return self::invalid_text( $path, sprintf( __( 'The sanitized text exceeds %d characters.', 'calculated-fields-form' ), $limit ) );
					}
					$destination = $entry[0];
					if ( is_string( $destination ) ) {
						$options[ $destination ] = $text;
					} elseif ( isset( $destination[1] ) ) {
						$options['vs_all_texts'][ $destination[0] ][ $destination[1] ]['text'] = $text;
					} else {
						$options['vs_all_texts'][ $destination[0] ]['text'] = $text;
					}
				}
			}
			return $options;
		}

		private static function invalid_text( $path, $message ) {
			return new WP_Error( 'cff/invalid-form-text', $message, array( 'status' => 400, 'path' => $path ) );
		}
	}

endif;
