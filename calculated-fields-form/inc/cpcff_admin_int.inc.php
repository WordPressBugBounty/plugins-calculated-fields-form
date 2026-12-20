<?php

// phpcs:disable Squiz.PHP.EmbeddedPhp.ContentBeforeOpen
// phpcs:disable Squiz.PHP.EmbeddedPhp.ContentAfterEnd
if (! is_admin() || ! current_user_can(apply_filters('cpcff_forms_edition_capability', 'manage_options'))) {
    print 'Direct access not allowed.';
    exit;
}

// Required scripts.
require_once CP_CALCULATEDFIELDSF_BASE_PATH . '/inc/cpcff_templates.inc.php';

check_admin_referer('cff-form-settings', '_cpcff_nonce');

$_cpcff_form_settings_nonce = wp_create_nonce('cff-form-settings');

// Load resources.
wp_enqueue_media();
if (function_exists('wp_enqueue_code_editor')) {
    wp_enqueue_code_editor(array('type' => 'text/html'));
}
wp_enqueue_style('cff-select2-css', plugins_url('/vendors/select2/select2.min.css', CP_CALCULATEDFIELDSF_MAIN_FILE_PATH), array(), CP_CALCULATEDFIELDSF_VERSION);
wp_enqueue_script('cff-select2-js', plugins_url('/vendors/select2/select2.min.js', CP_CALCULATEDFIELDSF_MAIN_FILE_PATH), array("jquery"), CP_CALCULATEDFIELDSF_VERSION);
wp_enqueue_style('cff-coloris-css', plugins_url('/vendors/coloris/coloris.min.css', CP_CALCULATEDFIELDSF_MAIN_FILE_PATH));
wp_enqueue_script('cff-coloris-js', plugins_url('/vendors/coloris/coloris.min.js', CP_CALCULATEDFIELDSF_MAIN_FILE_PATH));
$cff_modern_builder = CPCFF_BUILDER_DESIGN::modern();
if ( $cff_modern_builder ) {
wp_enqueue_script('cff-builder-workspace', plugins_url('/js/builder-workspace.js', CP_CALCULATEDFIELDSF_MAIN_FILE_PATH), array('jquery'), CP_CALCULATEDFIELDSF_VERSION, true);
wp_localize_script('cff-builder-workspace', 'cffBuilderWorkspace', array(
    'fields' => __('Fields', 'calculated-fields-form'),
    'appearance' => __('Form', 'calculated-fields-form'),
    'settings' => __('Settings', 'calculated-fields-form'),
    'payments' => __('Payments', 'calculated-fields-form'),
    'addons' => __('Add-ons', 'calculated-fields-form'),
    'generalSettings' => __('General settings', 'calculated-fields-form'),
    'overview' => __('Overview', 'calculated-fields-form'),
    'paymentMethods' => __('Payment methods', 'calculated-fields-form'),
    'addonSettings' => __('Add-on settings', 'calculated-fields-form'),
    'payLater' => __('Pay later', 'calculated-fields-form'),
    'noAddonSettings' => __('There are no active add-on settings for this form.', 'calculated-fields-form'),
    'manageAddons' => __('Marketplace', 'calculated-fields-form'),
    'manageAddonsUrl' => 'https://cff-bundles.dwbooster.com',
    'manageAddonsNewWindow' => true,
    'upgrade' => __('Upgrade', 'calculated-fields-form'),
    'tools' => __('Tools', 'calculated-fields-form'),
    'revisions' => __('Revisions', 'calculated-fields-form'),
    'formActions' => __('Form actions', 'calculated-fields-form'),
    'resources' => __('Resources & support', 'calculated-fields-form'),
    'more' => __('More', 'calculated-fields-form'),
    'embed' => __('Embed', 'calculated-fields-form'),
    'addFields' => __('Add Fields', 'calculated-fields-form'),
    'fieldOptions' => __('Field Options', 'calculated-fields-form'),
    'general' => __('Submission & confirmation', 'calculated-fields-form'),
    'texts' => __('Button labels & texts', 'calculated-fields-form'),
    'validation' => __('Validation', 'calculated-fields-form'),
    'notifications' => __('Notifications', 'calculated-fields-form'),
    'userEmail' => __('Confirmation email', 'calculated-fields-form'),
    'captcha' => __('Spam protection', 'calculated-fields-form'),
    'help' => __('Embed & help', 'calculated-fields-form'),
    'other' => __('Other settings', 'calculated-fields-form'),
    'selectField' => __('Select a field in the canvas to edit its options.', 'calculated-fields-form'),
    'changes' => __('Unsaved changes', 'calculated-fields-form'),
    'saved' => __('All changes saved', 'calculated-fields-form'),
    'ready' => __('Ready to edit', 'calculated-fields-form'),
    'navigation' => __('Form builder navigation', 'calculated-fields-form'),
    'unavailable' => __('This section is not available in this edition or configuration.', 'calculated-fields-form'),
    'fallbackUrl' => CPCFF_BUILDER_DESIGN::classic_url( absint( $_GET['cal'] ) ),
));
}

if (! defined('CP_CALCULATEDFIELDSF_ID')) {
    define('CP_CALCULATEDFIELDSF_ID', isset($_GET['cal']) && is_numeric($_GET['cal']) ? intval($_GET['cal']) : 0);
}

$admin_url = 'admin.php?page=cp_calculated_fields_form&cal=' . CP_CALCULATEDFIELDSF_ID . '&_cpcff_nonce=' . urlencode($_cpcff_form_settings_nonce) . '&r=' . mt_rand();
if ( CPCFF_BUILDER_DESIGN::classic_request() ) {
    $admin_url = add_query_arg( 'cff_builder_design', 'classic', $admin_url );
}

$cpcff_main = CPCFF_MAIN::instance();
$form_obj   = $cpcff_main->get_form(intval($_GET['cal']));

if (isset($_SERVER['REQUEST_METHOD']) && 'POST' == $_SERVER['REQUEST_METHOD'] && isset($_POST['cpcff_revision_to_apply']) && is_numeric($_POST['cpcff_revision_to_apply'])) {
    $revision_id = intval($_POST['cpcff_revision_to_apply']);
    if ($revision_id) {
        $form_obj->apply_revision($revision_id);
    }
}

$message = '';
$cff_settings_saved = 'POST' == $_SERVER['REQUEST_METHOD'] && isset($_POST['cp_calculatedfieldsf_post_options']) && !empty($GLOBALS['cpcff_form_settings_save_results'][(int) CP_CALCULATEDFIELDSF_ID]);
if ( $cff_settings_saved ) {
	if ( $cff_modern_builder ) {
		?>
		<div id="setting-error-settings_updated" class="updated settings-error cff-admin-message inline cff-modern-save-notice" role="status">
			<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
			<p><strong><?php esc_html_e( 'Changes saved', 'calculated-fields-form' ); ?></strong></p>
			<button type="button" class="cff-save-notice-close" aria-label="<?php esc_attr_e( 'Dismiss this notice.', 'calculated-fields-form' ); ?>"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>
		</div>
		<?php
	} else {
		$message = esc_html__( 'Settings saved', 'calculated-fields-form' );
		echo "<div id='setting-error-settings_updated' class='updated settings-error cff-admin-message'> <p><strong>" . $message . "</strong></p></div>";
	}
}

$cpcff_texts_array = $form_obj->get_option('vs_all_texts', []);

$section_nav_bar = '<div class="cff-navigation-sections-menu">
	<a href="#metabox_submit_thank">' . esc_html__('Submit button and thank you page', 'calculated-fields-form') . '</a><span>&nbsp;|&nbsp;</span>
	<a href="#metabox_define_texts">' . esc_html__('Texts definition', 'calculated-fields-form') . '</a><span>&nbsp;|&nbsp;</span>
	<a href="#metabox_define_validation_texts">' . esc_html__('Error texts', 'calculated-fields-form') . '</a><span>&nbsp;|&nbsp;</span>
	<a href="#metabox_payment_settings">' . esc_html__('Payment settings', 'calculated-fields-form') . '</a><span>&nbsp;|&nbsp;</span>
	<a href="#metabox_notification_email">' . esc_html__('Notification email', 'calculated-fields-form') . '</a><span>&nbsp;|&nbsp;</span>' .
	'<a href="#metabox_captcha_settings">' . esc_html__( 'Captcha settings', 'calculated-fields-form' ) . '</a>' .
    '<span class="cff-addon-menu-option" style="display:none;"><span>&nbsp;|&nbsp;</span>
	<a href="#metabox_addons_section">' . esc_html__('Add ons', 'calculated-fields-form') . '</a></span>' .
    '&nbsp;<span>[</span><b>' . esc_html__('Commercial Features', 'calculated-fields-form') . ':</b>
	<a href="https://cff.dwbooster.com/download#comparison" target="_blank" style="color:#fc6756;">' . esc_html__('Email copy to user', 'calculated-fields-form') . '</a><span>]</span>
 </div>';
