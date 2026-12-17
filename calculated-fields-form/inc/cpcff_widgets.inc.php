<?php
/**
 * Widgets Classes and related code
 *
 * @package CFF.
 * @since 1.0.177
 */

if(!class_exists('CPCFF_DASHBOARD_WIDGET'))
{
	/**
	 * Class to publish a dashboard widget CPCFF_DASHBOARD_WIDGET
	 *
	 * @since  1.0.178
	 */
	class CPCFF_DASHBOARD_WIDGET
	{
		private $_cpcff_main; // Main object it is not used for now.

		/**
		 * Class construct
		 */
		public function __construct()
		{
			$this->_cpcff_main = CPCFF_MAIN::instance();

			if( !current_user_can( 'manage_options' ) ) return;
			wp_enqueue_style( 'cpcff-entry-details', plugins_url( '/css/entry-details.css', CP_CALCULATEDFIELDSF_MAIN_FILE_PATH ), array(), CP_CALCULATEDFIELDSF_VERSION );
			wp_add_dashboard_widget(
				'cp_calculatedfieldsf_dashboard_widgets',
				'Calculated Fields Form Activity',
				array($this, 'dashboard_widget')
			);
		} // End __construct

		/**
		 * Generates html code to display in the dashboard with the information collected by the form.
		 *
		 * Prints the HTML code directly to the browser.
		 */
		public function dashboard_widget()
		{
			global $wpdb;

			if (
				isset( $_POST['cff-dashboard-widget-interval'] ) &&
				is_numeric( $_POST['cff-dashboard-widget-interval'] ) &&
				isset( $_POST['_wpnonce'] ) &&
				wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'cff-dashboard-widget-nonce' )
			) {
				$interval = intval( $_POST['cff-dashboard-widget-interval'] );
				if ( in_array( $interval, array( 7, 30, 90, 180, 365 ) ) ) {
					update_option( 'cff-dashboard-widget-interval', $interval );
				}
			}
			$interval = get_option( 'cff-dashboard-widget-interval', 7 );
			$styleA = 'style="border-right:1px solid rgb(238, 238, 238);border-bottom:1px solid rgb(238, 238, 238);"';
			$styleB = 'style="border-bottom:1px solid rgb(238, 238, 238);"';
			$styleC = 'style="color:#FF0000;"';
			$styleD = 'style="font-weight:bold;"';
			?>
			<form action="<?php print esc_attr( get_dashboard_url() ); ?>#cff-dashboard-widget" method="post">
				<?php wp_nonce_field('cff-dashboard-widget-nonce', '_wpnonce'); ?>
				<label id="cff-dashboard-widget" style="text-align:right;display:block;margin-bottom:20px;">
					<?php esc_html_e('Get the last', 'calculated-fields-form'); ?>
					<select name="cff-dashboard-widget-interval" onchange="this.form.submit();">
						<option value="7" <?php print $interval == 7 	 ? 'SELECTED' : '';?>>7 <?php esc_html_e('days', 'calculated-fields-form'); ?></option>
						<option value="30" <?php print $interval == 30   ? 'SELECTED' : '';?>>30 <?php esc_html_e('days', 'calculated-fields-form'); ?></option>
						<option value="90" <?php print $interval == 90   ? 'SELECTED' : '';?>>90 <?php esc_html_e('days', 'calculated-fields-form'); ?></option>
						<option value="180" <?php print $interval == 180 ? 'SELECTED' : '';?>>180 <?php esc_html_e('days', 'calculated-fields-form'); ?></option>
						<option value="365" <?php print $interval == 365 ? 'SELECTED' : '';?>>365 <?php esc_html_e('days', 'calculated-fields-form'); ?></option>
					</select>
					<?php esc_html_e('submissions', 'calculated-fields-form'); ?>
				</label>
			</form>
			<div style="max-height:400px; overflow-y:auto;">
			<table data-cff-entry-reply style="width:100%;">
				<tr>
					<th align="left" <?php echo $styleA; ?>><?php esc_html_e( 'ID', 'calculated-fields-form' ); ?></th>
					<th align="left" <?php echo $styleA; ?>><?php esc_html_e( 'Form', 'calculated-fields-form' ); ?></th>
					<th align="left" <?php echo $styleA; ?>><?php esc_html_e( 'Date', 'calculated-fields-form' ); ?></th>
					<th align="left" <?php echo $styleA; ?>><?php esc_html_e( 'Email', 'calculated-fields-form' ); ?></th>
					<th align="left" <?php echo $styleB; ?>><?php esc_html_e( 'Payment Info', 'calculated-fields-form' ); ?></th>
				</tr>
			<?php

			/* TO-DO: This method should be analyzed after moving other functions to the main class . */
			$query = $wpdb->prepare( "SELECT ftable.form_name, ptable.* FROM ".$wpdb->prefix.CP_CALCULATEDFIELDSF_FORMS_TABLE." as ftable INNER JOIN ".CP_CALCULATEDFIELDSF_POSTS_TABLE_NAME." as ptable ON (ptable.formid=ftable.id) WHERE ptable.time > CURDATE() - INTERVAL %d DAY ORDER BY ptable.time DESC;", $interval );

			$query = apply_filters('cpcff_results_list_query', $query);
			$query = str_replace('id NOT IN', 'ptable.id NOT IN', $query); // Fixes the queries modified by the Users Permissions

			$submissions_result = $wpdb->get_results( $query );

			foreach( $submissions_result as $row )
			{
				// Add links
				$paypal_post = @unserialize( $row->paypal_post, ['allowed_classes' => false] );
				$_urls = '';

				if( $paypal_post !== false )
				{
					foreach( $paypal_post as $_key => $_value )
					{
						if( strpos( $_key, '_url' ) )
						{
							if( is_array( $_value ) )
							{
								foreach( $_value as $_url )
								{
									$_urls .= '<p><a href="'.esc_attr( $_url ).'" target="_blank">'.$_url.'</a></p>';
								}
							}
						}
					}
				}

				$details_id = 'cff-dashboard-entry-details-' . (int) $row->id;
				$email = trim( (string) $row->notifyto );

				$data = preg_replace(
							'/\n+/',
							'<br>',
							str_replace(
							array( "\'", '\"' ),
							array( "'", '"' ),
							$row->data)
					 ) . $_urls;

				if ( function_exists( 'make_clickable' ) ) {
					$data = make_clickable( $data );
				}

				echo '
				<tr>
					<td align="left" '.$styleA.'><span '.$styleD.'>'.esc_html( $row->id ).'</span></td>
					<td align="left" '.$styleA.'>
						<a href="admin.php?page=cp_calculated_fields_form&cal='.esc_attr( $row->formid ).'&list=1&r='.rand().'&_cpcff_nonce='.wp_create_nonce( 'cff-submissions-list' ).'">'.esc_html( $row->form_name ).'</a>
					</td>
					<td align="left" '.$styleA.'>'.esc_html( $row->time ).'</td>
					<td align="left" '.$styleA.'>'.
						( '' !== $email ? '<a href="mailto:'.esc_attr( $email ).'" data-cff-entry-details="'.esc_attr( $details_id ).'">'.esc_html( $email ).'</a>' : '' ).
					'</td>
					<td align="left" '.$styleB.'>'.( ( $row->paid ) ? esc_html__( 'Paid', 'calculated-fields-form' ) : '<span '.$styleC.'>'.esc_html__( 'Not Paid', 'calculated-fields-form' ).'</span>' ).'</td>
				</tr>
				<tr>
					<td colspan="5"  '.$styleB.' >
					<div class="cff-event-data">
					<button type="button" class="cff-event-data-handle" aria-expanded="false" aria-controls="'.esc_attr( $details_id ).'" title="'.esc_attr__( 'Show/hide details', 'calculated-fields-form' ).'" onclick="this.setAttribute(\'aria-expanded\', this.parentElement.classList.toggle(\'cff-event-show-details\'))"></button>
					<div class="cff-event-data-details" id="'.esc_attr( $details_id ).'">
					<template shadowrootmode="open">
					' . wp_kses_post( $data ) . '
					</template>
					</div>
					</div>
					</td>
				</tr>
				';
			}
			?>
			</table>
			</div>
			<?php
			require_once __DIR__ . '/cpcff_admin_entry_reply.inc.php';
		} // End dashboard_widget
	} // End CPCFF_DASHBOARD_WIDGET
}