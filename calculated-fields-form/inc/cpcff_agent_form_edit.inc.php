<?php
/** Existing-form MCP abilities and authenticated proposal review. */

if ( ! defined( 'ABSPATH' ) ) exit;

require_once __DIR__ . '/cpcff_agent_form_schema.inc.php';

final class CPCFF_AGENT_FORM_EDIT {
	const REVIEW_PAGE = 'cff-agent-form-edit-review';
	const APPLY_ACTION = 'cff_agent_apply_form_edit';
	const TRANSIENT_PREFIX = 'cff_agent_form_edit_';
	const TTL = 1800;
	private const TEXT_SETTINGS_MAX_DEPTH = 16;

	public static function register_abilities( $category ) {
		$id = array( 'type' => 'integer', 'minimum' => 1 );
		$revision = array( 'type' => 'string', 'pattern' => '^[a-f0-9]{64}$' );
		$by_form = array( 'form_id' => $id );
		$tools = array(
			'list-forms' => array(
				__( 'List CFF forms', 'calculated-fields-form' ),
				__( 'Find existing forms by name, title, description or category. Ask the user to select a form ID when several forms match or when the match is partial or based on description.', 'calculated-fields-form' ),
				'list_forms', false, array(), array(
					'category' => array( 'type' => 'string', 'maxLength' => 250 ),
					'page' => $id,
					'per_page' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 50 ),
					'search' => self::object_schema( array(
						'text' => array( 'type' => 'string', 'minLength' => 1, 'maxLength' => 1000 ),
						'by' => array( 'type' => 'string', 'enum' => array( 'name', 'title', 'description', 'name_or_title' ) ),
						'match' => array( 'type' => 'string', 'enum' => array( 'exact', 'contains' ) ),
					), array( 'text', 'by', 'match' ) ),
				),
			),
			'get-form-for-edit' => array(
				__( 'Read a CFF form for editing', 'calculated-fields-form' ),
				__( 'Read the current saved form and its revision at the start of every new change request, including after the user saves a preview. Use this JSON structure as the starting point for the edit. Keep existing field names and unrelated settings. Existing data source configurations are preserved on the server when omitted.', 'calculated-fields-form' ),
				'get_form_for_edit', false, array( 'form_id' ), $by_form,
			),
			'propose-form-edit' => array(
				__( 'Propose CFF form changes', 'calculated-fields-form' ),
				__( 'Propose an updated JSON structure for an existing form. Pass it as a JSON string using the structure returned by cff/get-form-for-edit and its revision. Change only what the user requested. The form title is in the form settings, outside the fields array. Call this tool again for each new change request. Use cff/check-preview on the returned URL before giving it to the user. If it is unavailable or stale, read the current form and prepare a new proposal. Relay any revisions notice. The proposal is read-only until the user signs in to confirm.', 'calculated-fields-form' ),
				'propose_form_edit', true, array( 'form_id', 'revision', 'structure' ), $by_form + array(
					'revision' => $revision,
					'structure' => array( 'type' => 'string', 'minLength' => 1 ),
				),
			),
			'list-form-revisions' => array(
				__( 'List CFF form revisions', 'calculated-fields-form' ),
				__( 'List available revision IDs and dates for a form. Ask the user which revision to review for restoration.', 'calculated-fields-form' ),
				'list_form_revisions', false, array( 'form_id' ), $by_form,
			),
			'propose-form-restore' => array(
				__( 'Propose restoring a CFF form revision', 'calculated-fields-form' ),
				__( 'Prepare a preview URL for the selected revision. Use cff/check-preview on the URL before giving it to the user. If it is unavailable or stale, check the available revisions and create a fresh proposal for the requested revision. Relay any revisions notice. The user must sign in to confirm the restoration.', 'calculated-fields-form' ),
				'propose_form_restore', true, array( 'form_id', 'revision_id' ), $by_form + array( 'revision_id' => $id ),
			),
		);

