<?php
/**
 * Custom Emails for WooCommerce - Settings
 *
 * @version 4.0.0
 * @since   1.0.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WPFactory_WC_Custom_Emails_Settings' ) ) :

class WPFactory_WC_Custom_Emails_Settings extends WC_Settings_Page {

	/**
	 * Constructor.
	 *
	 * @version 4.0.0
	 * @since   1.0.0
	 */
	function __construct() {

		$this->id    = 'wpfactory_wc_custom_emails';
		$this->label = __( 'Custom Emails', 'custom-emails-for-woocommerce' );
		parent::__construct();

		// Sections
		require_once plugin_dir_path( __FILE__ ) . 'class-wpfactory-wc-custom-emails-settings-section.php';
		require_once plugin_dir_path( __FILE__ ) . 'class-wpfactory-wc-custom-emails-settings-general.php';
		require_once plugin_dir_path( __FILE__ ) . 'class-wpfactory-wc-custom-emails-settings-scheduled.php';
		do_action( 'wpfactory_wc_custom_emails_settings_sections' );

		// Cards
		add_action( 'woocommerce_admin_field_wpfactory_wc_ce_card_start', array( $this, 'output_card_start' ) );
		add_action( 'woocommerce_admin_field_wpfactory_wc_ce_card_end', array( $this, 'output_card_end' ) );
		add_action( 'woocommerce_admin_field_wpfactory_wc_ce_emails', array( $this, 'output_emails' ) );
		add_action( 'woocommerce_admin_field_wpfactory_wc_ce_html', array( $this, 'output_html' ) );

	}

	/**
	 * The sections are tabs in the header.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 */
	function output_sections() {}

	/**
	 * Print each settings section as a card. The settings themselves are not changed.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 */
	function output() {
		global $current_section, $hide_save_button;
		$fields    = array();
		$is_listed = false;
		$settings  = $this->get_settings();
		if ( 'scheduled' === $current_section ) {
			// A list only: nothing to save or to reset
			$settings         = array_slice( $settings, 0, -3 );
			$hide_save_button = true; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound, WordPress.WP.GlobalVariablesOverride.Prohibited
		}
		foreach ( $settings as $field ) {
			if ( 0 === strpos( ( $field['id'] ?? '' ), 'alg_wc_custom_emails_titles[' ) ) {
				// Part of the list of emails
				continue;
			}
			if ( 'title' === $field['type'] ) {
				$fields[] = array( 'type' => 'wpfactory_wc_ce_card_start' );
			}
			if ( ! $is_listed && 'alg_wc_custom_emails_total' === ( $field['id'] ?? '' ) ) {
				$fields[]  = array( 'type' => 'wpfactory_wc_ce_emails' );
				$is_listed = true;
			}
			$fields[] = $field;
			if ( 'sectionend' === $field['type'] ) {
				$fields[] = array( 'type' => 'wpfactory_wc_ce_card_end' );
			}
		}
		$pro_box = WPFactory_WC_Custom_Emails_Admin_Page::get_pro_box();
		echo '<div class="wpfactory-wc-ce' . ( '' !== $pro_box ? ' has-side' : '' ) . '"><div class="wpfactory-wc-ce-columns"><div class="wpfactory-wc-ce-main">';
		WC_Admin_Settings::output_fields( $fields );
		echo '</div>' . ( '' !== $pro_box ? '<div class="wpfactory-wc-ce-side">' . wp_kses_post( $pro_box ) . '</div>' : '' ) . '</div></div>';
	}

	/**
	 * Output card start.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 */
	function output_card_start() {
		echo '<div class="wpfactory-wc-ce-card">';
	}

	/**
	 * Output card end.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 */
	function output_card_end() {
		echo '</div>';
	}

	/**
	 * Output HTML in the full width of a card.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 *
	 * @param   array $field Field, `callback` returns escaped HTML.
	 */
	function output_html( $field ) {
		echo '<tr><td class="wpfactory-wc-ce-wide" colspan="2">' . call_user_func( $field['callback'] ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Output the list of emails.
	 *
	 * The names of the title fields are the same as they were when each title was a separate field.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 */
	function output_emails() {
		$settings = wpfactory_wc_custom_emails()->core->email_settings;
		?>
		<tr><td class="wpfactory-wc-ce-wide" colspan="2">
			<table class="wpfactory-wc-ce-list">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Admin title', 'custom-emails-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Status', 'custom-emails-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Sent on', 'custom-emails-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Recipients', 'custom-emails-for-woocommerce' ); ?></th>
						<th></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( WC()->mailer()->get_emails() as $email ) : ?>
						<?php
						if ( ! is_a( $email, 'WPFactory_WC_Custom_Email' ) ) {
							continue;
						}
						$id        = (int) $email->wpfactory_wc_ce_id;
						$triggers  = $settings->get_trigger_titles( array_filter( (array) $email->get_option( 'trigger' ) ) );
						$recipient = $email->get_option( 'recipient' );
						$recipient = ( '' !== (string) $recipient ? str_replace( '%customer%', __( 'Customer', 'custom-emails-for-woocommerce' ), $recipient ) : get_option( 'admin_email' ) );
						?>
						<tr>
							<td class="is-title">
								<input
									type="text"
									name="alg_wc_custom_emails_titles[<?php echo esc_attr( $id ); ?>]"
									id="alg_wc_custom_emails_titles[<?php echo esc_attr( $id ); ?>]"
									value="<?php echo esc_attr( $settings->get_title( $id ) ); ?>"
									aria-label="<?php echo esc_attr( sprintf( /* Translators: %d: Email ID. */ __( 'Admin title #%d', 'custom-emails-for-woocommerce' ), $id ) ); ?>"
								>
							</td>
							<td data-label="<?php esc_attr_e( 'Status', 'custom-emails-for-woocommerce' ); ?>">
								<?php if ( $email->is_enabled() ) : ?>
									<span class="wpfactory-wc-ce-pill is-on"><?php esc_html_e( 'On', 'custom-emails-for-woocommerce' ); ?></span>
								<?php else : ?>
									<span class="wpfactory-wc-ce-pill"><?php esc_html_e( 'Off', 'custom-emails-for-woocommerce' ); ?></span>
								<?php endif; ?>
							</td>
							<td data-label="<?php esc_attr_e( 'Sent on', 'custom-emails-for-woocommerce' ); ?>">
								<?php echo esc_html( $triggers ? implode( ', ', array_slice( $triggers, 0, 3 ) ) . ( count( $triggers ) > 3 ? ' +' . ( count( $triggers ) - 3 ) : '' ) : __( 'By hand', 'custom-emails-for-woocommerce' ) ); ?>
							</td>
							<td data-label="<?php esc_attr_e( 'Recipients', 'custom-emails-for-woocommerce' ); ?>"><?php echo esc_html( $recipient ); ?></td>
							<td class="is-actions">
								<a class="button" href="<?php echo esc_url( WPFactory_WC_Custom_Emails_Admin_Page::get_email_url( $id ) ); ?>"><?php esc_html_e( 'Edit', 'custom-emails-for-woocommerce' ); ?></a>
								<?php do_action( 'wpfactory_wc_custom_emails_row_actions', $id ); ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php do_action( 'wpfactory_wc_custom_emails_after_list' ); ?>
		</td></tr>
		<?php
	}

	/**
	 * get_settings.
	 *
	 * @version 4.0.0
	 * @since   1.0.0
	 */
	function get_settings() {
		global $current_section;
		return array_merge(
			apply_filters( 'woocommerce_get_settings_' . $this->id . '_' . $current_section, array() ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
			array(
				array(
					'title'    => __( 'Reset Settings', 'custom-emails-for-woocommerce' ),
					'type'     => 'title',
					'id'       => $this->id . '_' . $current_section . '_reset_options',
				),
				array(
					'title'    => __( 'Reset section settings', 'custom-emails-for-woocommerce' ),
					'desc'     => '<strong>' . __( 'Reset', 'custom-emails-for-woocommerce' ) . '</strong>',
					'desc_tip' => __( 'Check the box and save changes to reset.', 'custom-emails-for-woocommerce' ) . ' ' .
						__( 'Your emails, their number and their titles stay.', 'custom-emails-for-woocommerce' ),
					'id'       => $this->id . '_' . $current_section . '_reset',
					'default'  => 'no',
					'type'     => 'checkbox',
				),
				array(
					'type'     => 'sectionend',
					'id'       => $this->id . '_' . $current_section . '_reset_options',
				),
			)
		);
	}

	/**
	 * maybe_reset_settings.
	 *
	 * @version 4.0.0
	 * @since   1.0.0
	 */
	function maybe_reset_settings() {
		global $current_section;
		if ( 'yes' === get_option( $this->id . '_' . $current_section . '_reset', 'no' ) ) {
			$keep = array(
				'alg_wc_custom_emails_total',    // Would turn emails off
				'alg_wc_custom_emails_titles',
				'alg_wc_custom_emails_improved', // Would bring back the old sending rules in new stores
			);
			foreach ( $this->get_settings() as $value ) {
				if ( isset( $value['id'] ) ) {
					$id = explode( '[', $value['id'] );
					if ( ! in_array( $id[0], $keep, true ) ) {
						delete_option( $id[0] );
					}
				}
			}
			add_action(
				'admin_notices',
				array( $this, 'admin_notices_settings_reset_success' ),
				PHP_INT_MAX
			);
		}
	}

	/**
	 * admin_notices_settings_reset_success.
	 *
	 * @version 1.4.1
	 * @since   1.0.0
	 */
	function admin_notices_settings_reset_success() {
		echo '<div class="notice notice-success is-dismissible"><p><strong>' .
			esc_html__( 'Your settings have been reset.', 'custom-emails-for-woocommerce' ) .
		'</strong></p></div>';
	}

	/**
	 * save.
	 *
	 * @version 3.7.3
	 * @since   1.0.0
	 */
	function save() {
		parent::save();
		$this->maybe_reset_settings();
		do_action( 'wpfactory_wc_custom_emails_settings_saved' );
	}

}

endif;

return new WPFactory_WC_Custom_Emails_Settings();
