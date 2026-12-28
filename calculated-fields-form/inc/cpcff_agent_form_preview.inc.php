<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'CPCFF_AGENT_FORM_PREVIEW' ) ) :

	class CPCFF_AGENT_FORM_PREVIEW {

		const SAVE_ACTION  = 'cff_agent_save';
		const PREVIEW_SLUG = 'cff-agent-preview';
		const VIEW_ACTION  = 'cff_agent_view_preview';
		const PUBLIC_QUERY = 'cff_agent_preview';
		const EMBED_QUERY  = 'cff_agent_preview_embed';

		public static function public_preview_url( $token ) {
			return add_query_arg(
				array( self::PUBLIC_QUERY => '1', 'token' => $token ),
				home_url( '/' )
			);
		}

		public static function register_status_ability( $category ) {
			wp_register_ability( 'cff/check-preview', array(
				'label' => __( 'Check CFF preview availability', 'calculated-fields-form' ),
				'description' => __( 'Check a CFF creation or edit preview URL immediately before showing it to the user. If it is unavailable or stale, prepare a new preview. For an edit, read the current form with cff/get-form-for-edit first. A new change request always needs a new proposal.', 'calculated-fields-form' ),
				'category' => $category,
				'input_schema' => array(
					'type' => 'object',
					'properties' => array( 'preview_url' => array( 'type' => 'string', 'minLength' => 1 ) ),
					'required' => array( 'preview_url' ),
					'additionalProperties' => false,
				),
				'permission_callback' => array( 'CPCFF_AGENT_FORM_EDIT', 'check_permission' ),
				'execute_callback' => array( self::class, 'check_preview' ),
				'meta' => array(
					'annotations' => array( 'readonly' => true, 'destructive' => false, 'idempotent' => true ),
					'show_in_mcp' => true,
					'show_in_rest' => false,
				),
			) );
		}

		public static function check_preview( $input ) {
			$url = $input['preview_url'];
			parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );
			$token = $query['token'] ?? null;

			// Check links issued by this site without making a network request.
			if ( ! is_string( $token ) || ! preg_match( '/\A[a-z0-9]{32}\z/', $token ) || $url !== self::public_preview_url( $token ) ) {
				return new WP_Error( 'cff/invalid-preview-url', __( 'Use the preview URL returned by this site.', 'calculated-fields-form' ), array( 'status' => 400 ) );
			}

			$data = self::load_from_transient( $token );
			$expires_at = $data['expires_at'] ?? 0;
			if ( null === $data ) $expires_at = CPCFF_AGENT_FORM_EDIT::preview_expiration( $token );

			if ( is_wp_error( $expires_at ) ) {
				$code = $expires_at->get_error_code();
				if ( 'cff/edit-proposal-not-found' === $code ) return array( 'status' => 'unavailable', 'expires_in' => 0 );
				if ( in_array( $code, array( 'cff/form-not-found', 'cff/form-revision-conflict', 'cff/revision-not-found', 'cff/no-changes' ), true ) ) {
					return array( 'status' => 'stale', 'expires_in' => 0 );
				}
				return $expires_at;
			}

			$remaining = max( 0, $expires_at - time() );
			return array( 'status' => $remaining > 0 ? 'available' : 'unavailable', 'expires_in' => $remaining );
		}

		private static function can_edit() {
			return current_user_can( apply_filters( 'cpcff_forms_edition_capability', 'manage_options' ) );
		}

		private static function require_capability() {
			if ( ! self::can_edit() ) {
				status_header( 403 );
				wp_die( esc_html__( 'You do not have permission to use this feature.', 'calculated-fields-form' ), '', array( 'response' => 403 ) );
			}
		}

		private static function load_from_transient( $token ) {
			$token = is_string( $token ) ? strtolower( $token ) : $token;
			if ( ! is_string( $token ) || ! preg_match( '/\A[a-z0-9]{32}\z/', $token ) ) {
				return null;
			}
			$data = get_transient( CPCFF_AGENT_FORM_ISSUE_PREVIEW_URL_ABILITY::TRANSIENT_PREFIX . $token );
			if ( ! is_array( $data ) || empty( $data['structure'] ) ) {
				return null;
			}
			if ( isset( $data['expires_at'] ) && time() >= $data['expires_at'] ) {
				return null;
			}
			return $data;
		}

		private static function read_structure_from_transient_data( $data, $allow_empty_fields = false ) {
			$structure = json_decode( $data['structure'] );
			if (
				! is_array( $structure ) ||
				! is_array( $structure[0] ?? null ) ||
				( ! $allow_empty_fields && empty( $structure[0] ) ) ||
				! is_array( $structure[1] ?? null ) ||
				! is_object( $structure[1][0] ?? null ) ||
				! get_object_vars( $structure[1][0] )
			) {
				return null;
			}

			// The agent schema describes top-level page breaks without a parent property.
			foreach ( $structure[0] as $field ) {
				if ( 'fPageBreak' === ( $field->ftype ?? null ) && ! property_exists( $field, 'parent' ) ) {
					$field->parent = '';
				}
			}

			return $structure;
		}

		private static function ensure_formtemplate( &$structure ) {
			if ( ( is_object( $structure[1][0] ) && ! isset( $structure[1][0]->formtemplate ) )
				|| ( is_array( $structure[1][0] ) && ! isset( $structure[1][0]['formtemplate'] ) ) ) {
				if ( defined( 'CP_CALCULATEDFIELDSF_DEFAULT_template' ) ) {
					$default = get_option( 'CP_CALCULATEDFIELDSF_DEFAULT_template', CP_CALCULATEDFIELDSF_DEFAULT_template );
					if ( is_object( $structure[1][0] ) ) {
						$structure[1][0]->formtemplate = $default;
					} else {
						$structure[1][0]['formtemplate'] = $default;
					}
				} else {
					error_log( '[CFF] ensure_formtemplate: CP_CALCULATEDFIELDSF_DEFAULT_template is not defined. The form will be created without a template. The admin should configure the default template in the CFF plugin settings.' );
				}
			}
		}

		public static function build_preview_html( $structure, $form_name, $token, $embedded = false, $text_options = array(), $approval = array() ) {
			$is_approval = null !== $token;
			if ( ! $is_approval ) {
				$preserve_symbols = static function ( $unfiltered_html, $property ) {
					return in_array( $property, array( 'eq', 'customstyles' ), true ) ? true : $unfiltered_html;
				};

				$text_filter = static function ( $value, $option, $form_id ) use ( $text_options ) {
					if ( 0 !== $form_id || ! isset( $text_options[ $option ] ) ) {
						return $value;
					}
					return 'vs_all_texts' === $option ? array_replace_recursive( $value, $text_options[ $option ] ) : $text_options[ $option ];
				};
				$option_filter = is_admin() ? 'cpcff_admin_get_option' : 'cpcff_get_option';

				try {
					$main = CPCFF_MAIN::instance();
					add_filter( 'cpcff_symbols_replacement', $preserve_symbols, 10, 2 );
					add_filter( $option_filter, $text_filter, 99, 3 );
					try {
						$preview_html = '<style>#codepeople-review-banner{display:none !important}</style>' . $main->no_form_preview( wp_json_encode( $structure ) );
					} finally {
						remove_filter( $option_filter, $text_filter, 99 );
						remove_filter( 'cpcff_symbols_replacement', $preserve_symbols, 10 );
					}
				} catch ( Exception $err ) {
					status_header( 400 );
					wp_die( esc_html__( 'Invalid form structure.', 'calculated-fields-form' ), '', array( 'response' => 400 ) );
				}
			}

			ob_start();
			?>
			<!DOCTYPE html>
			<html>
			<head>
				<meta charset="utf-8">
				<title><?php esc_html_e( 'CFF Form Preview', 'calculated-fields-form' ); ?></title>
				<link rel="stylesheet" href="<?php echo esc_url( includes_url( 'css/buttons.css' ) ); ?>">
				<style>
					html, body { margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
					body.cff-agent-preview { background: #f0f0f1; }
					body.cff-agent-preview-approval { height: 100vh; display: flex; flex-direction: column; }
					.cff-agent-preview-iframe { display: block; flex: 1; min-height: 0; width: 100%; border: 0; }
					.cff-agent-preview-wrapper {
						margin-left: 5%;
						width: 90%;
						margin-top: 70px;
						margin-bottom: 20px;
						overflow-x: auto;
					}
					.cff-agent-preview-embedded .cff-agent-preview-wrapper { margin-top: 20px; }
					.cff-agent-preview-content {
						padding: 20px;
						background: #fff;
						border-radius: 4px;
						box-shadow: 0 1px 3px rgba(0,0,0,0.05);
					}
					.cff-agent-frame {
						margin: 0;
						background: #1d2327;
						color: #fff;
						padding: 12px 20px;
						display: flex;
						justify-content: space-between;
						align-items: center;
						box-shadow: 0 2px 8px rgba(0,0,0,0.3);
					}
					.cff-agent-frame-info strong { font-size: 14px; margin-right: 12px; }
					.cff-agent-frame-info span { font-size: 12px; opacity: 0.85; }
					.cff-agent-frame-actions { display: flex; gap: 8px; }
					.cff-agent-preview-notice { margin: 8px 20px 0; padding: 8px 12px; background: #fff; border-inline-start: 4px solid #dba617; }
				</style>
			</head>
			<body class="cff-agent-preview<?php if ( $is_approval ) echo ' cff-agent-preview-approval'; ?><?php if ( $embedded ) echo ' cff-agent-preview-embedded'; ?>">
				<?php if ( $is_approval ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cff-agent-frame">
					<input type="hidden" name="action" value="<?php echo esc_attr( $approval['action'] ?? self::SAVE_ACTION ); ?>">
					<input type="hidden" name="token" value="<?php echo esc_attr( $token ); ?>">
					<?php if ( isset( $approval['enable_revisions'] ) ) : ?>
						<input type="hidden" name="enable_revisions" value="<?php echo esc_attr( $approval['enable_revisions'] ); ?>">
					<?php endif; ?>
					<?php wp_nonce_field( $approval['nonce_action'] ?? 'cff_agent_save', '_cpcff_nonce', empty( $approval ) ); ?>
					<div class="cff-agent-frame-info">
						<strong><?php echo esc_html( $form_name ); ?></strong>
						<span><?php esc_html_e( 'Preview from external agent', 'calculated-fields-form' ); ?></span>
					</div>
					<div class="wp-core-ui cff-agent-frame-actions">
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=cp_calculated_fields_form' ) ); ?>" class="button-secondary" style="color: white; border-color: white;"><?php esc_html_e( 'Cancel', 'calculated-fields-form' ); ?></a>
						<button type="submit" class="button-primary"><?php esc_html_e( 'Use this form', 'calculated-fields-form' ); ?></button>
					</div>
				</form>
				<?php foreach ( $approval['notices'] ?? array() as $notice ) : ?>
					<p class="cff-agent-preview-notice"><?php echo esc_html( $notice ); ?></p>
				<?php endforeach; ?>
				<iframe
					class="cff-agent-preview-iframe"
					src="<?php echo esc_url( $approval['frame_url'] ?? add_query_arg( self::EMBED_QUERY, '1', self::public_preview_url( $token ) ) ); ?>"
					title="<?php esc_attr_e( 'CFF Form Preview', 'calculated-fields-form' ); ?>"
					sandbox="allow-scripts"
				></iframe>
				<?php else : ?>
				<div class="cff-agent-preview-wrapper">
					<div class="cff-agent-preview-content">
						<?php echo $preview_html; ?>
					</div>
				</div>
				<?php endif; ?>
			</body>
			</html>
			<?php
			return ob_get_clean();
		}

		public static function render_agent_view() {
			// WooCommerce also sets DOING_AJAX on front-end requests.
			$legacy_ajax = in_array(
				current_action(),
				array( 'wp_ajax_' . self::VIEW_ACTION, 'wp_ajax_nopriv_' . self::VIEW_ACTION ),
				true
			);
			if ( ! $legacy_ajax && '1' !== ( $_GET[ self::PUBLIC_QUERY ] ?? '' ) ) {
				return;
			}

			nocache_headers();
			header( 'Cache-Control: private, no-store, max-age=0' );
			header( 'Referrer-Policy: no-referrer' );
			header( 'X-Robots-Tag: noindex, nofollow' );

			if ( 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
				header( 'Allow: GET' );
				wp_die( esc_html__( 'Method not allowed.', 'calculated-fields-form' ), '', array( 'response' => 405 ) );
			}

			$token = wp_unslash( $_GET['token'] ?? '' );
			$data  = self::load_from_transient( $token );
			$is_edit = false;
			if ( null === $data && ! $legacy_ajax && class_exists( 'CPCFF_AGENT_FORM_EDIT' ) ) {
				$data = CPCFF_AGENT_FORM_EDIT::get_public_preview( $token );
				$is_edit = null !== $data;
			}
			$embedded    = ! $legacy_ajax && '1' === ( $_GET[ self::EMBED_QUERY ] ?? '' );
			$can_approve = is_user_logged_in() && self::can_edit();
			// Drafts issued before public previews were enabled remain private to editors.
			if ( null === $data || ( ! isset( $data['expires_at'] ) && ( ! $embedded || ! $can_approve ) ) ) {
				wp_die( esc_html__( 'Preview not found or expired.', 'calculated-fields-form' ), '', array( 'response' => 404 ) );
			}

			if ( $legacy_ajax ) {
				wp_safe_redirect( self::public_preview_url( $token ) );
				exit;
			}

			if ( ! $embedded && $can_approve ) {
				$approval_url = $is_edit ? CPCFF_AGENT_FORM_EDIT::approval_url( $token ) : add_query_arg(
					array( 'page' => self::PREVIEW_SLUG, 'token' => $token ),
					admin_url( 'admin.php' )
				);
				if ( null !== $approval_url ) {
					wp_safe_redirect( $approval_url );
					exit;
				}
			}

			$policy = 'sandbox allow-scripts';
			if ( $is_edit ) {
				$policy .= "; default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; connect-src 'none'; form-action 'none'; frame-src 'none'; base-uri 'none'";
			}
			header( 'Content-Security-Policy: ' . $policy, false );
			wp_set_current_user( 0 );
			$structure = self::read_structure_from_transient_data( $data, $is_edit );
			if ( null === $structure ) {
				wp_die( esc_html__( 'Invalid form structure.', 'calculated-fields-form' ), '', array( 'response' => 400 ) );
			}

			self::ensure_formtemplate( $structure );
			echo self::build_preview_html( $structure, $data['form_name'], null, $embedded, $data['text_options'] ?? array() );
			exit;
		}

		public static function render_preview() {
			self::require_capability();
			nocache_headers();
			header( 'Referrer-Policy: no-referrer' );

			if ( empty( $_GET['token'] ) ) {
				status_header( 400 );
				wp_die( esc_html__( 'Missing token.', 'calculated-fields-form' ), '', array( 'response' => 400 ) );
			}

			$raw_token = wp_unslash( $_GET['token'] );
			$token     = is_string( $raw_token ) ? sanitize_text_field( $raw_token ) : '';
			if ( '' === $token || ! preg_match( '/^[a-z0-9]{32}$/', $token ) ) {
				status_header( 400 );
				wp_die( esc_html__( 'Invalid token.', 'calculated-fields-form' ), '', array( 'response' => 400 ) );
			}
			$data = self::load_from_transient( $token );
			if ( null === $data ) {
				status_header( 404 );
				wp_die( esc_html__( 'Preview not found or expired. Ask your agent to issue a fresh one.', 'calculated-fields-form' ), '', array( 'response' => 404 ) );
			}

			if ( null === self::read_structure_from_transient_data( $data ) ) {
				status_header( 400 );
				wp_die( esc_html__( 'Invalid form structure.', 'calculated-fields-form' ), '', array( 'response' => 400 ) );
			}

			status_header( 200 );
			echo self::build_preview_html( null, $data['form_name'], $token );
			exit;
		}

		public static function save_form() {
			self::require_capability();
			check_admin_referer( 'cff_agent_save', '_cpcff_nonce' );

			if ( empty( $_POST['token'] ) ) {
				status_header( 400 );
				wp_die( esc_html__( 'Missing token.', 'calculated-fields-form' ), '', array( 'response' => 400 ) );
			}

			$raw_token = wp_unslash( $_POST['token'] );
			$token = is_string($raw_token) ? sanitize_text_field( $raw_token ) : '';
			if ( '' === $token || null === ( $data = self::load_from_transient( $token ) ) ) {
				status_header( 404 );
				wp_die( esc_html__( 'Preview not found or expired. Ask your agent to issue a fresh one.', 'calculated-fields-form' ), '', array( 'response' => 404 ) );
			}

			$structure = self::read_structure_from_transient_data( $data );
			if ( null === $structure ) {
				status_header( 400 );
				wp_die( esc_html__( 'Invalid form structure.', 'calculated-fields-form' ), '', array( 'response' => 400 ) );
			}

			$form_name = ! empty( $data['form_name'] ) ? $data['form_name'] : __( 'Untitled form', 'calculated-fields-form' );

			$structure = CPCFF_FORM::sanitize_structure( $structure );
			self::ensure_formtemplate( $structure );

			// Create the form directly so the redirect lands on a real form_id the
			// form builder can edit. ai=1 / ftpl=ai-generator triggered the AI
			// generator UI instead of the form fields — we need a real form in the
			// database so the form builder shows the agent's structure for review.
			$created = CPCFF_FORM::create_default( $form_name, '', $structure, $data['text_options'] ?? array() );
			if ( ! $created ) {
				status_header( 500 );
				wp_die( esc_html__( 'Failed to create the form.', 'calculated-fields-form' ), '', array( 'response' => 500 ) );
			}

			global $wpdb;
			$form_id = (int) $wpdb->insert_id;
			if ( ! $form_id && method_exists( $created, 'get_id' ) ) {
				$form_id = (int) $created->get_id();
			}
			if ( ! $form_id ) {
				status_header( 500 );
				wp_die( esc_html__( 'Failed to create the form.', 'calculated-fields-form' ), '', array( 'response' => 500 ) );
			}

			// Consume the preview transient so the same token cannot be reused.
			delete_transient( CPCFF_AGENT_FORM_ISSUE_PREVIEW_URL_ABILITY::TRANSIENT_PREFIX . $token );

			// Redirect into the form builder with the new form_id so the admin can
			// review and edit. Matches the edit-form URL pattern (page + cal = form_id).
			$redirect_url = add_query_arg(
				array(
					'page' => 'cp_calculated_fields_form',
					'cal'  => $form_id,
					'_cpcff_nonce' => wp_create_nonce('cff-form-settings'),
				),
				admin_url( 'admin.php' )
			);

			wp_redirect( $redirect_url );
			exit;
		}
	}

endif;

add_action( 'admin_menu', function () {
	add_submenu_page(
		'',
		__( 'CFF - Agent Preview', 'calculated-fields-form' ),
		'',
		apply_filters( 'cpcff_forms_edition_capability', 'manage_options' ),
		CPCFF_AGENT_FORM_PREVIEW::PREVIEW_SLUG,
		array( 'CPCFF_AGENT_FORM_PREVIEW', 'render_preview' )
	);
} );

add_action( 'admin_init', function () {
	if ( ! isset( $_GET['page'] ) || CPCFF_AGENT_FORM_PREVIEW::PREVIEW_SLUG !== $_GET['page'] ) {
		return;
	}
	CPCFF_AGENT_FORM_PREVIEW::render_preview();
	exit;
}, 1 );

add_action( 'admin_post_' . CPCFF_AGENT_FORM_PREVIEW::SAVE_ACTION, array( 'CPCFF_AGENT_FORM_PREVIEW', 'save_form' ) );
add_action( 'template_redirect', array( 'CPCFF_AGENT_FORM_PREVIEW', 'render_agent_view' ), 0 );
add_action( 'wp_ajax_' . CPCFF_AGENT_FORM_PREVIEW::VIEW_ACTION, array( 'CPCFF_AGENT_FORM_PREVIEW', 'render_agent_view' ) );
add_action( 'wp_ajax_nopriv_' . CPCFF_AGENT_FORM_PREVIEW::VIEW_ACTION, array( 'CPCFF_AGENT_FORM_PREVIEW', 'render_agent_view' ) );
