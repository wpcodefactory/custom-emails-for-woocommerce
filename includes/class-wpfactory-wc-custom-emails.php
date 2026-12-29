<?php
/**
 * Custom Emails for WooCommerce - Main Class
 *
 * @version 3.7.5
 * @since   1.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Custom_Emails
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WPFactory_WC_Custom_Emails' ) ) :

	/**
	 * WPFactory_WC_Custom_Emails class.
	 *
	 * @version 3.7.5
	 * @since   1.0.0
	 */
	final class WPFactory_WC_Custom_Emails {

		/**
		 * Plugin version.
		 *
		 * @version 3.7.3
		 * @since   1.0.0
		 *
		 * @var string
		 */
		public $version = WPFACTORY_WC_CUSTOM_EMAILS_VERSION;

		/**
		 * Core.
		 *
		 * @version 2.1.0
		 * @since   1.0.0
		 *
		 * @var WPFactory_WC_Custom_Emails_Core
		 */
		public $core;

		/**
		 * Admin core.
		 *
		 * @version 2.1.0
		 * @since   1.0.0
		 *
		 * @var WPFactory_WC_Custom_Emails_Admin
		 */
		public $admin_core;

		/**
		 * The single instance of the class.
		 *
		 * @version 3.7.5
		 * @since   1.0.0
		 *
		 * @var WPFactory_WC_Custom_Emails
		 */
		protected static $instance = null;

		/**
		 * Main WPFactory_WC_Custom_Emails Instance.
		 *
		 * Ensures only one instance of WPFactory_WC_Custom_Emails is loaded or can be loaded.
		 *
		 * @version 3.7.5
		 * @since   1.0.0
		 *
		 * @static
		 *
		 * @return WPFactory_WC_Custom_Emails
		 */
		public static function instance() {
			if ( is_null( self::$instance ) ) {
				self::$instance = new self();
			}
			return self::$instance;
		}

		/**
		 * WPFactory_WC_Custom_Emails Constructor.
		 *
		 * @version 4.0.0
		 * @since   1.0.0
		 *
		 * @access public
		 */
		public function __construct() {
			// Check for active WooCommerce plugin.
			if ( ! function_exists( 'WC' ) ) {
				return;
			}

			// Load libs. The AI library answers a REST request when the site is connected, i.e., not only in admin.
			require_once plugin_dir_path( WPFACTORY_WC_CUSTOM_EMAILS_FILE ) . 'vendor/autoload.php';

			// Declare compatibility with custom order tables for WooCommerce.
			add_action( 'before_woocommerce_init', array( $this, 'wc_declare_compatibility' ) );

			// Pro.
			if ( 'custom-emails-for-woocommerce-pro.php' === basename( WPFACTORY_WC_CUSTOM_EMAILS_FILE ) ) {
				require_once plugin_dir_path( __FILE__ ) . 'pro/class-wpfactory-wc-custom-emails-pro.php';
			}

			// Include required files.
			$this->includes();

			// Admin.
			if ( is_admin() ) {
				$this->admin();
			}
		}

		/**
		 * WC declare compatibility.
		 *
		 * @version 3.7.3
		 * @since   2.2.3
		 *
		 * @see https://developer.woocommerce.com/docs/features/high-performance-order-storage/recipe-book/
		 */
		public function wc_declare_compatibility() {
			if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
				$files = (
					defined( 'WPFACTORY_WC_CUSTOM_EMAILS_FILE_FREE' ) ?
					array( WPFACTORY_WC_CUSTOM_EMAILS_FILE, WPFACTORY_WC_CUSTOM_EMAILS_FILE_FREE ) :
					array( WPFACTORY_WC_CUSTOM_EMAILS_FILE )
				);
				foreach ( $files as $file ) {
					\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
						'custom_order_tables',
						$file,
						true
					);
				}
			}
		}

		/**
		 * Includes.
		 *
		 * @version 3.7.3
		 * @since   1.0.0
		 */
		public function includes() {
			require_once plugin_dir_path( __FILE__ ) . 'wpfactory-wc-custom-emails-functions.php';
			$this->core = require_once plugin_dir_path( __FILE__ ) . 'class-wpfactory-wc-custom-emails-core.php';
		}

		/**
		 * Admin.
		 *
		 * @version 4.0.0
		 * @since   1.0.0
		 */
		public function admin() {
			// Admin page.
			require_once plugin_dir_path( __FILE__ ) . 'class-wpfactory-wc-custom-emails-admin-page.php';

			// Admin core.
			$this->admin_core = require_once plugin_dir_path( __FILE__ ) . 'class-wpfactory-wc-custom-emails-admin.php';

			// Action links.
			add_filter( 'plugin_action_links_' . plugin_basename( WPFACTORY_WC_CUSTOM_EMAILS_FILE ), array( $this, 'action_links' ) );

			// "Recommendations" page.
			add_action( 'init', array( $this, 'add_cross_selling_library' ) );

			// WC Settings tab as WPFactory submenu item.
			add_action( 'init', array( $this, 'move_wc_settings_tab_to_wpfactory_menu' ) );

			// Settings.
			add_filter( 'woocommerce_get_settings_pages', array( $this, 'add_woocommerce_settings_tab' ) );

			// Version update.
			if ( get_option( 'alg_wc_custom_emails_version', '' ) !== $this->version ) {
				add_action( 'admin_init', array( $this, 'version_updated' ) );
			}
		}

		/**
		 * Action links.
		 *
		 * @version 3.7.3
		 * @since   1.0.0
		 *
		 * @param mixed $links Plugin action links.
		 *
		 * @return array Modified plugin action links.
		 */
		public function action_links( $links ) {
			$custom_links = array();

			$custom_links[] = '<a href="' . admin_url( 'admin.php?page=wc-settings&tab=wpfactory_wc_custom_emails' ) . '">' .
				__( 'Settings', 'custom-emails-for-woocommerce' ) .
			'</a>';

			if ( 'custom-emails-for-woocommerce.php' === basename( WPFACTORY_WC_CUSTOM_EMAILS_FILE ) ) {
				$custom_links[] = '<a target="_blank" style="font-weight: bold; color: green;" href="https://wpfactory.com/item/custom-emails-for-woocommerce/">' .
					__( 'Go Pro', 'custom-emails-for-woocommerce' ) .
				'</a>';
			}

			return array_merge( $custom_links, $links );
		}

		/**
		 * Add cross selling library.
		 *
		 * @version 3.7.3
		 * @since   3.4.0
		 */
		public function add_cross_selling_library() {
			if ( ! class_exists( '\WPFactory\WPFactory_Cross_Selling\WPFactory_Cross_Selling' ) ) {
				return;
			}

			$cross_selling = new \WPFactory\WPFactory_Cross_Selling\WPFactory_Cross_Selling();
			$cross_selling->setup( array( 'plugin_file_path' => WPFACTORY_WC_CUSTOM_EMAILS_FILE ) );
			$cross_selling->init();
		}

		/**
		 * Move WC settings tab to WPFactory menu.
		 *
		 * @version 3.7.3
		 * @since   3.4.0
		 */
		public function move_wc_settings_tab_to_wpfactory_menu() {
			if ( ! class_exists( '\WPFactory\WPFactory_Admin_Menu\WPFactory_Admin_Menu' ) ) {
				return;
			}

			$wpfactory_admin_menu = \WPFactory\WPFactory_Admin_Menu\WPFactory_Admin_Menu::get_instance();

			if ( ! method_exists( $wpfactory_admin_menu, 'move_wc_settings_tab_to_wpfactory_menu' ) ) {
				return;
			}

			$wpfactory_admin_menu->move_wc_settings_tab_to_wpfactory_menu(
				array(
					'wc_settings_tab_id' => 'wpfactory_wc_custom_emails',
					'menu_title'         => __( 'Custom Emails', 'custom-emails-for-woocommerce' ),
					'page_title'         => __( 'Additional Custom Emails & Recipients for WooCommerce', 'custom-emails-for-woocommerce' ),
					'plugin_icon'        => array(
						'get_url_method'    => 'wporg_plugins_api',
						'wporg_plugin_slug' => 'custom-emails-for-woocommerce',
					),
				)
			);
		}

		/**
		 * Add WooCommerce settings tab.
		 *
		 * @version 3.7.3
		 * @since   1.0.0
		 *
		 * @param array $settings WooCommerce settings array.
		 *
		 * @return array Modified WooCommerce settings array.
		 */
		public function add_woocommerce_settings_tab( $settings ) {
			$settings[] = require_once plugin_dir_path( __FILE__ ) . 'settings/class-wpfactory-wc-custom-emails-settings.php';
			return $settings;
		}

		/**
		 * Version updated.
		 *
		 * @version 4.0.0
		 * @since   1.0.0
		 */
		public function version_updated() {
			if (
				'' === get_option( 'alg_wc_custom_emails_version', '' ) &&
				false === get_option( 'alg_wc_custom_emails_improved', false ) &&
				false === get_option( 'woocommerce_alg_wc_custom_settings', false ) &&
				false === get_option( 'alg_wc_custom_emails_total', false )
			) {
				// New store.
				update_option( 'alg_wc_custom_emails_improved', 'yes' );
			}
			update_option( 'alg_wc_custom_emails_version', $this->version );
		}

		/**
		 * Plugin URL.
		 *
		 * @version 3.7.3
		 * @since   1.0.0
		 *
		 * @return string
		 */
		public function plugin_url() {
			return untrailingslashit( plugin_dir_url( WPFACTORY_WC_CUSTOM_EMAILS_FILE ) );
		}

		/**
		 * Plugin path.
		 *
		 * @version 3.7.3
		 * @since   1.0.0
		 *
		 * @return string
		 */
		public function plugin_path() {
			return untrailingslashit( plugin_dir_path( WPFACTORY_WC_CUSTOM_EMAILS_FILE ) );
		}
	}

endif;