?>
<?php if ( $cff_modern_builder ) : ?><div class="cff-builder-loading-message" role="status"><?php esc_html_e( 'Loading form builder...', 'calculated-fields-form' ); ?></div><?php endif; ?>
<div class="wrap cff-form-builder-backend"<?php
if ( $cff_modern_builder ) {
	echo ' data-cff-workspace';
	if ( $cff_settings_saved ) {
		echo ' data-cff-settings-saved';
	}
}
?>>
    <div class="cff-navigation-main-menu" style="margin-bottom:10px;">
        <a href="admin.php?page=cp_calculated_fields_form_sub_new" class="button-primary"><?php esc_html_e('Add New', 'calculated-fields-form'); ?></a>
        <a href="admin.php?page=cp_calculated_fields_form" class="button-secondary"><?php esc_html_e('Back to forms list...', 'calculated-fields-form'); ?></a>
        <a href="<?php print esc_url('admin.php?page=cp_calculated_fields_form&cal=' . CP_CALCULATEDFIELDSF_ID . '&list=1&r=' . rand() . '&_cpcff_nonce=' . wp_create_nonce('cff-submissions-list')); ?>" class="button-secondary"><?php esc_html_e('Go to submissions', 'calculated-fields-form'); ?></a>
		<?php
			require_once CP_CALCULATEDFIELDSF_BASE_PATH . '/inc/cpcff_using_ai_agents.inc.php';
		?>
        <span><?php include_once dirname(__FILE__) . '/cpcff_video_tutorial.inc.php'; ?></span>
        <?php CPCFF_BUILDER_DESIGN::render_switch( CP_CALCULATEDFIELDSF_ID ); ?>
    </div>
	<div class="cff-workspace-heading<?php if ( ! $cff_modern_builder ) echo ' cff-classic-heading'; ?>">
		<?php if ( $cff_modern_builder ) : ?>
		<div class="cff-workspace-brand"><span class="cff-workspace-mark" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect x="8" y="8" width="48" height="48" rx="5" fill="#fff"/><g stroke="#1d2327" stroke-width="3" stroke-linecap="round"><path d="M14 24h16M22 16v16M34 40h16M48 16L16 48"/></g></svg></span><span>Calculated Fields Form<span class="cff-workspace-eyebrow"><?php esc_html_e('Form Builder', 'calculated-fields-form'); ?></span></span></div>
		<?php endif; ?>
    <h1 class="cff-form-name"><?php
		print esc_html( $form_obj->get_option( 'form_name', '' ) );
	?></h1>
	<div class="cff-workspace-meta"><span class="cff-workspace-id"><?php print esc_html__('Form', 'calculated-fields-form') . ' ' . esc_html(CP_CALCULATEDFIELDSF_ID); ?></span><code><?php print '[CP_CALCULATED_FIELDS id="' . esc_html(CP_CALCULATEDFIELDSF_ID) . '"]'; ?></code><?php

		$url  = CPCFF_AUXILIARY::site_url();
		$url .= (strpos($url, '?') === false) ? '?' : '&';
		$url .= 'cff-form=' . CP_CALCULATEDFIELDSF_ID;
		print '<a href="'.esc_url($url).'" target="_blank" rel="noopener" title="'.esc_attr($url).'">'.esc_html__('Open form', 'calculated-fields-form').' <span aria-hidden="true">&#x2197;</span></a>';
	?></div></div>
    <?php
    if (file_exists(dirname(__FILE__) . '/__countdown.php')) include dirname(__FILE__) . '/__countdown.php';
    ?>
    <form method="post" action="<?php echo esc_attr($admin_url); ?>" id="cpformconf" name="cpformconf" class="cff_form_builder">
        <input type="hidden" name="_cpcff_nonce" value="<?php echo esc_attr($_cpcff_form_settings_nonce); ?>" />
        <input name="cp_calculatedfieldsf_post_options" type="hidden" value="1" />
        <input name="cp_calculatedfieldsf_id" type="hidden" value="<?php echo esc_attr(CP_CALCULATEDFIELDSF_ID); ?>" />

        <div id="normal-sortables" class="meta-box-sortables">
            <!-- Form category -->
            <input type="hidden" name="calculated-fields-form-category" value="<?php print esc_attr($form_obj->get_option('category', '')); ?>" list="calculated-fields-form-categories" />
            <datalist id="calculated-fields-form-categories"><?php
				print $cpcff_main->get_categories('DATALIST'); // phpcs:ignore WordPress.Security.EscapeOutput
			?></datalist>
            <hr />
            <?php print $section_nav_bar; // phpcs:ignore WordPress.Security.EscapeOutput
            ?>
            <hr />
            <!-- <div><?php esc_html_e('* Different form styles available on the tab Form Settings &gt;&gt; Form Template', 'calculated-fields-form'); ?></div> -->
            <div id="metabox_form_structure" class="postbox">
                <div class="hndle">
                    <div class="cff-revisions-container">
                        <?php
                        print $section_nav_bar;
                        ?>
                        <div class="cff-revisions-container-flex">
                            <?php
                            if (get_option('CP_CALCULATEDFIELDSF_DISABLE_REVISIONS', CP_CALCULATEDFIELDSF_DISABLE_REVISIONS) == 0) :
                                esc_html_e('Revisions', 'calculated-fields-form');
                            ?>
                                <select name="cff_revision_list" aria-label="<?php esc_attr_e('Form revisions list', 'calculated-fields-form'); ?>" style="width:initial;">
                                    <?php
                                    print '<option value="0">' . esc_html__('Select a revision', 'calculated-fields-form') . '</option>';
                                    $revisions_obj = $form_obj->get_revisions();
                                    $revisions     = $revisions_obj->revisions_list();
                                    foreach ($revisions as $revision_id => $revision_data) {
                                        print '<option value="' . esc_attr($revision_id) . '">' . esc_html($revision_data['time']) . '</option>';
                                    }
                                    ?>
                                </select>
                                <input type="button" name="cff_apply_revision" value="<?php esc_attr_e('Load Revision', 'calculated-fields-form'); ?>" class="button-secondary" style="float:none;" />&nbsp;|&nbsp;
                            <?php
                            endif;
                            ?>
                            <input type="button" name="cff_fields_list" class="button-secondary" value="<?php print wp_is_mobile() ? '&#9776;' : esc_attr__('Fields List', 'calculated-fields-form'); ?>" title="<?php esc_attr_e('Fields List', 'calculated-fields-form'); ?>" onclick="fbuilderjQuery.fbuilder.printFields();" />
                            <input type="button" name="previewbtn" id="previewbtn2" class="button-primary" value="<?php esc_attr_e('Preview', 'calculated-fields-form'); ?>" onclick="fbuilderjQuery.fbuilder.preview( this );" title="<?php esc_attr_e("Saves the form's structure and settings and opens a preview window", 'calculated-fields-form'); ?>" />
							<input type="submit" name="save" class="button-secondary" value="<?php esc_attr_e('Save Changes', 'calculated-fields-form'); ?>" title="<?php esc_attr_e("Saves the form's structure and settings", 'calculated-fields-form'); ?>" onclick="this.form.action = this.form.action.replace(/#.*$/, '') + '#cpformconf';" />
                            &nbsp;|&nbsp;
                            <input type="button" name="cff_ai_assistant" class="button cff-ai-assistant" value="<?php esc_attr_e('AI Assistant', 'calculated-fields-form'); ?>" onclick="if('cff_ai_assistant_open' in window) cff_ai_assistant_open();" style="float:none;" />
                            <div class="cff-form-builder-extend-shrink">
                                <button type="button" name="cff_expand_btn" class="button-secondary" title="<?php esc_attr_e('Set form builder fullscreen', 'calculated-fields-form'); ?>"><?php esc_html_e('Fullscreen', 'calculated-fields-form'); ?></button>
                                <button type="button" name="cff_shrink_btn" class="button-secondary" title="<?php esc_attr_e('Taking form builder out of fullscreen mode', 'calculated-fields-form'); ?>"><?php esc_html_e('Shrink', 'calculated-fields-form'); ?></button>
                            </div>
                        </div>
                    </div>
                    <div class="clearer"></div>
                </div>
                <div class="inside">
                    <div class="form-builder-error-messages"><?php
						global $cff_structure_error;
						if (! empty($cff_structure_error)) {
							echo $cff_structure_error; // phpcs:ignore WordPress.Security.EscapeOutput
						}
					?></div>
                    <input type="hidden" name="form_structure" id="form_structure" value="<?php print esc_attr(preg_replace('/&(quot|lt|gt);/i', '&amp;$1;', json_encode($form_obj->get_option('form_structure', CP_CALCULATEDFIELDSF_DEFAULT_form_structure)))); ?>" />
                    <input type="hidden" name="templates" id="templates" value="<?php print esc_attr(json_encode(CPCFF_TEMPLATES::load_templates())); ?>" />
                    <link href="<?php print esc_attr(plugins_url('/vendors/jquery-ui/jquery-ui.min.css', CP_CALCULATEDFIELDSF_MAIN_FILE_PATH)); // phpcs:ignore WordPress.WP.EnqueuedResources
                                ?>" type="text/css" rel="stylesheet" property="stylesheet" />
                    <link href="<?php print esc_attr(plugins_url('/vendors/jquery-ui/jquery-ui-1.12.icon-font.min.css', CP_CALCULATEDFIELDSF_MAIN_FILE_PATH)); // phpcs:ignore WordPress.WP.EnqueuedResources
                                ?>" type="text/css" rel="stylesheet" property="stylesheet" />
                    <pre style="display:none;">
						<script data-category="functional" type="text/javascript">
							var cff_metabox_nonce = '<?php print esc_js(wp_create_nonce('cff-metabox-status')); ?>';
							try
							{
								function calculatedFieldsFormReady()
								{
									let $ = $calculatedfieldsfQuery;
									/* Nav sections menu */
									$('.cff-navigation-sections-menu a').on( 'mouseup', function(){
										if( $(this).prop('target') != '_blank' )
											$('#metabox_form_structure').removeClass('fullscreen');
									});
									/* Floating save button code */
									function _showHideSaveButtonPopUp() {
										let wt = $(window).scrollTop();
										let et = $('.cff-save-controls-frame').offset().top + $('.cff-save-controls-frame').outerHeight();
										if ( et < wt && !$('#metabox_form_structure.fullscreen').length ) {
											$('.cff-save-controls-floating-popup').show('slow');
										} else {
											$('.cff-save-controls-floating-popup').hide('slow');
										}
									};
									$(window).on('scroll', _showHideSaveButtonPopUp);
									_showHideSaveButtonPopUp();
									/* Revisions code */
									$('[name="cff_apply_revision"]').on( 'click',
										function(){
											var revision = $('[name="cff_revision_list"]').val();
											if(revision*1)
											{
												result = window.confirm('<?php print esc_js(__('The action will load the revision selected, the data are not stored will be lose. Do you want continue?', 'calculated-fields-form')); ?>');
												if(result)
												{
													try {
														if('fbuilder' in $) $.fbuilder['formWasModified'] = false; // Form changes where saved.
													} catch ( err ) {}
													$('<form method="post" action="<?php echo esc_attr($admin_url); ?>" id="cpformconf" name="cpformconf" class="cff_form_builder"><input type="hidden" name="_cpcff_nonce" value="<?php echo esc_attr($_cpcff_form_settings_nonce); ?>" /><input name="cp_calculatedfieldsf_id" type="hidden" value="<?php echo esc_attr(CP_CALCULATEDFIELDSF_ID); ?>" /><input type="hidden" name="cpcff_revision_to_apply" value="'+cff_esc_attr( revision )+'"></form>').appendTo('body').submit();
												}
											}
										}
									);

									/* Form builder code */
									var f;
									function run_fbuilder($)
									{
										f = $("#fbuilder").fbuilder();
										window['cff_form'] = f;
										f.fBuild.loadData( "form_structure", "templates" );
										setTimeout(function(){ $(document).trigger('cff-builder-ready'); }, 0);
									};

									if(!('fbuilder' in $.fn))
									{
										$.getScript(
											location.protocol + '//' + location.host + location.pathname+'?page=cp_calculated_fields_form&cp_cff_resources=admin',
											function(){run_fbuilder(fbuilderjQuery);}
										);
									}
									else
									{
										run_fbuilder($);
									}

									$(".itemForm:not([disabled])").on( 'click', function() {
										f.fBuild.addItem($(this).attr("id"));
									})
									.draggable({
										connectToSortable: '#fbuilder #fieldlist',
										delay: 100,
										helper: function() {
											var e = $(this),
												width = e.outerWidth(),
												text = e.text(),
												type = e.attr('id'),
												el = $('<div class="cff-button-drag '+type+'">');

											return el.html( text ).css( 'width', width ).attr('data-control',type);
										},
										revert: 'invalid',
										cancel: false,
										scroll: false,
										opacity: 1,
										containment: 'document',
										stop: function(){$('.ctrlsColumn .itemForm').removeClass('button-primary');}
									});

									jQuery(".metabox_disabled_section .inside")
									.on( 'click',  function(){
										if(confirm("<?php print esc_js( __( 'These features aren\'t available in this version. Do you want to open the plugin\'s page to check other versions?', 'calculated-fields-form' ) ); ?>"))
											window.open( 'https://cff.dwbooster.com/download#comparison', '_blank' );
									})
									.find('*')
									.prop('disabled', true);
								};
							}
							catch( err ){}
							try{$calculatedfieldsfQuery = jQuery.noConflict();} catch ( err ) {}
							if (typeof $calculatedfieldsfQuery == 'undefined')
							{
								if(window.addEventListener){
									window.addEventListener('load', function(){
										try{$calculatedfieldsfQuery = jQuery.noConflict();} catch ( err ) {return;}
										calculatedFieldsFormReady();
									});
								}else{
									window.attachEvent('onload', function(){
										try{$calculatedfieldsfQuery = jQuery.noConflict();} catch ( err ) {return;}
										calculatedFieldsFormReady();
									});
								}
							}
							else
							{
								$calculatedfieldsfQuery(document).ready( calculatedFieldsFormReady );
							}
						</script>
					</pre>
                    <div style="background:#f8f8f8;" class="form-builder">
                        <div class="column ctrlsColumn">
                            <div id="tabs">
                                <span class="ui-icon ui-icon-triangle-1-e expand-shrink"></span>
                                <ul>
                                    <li><a href="#tabs-1"><?php esc_html_e('Add a Field', 'calculated-fields-form'); ?></a></li>
                                    <li><a href="#tabs-2"><?php esc_html_e('Field Settings', 'calculated-fields-form'); ?></a></li>
                                    <li><a href="#tabs-3"><?php esc_html_e('Form Settings', 'calculated-fields-form'); ?></a></li>
                                </ul>
								<div id="tabs-1"><?php if ( $cff_modern_builder ) : ?><div class="cff-palette-intro"><h2><?php esc_html_e('Field library', 'calculated-fields-form'); ?></h2><p><?php esc_html_e('Click or drag a field into your form.', 'calculated-fields-form'); ?></p><label class="cff-palette-search"><span class="dashicons dashicons-search" aria-hidden="true"></span><input type="search" id="cff-field-search" placeholder="<?php esc_attr_e('Search fields...', 'calculated-fields-form'); ?>" aria-label="<?php esc_attr_e('Search fields', 'calculated-fields-form'); ?>" /><kbd onclick="var search = document.getElementById('cff-field-search'); search.value = ''; search.dispatchEvent(new Event('input', { bubbles: true }));">/</kbd></label><p class="cff-palette-empty" role="status" hidden><?php esc_html_e('No fields found. Try another search.', 'calculated-fields-form'); ?></p></div><?php endif; ?></div>
                                <div id="tabs-2"></div>
                                <div id="tabs-3"></div>
                            </div>
                        </div>
						<?php if ( $cff_modern_builder ) : ?><div class="cff-canvas-caption"><span><?php esc_html_e('Form canvas', 'calculated-fields-form'); ?></span><span class="cff-canvas-count" aria-label="<?php esc_attr_e('Number of fields', 'calculated-fields-form'); ?>"></span></div><?php endif; ?>
                        <div class="columnr dashboardColumn padding10" id="fbuilder">
                            <div id="formheader"></div>
                            <div id="fieldlist"></div>
                        </div>
                        <div class="clearer"></div>
                    </div>
                </div>
            </div>
            <p class="cff-save-controls-frame">
                <input type="submit" name="save" id="save2" class="button-primary" value="<?php esc_attr_e('Save Changes', 'calculated-fields-form'); ?>" title="<?php esc_attr_e("Saves the form's structure and settings", 'calculated-fields-form'); ?>" />
                <input type="button" name="previewbtn" id="previewbtn" class="button-primary" value="<?php esc_attr_e('Preview', 'calculated-fields-form'); ?>" onclick="fbuilderjQuery.fbuilder.preview( this );" title="<?php esc_attr_e("Saves the form's structure and settings and opens a preview window", 'calculated-fields-form'); ?>" />
                <?php
                if (get_option('CP_CALCULATEDFIELDSF_DISABLE_REVISIONS', CP_CALCULATEDFIELDSF_DISABLE_REVISIONS) == 0) :
                ?>
                    | <label><input type="checkbox" name="cff-revisions-in-preview" <?php
					if (get_option('CP_CALCULATEDFIELDSF_REVISIONS_IN_PREVIEW', true)) {
						print 'CHECKED';
					}
					?> />
					<?php
					esc_html_e('Generate revisions in the form preview as well', 'calculated-fields-form');
					?></label><?php
				endif;
				?>
            </p>
            <div class="cff-save-controls-floating-popup">
                <div class="cff-website-icon"></div>
                <div class="cff-popup-icon">
                    <div class="cff-popup-bubble"><?php esc_html_e('Save Changes', 'calculated-fields-form'); ?></div>
                    <button name="save" type="submit" onclick="this.form.action+=cff_getScrollForURL();">
                        <?php include plugin_dir_path(__FILE__) . '../images/icons/save.svg'; ?>
                    </button>
                </div>
                <div class="cff-popup-icon">
                    <div class="cff-popup-bubble"><?php esc_html_e('Preview', 'calculated-fields-form'); ?></div>
                    <button name="prvw" type="button" onclick="fbuilderjQuery.fbuilder.preview( this );">
                        <?php include plugin_dir_path(__FILE__) . '../images/icons/preview.svg'; ?>
                    </button>
                </div>
                <div class="cff-popup-icon-separator"></div>
                <div class="cff-popup-icon">
                    <div class="cff-popup-bubble"><?php esc_html_e('Form Structure', 'calculated-fields-form'); ?></div>
					<a href="#cpformconf" aria-label="<?php esc_attr_e( 'Form Structure', 'calculated-fields-form' ); ?>"><?php include plugin_dir_path(__FILE__) . '../images/icons/form.svg'; ?></a>
                </div>
                <div class="cff-popup-icon">
                    <div class="cff-popup-bubble"><?php esc_html_e('Submit Button and Thank You Page', 'calculated-fields-form'); ?></div>
                    <a href="#metabox_submit_thank"><img src="<?php print esc_attr(plugins_url('../images/icons/submit.svg', __FILE__)); ?>" alt="<?php esc_attr_e('Submit Button and Thank You Page', 'calculated-fields-form'); ?>"></a>
                </div>
                <div class="cff-popup-icon">
                    <div class="cff-popup-bubble"><?php esc_html_e('General Texts', 'calculated-fields-form'); ?></div>
                    <a href="#metabox_define_texts"><img src="<?php print esc_attr(plugins_url('../images/icons/text.svg', __FILE__)); ?>" alt="<?php esc_attr_e('General Texts', 'calculated-fields-form'); ?>"></a>
                </div>
                <div class="cff-popup-icon">
                    <div class="cff-popup-bubble"><?php esc_html_e('Validation Texts', 'calculated-fields-form'); ?></div>
                    <a href="#metabox_define_validation_texts"><img src="<?php print esc_attr(plugins_url('../images/icons/error.svg', __FILE__)); ?>" alt="<?php esc_attr_e('Validation Texts', 'calculated-fields-form'); ?>"></a>
                </div>
                <div class="cff-popup-icon">
                    <div class="cff-popup-bubble"><?php esc_html_e('Payment Settings', 'calculated-fields-form'); ?></div>
                    <a href="#metabox_payment_settings"><img src="<?php print esc_attr(plugins_url('../images/icons/payment.svg', __FILE__)); ?>" alt="<?php esc_attr_e('Payment Settings', 'calculated-fields-form'); ?>"></a>
                </div>
                <div class="cff-popup-icon">
                    <div class="cff-popup-bubble"><?php esc_html_e('Notification Email', 'calculated-fields-form'); ?></div>
                    <a href="#metabox_notification_email"><img src="<?php print esc_attr(plugins_url('../images/icons/email.svg', __FILE__)); ?>" alt="<?php esc_attr_e('Notification Email', 'calculated-fields-form'); ?>"></a>
                </div>
				<div class="cff-popup-icon">
                    <div class="cff-popup-bubble"><?php esc_html_e('Captcha Settings', 'calculated-fields-form'); ?></div>
                    <a href="#metabox_captcha_settings"><img src="<?php print esc_attr(plugins_url('../images/icons/captcha.svg', __FILE__)); ?>" alt="<?php esc_attr_e('Captcha Settings', 'calculated-fields-form'); ?>"></a>
                </div>
				<div class="cff-popup-icon">
                    <div class="cff-popup-bubble"><?php esc_html_e('Add Ons', 'calculated-fields-form'); ?></div>
                    <a href="#metabox_addons_section"><img src="<?php print esc_attr(plugins_url('../images/icons/addons.svg', __FILE__)); ?>" alt="<?php esc_attr_e('Add Ons', 'calculated-fields-form'); ?>"></a>
                </div>
                <div class="cff-popup-icon-separator"></div>
                <div class="cff-popup-icon cff-popup-icon-disabled">
                    <div class="cff-popup-bubble"><?php esc_html_e('Email Copy to User', 'calculated-fields-form'); ?></div>
                    <a href="#metabox_email_copy_to_user"><img src="<?php print esc_attr(plugins_url('../images/icons/usercopy.svg', __FILE__)); ?>" alt="<?php esc_attr_e('Email Copy to User', 'calculated-fields-form'); ?>"></a>
                </div>
            </div>
            <?php print $section_nav_bar; // phpcs:ignore WordPress.Security.EscapeOutput
            ?>

			<div id="metabox_submit_thank" class="postbox cff-metabox <?php print esc_attr($cpcff_main->metabox_status('metabox_submit_thank')); ?>" style="margin-top:20px;">
                <h3 class='hndle' style="padding:5px;"><span><?php esc_html_e('Submit Button and Thank You Page', 'calculated-fields-form'); ?></span></h3>
                <div class="inside">
                    <table class="form-table">
                        <tr valign="top">
                            <th scope="row"><label for="enable_submit"><?php esc_html_e('Display submit button?', 'calculated-fields-form'); ?></label></th>
                            <td>
                                <?php
                                $option = $form_obj->get_option('enable_submit', CP_CALCULATEDFIELDSF_DEFAULT_display_submit_button);
                                ?>
                                <select id="enable_submit" name="enable_submit">
                                    <option value="" <?php
										if ('' == $option) {
											echo ' selected';
										}
										?>><?php esc_html_e('Yes', 'calculated-fields-form'); ?></option>
                                    <option value="no" <?php
										if ('no' == $option) {
											echo ' selected';
										}
										?>><?php esc_html_e('No', 'calculated-fields-form'); ?></option>
                                </select>
                                <label style="margin-left:20px;<?php if ('no' != $option) print 'display:none;'; ?>" class="disable-submissions-section"><input type="checkbox" id="fp_disable_submissions" name="fp_disable_submissions" <?php
									if ($form_obj->get_option('fp_disable_submissions', 0) && 'no' == $option) print 'CHECKED';
								?>><?php esc_html_e('Turn off form submissions entirely (button & code)', 'calculated-fields-form'); ?>
                                </label>
                            </td>
                        </tr>
                        <tr valign="top">
                            <th scope="row"><label for="fp_return_page"><?php esc_html_e('Thank you page (after sending the message)', 'calculated-fields-form'); ?></label></th>
                            <td>
								<div>
									<input type="text" id="fp_return_page" name="fp_return_page"
									list="fp_return_page_list" class="width75" value="<?php echo esc_attr($form_obj->get_option('fp_return_page', CP_CALCULATEDFIELDSF_DEFAULT_fp_return_page)); ?>" />
									<a href="javascript:void(0);" onclick="document.getElementById('fp_return_page').value ='<%from_page%>';"><?php esc_html_e( 'Use current page', 'calculated-fields-form' ); ?></a>
									<datalist id="fp_return_page_list">
										<?php
										$pages = get_pages();
										foreach( $pages as $page )
										{
											print '<option value="' . esc_attr(get_permalink($page->ID )) . '">' . esc_html( $page->post_title ) . '</option>';
										}
										?>
									</datalist>
								</div>
                                <p class="width75"><em style="font-size:11px;"><?php esc_html_e('Enter <%from_page%> to reload the form page after submission.', 'calculated-fields-form'); ?></em></p>
                                <div style="margin-top:20px;margin-bottom:20px;" class="width75 cff-settings-hint-yellow">
                                    <p><?php esc_html_e('Commercial plugin versions allow you to include a summary of the information collected by the form on the "Thank You Page" content.', 'calculated-fields-form'); ?> <a href="https://cff.dwbooster.com/download#comparison" target="_blank" class="button-primary"><?php esc_html_e('Upgrade Now', 'calculated-fields-form'); ?></a></p>
                                </div>
                            </td>
                        </tr>
                        <tr valign="top">
                            <td colspan="2" style="text-align:center;">
                                <?php esc_html_e('- OR -', 'calculated-fields-form'); ?>
                            </td>
                        </tr>
                        <tr valign="top">
                            <td></td>
                            <td>
                                <label><input type="checkbox" name="fp_ajax" value="1" <?php echo $form_obj->get_option('fp_ajax', 0) ? 'CHECKED' : ''; ?> />
                                    <?php esc_html_e('Submit the form using AJAX instead of redirecting the user to the thank you page.', 'calculated-fields-form'); ?></label><br />
                                <label><input type="checkbox" name="fp_ajax_reset_form" value="1" <?php echo $form_obj->get_option('fp_ajax_reset_form', 0) ? 'CHECKED' : ''; ?> />
                                    <?php esc_html_e("Reset the fields' values after submitting the form using AJAX.", 'calculated-fields-form'); ?></label>
                            </td>
                        </tr>
                        <tr valign="top">
                            <th scope="row"><label for="fp_thanks_mssg"><?php esc_html_e('Thank you message', 'calculated-fields-form'); ?></label></th>
                            <td>
                                <textarea id="fp_thanks_mssg" name="fp_thanks_mssg" class="width75" style="" rows="4"><?php
									print esc_textarea($form_obj->get_option('fp_thanks_mssg', ''));
								?></textarea>
                            </td>
                        </tr>
                    </table>

                    <div class="cff-goto-top"><a href="#cpformconf"><?php esc_html_e('Up to form structure', 'calculated-fields-form'); ?></a></div>
                </div>
            </div>
            <script data-category="functional">
                jQuery(document).on('change', '[name="enable_submit"]', function() {
                    if ('no' == jQuery('[name="enable_submit"]').val()) {
                        jQuery('.disable-submissions-section').css('display', 'inline-block');
                    } else {
                        jQuery('.disable-submissions-section').hide();
                        jQuery('[name="fp_disable_submissions"]').prop('checked', false);
                    }
                });
            </script>

            <div id="metabox_define_texts" class="postbox cff-metabox <?php print esc_attr($cpcff_main->metabox_status('metabox_define_texts')); ?>">
                <h3 class='hndle' style="padding:5px;"><span><?php esc_html_e('Define Texts', 'calculated-fields-form'); ?></span></h3>
                <div class="inside">
                    <table class="form-table">
                        <tr valign="top">
                            <th scope="row"><label for="vs_text_submitbtn"><?php esc_html_e('Submit button label (text)', 'calculated-fields-form'); ?>:</label></th>
                            <td><input type="text" id="vs_text_submitbtn" name="vs_text_submitbtn" class="width75" value="<?php
								$label = $form_obj->get_option('vs_text_submitbtn', 'Submit');
								echo esc_attr('' == $label ? 'Submit' : $label);
							?>" /></td>
                        </tr>
                        <tr valign="top">
                            <th scope="row"><label for="vs_text_previousbtn"><?php esc_html_e('Previous button label (text)', 'calculated-fields-form'); ?>:</label></th>
                            <td><input type="text" id="vs_text_previousbtn" name="vs_text_previousbtn" class="width75" value="<?php
								$label = $form_obj->get_option('vs_text_previousbtn', 'Previous');
								echo esc_attr('' == $label ? 'Previous' : $label);
							?>" /></td>
                        </tr>
                        <tr valign="top">
                            <th scope="row"><label for="vs_text_nextbtn"><?php esc_html_e('Next button label (text)', 'calculated-fields-form'); ?>:</label></th>
                            <td><input type="text" id="vs_text_nextbtn" name="vs_text_nextbtn" class="width75" value="<?php
								$label = $form_obj->get_option('vs_text_nextbtn', 'Next');
								echo esc_attr('' == $label ? 'Next' : $label);
							?>" /></td>
                        </tr>
                        <tr valign="top">
                            <td colspan="2">
                                <?php _e('- The styles can be applied into any of the CSS files of your theme or into the CSS file <em>"calculated-fields-form\css\stylepublic.css"</em>.', 'calculated-fields-form'); // phpcs:ignore WordPress.Security.EscapeOutput
                                ?><br />
                                <?php _e('- For general CSS styles modifications to the form and samples <a href="https://cff.dwbooster.com/faq#q82" target="_blank">check this FAQ</a>.', 'calculated-fields-form'); // phpcs:ignore WordPress.Security.EscapeOutput
                                ?>
                            </td>
                        </tr>
                        <?php
                        // Display all other text fields.
                        foreach ($cpcff_texts_array as $cpcff_text_index => $cpcff_text_attr) {
                            if ('errors' !== $cpcff_text_index && isset($cpcff_text_attr['label'])) {
                                print '
								<tr valign="top">
									<th scope="row"><label for="cpcff_text_array[' . $cpcff_text_index . '][text]">' . esc_html($cpcff_text_attr['label']) . ':</label></th>
									<td><input type="text" id="cpcff_text_array[' . esc_attr($cpcff_text_index) . '][text]" name="cpcff_text_array[' . esc_attr($cpcff_text_index) . '][text]" class="width75" value="' . esc_attr($cpcff_text_attr['text']) . '" /></td>
								</tr>
								';
                            }
                        }
                        ?>
                    </table>
                    <div class="cff-goto-top"><a href="#cpformconf"><?php esc_html_e('Up to form structure', 'calculated-fields-form'); ?></a></div>
                </div>
            </div>

            <div id="metabox_define_validation_texts" class="postbox cff-metabox <?php print esc_attr($cpcff_main->metabox_status('metabox_define_validation_texts')); ?>">
                <h3 class='hndle' style="padding:5px;"><span><?php esc_html_e('Validation Settings', 'calculated-fields-form'); ?></span></h3>
                <div class="inside">
                    <table class="form-table">
                        <tr valign="top">
                            <th scope="row"><label for="vs_text_is_required"><?php esc_html_e('"is required" text', 'calculated-fields-form'); ?>:</label></th>
                            <td><input type="text" id="vs_text_is_required" name="vs_text_is_required" class="width75" value="<?php echo esc_attr($form_obj->get_option('vs_text_is_required', CP_CALCULATEDFIELDSF_DEFAULT_vs_text_is_required)); ?>" /></td>
                        </tr>
                        <tr valign="top">
                            <th scope="row"><label for="vs_text_is_email"><?php esc_html_e('"is email" text', 'calculated-fields-form'); ?>:</label></th>
                            <td><input type="text" id="vs_text_is_email" name="vs_text_is_email" class="width75" value="<?php echo esc_attr($form_obj->get_option('vs_text_is_email', CP_CALCULATEDFIELDSF_DEFAULT_vs_text_is_email)); ?>" /></td>
                        </tr>
                        <tr valign="top">
                            <th scope="row"><label for="cv_text_enter_valid_captcha"><?php esc_html_e('"is valid captcha" text', 'calculated-fields-form'); ?>:</label></th>
                            <td><input type="text" id="cv_text_enter_valid_captcha" name="cv_text_enter_valid_captcha" class="width75" value="<?php echo esc_attr($form_obj->get_option('cv_text_enter_valid_captcha', CP_CALCULATEDFIELDSF_DEFAULT_cv_text_enter_valid_captcha)); ?>" /></td>
                        </tr>
                        <tr valign="top">
                            <th scope="row"><label for="vs_text_datemmddyyyy"><?php esc_html_e('"is valid date (mm/dd/yyyy)" text', 'calculated-fields-form'); ?>:</label></th>
                            <td><input type="text" id="vs_text_datemmddyyyy" name="vs_text_datemmddyyyy" class="width75" value="<?php echo esc_attr($form_obj->get_option('vs_text_datemmddyyyy', CP_CALCULATEDFIELDSF_DEFAULT_vs_text_datemmddyyyy)); ?>" /></td>
                        </tr>
                        <tr valign="top">
                            <th scope="row"><label for="vs_text_dateddmmyyyy"><?php esc_html_e('"is valid date (dd/mm/yyyy)" text', 'calculated-fields-form'); ?>:</label></th>
                            <td><input type="text" id="vs_text_dateddmmyyyy" name="vs_text_dateddmmyyyy" class="width75" value="<?php echo esc_attr($form_obj->get_option('vs_text_dateddmmyyyy', CP_CALCULATEDFIELDSF_DEFAULT_vs_text_dateddmmyyyy)); ?>" /></td>
                        </tr>
                        <tr valign="top">
                            <th scope="row"><label for="vs_text_number"><?php esc_html_e('"is number" text', 'calculated-fields-form'); ?>:</label></th>
                            <td><input type="text" id="vs_text_number" name="vs_text_number" class="width75" value="<?php echo esc_attr($form_obj->get_option('vs_text_number', CP_CALCULATEDFIELDSF_DEFAULT_vs_text_number)); ?>" /></td>
                        </tr>
                        <tr valign="top">
                            <th scope="row"><label for="vs_text_digits"><?php esc_html_e('"only digits" text', 'calculated-fields-form'); ?>:</label></th>
                            <td><input type="text" id="vs_text_digits" name="vs_text_digits" class="width75" value="<?php echo esc_attr($form_obj->get_option('vs_text_digits', CP_CALCULATEDFIELDSF_DEFAULT_vs_text_digits)); ?>" /></td>
                        </tr>
                        <tr valign="top">
                            <th scope="row"><label for="vs_text_max"><?php esc_html_e('"under maximum" text', 'calculated-fields-form'); ?>:</label></th>
                            <td><input type="text" id="vs_text_max" name="vs_text_max" class="width75" value="<?php echo esc_attr($form_obj->get_option('vs_text_max', CP_CALCULATEDFIELDSF_DEFAULT_vs_text_max)); ?>" /></td>
                        </tr>
                        <tr valign="top">
                            <th scope="row"><label for="vs_text_min"><?php esc_html_e('"over minimum" text', 'calculated-fields-form'); ?>:</label></th>
                            <td><input type="text" id="vs_text_min" name="vs_text_min" class="width75" value="<?php echo esc_attr($form_obj->get_option('vs_text_min', CP_CALCULATEDFIELDSF_DEFAULT_vs_text_min)); ?>" /></td>
                        </tr>
                        <?php
                        // Display all other text fields.
                        if (! empty($cpcff_texts_array['errors'])) {
                            foreach ($cpcff_texts_array['errors'] as $cpcff_text_index => $cpcff_text_attr) {
                                if (isset($cpcff_text_attr['label'])) {
                                    print '
									<tr valign="top">
										<th scope="row"><label for="cpcff_text_array[errors][' . esc_attr($cpcff_text_index) . '][text]">' . esc_html($cpcff_text_attr['label']) . ':</label></th>
										<td><input type="text" id="cpcff_text_array[errors][' . esc_attr($cpcff_text_index) . '][text]" name="cpcff_text_array[errors][' . esc_attr($cpcff_text_index) . '][text]" class="width75" value="' . esc_attr($cpcff_text_attr['text']) . '" /></td>
									</tr>
									';
                                }
                            }
                        }
                        ?>
                    </table>
                    <div class="cff-goto-top"><a href="#cpformconf"><?php esc_html_e('Up to form structure', 'calculated-fields-form'); ?></a></div>
                </div>
            </div>

            <h2><?php esc_html_e('Form Processing', 'calculated-fields-form'); ?>:</h2>
            <hr />

			<div id="metabox_payment_settings" class="postbox cff-metabox <?php print esc_attr($cpcff_main->metabox_status('metabox_payment_settings')); ?>" style="position:relative;"
				data-save-error-title="<?php esc_attr_e( 'Changes weren’t saved', 'calculated-fields-form' ); ?>"
				data-preview-error-title="<?php esc_attr_e( 'Preview wasn’t opened', 'calculated-fields-form' ); ?>"
				data-preview-error-context="<?php esc_attr_e( 'Preview saves your changes first.', 'calculated-fields-form' ); ?>">
                <h3 class='hndle' style="padding:5px;"><span><?php esc_html_e('Payment Settings', 'calculated-fields-form'); ?></span></h3>
                <div class="inside">
					<table class="form-table">
						<tr valign="top">
							<th scope="row"><?php esc_html_e( 'Request cost', 'calculated-fields-form' ); ?></th>
							<td>
								<div class="width75">
									<select name="request_cost" id="request_cost" def="<?php echo esc_attr($form_obj->get_option('request_cost', '')); ?>" style="width:100%;"></select>

									<?php
										$check_request_cost = (int) $form_obj->get_option('check_request_cost', 0);
									?>
									<div style="margin-top:10px;">
                        				<label style="display:block;margin-bottom:10px;">
											<input type="radio" name="check_request_cost" value="0" <?php if (!$check_request_cost) print 'CHECKED'; ?>>
											<span>
												<?php
												echo esc_html__('Trust whatever comes from the browser', 'calculated-fields-form') . ' (<b>' .
												esc_html__('Discouraged', 'calculated-fields-form') . '</b>)';
												?>
											</span>
										</label>
										<div id="request_cost_no_validation_container" style="width:100%;margin-top:10px;margin-bottom:10px;display: <?php echo (!$check_request_cost ? 'block' : 'none'); ?>" class="cff-settings-hint-blue">
											<?php
												echo esc_html__('It is recommended to set a value for the', 'calculated-fields-form') . ' <b>"' .  esc_html__('Base amount', 'calculated-fields-form'). '"</b> ' . esc_html__('attribute to ensure that the amount payable never falls below that value.', 'calculated-fields-form');
												echo ' ' . esc_html__('Enable a price check when the price depends on form fields. A base amount sets a minimum; it does not verify the calculated price.', 'calculated-fields-form');
											?>
										</div>
										<label style="display:block;margin-bottom:10px;">
											<input type="radio" name="check_request_cost" value="1" <?php if ($check_request_cost === 1) print 'CHECKED'; ?>>
											<span>
												<?php
												esc_html_e('Verify against a checksum', 'calculated-fields-form');
												?>
											</span>
										</label>
                        				<label style="display:block;margin-bottom:10px;">
											<input type="radio" name="check_request_cost" value="2" <?php if ($check_request_cost === 2) print 'CHECKED'; ?>>
											<span>
												<?php
												echo esc_html__('Recalculate on the server', 'calculated-fields-form') . ' (<b>' . esc_html__('It overwrites the value sent by the browser', 'calculated-fields-form') . '</b>)';
												?>
											</span>
										</label>
                    				</div>
									<div id="request_cost_validation_container" style="width:100%;display: <?php echo ($check_request_cost ? 'block' : 'none'); ?>" class="cff-settings-hint-blue">
										<div id="request_cost_sum_contanier" style="width:100%;display: <?php echo ($check_request_cost === 1 ? 'block' : 'none'); ?>">
											<p>
												<?php esc_html_e( 'The request cost value is validated by the sum of the selected fields. All selected fields must be numeric, and be submitted with the form. The sum must be less than or equal to the request cost value.', 'calculated-fields-form' ); ?>
											</p>
											<div id="request_cost_sum_error" class="notice notice-error inline cff-price-validation-notice" role="alert" style="display:none"
												data-required-message="<?php esc_attr_e( 'A payment method is enabled and Verify against a checksum is selected. Select at least one field to sum.', 'calculated-fields-form' ); ?>">
												<p><strong></strong><span></span></p>
											</div>
											<select name="request_cost_sum[]" id="request_cost_sum" def="<?php echo esc_attr($form_obj->get_option('request_cost_sum', '')); ?>" aria-label="<?php esc_attr_e( 'Fields to sum', 'calculated-fields-form' ); ?>" style="width: 100%;" multiple></select>
										</div>

										<div id="request_cost_equation_contanier" style="width:100%;display: <?php echo ($check_request_cost === 2 ? 'block' : 'none'); ?>">
											<?php
												$is_cost_equation_invalid = (!$form_obj->get_option('is_cost_equation_valid', false) && $form_obj->get_option('request_cost_equation', ''));
											?>
											<p>
												<?php esc_html_e( 'The price is recalculated using a server-side equation. The price sent by the browser is overwritten by the server-side equation\'s result. All fields that are included in the equation must be submitted with the form.', 'calculated-fields-form' ); ?>
											</p>
											<p id="request_cost_equation_empty_notice"><?php
											print '<b>' . esc_html__('Pay attention:', 'calculated-fields-form') . '</b> ';
											esc_html_e( 'A server-side equation is required when a payment method is enabled and this mode is selected.', 'calculated-fields-form' );
											?></p>
											<div class="cff-server-side-equation-controls">
												<button type="button" value="+" class="button-secondary">+</button>
												<button type="button" value="-" class="button-secondary">-</button>
												<button type="button" value="*" class="button-secondary">*</button>
												<button type="button" value="/" class="button-secondary">/</button>
												<button type="button" value="ABS(" class="button-secondary">ABS</button>
												<button type="button" value="SQRT(" class="button-secondary">SQRT</button>
												<button type="button" value="POW(" class="button-secondary">POW</button>
												<button type="button" value="REMAINDER(" class="button-secondary">REMAINDER</button>
												<button type="button" value="MIN(" class="button-secondary">MIN</button>
												<button type="button" value="MAX(" class="button-secondary">MAX</button>
												<button type="button" value="SUM(" class="button-secondary">SUM</button>
												<button type="button" value="AVERAGE(" class="button-secondary">AVERAGE</button>
												<button type="button" value="ROUND(" class="button-secondary">ROUND</button>
												<button type="button" value="FLOOR(" class="button-secondary">FLOOR</button>
												<button type="button" value="CEIL(" class="button-secondary">CEIL</button>
												<button type="button" value="PREC(" class="button-secondary">PREC</button>
												<button type="button" value="IF(" class="button-secondary">IF</button>
											</div>
											<div id="request_cost_equation_invalid_warning" style="display:<?php echo ($is_cost_equation_invalid ? 'block' : 'none'); ?>" class="notice notice-error inline cff-price-validation-notice" role="alert"
												data-required-message="<?php esc_attr_e( 'A payment method is enabled and Recalculate on the server is selected. Enter a server-side equation.', 'calculated-fields-form' ); ?>"
												data-invalid-message="<?php esc_attr_e( 'Recalculate on the server requires a valid server-side equation. Correct the equation and try again.', 'calculated-fields-form' ); ?>"
												data-request-error="<?php esc_attr_e( 'The equation could not be validated. Please try again.', 'calculated-fields-form' ); ?>">
												<p><strong></strong><span><?php esc_html_e( 'The server-side equation is invalid.', 'calculated-fields-form' ); ?></span></p>
											</div>
											<textarea name="request_cost_equation" id="request_cost_equation" style="width: 100%;margin-bottom:10px;" class="<?php echo ($is_cost_equation_invalid ? 'cff-settings-hint-red' : '');?>" aria-label="<?php esc_attr_e( 'Server-side equation', 'calculated-fields-form' ); ?>" placeholder="<?php esc_attr_e('Enter the equation' , 'calculated-fields-form'); ?>"><?php
												print esc_textarea( $form_obj->get_option('request_cost_equation', '') );
											?></textarea>
											<div><b><?php esc_html_e('e.g.', 'calculated-fields-form'); ?></b> <i>fieldname1+fieldname2</i></div>
											<button type="submit" name="request_cost_equation_validate" class="button-secondary" style="margin-top:10px;" onclick="this.form.action=this.form.action.split('#')[0]+'#request_cost_validation_container';"><?php esc_html_e( 'Save and Validate Equation', 'calculated-fields-form' ); ?></button>
										</div>
										<p class="cff-settings-hint-yellow">
											<?php echo wp_kses( __( 'If you use <strong>Number</strong> or <strong>Currency</strong> fields in the <strong>checksum</strong> or <strong>server-side equation</strong>, we recommend setting <strong>Min</strong> to <strong>0</strong> or higher in those fields\' settings. This prevents users from entering negative values that could affect the final price.', 'calculated-fields-form' ), array( 'strong' => array() ) ); ?>
										</p>
										<p id="request_cost_validation_danger" role="status" style="display:none">
											<?php esc_html_e( 'Some fields used in the equation do not exist in the form, their values are not submitted, or they are not numeric.', 'calculated-fields-form' ); ?>
											<strong class="cff-price-validation-fields"></strong>
										</p>
										<p id="request_cost_validation_warning" role="status" style="display:none">
											<?php esc_html_e( 'Calculated fields, data-source fields, dynamic hidden fields, and read-only number, currency, text or slider fields cannot be independently recalculated by the server. Their submitted or parsed values are accepted when included in this check; this does not guarantee authenticity. Static numeric hidden fields use their configured values instead. Numeric min/max limits, including limits from static numeric hidden fields, are enforced by the server. Affected fields (including min/max dependencies):', 'calculated-fields-form' ); ?>
											<strong class="cff-price-validation-fields"></strong>
										</p>
									</div>
								</div>
							</td>
						</tr>
						<tr valign="top">
							<th scope="row"><?php esc_html_e( 'Base amount', 'calculated-fields-form' ); ?>:</th>
							<td><input type="text" name="paypal_base_amount" value="<?php echo esc_attr($form_obj->get_option( 'paypal_base_amount', '0.01' ) ); ?>" class="width50" /><br><i style="font-size:11px;"><?php esc_html_e( 'Minimum amount to charge. If the final price is lesser than this number, the base amount will be applied.', 'calculated-fields-form' ); ?></i>
							</td>
						</tr>
						<tr valign="top">
							<th scope="row"><?php esc_html_e( 'Currency', 'calculated-fields-form' ); ?></th>
							<td><input type="text" name="currency" value="<?php echo esc_attr($form_obj->get_option('currency',CP_CALCULATEDFIELDSF_DEFAULT_CURRENCY)); ?>" class="width50" /><br>
							<b>USD</b> (<?php esc_html_e('United States dollar', 'calculated-fields-form'); ?>), <b>EUR</b> (Euro), <b>GBP</b> (<?php esc_html_e('Pound sterling', 'calculated-fields-form'); ?>), ... (<a href="https://developer.paypal.com/docs/api/reference/currency-codes/" target="_blank"><?php esc_html_e('Currency Codes', 'calculated-fields-form');?></a>)
							</td>
						</tr>
						<tr valign="top">
							<th scope="row"><?php esc_html_e( 'Product name', 'calculated-fields-form' ); ?></th>
							<td><input type="text" name="paypal_product_name" class="width75" value="<?php echo esc_attr($form_obj->get_option('paypal_product_name',CP_CALCULATEDFIELDSF_DEFAULT_PRODUCT_NAME)); ?>" /></td>
						</tr>
						<tr valign="top">
							<td colspan="2" class="cff-settings-hint-yellow">
								<strong><?php esc_html_e( 'Discount Codes', 'calculated-fields-form' ); ?></strong><br /><br />
								<div><?php
									esc_html_e(
										'Discount coupon management is an advanced feature available in the commercial version of the plugin.', 'calculated-fields-form'
									);
									print '[<a href="https://cff.dwbooster.com/download#comparison" target="_blank" style="font-weight:600;">' . esc_html__('Upgrade', 'calculated-fields-form') . '</a>]';
								?></div>
							</td>
						</tr>
						<tr valign="top">
							<th scope="row"><?php esc_html_e( 'When should be sent the notification-confirmation emails?', 'calculated-fields-form' ); ?></th>
							<td><select name="paypal_notiemails" class="width75">
								 <option value="0" <?php if ($form_obj->get_option('paypal_notiemails','0') != '0') echo 'selected'; ?>><?php esc_html_e( 'When paid: AFTER receiving the payment notification', 'calculated-fields-form' ); ?></option>
								 <option value="1" <?php if ($form_obj->get_option('paypal_notiemails','1') == '1') echo 'selected'; ?>><?php esc_html_e( 'Always: BEFORE receiving the payment notification', 'calculated-fields-form' ); ?></option>
								</select>
							</td>
						</tr>
					</table>
					<!-- PAYMENT GATEWAYS -->
					<hr />
					<h3>&#128176; <?php esc_html_e( 'Payment Methods', 'calculated-fields-form' ); ?></h3>
					<div id="cff-payment-gateways-accordion">
						<!-- PAY LATER -->
						<div id="metabox_pay_later" class="postbox cff-metabox <?php print ! empty( $form_obj->get_option('enable_pay_later', 0) ) ? ' cff-payment-gateway-enabled ' : '';  ?>">
							<div class="inside">
								<table class="form-table">
									<tr valign="top">
										<th scope="row"><?php esc_html_e( 'Enable "Pay Later" option?', 'calculated-fields-form' ); ?></th>
										<td>
											<select name="enable_pay_later" class="cff-payment-gateway-enabled">
												<option value="0" <?php if (!$form_obj->get_option('enable_pay_later',0)) echo 'selected'; ?> ><?php esc_html_e( 'No', 'calculated-fields-form' ); ?></option>
												<option value="1" <?php if ($form_obj->get_option('enable_pay_later',0)) echo 'selected'; ?> ><?php esc_html_e( 'Yes', 'calculated-fields-form' ); ?></option>
											</select>
											<br /><i style="font-size:11px;"><?php esc_html_e( 'Note: When "multiple" payment methods are active, a radio button appears in the form for selection.', 'calculated-fields-form' ); ?></i>
											<div id="cff_paypal_options_label" class="width75 cff-settings-hint-blue">
												<?php _e( 'Label for the "<strong>Pay later</strong>" option (for optional payments)', 'calculated-fields-form' ); ?>:<br />
												<input type="text" name="enable_paypal_option_no" size="70" style="width:100%;" value="<?php echo esc_attr($form_obj->get_option('enable_paypal_option_no',CP_CALCULATEDFIELDSF_PAYPAL_OPTION_NO)); ?>" />
											</div>
										</td>
									</tr>
								</table>
								<script data-category="functional">
								(function(){
									let $ = jQuery;
									$(document).on('change', '[name="request_cost"]', function(){
										let d = $(this).val() || '';
										$(this).attr('def', d);
									});
									$(document).on('change', '[name="check_request_cost"]', function(){
										let v = $('[name="check_request_cost"]:checked').val()*1;
										$('#request_cost_no_validation_container')[v ? 'hide' : 'show']();
										$('#request_cost_validation_container')[v ? 'show' : 'hide']();
										$('#request_cost_sum_contanier')[v === 1 ? 'show' : 'hide']();
										$('#request_cost_equation_contanier')[v === 2 ? 'show' : 'hide']();
									});
									$(document).on('click', '.cff-server-side-equation-controls button', function(){
										let eq = $('#request_cost_equation'),
											s = $(this).val(),
											p = eq.caret(),
											v = eq.val();

										eq.val(v.substr(0,p)+s+v.substr(p));
										eq.caret(p+s.length);
										eq[0].dispatchEvent(new Event('input', {bubbles: true}));
									});
									$(document).on('change', '#request_cost_sum', function(){
										let v = $(this).val(), d = '';
										if(v && v.length)  d = v.join(',');
										$(this).attr('def', d);
									});
									$(document).on('change', '[name="enable_pay_later"]', function(){
										$('#metabox_pay_later')[( this.tagName == 'INPUT' && this.checked ) || this.value*1 ? 'addClass' : 'removeClass' ]('cff-payment-gateway-enabled');
									});
									$(document).on('change', '.cff-payment-gateway-enabled', function(){
										let v = $(this).val()*1;
										if(!isNaN(v) && v == 1) {
											let mssg = '';
											let base_amount = $('[name="paypal_base_amount"]').val() * 1;
											if (isNaN(base_amount) || base_amount <= 0) {
												mssg += '<p><?php echo esc_js(__( 'Please enter a valid', 'calculated-fields-form' )) . ' <b>"' . esc_js(__('Base amount', 'calculated-fields-form' )) . '"</b> ' . esc_js(__( 'in the attribute above to ensure that the payment amount is greater than zero.', 'calculated-fields-form' )); ?></p>';
											}
											let check_price = $('[name="check_request_cost"]:checked').val()*1;

											if(
												! check_price
											) {
												mssg += '<p><?php
													echo
													esc_js(__( 'It is recommended to check the request cost on the server: ', 'calculated-fields-form' )) . ' <b>' .
													esc_js(__( 'verify it against a checksum', 'calculated-fields-form' )) . '</b> ' .
													esc_js(__( 'of the selected fields, or ', 'calculated-fields-form' )) . ' <b>' .
													esc_js(__( 'recalculate the amount with a server-side equation', 'calculated-fields-form' )) . '</b>.';
												?></p>';
											}
											if(
												(check_price === 1 && !($('[name="request_cost_sum[]"]').val() || []).length)
											) {
												mssg += '<p><?php echo esc_js(__( 'Please select the fields to sum for the amount validation.', 'calculated-fields-form' )); ?></p>';
											}
											if(
												(check_price === 2 && $('[name="request_cost_equation"]').val().trim().length == 0)
											) {
												mssg += '<p><?php echo esc_js(__( 'Please enter the equation to recalculate the amount on the server.', 'calculated-fields-form' )); ?></p>';
											}

											if(mssg.length && typeof cff_request_cost_confirmationDialog == 'undefined') {
												cff_request_cost_confirmationDialog = true; // It prevents to display the dialog multiple times.
												$.fbuilder.confirmationDialog(
													false,
													mssg,
													'Ok',
													false
												);
											}
										}
									});
								})();
								</script>
							</div>
						</div>
						<!-- END PAY LATER -->
						<?php
							// Prints the payment gateway settings.
							do_action('cpcff_form_payment_gateways_settings', CP_CALCULATEDFIELDSF_ID);
						?>
					</div> <!-- PAYMENT GATEWAYS ACCORDION -->
                    <!-- Payment Integrations -->
                    <p><?php esc_html_e('Turn your forms into powerful revenue engines. Calculated Fields Form integrates seamlessly with the world\'s leading payment gateways - PayPal, Stripe, Square, and many more - so you can quote, calculate, and charge in a single, frictionless flow. The amount is computed live from your form fields, eliminating manual errors and giving customers instant, transparent pricing. Reach global buyers, accept cards and digital wallets, and get paid faster than ever.', 'calculated-fields-form'); ?></p>

                    <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 10px; border-top:1px solid #eaeaea;margin-top:15px;padding-top:15px;">
                        <?php
                        echo '<b>' . esc_html__('Payment Gateways:', 'calculated-fields-form') . '</b>';
						echo implode(
                            '|',
                            [
                                $cpcff_main->check_feature(['feature' => esc_html__('PayPal Integration', 'calculated-fields-form'), 'link' => 'https://cff.dwbooster.com/add-ons/paypal-checkout', 'title' => esc_html__('Global online payments with digital wallet support', 'calculated-fields-form')]),

                                $cpcff_main->check_feature(['feature' => esc_html__('PayPal Pro Integration', 'calculated-fields-form'), 'link' => 'https://cff.dwbooster.com/add-ons/paypal-pro', 'title' => esc_html__('Direct credit card processing via the PayPal API', 'calculated-fields-form')]),

                                $cpcff_main->check_feature(['feature' => esc_html__('Stripe Integration', 'calculated-fields-form'), 'link' => 'https://cff.dwbooster.com/add-ons/stripe-checkout', 'title' => esc_html__('Modern payment platform for online businesses', 'calculated-fields-form')]),

                                $cpcff_main->check_feature(['feature' => esc_html__('Square Integration', 'calculated-fields-form'), 'link' => 'https://cff-bundles.dwbooster.com/product/square-checkout-payment-gateway', 'title' => esc_html__('All-in-one payments for in-person and online sales', 'calculated-fields-form')]),

                                $cpcff_main->check_feature(['feature' => esc_html__('Authorize.Net Integration', 'calculated-fields-form'), 'link' => 'https://cff.dwbooster.com/add-ons/authorize', 'title' => esc_html__('Established gateway for credit card acceptance', 'calculated-fields-form')]),

                                $cpcff_main->check_feature(['feature' => esc_html__('Revolut Integration', 'calculated-fields-form'), 'link' => 'https://cff.dwbooster.com/add-ons/revolut', 'title' => esc_html__('Digital banking payments for global online businesses', 'calculated-fields-form')]),

                                $cpcff_main->check_feature(['feature' => esc_html__('Skrill Integration', 'calculated-fields-form'), 'link' => 'https://cff.dwbooster.com/add-ons/skrill', 'title' => esc_html__('Digital wallet for instant online payments and transfers', 'calculated-fields-form')]),

                                $cpcff_main->check_feature(['feature' => esc_html__('iDeal TargetPay Integration', 'calculated-fields-form'), 'link' => 'https://cff.dwbooster.com/add-ons/targetpay', 'title' => esc_html__('Dutch iDEAL payments through the TargetPay processor', 'calculated-fields-form')]),

                                $cpcff_main->check_feature(['feature' => esc_html__('Mollie (iDeal) Integration', 'calculated-fields-form'), 'link' => 'https://cff.dwbooster.com/add-ons/mollie', 'title' => esc_html__('Multi-method European gateway with iDEAL support', 'calculated-fields-form')]),

                                $cpcff_main->check_feature(['feature' => esc_html__('RedSys Integration', 'calculated-fields-form'), 'link' => 'https://cff.dwbooster.com/add-ons/redsys', 'title' => esc_html__('Spanish gateway for cards and local payment methods', 'calculated-fields-form')]),

                                $cpcff_main->check_feature(['feature' => esc_html__('RedSys Bizum Integration', 'calculated-fields-form'), 'link' => 'https://cff.dwbooster.com/add-ons/bizum', 'title' => esc_html__('Instant mobile bank payments via RedSys in Spain', 'calculated-fields-form')]),

                                $cpcff_main->check_feature(['feature' => esc_html__('Paycomet Integration', 'calculated-fields-form'), 'link' => 'https://cff.dwbooster.com/add-ons/paycomet', 'title' => esc_html__('Spanish gateway with fraud prevention and tokenization', 'calculated-fields-form')]),

                                $cpcff_main->check_feature(['feature' => esc_html__('Opayo Integration', 'calculated-fields-form'), 'link' => 'https://cff.dwbooster.com/add-ons/sagepay', 'title' => esc_html__('UK payment gateway for online merchants (formerly SagePay)', 'calculated-fields-form')]),

                                $cpcff_main->check_feature(['feature' => esc_html__('Sage Payment Integration', 'calculated-fields-form'), 'link' => 'https://cff.dwbooster.com/add-ons/sagepayment', 'title' => esc_html__('Secure UK gateway for online credit card processing', 'calculated-fields-form')]),

                                $cpcff_main->check_feature(['feature' => esc_html__('PayTM Integration', 'calculated-fields-form'), 'link' => 'https://cff.dwbooster.com/add-ons/paytm', 'title' => esc_html__('Leading Indian digital payments and mobile wallet platform', 'calculated-fields-form')]),

                                $cpcff_main->check_feature(['feature' => esc_html__('eWay Integration', 'calculated-fields-form'), 'link' => 'https://cff.dwbooster.com/add-ons/eway', 'title' => esc_html__('Australian online gateway for global card processing', 'calculated-fields-form')]),

                                $cpcff_main->check_feature(['feature' => esc_html__('Payrexx Integration', 'calculated-fields-form'), 'link' => 'https://cff-bundles.dwbooster.com/product/payrexx-payment-gateway', 'title' => esc_html__('Swiss all-in-one payment solution for online businesses', 'calculated-fields-form')]),

                                $cpcff_main->check_feature(['feature' => esc_html__('(All Payment Gateways supported by WooCommerce)', 'calculated-fields-form'), 'link' => 'https://cff.dwbooster.com/add-ons/woocommerce', 'title' => esc_html__('Delegate payment processing to WooCommerce', 'calculated-fields-form')]),
                            ]
                        );
                        ?>
						<a href="https://cff.dwbooster.com/download#comparison" target="_blank" class="button-secondary">Upgrade</a>
                    </div>
                    <div class="cff-goto-top"><a href="#cpformconf"><?php esc_html_e('Up to form structure', 'calculated-fields-form'); ?></a></div>
                </div>
            </div>

            <div id="metabox_notification_email" class="postbox cff-metabox <?php print esc_attr($cpcff_main->metabox_status('metabox_notification_email')); ?>">
                <h3 class='hndle' style="padding:5px;"><span><?php esc_html_e('Form Processing / Email Settings', 'calculated-fields-form'); ?></span></h3>
                <div class="inside">
                    <table class="form-table">
                        <tr valign="top">
                            <th scope="row"><?php esc_html_e('"From" email', 'calculated-fields-form'); ?></th>
                            <td>
                                <input type="text" name="fp_from_email" class="width75" value="<?php echo esc_attr($form_obj->get_option('fp_from_email', CP_CALCULATEDFIELDSF_DEFAULT_fp_from_email)); ?>" placeholder="<?php print esc_attr('Ex. admin@' . str_replace('www.', '', $_SERVER["HTTP_HOST"])); ?>" />
                                <p class="width75"><b><em style="font-size:11px;">Ex. admin@<?php echo str_replace('www.', '', sanitize_text_field(wp_unslash($_SERVER["HTTP_HOST"]))); ?></em></b><br><em style="font-size:11px;"><?php esc_html_e('This email is required if the "From fixed email address" option is selected, or it is enabled the email copy to the user.', 'calculated-fields-form'); ?></em></p>
                            </td>
                        </tr>
                        <tr valign="top">
                            <th scope="row"><?php esc_html_e('Destination emails (comma separated)', 'calculated-fields-form'); ?></th>
                            <td>
                                <input type="text" name="fp_destination_emails" class="width75" value="<?php echo esc_attr($form_obj->get_option('fp_destination_emails', CP_CALCULATEDFIELDSF_DEFAULT_fp_destination_emails)); ?>" placeholder="Ex. destination-email@domain.com" />
                                <p class="width75"><a href="javascript:void(0);" onclick="document.getElementsByName('fp_destination_emails')[0].value='';"><?php esc_html_e('If you do not want to receive emails, please leave the "destination" attribute blank.', 'calculated-fields-form'); ?></a></p>
                            </td>
                        </tr>
                        <tr valign="top">
                            <th scope="row"><?php esc_html_e('Reply-To (comma separated)', 'calculated-fields-form'); ?></th>
                            <td>
                                <input type="text" name="fp_reply_to_emails" class="width75" value="<?php echo esc_attr($form_obj->get_option('fp_reply_to_emails', '')); ?>" placeholder="Ex. reply-to-email@domain.com" />
                                <p class="width75"><em style="font-size:11px;"><?php esc_html_e('Please enter the email fields\' tags separated by commas (e.g., <%fieldname1%>,<%fieldname2%>). If the attribute is left empty, the plugin will utilize the email fields selected from the "Email field on the form" attribute in the "Email Copy to User" section.', 'calculated-fields-form'); ?></em></p>
                            </td>
                        </tr>
                        <tr valign="top">
                            <th scope="row"><?php esc_html_e('Email subject', 'calculated-fields-form'); ?></th>
                            <td><input type="text" name="fp_subject" class="width75" value="<?php echo esc_attr($form_obj->get_option('fp_subject', CP_CALCULATEDFIELDSF_DEFAULT_fp_subject)); ?>" /></td>
                        </tr>
                        <tr valign="top">
                            <th scope="row"><?php esc_html_e('Include additional information?', 'calculated-fields-form'); ?></th>
                            <td>
                                <?php $option = $form_obj->get_option('fp_inc_additional_info', CP_CALCULATEDFIELDSF_DEFAULT_fp_inc_additional_info); ?>
                                <select name="fp_inc_additional_info">
                                    <option value="true" <?php
										if ('true' == $option) {
											echo ' selected';
										}
										?>><?php esc_html_e('Yes', 'calculated-fields-form'); ?></option>
                                    <option value="false" <?php
										if ('false' == $option) {
											echo ' selected';
										}
										?>><?php esc_html_e('No', 'calculated-fields-form'); ?></option>
                                </select>&nbsp;<em style="font-size:11px;"><?php esc_html_e('If the "No" option is selected the plugin won\'t capture the IP address of users.', 'calculated-fields-form'); ?></em>
                            </td>
                        </tr>
                        <tr valign="top">
                            <th scope="row"><?php esc_html_e('Attach uploaded files?', 'calculated-fields-form'); ?></th>
                            <td>
                                <select name="fp_inc_attachments">
                                    <option value="0" <?php
										if ($form_obj->get_option('fp_inc_attachments', 0) != '1') {
											echo 'selected';
										}
										?>><?php esc_html_e('No', 'calculated-fields-form'); ?></option>
                                    <option value="1" <?php
										if ($form_obj->get_option('fp_inc_attachments', 0) == '1') {
											echo 'selected';
										}
										?>><?php esc_html_e('Yes', 'calculated-fields-form'); ?></option>
                                </select>
                            </td>
                        </tr>
                        <tr valign="top">
                            <th scope="row"><?php esc_html_e('Email format?', 'calculated-fields-form'); ?></th>
                            <td>
                                <?php $option = $form_obj->get_option('fp_emailformat', CP_CALCULATEDFIELDSF_DEFAULT_email_format); ?>
                                <select name="fp_emailformat" class="width75">
                                    <option value="text" <?php
										if ('html' != $option) {
											echo ' selected';
										}
										?>><?php esc_html_e('Plain Text (default)', 'calculated-fields-form'); ?></option>
                                    <option value="html" <?php
										if ('html' == $option) {
											echo ' selected';
										}
										?>><?php esc_html_e('HTML (use html in the textarea below)', 'calculated-fields-form'); ?></option>
                                </select>
                            </td>
                        </tr>
                        <tr valign="top">
                            <th scope="row"><?php esc_html_e('Message', 'calculated-fields-form'); ?></th>
                            <td>
                                <div class="width75">
                                    <textarea type="text" name="fp_message" rows="6" class="width100" style="resize:vertical;margin-bottom:5px;"><?php echo esc_textarea($form_obj->get_option('fp_message', CP_CALCULATEDFIELDSF_DEFAULT_fp_message)); ?></textarea>
                                    <div style="display:flex;flex-wrap:wrap;gap:10px;">
                                        <em style="font-size:11px;flex-grow:1;"><?php _e('In case to select HTML in the Email Format, use <strong>&lt;br&gt;</strong> tags for the changes of lines.', 'calculated-fields-form'); ?></em>
                                        <input type="button" class="button cff-ai-assistant" value="<?php esc_attr_e('AI Email Generation', 'calculated-fields-form'); ?>" onclick="if('cff_ai_assistant_open' in window) cff_ai_assistant_open('message', document.querySelector('select[name=\'fp_emailformat\']').value);" style="float:none;">
                                    </div>
                                </div>
                                <div style="margin-top:20px;margin-bottom:20px;" class="width75 cff-settings-hint-yellow">
                                    <p><?php esc_html_e('The plugin replaces the <%INFO%> tag in the email content with a summary of the information collected by the form. However, you can customize the email content and design by combining the fields and HTML tags. Learn more about the fields and informative tags supported by the notification emails by visiting the link:', 'calculated-fields-form'); ?> <a href="https://cff.dwbooster.com/documentation#special-tags" target="_blank"><?php esc_html_e('Fields and informative tags', 'calculated-fields-form'); ?></a></p>
                                </div>
                            </td>
                        </tr>
                        <tr valign="top">
                            <th scope="row"><?php esc_html_e('Attach static file', 'calculated-fields-form'); ?></th>
                            <td>
                                <input type="text" name="fp_attach_static" class="width75" value="<?php echo esc_attr($form_obj->get_option('fp_attach_static', '')); ?>" />
                                <input type="button" value="<?php echo esc_attr__('Select file', 'calculated-fields-form'); ?>" class="button-secondary cff-attach-file" />
                                <br><em style="font-size:11px;"><?php esc_html_e('Enter the path to a static file you wish to attach to the notification email.', 'calculated-fields-form'); ?></em>
                            </td>
                        </tr>
                    </table>

                    <div style="margin-bottom:20px;" class="cff-settings-hint-yellow">
                        <p>
                            <?php
                            printf(esc_html__(
                                "If you or your users are not receiving notification emails, they may be blocked by the web server. In that case, %swe recommend installing an SMTP plugin%s from the WordPress plugin directory and configuring it to use your hosting provider's SMTP server. This will ensure reliable email delivery.",
                                'calculated-fields-form'
                            ), '<strong style="font-size:120%;">', '</strong>');
                            ?>
                        </p>
                        <p><a href="https://wordpress.org/plugins/smtp/" target="_blank" style="width:100%;display:block;overflow:hidden;text-overflow:ellipsis;font-size:120%;">https://wordpress.org/plugins/smtp/</a></p>
                        <?php
                        if (! class_exists('CPCFF_EMAIL_DIAGNOSTICS'))
                            require_once CP_CALCULATEDFIELDSF_BASE_PATH . '/inc/cpcff_email_diagnostic.inc.php';
                        CPCFF_EMAIL_DIAGNOSTICS::show_diagnostic_form('[name="fp_from_email"]');
                        ?>
                    </div>

                    <div class="cff-goto-top"><a href="#cpformconf"><?php esc_html_e('Up to form structure', 'calculated-fields-form'); ?></a></div>
                </div>
            </div>

            <div id="metabox_basic_settings" class="postbox" style="margin-right:30px;">
                <h3 class='hndle' style="padding:5px;"><span><?php esc_html_e('Note', 'calculated-fields-form'); ?></span></h3>
                <div class="inside">
                    <?php esc_html_e('To display the form in a post/page, enter your shortcode in the post/page content:', 'calculated-fields-form'); ?>
                    <?php print '<b>[CP_CALCULATED_FIELDS id="' . esc_attr(CP_CALCULATEDFIELDSF_ID) . '"]</b>'; ?><br />
                    <?php esc_html_e('The CFF plugin implements widgets and blocks to allow inserting the form visually with the most popular page builders such as Gutenberg Editor, Classic Editor, Elementor, Site Origin, Visual Composer, Beaver Builder, Divi, and for the other page builders insert the shortcode directly.', 'calculated-fields-form'); ?>
                    <br /><br />
                </div>
            </div>

            <p class="submit">
                <input type="submit" name="save" id="save1" class="button-primary" value="<?php esc_attr_e('Save Changes', 'calculated-fields-form'); ?>" title="<?php esc_attr_e("Saves the form's structure and settings", 'calculated-fields-form'); ?>" />
            </p>

            [<a href="https://cff.dwbooster.com/customization" target="_blank"><?php esc_html_e('Request Custom Modifications', 'calculated-fields-form'); ?></a>] | [<a href="https://wordpress.org/support/plugin/calculated-fields-form#new-post" target="_blank"><?php esc_html_e('Help', 'calculated-fields-form'); ?></a>]

            <style type="text/css">
                body:has(.cff-addons-complementary-plugin-form-settings:not(:empty)) .cff-addon-menu-option { display: inline !important; } .cff-metabox, .metabox_disabled_section { margin-right: 30px; } .cff-expand-mssg { width: 100% !important; } #cff-payment-gateways-accordion .cff-metabox, #cff-payment-gateways-accordion .metabox_disabled_section { margin-bottom: 5px; } .cff-addons-complementary-plugin-form-settings:empty::before { content: "<?php esc_attr_e('- Empty Area -', 'calculated-fields-form'); ?>"; margin-bottom: 40px; display: block; text-align: center; } div#cff-upgrade-frame { display: flex; align-items: center; background: #fffaf4; border: 1px solid #F0AD4E; padding: 16px 20px; margin: 20px 30px 20px 0; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05); gap: 16px; height: auto; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif; } div#cff-upgrade-frame .cff-plugin-logo-promote { display: block; width: 80px; height: 80px; flex-shrink: 0; } div#cff-upgrade-frame .cff-plugin-logo-promote img { width: 100%; border: none; margin: 0; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); } div#cff-upgrade-frame .cff-plugin-promote { width: 100%; flex-grow: 1; display: block; } div#cff-upgrade-frame .cff-premium-label { margin-bottom: 2px; font-weight: 600; color: #495057; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; } div#cff-upgrade-frame .cff-premium-title { font-size: 17px; font-weight: 800; color: #212529; margin-bottom: 4px; line-height: 1.2; } div#cff-upgrade-frame .cff-premium-desc { font-size: 13px; color: #495057; margin-bottom: 10px; line-height: 1.4; } div#cff-upgrade-frame .cff-premium-actions { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; } @media screen and (max-width:710px) { div#cff-upgrade-frame { display: none; } }
            </style>

            <div id="cff-upgrade-frame">
                <a href="https://cff.dwbooster.com/download#comparison" target="_blank" class="cff-plugin-logo-promote"><img src="https://ps.w.org/calculated-fields-form/assets/icon-256x256.jpg"></a>
                <div class="cff-plugin-promote">
                    <div class="cff-premium-label"><?php esc_html_e('Premium Features', 'calculated-fields-form'); ?></div>
                    <div class="cff-premium-title"><?php esc_html_e('Unlock the Full Power of Calculated Fields Form', 'calculated-fields-form'); ?></div>
                    <div class="cff-premium-desc">
                        <?php printf(esc_html__('Get %slifetime updates%s, notification emails, payment gateways, and advanced data exports with a single one-time payment.', 'calculated-fields-form'), '<span style="font-weight: 600; color: #228be6;">', '</span>'); ?>
                    </div>
                    <div class="cff-premium-actions">
                        <a href="https://cff.dwbooster.com/download#comparison" target="_blank" class="button-primary"><?php esc_html_e('Go Professional', 'calculated-fields-form'); ?></a>
                        <a href="<?php echo esc_url( 'admin.php?page=cp_calculated_fields_form&cal=' . CP_CALCULATEDFIELDSF_ID . '&_cpcff_nonce=' . wp_create_nonce( 'cff-form-settings' ) . '&cff-install-trial=1#cff-upgrade-frame' ); ?>" class="button-secondary"><?php esc_html_e('Try the trial version', 'calculated-fields-form'); ?></a>
                    </div>
                </div>
            </div>

            <div id="metabox_email_copy_to_user" class="postbox cff-metabox <?php print esc_attr($cpcff_main->metabox_status('metabox_email_copy_to_user')); ?>">
                <h3 class='hndle' style="padding:5px;"><span><?php esc_html_e('Email Copy to User (Pro)', 'calculated-fields-form'); ?></span></h3>
                <div class="inside">
                    <!-- Confirmation Email -->
                    <p><?php esc_html_e('Deliver a polished experience the moment visitors submit. Email Copy to User sends a personalized confirmation straight to their inbox - with every collected field and calculated value included. Build trust, reduce uncertainty, and keep your audience engaged with fully customizable, branded templates.', 'calculated-fields-form'); ?> [<a href="https://cff.dwbooster.com/download#comparison" target="_blank" style="font-weight:600;">Upgrade</a>]</p>
                    <div class="cff-goto-top"><a href="#cpformconf"><?php esc_html_e('Up to form structure', 'calculated-fields-form'); ?></a></div>
                </div>
            </div>

            <div id="metabox_captcha_settings" class="postbox cff-metabox <?php print esc_attr($cpcff_main->metabox_status('metabox_captcha_settings')); ?>">
                <h3 class='hndle' style="padding:5px;"><span><?php esc_html_e('Captcha Verification', 'calculated-fields-form'); ?></span></h3>
                <div class="inside">
                    <!-- Captcha -->
					<table class="form-table">
						<tr valign="top">
                            <th scope="row"><?php esc_html_e( 'Use Captcha Verification?', 'calculated-fields-form' ); ?></th>
                            <td>
                                <?php $option = $form_obj->get_option('cv_enable_captcha', CP_CALCULATEDFIELDSF_DEFAULT_cv_enable_captcha); ?>
                                <select name="cv_enable_captcha">
                                    <option value="true"<?php if ($option == 'true') echo ' selected'; ?>><?php esc_html_e( 'Yes', 'calculated-fields-form' ); ?></option>
                                    <option value="false"<?php if ($option == 'false') echo ' selected'; ?>><?php esc_html_e( 'No', 'calculated-fields-form' ); ?></option>
                                </select>
                            </td>
                        </tr>
                    </table>
					<input type="hidden" name="cv_captcha_method" value="math" />
					<div id="cpcff_captcha_math">
                        <p><?php
                            esc_html_e( 'This captcha is a challenge-response test that asks the user to solve a simple arithmetic problem.', 'calculated-fields-form' );
                        ?></p>
                        <?php
                            $cpff_captcha_math_complexity = $form_obj->get_option('cv_captcha_math_complexity', 1);
                        ?>
                        <table class="form-table">
						    <tr valign="top">
                                <th scope="row">
                                    <label style="display:block;margin-bottom:10px;"><input type="radio" name="cv_captcha_math_complexity" value="1" <?php if (1 == $cpff_captcha_math_complexity) echo 'checked'; ?> /> <?php esc_html_e( 'Simple, one digit operands: a + b = c', 'calculated-fields-form' ); ?></label>
                                    <label style="display:block;margin-bottom:10px;"><input type="radio" name="cv_captcha_math_complexity" value="2" <?php if (2 == $cpff_captcha_math_complexity) echo 'checked'; ?> /> <?php esc_html_e( 'Medium, two digit operands: ab + cd = ef', 'calculated-fields-form' ); ?></label>
                                    <label style="display:block;margin-bottom:10px;"><input type="radio" name="cv_captcha_math_complexity" value="3" <?php if (3 == $cpff_captcha_math_complexity) echo 'checked'; ?> /> <?php esc_html_e( 'Advanced, three digit operands: abc + def = ghi', 'calculated-fields-form' ); ?></label>
                                </th>
                            </tr>
                        </table>
                    </div>
                    <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 10px; border-top:1px solid #eaeaea;margin-top:15px;padding-top:15px;">
                        <?php
                        echo '<b>' . esc_html__('CAPTCHA Protection Options:', 'calculated-fields-form') . '</b>';
                        echo implode(
                            '|',
                            [
                                $cpcff_main->check_feature(['feature' => esc_html__('Classic Captcha', 'calculated-fields-form'), 'link' => 'https://cff.dwbooster.com/documentation#captcha-settings', 'title' => esc_html__('Built-in image and text challenges to verify human visitors', 'calculated-fields-form')]),

                                $cpcff_main->check_feature(['feature' => esc_html__('reCaptcha', 'calculated-fields-form'), 'link' => 'https://cff.dwbooster.com/add-ons/recaptcha', 'title' => esc_html__("Google's invisible or checkbox challenge with advanced risk analysis", 'calculated-fields-form')]),

                                $cpcff_main->check_feature(['feature' => esc_html__('Turnstile', 'calculated-fields-form'), 'link' => 'https://cff-bundles.dwbooster.com/product/turnstile', 'title' => esc_html__("Cloudflare's privacy-first, puzzle-free human verification", 'calculated-fields-form')]),

                                $cpcff_main->check_feature(['feature' => esc_html__('hCaptcha', 'calculated-fields-form'), 'link' => 'https://cff-bundles.dwbooster.com/product/hcaptcha', 'title' => esc_html__('Privacy-focused challenge with strong bot protection', 'calculated-fields-form')]),

                                $cpcff_main->check_feature(['feature' => esc_html__('CleanTalk', 'calculated-fields-form'), 'link' => 'https://cff-bundles.dwbooster.com/product/cleantalk', 'title' => esc_html__('Cloud-based spam shield filtering bots and abuse silently', 'calculated-fields-form')]),

                            ]
                        );
                        ?>
                    </div>
                    <div class="cff-goto-top"><a href="#cpformconf"><?php esc_html_e('Up to form structure', 'calculated-fields-form'); ?></a></div>

                </div>
            </div>

            <a id="metabox_addons_section"></a>
            <?php
            _e('<h2>Add-Ons - Complementary Plugin Settings:</h2><hr />', 'calculated-fields-form');
            print '<div class="cff-addons-complementary-plugin-form-settings">';
            do_action('cpcff_form_settings', CP_CALCULATEDFIELDSF_ID);
            print '</div>';
            ?>
        </div>

        <p class="submit">
            <input type="submit" name="save" id="save" class="button-primary" value="<?php esc_attr_e('Save Changes', 'calculated-fields-form'); ?>" title="Saves the form's structure and settings" />
        </p>

        [<a href="https://cff.dwbooster.com/customization" target="_blank"><?php esc_html_e('Request Custom Modifications', 'calculated-fields-form'); ?></a>] | [<a href="https://wordpress.org/support/plugin/calculated-fields-form#new-post" target="_blank"><?php esc_html_e('Help', 'calculated-fields-form'); ?></a>]
    </form>

    <?php
    include_once dirname(__FILE__) . '/cpcff_admin_ai_assistant.inc.php';
    CPCFF_AI_ASSISTANT::view();
    include_once dirname(__FILE__) . '/cpcff-clippy/cpcff-clippy.php';
    ?>

</div>