		foreach ( $tools as $name => $tool ) {
			list( $label, $description, $callback, $draft, $required, $properties ) = $tool;
			wp_register_ability( 'cff/' . $name, array(
				'label' => $label,
				'description' => $description,
				'category' => $category,
				'input_schema' => self::object_schema( $properties, $required ),
				'permission_callback' => array( self::class, 'check_permission' ),
				'execute_callback' => array( self::class, $callback ),
				'meta' => array(
					'annotations' => array( 'readonly' => ! $draft, 'destructive' => false, 'idempotent' => ! $draft ),
					'show_in_mcp' => true,
					'show_in_rest' => false,
				),
			) );
		}
	}

	private static function object_schema( $properties, $required ) {
		return array( 'type' => 'object', 'properties' => $properties, 'additionalProperties' => false, 'required' => $required );
	}

	public static function check_permission() {
		return get_current_user_id() && current_user_can( CPCFF_ABILITY_API::get_capability() ) ? true :
			self::error( 'unauthorized', __( 'You do not have permission to edit CFF forms.', 'calculated-fields-form' ), 403 );
	}

	public static function list_forms( $input = null ) {
		global $wpdb;
		$table = $wpdb->prefix . CP_CALCULATEDFIELDSF_FORMS_TABLE;
		$page = $input['page'] ?? 1;
		$per_page = $input['per_page'] ?? 20;
		$search = $input['search'] ?? null;
		if ( $page > intdiv( PHP_INT_MAX, $per_page ) ) return self::invalid_input( 'page' );
		$offset = ( $page - 1 ) * $per_page;
		$where = isset( $input['category'] ) ? $wpdb->prepare( ' WHERE category = %s', $input['category'] ) : ' WHERE 1=1';
		$select = "SELECT id, form_name, category, form_structure FROM $table" . $where;
		$forms = array();
		if ( null === $search ) {
			$total = $wpdb->get_var( "SELECT COUNT(*) FROM $table" . $where );
			$rows = $wpdb->get_results( $select . $wpdb->prepare( ' ORDER BY id DESC LIMIT %d OFFSET %d', $per_page, $offset ), ARRAY_A );
			if ( null === $total || $wpdb->last_error ) return self::read_failed();
			foreach ( $rows as $row ) $forms[] = self::form_metadata( $row );
		} else {
			$text = trim( $search['text'] );
			if ( '' === $text ) return self::invalid_input( 'search.text' );
			$pattern = preg_quote( $text, '~' );
			if ( 'exact' === $search['match'] ) $pattern = '\A' . $pattern . '\z';
			$keys = array( 'name' => array( 'form_name' ), 'title' => array( 'title' ), 'description' => array( 'description' ), 'name_or_title' => array( 'form_name', 'title' ) );
			$total = 0;
			$after_id = null;
			do {
				$cursor = null === $after_id ? '' : $wpdb->prepare( ' AND id < %d', $after_id );
				$rows = $wpdb->get_results( $select . $cursor . ' ORDER BY id DESC LIMIT 100', ARRAY_A );
				if ( $wpdb->last_error ) return self::read_failed();
				foreach ( $rows as $row ) {
					$after_id = $row['id'];
					$metadata = self::form_metadata( $row, false );
					foreach ( $keys[ $search['by'] ] as $key ) {
						if ( 1 !== preg_match( '~' . $pattern . '~iu', $metadata[ $key ] ) ) continue;
						if ( $total >= $offset && count( $forms ) < $per_page ) {
							$metadata['description'] = wp_html_excerpt( $metadata['description'], 200, '…' );
							$forms[] = $metadata;
						}
						++$total;
						break;
					}
				}
			} while ( 100 === count( $rows ) );
		}
		return array( 'forms' => $forms, 'total' => (int) $total, 'page' => $page, 'per_page' => $per_page );
	}

	private static function form_metadata( $row, $excerpt = true ) {
		$decoded = json_decode( (string) $row['form_structure'] );
		$settings = is_array( $decoded ) ? ( $decoded[1] ?? null ) : null;
		if ( is_array( $settings ) ) $settings = $settings[0] ?? null;
		$description = sanitize_text_field( $settings->description ?? '' );
		return array(
			'form_id' => (int) $row['id'],
			'form_name' => sanitize_text_field( $row['form_name'] ),
			'title' => sanitize_text_field( $settings->title ?? '' ),
			'description' => $excerpt ? wp_html_excerpt( $description, 200, '…' ) : $description,
			'category' => sanitize_text_field( $row['category'] ?? '' ),
		);
	}

	public static function get_form_for_edit( $input ) {
		$source = self::read_form( $input['form_id'] );
		if ( is_wp_error( $source ) ) return $source;
		list( , $row ) = $source;
		$structure = self::decode_structure( $row['form_structure'] );
		if ( is_wp_error( $structure ) ) return $structure;
		foreach ( $structure[0] as $field ) {
			if ( self::is_data_source( $field ) ) unset( $field->list );
		}
		return array(
			'form_id' => (int) $row['id'],
			'form_name' => $row['form_name'],
			'revision' => self::structure_version( $row ),
			'structure' => CPCFF_AGENT_FORM_SCHEMA::encode( $structure ),
		);
	}

	public static function list_form_revisions( $input ) {
		$source = self::read_form( $input['form_id'] );
		if ( is_wp_error( $source ) ) return $source;
		list( $form ) = $source;
		$revisions = array();
		foreach ( $form->get_revisions()->revisions_list() as $row ) {
			$revisions[] = array( 'revision_id' => (int) $row['id'], 'date' => $row['time'] );
		}
		usort( $revisions, static function ( $a, $b ) {
			return strcmp( $b['date'], $a['date'] ) ?: $b['revision_id'] <=> $a['revision_id'];
		} );
		return array( 'form_id' => $input['form_id'], 'revisions_enabled' => self::revisions_enabled(), 'revisions' => $revisions );
	}

	public static function propose_form_edit( $input ) {
		return self::propose( array( 'operation' => 'edit', 'form_id' => $input['form_id'], 'version' => $input['revision'], 'structure' => $input['structure'] ) );
	}

	public static function propose_form_restore( $input ) {
		return self::propose( array( 'operation' => 'restore', 'form_id' => $input['form_id'], 'revision_id' => $input['revision_id'] ) );
	}

	private static function propose( $proposal ) {
		$source = self::read_form( $proposal['form_id'] );
		if ( is_wp_error( $source ) ) return $source;
		list( $form, $row ) = $source;
		$is_restore = 'restore' === $proposal['operation'];
		if ( $is_restore ) $proposal['version'] = self::restore_version( $row );
		$prepared = self::prepare_proposal( $proposal, $form, $row );
		if ( is_wp_error( $prepared ) ) return $prepared;
		if ( $is_restore ) $proposal['target_version'] = $prepared['target_version'];

		$token = bin2hex( random_bytes( 16 ) );
		$proposal['user_id'] = get_current_user_id();
		$proposal['blog_id'] = get_current_blog_id();
		$proposal['expires_at'] = time() + self::TTL;
		$proposal['preview'] = self::preview_data( $prepared, $row['form_name'] );
		if ( ! set_transient( self::TRANSIENT_PREFIX . $token, $proposal, self::TTL ) ) {
			return self::error( 'edit-proposal-storage-failed', __( 'Could not store the form proposal.', 'calculated-fields-form' ), 500 );
		}
		$preview_url = CPCFF_AGENT_FORM_PREVIEW::public_preview_url( $token );
		$result = array(
			'form_id' => $proposal['form_id'],
			'preview_url' => $preview_url,
			'review_url' => $preview_url,
			'expires_in' => self::TTL,
			'revisions_enabled' => self::revisions_enabled(),
		);
		if ( ! $result['revisions_enabled'] ) $result['notice'] = self::revisions_notice();
		if ( $is_restore ) $result['revision_id'] = $proposal['revision_id'];
		else $result['change_count'] = count( $prepared['changes'] );
		return $result;
	}

	private static function prepare_proposal( $proposal, $form, $row ) {
		$is_restore = 'restore' === $proposal['operation'];
		$version = $is_restore ? self::restore_version( $row ) : self::structure_version( $row );
		if ( $version !== $proposal['version'] ) {
			return self::error( 'form-revision-conflict', __( 'The form changed. Read the current form and prepare a fresh proposal.', 'calculated-fields-form' ), 409 );
		}
		$original = self::decode_structure( $row['form_structure'] );
		if ( is_wp_error( $original ) ) return $original;
		$candidate = $row;
		$result = array();
		if ( $is_restore ) {
			$revision = $form->get_revisions()->data( $proposal['revision_id'] );
			if ( ! is_array( $revision ) || empty( $revision['form_structure'] ) || (int) ( $revision['id'] ?? 0 ) !== (int) $row['id'] ) {
				return self::error( 'revision-not-found', __( 'This revision is unavailable for the selected form.', 'calculated-fields-form' ), 404 );
			}
			$target_version = self::restore_version( $revision );
			if ( isset( $proposal['target_version'] ) && $target_version !== $proposal['target_version'] ) {
				return self::error( 'form-revision-conflict', __( 'The selected revision changed. Prepare a fresh proposal.', 'calculated-fields-form' ), 409 );
			}
			$settings = array_intersect_key( self::restorable_settings( $revision ), $row );
			$candidate = array_replace( $row, $settings );
			$structure = self::decode_structure( $candidate['form_structure'] );
			if ( is_wp_error( $structure ) ) return $structure;
			if ( $version === self::restore_version( $candidate ) ) return self::no_changes();
			$result['target_version'] = $target_version;
			$result['revision_date'] = $form->get_revisions()->revisions_list()[ $proposal['revision_id'] ]['time'] ?? '';
		} else {
			if ( empty( $proposal['structure'] ) ) return self::invalid_input( 'structure' );
			$structure = self::decode_structure( $proposal['structure'] );
			if ( is_wp_error( $structure ) ) return $structure;
			$structure = self::preserve_data_sources( $original, $structure );
			if ( is_wp_error( $structure ) ) return $structure;
			$original_types = array_column( $original[0], 'ftype', 'name' );
			foreach ( $structure[0] as $field ) {
				// The public renderer expects a parent on new top-level page breaks.
				if ( 'fPageBreak' === $field->ftype && 'fPageBreak' !== ( $original_types[ $field->name ] ?? null ) && ! property_exists( $field, 'parent' ) ) {
					$field->parent = '';
				}
			}
			$candidate['form_structure'] = CPCFF_AGENT_FORM_SCHEMA::encode( $structure );
		}
		if ( $is_restore && ! current_user_can( 'manage_options' ) ) {
			$authorized = self::preserve_data_sources( $original, $structure, false );
			if ( is_wp_error( $authorized ) ) return $authorized;
		}
		$validation = CPCFF_AGENT_FORM_SCHEMA::validate( $structure, $original, is_object( $structure[1] ) );
		if ( is_wp_error( $validation ) ) return $validation;
		$sanitized = CPCFF_FORM::sanitize_structure( json_decode( $candidate['form_structure'] ) );
		if ( ! self::respects_builder_sanitization( $original, $structure, $sanitized ) ) {
			return self::error( 'unsafe-form-structure', __( 'The proposal changes content that the form builder would sanitize. Review those changes in the form builder.', 'calculated-fields-form' ), 400 );
		}
		$result['changes'] = self::form_changes( $row, $candidate, $original, $structure );
		if ( ! $result['changes'] ) return self::no_changes();
		$result['preserved_fields'] = $validation;
		$result['params'] = self::save_parameters( $candidate );
		return is_wp_error( $result['params'] ) ? $result['params'] : $result;
	}

	// Keep existing content intact and reject revisions that would bypass builder sanitization.
	private static function respects_builder_sanitization( $original, $candidate, $sanitized ) {
		if ( ! is_array( $candidate ) && ! is_object( $candidate ) ) {
			return $candidate === $original || $candidate === $sanitized;
		}
		$original = gettype( $original ) === gettype( $candidate ) ? (array) $original : array();
		$sanitized = (array) $sanitized;
		foreach ( (array) $candidate as $key => $value ) {
			if ( ! self::respects_builder_sanitization( $original[ $key ] ?? null, $value, $sanitized[ $key ] ?? null ) ) return false;
		}
		return true;
	}

	private static function is_data_source( $field ) {
		return ! empty( $field->isDataSource ) || 'ds' === substr( $field->ftype, -2 );
	}

	private static function preserve_data_sources( $original, $structure, $preserve_omitted = true ) {
		$sources = array();
		foreach ( $original[0] as $field ) {
			if ( self::is_data_source( $field ) ) $sources[ $field->name ] = $field;
		}
		$can_configure = current_user_can( 'manage_options' );
		$config = array_flip( array( 'ftype', 'isDataSource', 'active', 'callback', 'list' ) );
		foreach ( $structure[0] as $index => $field ) {
			if ( ! self::is_data_source( $field ) ) continue;
			$old = $sources[ $field->name ] ?? null;
			if ( $preserve_omitted && $old && $old->ftype === $field->ftype && property_exists( $old, 'list' ) && ! property_exists( $field, 'list' ) ) {
				// Use the original key order when putting back the private configuration.
				$values = (array) $field + array( 'list' => $old->list );
				$field = (object) array_replace( array_intersect_key( (array) $old, $values ), $values );
				$structure[0][ $index ] = $field;
			}
			if ( ! $can_configure && ( ! $old ||
				CPCFF_AGENT_FORM_SCHEMA::encode( array_intersect_key( (array) $old, $config ) ) !==
				CPCFF_AGENT_FORM_SCHEMA::encode( array_intersect_key( (array) $field, $config ) ) ) ) {
				return self::error( 'data-source-permission-required', __( 'Changing data source configuration requires the site administrator capability.', 'calculated-fields-form' ), 403, "structure[0][$index]" );
			}
		}
		return $structure;
	}

	private static function decode_structure( $json ) {
		$structure = is_string( $json ) ? json_decode( $json ) : null;
		if ( ! is_array( $structure ) || 2 !== count( $structure ) || ! is_array( $structure[0] ) ||
			! ( is_object( $structure[1] ) || ( is_array( $structure[1] ) && 1 === count( $structure[1] ) && is_object( $structure[1][0] ) ) ) ) {
			return self::unsupported_structure( 'structure' );
		}
		$encoded = CPCFF_AGENT_FORM_SCHEMA::encode( $structure );
		if ( false === $encoded || $encoded !== CPCFF_AGENT_FORM_SCHEMA::encode( json_decode( $json, false, 512, JSON_BIGINT_AS_STRING ) ) ) {
			return self::unsupported_structure( 'structure' );
		}
		$seen = array();
		foreach ( $structure[0] as $index => $field ) {
			if ( ! is_object( $field ) || ! is_string( $field->name ?? null ) || '' === $field->name ||
				! is_string( $field->ftype ?? null ) || '' === $field->ftype || isset( $seen[ $field->name ] ) ) {
				return self::unsupported_structure( 'structure[0][' . $index . ']' );
			}
			$seen[ $field->name ] = true;
		}
		return $structure;
	}

	private static function save_parameters( $row ) {
		$params = $row;
		unset( $params['id'], $params['form_name'], $params['cache'], $params['extra'], $params['category'] );
		$params['calculated-fields-form-category'] = $row['category'] ?? '';
		$extra = empty( $row['extra'] ) ? array() : json_decode( $row['extra'], true );
		if ( ! is_array( $extra ) ) return self::unsupported_structure( 'extra' );
		if ( ! isset( $extra['check_request_cost'] ) ) {
			// Preserve Stripe Checkout's default for forms saved before the mode was introduced.
			$extra['check_request_cost'] = ! empty( $extra['request_cost_check_by_sum'] ) ? $extra['request_cost_check_by_sum'] : 2;
		}
		// These values are stored in extra and submitted as individual builder controls.
		$params += array_intersect_key( $extra, array_flip( array(
			'check_request_cost', 'request_cost_sum', 'request_cost_equation', 'enable_pay_later',
			'fp_attach_static', 'fp_reply_to_emails', 'cu_attach_static', 'cu_reply_to_emails',
			'fp_disable_submissions', 'fp_ajax', 'fp_ajax_reset_form', 'fp_thanks_mssg',
			'cu_inc_attachments', 'cv_captcha_method', 'cv_captcha_math_complexity',
		) ) );
		if ( is_string( $params['request_cost_sum'] ?? null ) ) {
			$params['request_cost_sum'] = explode( ',', $params['request_cost_sum'] );
		}
		foreach ( array( 'fp_disable_submissions', 'fp_ajax', 'fp_ajax_reset_form' ) as $key ) {
			if ( empty( $params[ $key ] ) ) unset( $params[ $key ] );
		}
		if ( is_string( $params['vs_all_texts'] ?? null ) ) {
			if ( '' === $params['vs_all_texts'] ) {
				unset( $params['vs_all_texts'] );
			} else {
				$texts = is_serialized( $params['vs_all_texts'] ) ? @unserialize( trim( $params['vs_all_texts'] ), array( 'allowed_classes' => false, 'max_depth' => self::TEXT_SETTINGS_MAX_DEPTH ) ) : null;
				// A serialized empty string is the native setting for some older forms.
				if ( '' !== $texts && ( ! is_array( $texts ) || ! self::valid_text_values( $texts ) ) ) return self::unsupported_structure( 'vs_all_texts' );
				$params['vs_all_texts'] = $texts;
			}
		}
		if ( get_option( 'CP_CALCULATEDFIELDSF_REVISIONS_IN_PREVIEW' ) ) $params['cff-revisions-in-preview'] = 1;
		// Free's native settings sanitizer unslashes values. It takes the structure and equation as raw strings.
		foreach ( $params as $key => $value ) {
			if ( 'form_structure' !== $key && 'request_cost_equation' !== $key ) $params[ $key ] = wp_slash( $value );
		}
		return $params;
	}

	// The native save walks the text settings recursively.
	private static function valid_text_values( $texts, $depth = 1 ) {
		if ( $depth > self::TEXT_SETTINGS_MAX_DEPTH ) return false;
		$probe = $texts;
		$marker = new stdClass();
		foreach ( $texts as $key => $value ) {
			// A write to a copy also changes the original element if it is a reference.
			$probe[ $key ] = $marker;
			if ( $marker === $texts[ $key ] ) {
				$probe[ $key ] = $value;
				return false;
			}
			if ( is_array( $value ) ? ! self::valid_text_values( $value, $depth + 1 ) : ( ! is_scalar( $value ) && null !== $value ) ) return false;
		}
		return true;
	}

	private static function form_changes( $row, $candidate, $original, $structure ) {
		$before = array();
		$after = array();
		foreach ( $original[0] as $index => $field ) $before[ $field->name ] = array( $index, $field );
		foreach ( $structure[0] as $index => $field ) $after[ $field->name ] = array( $index, $field );
		$changes = array();
		foreach ( $before + $after as $name => $entry ) {
			$old = $before[ $name ] ?? null;
			$new = $after[ $name ] ?? null;
			if ( CPCFF_AGENT_FORM_SCHEMA::encode( $old ) === CPCFF_AGENT_FORM_SCHEMA::encode( $new ) ) continue;
			if ( null === $old || null === $new ) {
				$details = (array) $entry[1];
				if ( self::is_data_source( $entry[1] ) ) unset( $details['list'] );
				$changes[] = array( 'field_title' => is_string( $entry[1]->title ?? null ) ? $entry[1]->title : $name, 'field' => $name, 'property' => 'field', 'before' => $old ? $details : null, 'after' => $new ? $details : null );
				continue;
			}
			$title = is_string( $old[1]->title ?? null ) ? $old[1]->title : $name;
			foreach ( (array) $old[1] + (array) $new[1] as $key => $unused ) {
				$left = $old[1]->$key ?? null;
				$right = $new[1]->$key ?? null;
				if ( CPCFF_AGENT_FORM_SCHEMA::encode( $left ) === CPCFF_AGENT_FORM_SCHEMA::encode( $right ) && property_exists( $old[1], $key ) === property_exists( $new[1], $key ) ) continue;
				$visible = 'list' !== $key || ( ! self::is_data_source( $old[1] ) && ! self::is_data_source( $new[1] ) );
				$changes[] = array( 'field_title' => $title, 'field' => $name, 'property' => $key, 'before' => $visible ? $left : null, 'after' => $visible ? $right : null, 'redacted' => ! $visible );
			}
			if ( $old[0] !== $new[0] ) {
				$changes[] = array( 'field_title' => $title, 'field' => $name, 'property' => 'position', 'before' => $old[0] + 1, 'after' => $new[0] + 1 );
			}
		}
		$left_settings = (array) ( is_object( $original[1] ) ? $original[1] : $original[1][0] );
		$right_settings = (array) ( is_object( $structure[1] ) ? $structure[1] : $structure[1][0] );
		foreach ( $left_settings + $right_settings as $key => $unused ) {
			$left = $left_settings[ $key ] ?? null;
			$right = $right_settings[ $key ] ?? null;
			if ( CPCFF_AGENT_FORM_SCHEMA::encode( $left ) !== CPCFF_AGENT_FORM_SCHEMA::encode( $right ) ||
				array_key_exists( $key, $left_settings ) !== array_key_exists( $key, $right_settings ) ) {
				$changes[] = array( 'property' => $key, 'before' => $left, 'after' => $right );
			}
		}
		foreach ( self::restorable_settings( $candidate ) as $key => $value ) {
			if ( 'form_structure' === $key || $value === ( $row[ $key ] ?? null ) ) continue;
			if ( 'category' === $key ) $changes[] = array( 'property' => $key, 'before' => $row[ $key ] ?? null, 'after' => $value );
			else $changes[] = array( 'property' => $key, 'redacted' => true );
		}
		return $changes;
	}

	private static function restorable_settings( $row ) {
		unset( $row['id'], $row['form_name'], $row['cache'] );
		return $row;
	}

	private static function restore_version( $row ) {
		$settings = self::restorable_settings( $row );
		$extra = json_decode( $settings['extra'] ?? '', true );
		if ( is_array( $extra ) ) {
			unset( $extra['form_height'] );
			$settings['extra'] = $extra;
		}
		ksort( $settings );
		return hash( 'sha256', serialize( $settings ) );
	}

	private static function structure_version( $row ) {
		return hash( 'sha256', (string) $row['form_structure'] );
	}

	private static function read_form( $id ) {
		global $wpdb;
		$form = CPCFF_MAIN::instance()->get_form( $id );
		$row = $form->get_raw_data();
		if ( $wpdb->last_error ) return self::read_failed();
		if ( ! $row ) return self::error( 'form-not-found', __( 'The selected form does not exist.', 'calculated-fields-form' ), 404 );
		return array( $form, $row );
	}

	private static function revisions_enabled() {
		return 0 == get_option( 'CP_CALCULATEDFIELDSF_DISABLE_REVISIONS', CP_CALCULATEDFIELDSF_DISABLE_REVISIONS );
	}

	private static function revisions_notice() {
		return __( 'Form revisions are disabled. Accepting will enable them for this site before saving.', 'calculated-fields-form' );
	}

	private static function review_url( $token ) {
		return add_query_arg( array( 'page' => self::REVIEW_PAGE, 'token' => $token ), admin_url( 'admin.php' ) );
	}

	private static function read_proposal( $token ) {
		$proposal = is_string( $token ) && preg_match( '/\A[a-z0-9]{32}\z/', $token ) ? get_transient( self::TRANSIENT_PREFIX . $token ) : false;
		if ( ! is_array( $proposal ) || ( $proposal['expires_at'] ?? 0 ) <= time() ||
			( $proposal['blog_id'] ?? null ) !== get_current_blog_id() ) return null;
		return $proposal;
	}

	public static function get_public_preview( $token ) {
		$proposal = self::read_proposal( $token );
		return isset( $proposal['preview'] ) ? $proposal['preview'] + array( 'expires_at' => $proposal['expires_at'] ) : null;
	}

	public static function preview_expiration( $token ) {
		$proposal = self::load_proposal( $token );
		if ( is_wp_error( $proposal ) ) return $proposal;
		if ( empty( $proposal['preview']['structure'] ) ) return 0;
		$source = self::read_form( $proposal['form_id'] );
		if ( is_wp_error( $source ) ) return $source;
		list( $form, $row ) = $source;
		$prepared = self::prepare_proposal( $proposal, $form, $row );
		return is_wp_error( $prepared ) ? $prepared : $proposal['expires_at'];
	}

	public static function approval_url( $token ) {
		return is_wp_error( self::load_proposal( $token ) ) ? null : self::review_url( $token );
	}

	private static function load_proposal( $token ) {
		$permission = self::check_permission();
		if ( is_wp_error( $permission ) ) return $permission;
		$proposal = self::read_proposal( $token );
		if ( null === $proposal || ( $proposal['user_id'] ?? null ) !== get_current_user_id() ) {
			return self::error( 'edit-proposal-not-found', __( 'This proposal is unavailable or has expired.', 'calculated-fields-form' ), 404 );
		}
		return $proposal;
	}

	private static function read_token( $request ) {
		return is_string( $request['token'] ?? null ) ? wp_unslash( $request['token'] ) : '';
	}

	private static function nonce_action( $token, $activation ) {
		return self::APPLY_ACTION . '_' . $token . '_' . (int) $activation;
	}

	public static function render_review() {
		global $pagenow;
		if ( 'admin.php' !== $pagenow || self::REVIEW_PAGE !== ( $_GET['page'] ?? '' ) ) return;
		auth_redirect();
		nocache_headers();
		header( 'Cache-Control: private, no-store, max-age=0' );
		header( 'Referrer-Policy: no-referrer' );
		$embedded = '1' === ( $_GET['cff_preview'] ?? '' );
		if ( $embedded ) {
			header( "Content-Security-Policy: frame-ancestors 'self'; sandbox allow-scripts; default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; connect-src 'none'; form-action 'none'; frame-src 'none'; base-uri 'none'", false );
		} else {
			header( "Content-Security-Policy: frame-ancestors 'none'", false );
		}
		if ( 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) self::die_with_error( self::error( 'invalid-method', __( 'Method not allowed.', 'calculated-fields-form' ), 405 ) );
		$token = self::read_token( $_GET );
		$proposal = self::load_proposal( $token );
		if ( is_wp_error( $proposal ) ) self::die_with_error( $proposal );
		$source = self::read_form( $proposal['form_id'] );
		if ( is_wp_error( $source ) ) self::die_with_error( $source );
		list( $form, $row ) = $source;
		$prepared = self::prepare_proposal( $proposal, $form, $row );
		if ( is_wp_error( $prepared ) ) self::die_with_error( $prepared );
		if ( $embedded ) {
			// Pending proposals from previous versions keep their private preview until expiry.
			$preview = self::preview_data( $prepared, $row['form_name'] );
			wp_set_current_user( 0 );
			echo CPCFF_AGENT_FORM_PREVIEW::build_preview_html( json_decode( $preview['structure'] ), $preview['form_name'], null, true, $preview['text_options'] );
			exit;
		}

		$activate = ! self::revisions_enabled();
		$notices = array();
		if ( $activate ) $notices[] = self::revisions_notice();
		if ( 'restore' === $proposal['operation'] ) {
			$notices[] = sprintf( __( 'Revision %1$d - %2$s', 'calculated-fields-form' ), $proposal['revision_id'], $prepared['revision_date'] );
		}
		if ( $prepared['preserved_fields'] ) {
			$notices[] = sprintf( __( 'Custom fields preserved: %s. These fields are omitted from this preview.', 'calculated-fields-form' ), implode( ', ', $prepared['preserved_fields'] ) );
		}
		$structure = json_decode( $prepared['params']['form_structure'] );
		if ( array_filter( $structure[0], array( self::class, 'is_data_source' ) ) ) {
			$notices[] = __( 'Data sources are disabled in this preview.', 'calculated-fields-form' );
		}
		$approval = array(
			'action' => self::APPLY_ACTION,
			'nonce_action' => self::nonce_action( $token, $activate ),
			'enable_revisions' => $activate ? '1' : '0',
			'notices' => $notices,
		);
		if ( ! isset( $proposal['preview'] ) ) $approval['frame_url'] = add_query_arg( 'cff_preview', '1', self::review_url( $token ) );
		echo CPCFF_AGENT_FORM_PREVIEW::build_preview_html( null, $row['form_name'], $token, false, array(), $approval );
		exit;
	}

	private static function preview_data( $prepared, $form_name ) {
		$structure = json_decode( $prepared['params']['form_structure'] );
		// Use a render-only copy and never send a source's configuration to the browser.
		$fields = array();
		foreach ( $structure[0] as $field ) {
			if ( in_array( $field->name, $prepared['preserved_fields'], true ) ) continue;
			if ( self::is_data_source( $field ) ) {
				$field->active = 'recordset';
				$field->list = (object) array( 'recordset' => new stdClass() );
				unset( $field->callback );
			}
			if ( 'fhtml' === $field->ftype ) unset( $field->replaceShortcodes );
			$fields[] = $field;
		}
		$structure[0] = $fields;
		if ( is_object( $structure[1] ) ) $structure[1] = array( $structure[1] );
		$texts = array_intersect_key( $prepared['params'], array_flip( array(
			'vs_all_texts', 'vs_text_submitbtn', 'vs_text_previousbtn', 'vs_text_nextbtn',
			'vs_text_is_required', 'vs_text_is_email', 'vs_text_datemmddyyyy', 'vs_text_dateddmmyyyy',
			'vs_text_number', 'vs_text_digits', 'vs_text_max', 'vs_text_min',
		) ) );
		if ( '' === ( $texts['vs_all_texts'] ?? null ) ) unset( $texts['vs_all_texts'] );
		// A preview cannot be submitted and must not overwrite live CAPTCHA session data.
		$texts['cv_enable_captcha'] = 'false';
		return array(
			'structure' => CPCFF_AGENT_FORM_SCHEMA::encode( $structure ),
			'form_name' => $form_name,
			'text_options' => wp_unslash( $texts ),
		);
	}

	public static function confirm() {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) self::die_with_error( self::error( 'invalid-method', __( 'Method not allowed.', 'calculated-fields-form' ), 405 ) );
		$token = self::read_token( $_POST );
		$proposal = self::load_proposal( $token );
		if ( is_wp_error( $proposal ) ) self::die_with_error( $proposal );
		$activate = '1' === ( $_POST['enable_revisions'] ?? '' );
		$nonce = $_POST['_cpcff_nonce'] ?? '';
		if ( ! is_string( $nonce ) || ! wp_verify_nonce( wp_unslash( $nonce ), self::nonce_action( $token, $activate ) ) ) {
			self::die_with_error( self::error( 'invalid-edit-nonce', __( 'The confirmation is invalid or has expired. Open the review link to confirm again.', 'calculated-fields-form' ), 403 ) );
		}
		$result = self::apply( $token, $proposal['form_id'], $activate );
		if ( is_wp_error( $result ) ) self::die_with_error( $result );
		if ( null === $result ) {
			wp_safe_redirect( self::review_url( $token ), 303 );
			exit;
		}
		wp_safe_redirect( add_query_arg( array(
			'page' => 'cp_calculated_fields_form', 'cal' => $proposal['form_id'],
			'_cpcff_nonce' => wp_create_nonce( 'cff-form-settings' ),
			'cff_agent_form_saved' => wp_create_nonce( 'cff-agent-form-saved-' . $proposal['form_id'] ),
		), admin_url( 'admin.php' ) ), 303 );
		exit;
	}

	private static function apply( $token, $form_id, $activate ) {
		global $wpdb;
		// Serialize MCP confirmations for the same form without changing the form tables.
		$lock = 'cff-edit-' . substr( hash( 'sha256', DB_NAME . '|' . $wpdb->prefix . '|' . $form_id ), 0, 40 );
		$locked = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', $lock ) );
		if ( null === $locked ) return self::error( 'form-edit-lock-failed', __( 'The form confirmation could not be started.', 'calculated-fields-form' ), 500 );
		if ( '1' !== (string) $locked ) {
			return self::error( 'form-edit-busy', __( 'Another confirmation is in progress. Try again from the review page.', 'calculated-fields-form' ), 409 );
		}
		try {
			$proposal = self::load_proposal( $token );
			if ( is_wp_error( $proposal ) ) return $proposal;
			$source = self::read_form( $form_id );
			if ( is_wp_error( $source ) ) return $source;
			list( $form, $row ) = $source;
			$prepared = self::prepare_proposal( $proposal, $form, $row );
			if ( is_wp_error( $prepared ) ) return $prepared;
			$enabled_now = false;
			if ( ! self::revisions_enabled() ) {
				if ( ! $activate ) return null;
				update_option( 'CP_CALCULATEDFIELDSF_DISABLE_REVISIONS', 0 );
				if ( ! self::revisions_enabled() ) return self::error( 'revisions-enable-failed', __( 'Form revisions could not be enabled.', 'calculated-fields-form' ), 500 );
				$enabled_now = true;
			}
			if ( false === $form->save_settings( $prepared['params'] ) ) {
				$message = $enabled_now ? __( 'Form revisions were enabled, but the form could not be saved.', 'calculated-fields-form' ) : __( 'The form could not be saved.', 'calculated-fields-form' );
				return self::error( 'form-edit-save-failed', $message, 500 );
			}
			delete_transient( self::TRANSIENT_PREFIX . $token );
			return true;
		} finally {
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
		}
	}

	public static function saved_notice() {
		if ( empty( $_GET['cff_agent_form_saved'] ) || 'cp_calculated_fields_form' !== ( $_GET['page'] ?? '' ) ||
			! is_string( $_GET['cff_agent_form_saved'] ) || ! is_scalar( $_GET['cal'] ?? null ) ) return;
		$form_id = absint( $_GET['cal'] );
		if ( is_wp_error( self::check_permission() ) || ! wp_verify_nonce( wp_unslash( $_GET['cff_agent_form_saved'] ), 'cff-agent-form-saved-' . $form_id ) ) return;
		echo '<div class="notice notice-success"><p>' . esc_html__( 'The reviewed form changes were saved.', 'calculated-fields-form' ) . '</p></div>';
	}

	private static function die_with_error( $error ) {
		wp_die( esc_html( $error->get_error_message() ), '', array( 'response' => $error->get_error_data()['status'] ?? 500, 'back_link' => true ) );
	}

	private static function invalid_input( $path ) {
		return self::error( 'invalid-input', __( 'The supplied argument is invalid.', 'calculated-fields-form' ), 400, $path );
	}

	private static function unsupported_structure( $path ) {
		return self::error( 'unsupported-form-structure', __( 'This saved form structure cannot be edited safely.', 'calculated-fields-form' ), 400, $path );
	}

	private static function no_changes() {
		return self::error( 'no-changes', __( 'The proposed values are already saved.', 'calculated-fields-form' ), 400 );
	}

	private static function read_failed() {
		return self::error( 'form-read-failed', __( 'The saved forms could not be read.', 'calculated-fields-form' ), 500 );
	}

	private static function error( $code, $message, $status, $path = null ) {
		$data = array( 'status' => $status );
		if ( null !== $path ) $data['path'] = $path;
		return new WP_Error( 'cff/' . $code, $message, $data );
	}
}

// Register the hidden page before WordPress checks admin page access.
add_action( 'admin_menu', static function () {
	add_submenu_page(
		'',
		__( 'CFF - Agent Form Review', 'calculated-fields-form' ),
		'',
		CPCFF_ABILITY_API::get_capability(),
		CPCFF_AGENT_FORM_EDIT::REVIEW_PAGE,
		array( 'CPCFF_AGENT_FORM_EDIT', 'render_review' )
	);
} );

add_action( 'admin_init', array( 'CPCFF_AGENT_FORM_EDIT', 'render_review' ) );
add_action( 'admin_post_' . CPCFF_AGENT_FORM_EDIT::APPLY_ACTION, array( 'CPCFF_AGENT_FORM_EDIT', 'confirm' ) );
add_action( 'admin_notices', array( 'CPCFF_AGENT_FORM_EDIT', 'saved_notice' ) );
