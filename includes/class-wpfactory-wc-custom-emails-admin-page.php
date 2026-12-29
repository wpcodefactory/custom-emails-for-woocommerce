<?php
/**
 * Custom Emails for WooCommerce - Admin Page Class
 *
 * The bar at the top, styles and Pro notes. Shared by the settings tab and the settings page of each email.
 *
 * @version 4.0.0
 * @since   4.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Custom_Emails
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WPFactory_WC_Custom_Emails_Admin_Page' ) ) :

	/**
	 * WPFactory_WC_Custom_Emails_Admin_Page class.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 */
	class WPFactory_WC_Custom_Emails_Admin_Page {

		/**
		 * Constructor.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public function __construct() {
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
			add_action( 'all_admin_notices', array( $this, 'output_header' ), 0 );
		}

		/**
		 * Which page of the plugin is open?
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @return string `tab`, `email` or empty.
		 */
		public static function get_page() {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended
			if ( ! isset( $_GET['page'], $_GET['tab'] ) || 'wc-settings' !== $_GET['page'] ) {
				return '';
			}
			if ( 'wpfactory_wc_custom_emails' === $_GET['tab'] ) {
				return 'tab';
			}
			$section = ( isset( $_GET['section'] ) ? sanitize_text_field( wp_unslash( $_GET['section'] ) ) : '' );
			return ( 'email' === $_GET['tab'] && preg_match( '/^wpfactory_wc_custom_email(_\d+)?$/', $section ) ? 'email' : '' );
			// phpcs:enable WordPress.Security.NonceVerification.Recommended
		}

		/**
		 * Get URL of a section of the settings tab.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param string $section Section.
		 *
		 * @return string
		 */
		public static function get_url( $section = '' ) {
			return admin_url( 'admin.php?page=wc-settings&tab=wpfactory_wc_custom_emails' . ( '' !== $section ? '&section=' . $section : '' ) );
		}

		/**
		 * Get URL of the settings page of an email.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param int $email_id Email ID.
		 *
		 * @return string
		 */
		public static function get_email_url( $email_id ) {
			return admin_url( 'admin.php?page=wc-settings&tab=email&section=wpfactory_wc_custom_email' . ( $email_id > 1 ? '_' . $email_id : '' ) );
		}

		/**
		 * Get file version. Caches must not serve an older file.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param string $file File.
		 *
		 * @return string
		 */
		public static function get_file_version( $file ) {
			return wpfactory_wc_custom_emails()->version . '.' . filemtime( wpfactory_wc_custom_emails()->plugin_path() . $file );
		}

		/**
		 * Enqueue.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param string $hook Page.
		 */
		public function enqueue( $hook ) {
			if ( 'woocommerce_page_wc-settings' !== $hook || '' === self::get_page() ) {
				return;
			}
			$css = '/assets/css/wpfactory-wc-custom-emails-admin.css';
			$js  = '/assets/js/wpfactory-wc-custom-emails-admin.js';
			wp_enqueue_style( 'wpfactory-wc-custom-emails-admin', wpfactory_wc_custom_emails()->plugin_url() . $css, array(), self::get_file_version( $css ) );
			wp_enqueue_script( 'wpfactory-wc-custom-emails-admin', wpfactory_wc_custom_emails()->plugin_url() . $js, array( 'jquery' ), self::get_file_version( $js ), true );
			wp_localize_script(
				'wpfactory-wc-custom-emails-admin',
				'wpfactoryWCCustomEmailsAdmin',
				apply_filters(
					'wpfactory_wc_custom_emails_admin_js_data',
					array(
						'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
						'nonce'         => wp_create_nonce( 'wpfactory_wc_ce_tools' ),
						'confirmDelete' => __( 'All settings of this plugin and all your custom emails will be deleted. There is no undo. Continue?', 'custom-emails-for-woocommerce' ),
						'confirmReset'  => __( 'The settings on this page will go back to their defaults. There is no undo. Continue?', 'custom-emails-for-woocommerce' ),
						'confirmCopy'   => __( 'The settings of this email will be replaced. There is no undo. Continue?', 'custom-emails-for-woocommerce' ),
						'confirmReady'  => __( 'The trigger, recipients, subject, heading and text in this form will be replaced. Nothing is saved until you click "Save changes". Continue?', 'custom-emails-for-woocommerce' ),
						'confirmAI'     => __( 'The subject, heading and text in this form will be replaced. Nothing is saved until you click "Save changes". Continue?', 'custom-emails-for-woocommerce' ),
						/* Translators: %s: List of gaps, e.g., "(your opening hours), (your phone number)". */
						'confirmGaps'   => __( 'The email still has gaps that everyone who gets it would see: %s. Save anyway?', 'custom-emails-for-woocommerce' ),
						'working'       => __( 'Working on it...', 'custom-emails-for-woocommerce' ),
						'resetIds'      => array( 'wpfactory_wc_custom_emails__reset', 'wpfactory_wc_custom_emails_log_reset' ),
						'error'         => __( 'Something went wrong. Please try again.', 'custom-emails-for-woocommerce' ),
						'noTrigger'     => __( 'The trigger of this email is in a group that is turned off. Turn it on under Custom Emails > General > Enabled triggers groups.', 'custom-emails-for-woocommerce' ),
						'readyEmails'   => ( 'email' === self::get_page() ? wpfactory_wc_custom_emails()->core->ready_emails->get_js_data() : array() ),
					)
				)
			);
		}

		/**
		 * Output the bar at the top: logo, name, version, links and sections.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public function output_header() {
			$page = self::get_page();
			if ( '' === $page ) {
				return;
			}
			$this->remove_library_title();
			$sections = apply_filters( 'woocommerce_get_sections_wpfactory_wc_custom_emails', array() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
			$current  = ( 'tab' === $page && isset( $_GET['section'] ) ? sanitize_title( wp_unslash( $_GET['section'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			?>
			<?php // The last class is for the scroll script of the WPFactory admin menu library. ?>
			<div class="wpfactory-wc-ce-header wpfam-woocommerce-layout__header">
				<div class="wpfactory-wc-ce-header__top">
					<img src="<?php echo esc_url( wpfactory_wc_custom_emails()->plugin_url() . '/assets/images/icon.svg' ); ?>" alt="" width="40" height="40">
					<div class="wpfactory-wc-ce-header__name">
						<h1><?php esc_html_e( 'Additional Custom Emails & Recipients for WooCommerce', 'custom-emails-for-woocommerce' ); ?></h1>
						<span>
							<?php
							/* Translators: %s: Version number. */
							echo esc_html( sprintf( __( 'Version %s', 'custom-emails-for-woocommerce' ), wpfactory_wc_custom_emails()->version ) );
							?>
						</span>
					</div>
					<div class="wpfactory-wc-ce-header__links">
						<a href="https://wpfactory.com/docs/additional-custom-emails-recipients/" target="_blank"><?php esc_html_e( 'Documentation', 'custom-emails-for-woocommerce' ); ?></a>
						<a href="https://wpfactory.com/contact-us/" target="_blank"><?php esc_html_e( 'Support', 'custom-emails-for-woocommerce' ); ?></a>
					</div>
				</div>
				<nav class="wpfactory-wc-ce-header__tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'custom-emails-for-woocommerce' ); ?>">
					<?php foreach ( $sections as $id => $label ) : ?>
						<?php $is_current = ( (string) $id === $current ); ?>
						<a href="<?php echo esc_url( self::get_url( $id ) ); ?>"<?php echo ( $is_current ? ' class="current"' . ( 'tab' === $page ? ' aria-current="page"' : '' ) : '' ); ?>><?php echo esc_html( $label ); ?></a>
					<?php endforeach; ?>
				</nav>
			</div>
			<?php
		}

		/**
		 * Remove the logo and title that the WPFactory admin menu library prints. For the plugin's pages only.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public function remove_library_title() {
			global $wp_filter;
			if ( empty( $wp_filter['all_admin_notices'] ) ) {
				return;
			}
			foreach ( $wp_filter['all_admin_notices']->callbacks as $priority => $callbacks ) {
				foreach ( $callbacks as $callback ) {
					$function = $callback['function'];
					if (
						is_array( $function ) &&
						is_a( $function[0], 'WPFactory\\WPFactory_Admin_Menu\\WC_Settings_Menu_Item_Swapper' ) &&
						'add_page_title' === $function[1]
					) {
						remove_action( 'all_admin_notices', $function, $priority );
					}
				}
			}
		}

		/**
		 * Get "Do more with Pro" box. Empty in the Pro version.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @return string
		 */
		public static function get_pro_box() {
			$features = array(
				__( 'As many custom emails as you need', 'custom-emails-for-woocommerce' ),
				__( 'A list of sent, waiting and blocked emails, with the reason', 'custom-emails-for-woocommerce' ),
				__( 'Send an email again, or send a waiting one now', 'custom-emails-for-woocommerce' ),
				__( 'Copy the settings of one email to another', 'custom-emails-for-woocommerce' ),
			);
			return apply_filters(
				'wpfactory_wc_custom_emails_admin_settings',
				'<div class="wpfactory-wc-ce-card wpfactory-wc-ce-pro-box">' .
					'<h2>' . esc_html__( 'Do more with Pro', 'custom-emails-for-woocommerce' ) . '</h2>' .
					'<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $features ) ) . '</li></ul>' .
					'<a class="button button-primary" target="_blank" href="https://wpfactory.com/item/custom-emails-for-woocommerce/">' . esc_html__( 'Get the Pro version', 'custom-emails-for-woocommerce' ) . '</a>' .
				'</div>'
			);
		}
	}

endif;

return new WPFactory_WC_Custom_Emails_Admin_Page();
