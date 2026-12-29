<?php
/**
 * Custom Emails for WooCommerce - Core Class
 *
 * @version 4.0.0
 * @since   1.0.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WPFactory_WC_Custom_Emails_Core' ) ) :

class WPFactory_WC_Custom_Emails_Core {

	/**
	 * do_debug.
	 *
	 * @version 2.1.0
	 * @since   1.0.0
	 */
	public $do_debug;

	/**
	 * email_settings.
	 *
	 * @version 2.1.0
	 * @since   1.0.0
	 */
	public $email_settings;

	/**
	 * shortcodes.
	 *
	 * @version 2.1.0
	 * @since   1.0.0
	 */
	public $shortcodes;

	/**
	 * general_shortcodes.
	 *
	 * @version 3.1.2
	 * @since   3.1.2
	 */
	public $general_shortcodes;

	/**
	 * ready_emails.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 */
	public $ready_emails;

	/**
	 * tools.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 */
	public $tools;

	/**
	 * ai.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 */
	public $ai;

	/**
	 * log.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 */
	public $log;

	/**
	 * Constructor.
	 *
	 * @version 4.0.0
	 * @since   1.0.0
	 *
	 * @todo    (feature) option to conditionally disable some standard WC emails (e.g., "order completed" email, etc.)?
	 */
	function __construct() {

		// Properties
		$this->do_debug           = ( 'yes' === get_option( 'alg_wc_custom_emails_debug_enabled', 'no' ) );
		$this->email_settings     = require_once plugin_dir_path( __FILE__ ) . 'settings/email/class-wpfactory-wc-custom-email-settings.php';
		$this->shortcodes         = require_once plugin_dir_path( __FILE__ ) . 'shortcodes/class-wpfactory-wc-custom-emails-shortcodes.php';
		$this->general_shortcodes = require_once plugin_dir_path( __FILE__ ) . 'shortcodes/class-wpfactory-wc-custom-emails-shortcodes-general.php';

		$this->ai                 = require_once plugin_dir_path( __FILE__ ) . 'class-wpfactory-wc-custom-emails-ai.php';
		if ( is_admin() ) {
			$this->ready_emails   = require_once plugin_dir_path( __FILE__ ) . 'class-wpfactory-wc-custom-emails-ready-emails.php';
			$this->tools          = require_once plugin_dir_path( __FILE__ ) . 'class-wpfactory-wc-custom-emails-tools.php';
		}

		// Email classes
		add_filter(
			'woocommerce_email_classes',
			array( $this, 'add_custom_emails' )
		);

		// Email actions
		add_filter(
			'woocommerce_email_actions',
			array( $this, 'add_custom_email_trigger_actions' )
		);

		// Delayed emails
		foreach ( $this->get_scheduled_hooks() as $hook ) {
			add_action(
				$hook,
				array( $this, 'send_delayed_email' ),
				10,
				4
			);
		}

		// Templates
		add_filter(
			'woocommerce_locate_template',
			array( $this, 'locate_template' ),
			10,
			3
		);

		// User address changed
		add_action(
			'woocommerce_after_save_address_validation',
			array( $this, 'user_address_changed' ),
			10,
			4
		);

		// Product published
		add_action(
			'transition_post_status',
			array( $this, 'product_published' ),
			10,
			3
		);

		// Block-based checkout
		add_action(
			'woocommerce_store_api_checkout_order_processed',
			array( $this, 'store_api_checkout_order_processed' )
		);

		// Delete plugin data
		add_action(
			'wpfactory_wc_custom_emails_settings_saved',
			array( $this, 'maybe_delete_plugin_data' )
		);

		// Core loaded
		do_action( 'wpfactory_wc_custom_emails_core_loaded', $this );

	}

	/**
	 * maybe_delete_plugin_data.
	 *
	 * @version 3.6.8
	 * @since   3.6.8
	 *
	 * @todo    (v3.6.8) add admin notice?
	 */
	function maybe_delete_plugin_data() {
		if ( 'yes' === get_option( 'alg_wc_custom_emails_delete_plugin_data', 'no' ) ) {
			$this->delete_all_plugin_options();
			wp_safe_redirect( add_query_arg( array() ) );
			exit();
		}
	}

	/**
	 * delete_all_plugin_options.
	 *
	 * @version 4.0.0
	 * @since   3.6.8
	 */
	function delete_all_plugin_options() {
		global $wpdb;
		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			"
			DELETE FROM {$wpdb->prefix}options
			WHERE
				option_name = 'alg_wc_ce_trashed' OR
				option_name LIKE 'alg_wc_custom_emails_%' OR
				option_name LIKE 'woocommerce_alg_wc_custom_%'
			"
		);
		wp_cache_flush();
		do_action( 'wpfactory_wc_custom_emails_delete_data' );
	}

	/**
	 * add_to_log.
	 *
	 * @version 1.4.1
	 * @since   1.2.0
	 */
	function add_to_log( $message ) {
		if (
			function_exists( 'wc_get_logger' ) &&
			( $log = wc_get_logger() )
		) {
			$log->log(
				'info',
				esc_html( $message ),
				array( 'source' => 'custom-emails-for-woocommerce' )
			);
		}
	}

	/**
	 * debug.
	 *
	 * @version 1.2.0
	 * @since   1.2.0
	 */
	function debug( $message ) {
		if ( $this->do_debug ) {
			$this->add_to_log( $message );
		}
	}

	/**
	 * Are the sending rules of version 4.0.0 on?
	 *
	 * On in new stores. Stores that had the plugin before turn them on themselves, as they change which emails are sent.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 *
	 * @return bool
	 */
	function is_improved() {
		return ( 'yes' === get_option( 'alg_wc_custom_emails_improved', 'no' ) );
	}

	/**
	 * New order from the block-based checkout.
	 *
	 * Runs when the order is placed. The order is the same after a failed payment, and it must not be announced again.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 *
	 * @param WC_Order $order Order.
	 */
	function store_api_checkout_order_processed( $order ) {
		if ( 'store-api' !== $order->get_created_via() || $order->get_meta( '_wpfactory_wc_ce_new_order' ) ) {
			return;
		}
		$order->update_meta_data( '_wpfactory_wc_ce_new_order', '1' );
		$order->save_meta_data();
		do_action( 'alg_wc_ce_store_api_checkout_update_order', $order ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
	}

	/**
	 * user_address_changed.
	 *
	 * @version 3.7.3
	 * @since   2.9.3
	 *
	 * @see     https://github.com/woocommerce/woocommerce/blob/8.6.1/plugins/woocommerce/includes/class-wc-form-handler.php#L200
	 *
	 * @todo    (dev) run this only if `alg_wc_ce_user_address_changed` is in `$email->get_option( 'trigger' )` for at least one of the emails?
	 * @todo    (feature) `wpfactory_wc_ce_user_billing_address_changed` and `wpfactory_wc_ce_user_shipping_address_changed`
	 * @todo    (feature) show "changes" (with a shortcode?)
	 */
	function user_address_changed( $user_id, $address_type, $address, $customer ) {

		if ( 0 < wc_notice_count( 'error' ) ) {
			return;
		}

		$data_changes = ( $customer ? $customer->get_changes() : false );
		if ( ! empty( $data_changes ) ) {
			do_action( 'alg_wc_ce_user_address_changed', $user_id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		}

	}

	/**
	 * product_published.
	 *
	 * @version 3.7.3
	 * @since   2.6.0
	 *
	 * @see     https://developer.wordpress.org/reference/hooks/transition_post_status/
	 *
	 * @todo    (dev) run this only if `alg_wc_ce_product_published` is in `$email->get_option( 'trigger' )` for at least one of the emails?
	 */
	function product_published( $new_status, $old_status, $post ) {
		if (
			'product' === $post->post_type &&
			'publish' === $new_status &&
			'publish' !== $old_status
		) {
			do_action( 'alg_wc_ce_product_published', $post->ID ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		}
	}

	/**
	 * locate_template.
	 *
	 * @version 3.7.3
	 * @since   2.4.0
	 */
	function locate_template( $template, $template_name, $template_path ) {
		if (
			in_array(
				$template_name,
				array(
					'emails/wpfactory-wc-custom-email.php',
					'emails/plain/wpfactory-wc-custom-email.php'
				)
			) &&
			! file_exists( $template )
		) {
			return wpfactory_wc_custom_emails()->plugin_path() . '/templates/' . $template_name;
		}
		return $template;
	}

	/**
	 * get_base_dir.
	 *
	 * E.g., for attachments.
	 *
	 * @version 3.7.3
	 * @since   2.2.7
	 */
	function get_base_dir() {
		$option = get_option( 'alg_wc_custom_emails_base_dir', 'abspath' );
		switch ( $option ) {
			case 'wp_upload_dir':
				$dir = wp_upload_dir();
				$res = $dir['basedir'];
				break;
			default: // 'abspath'
				$res = ABSPATH;
		}
		return apply_filters( 'wpfactory_wc_custom_emails_base_dir', trailingslashit( $res ) );
	}

	/**
	 * get_base_dir_example.
	 *
	 * Used in the settings.
	 *
	 * @version 2.2.7
	 * @since   2.2.7
	 */
	function get_base_dir_example() {
		$option = get_option( 'alg_wc_custom_emails_base_dir', 'abspath' );
		switch ( $option ) {
			case 'wp_upload_dir':
				return 'example.pdf';
			default: // 'abspath'
				return 'wp-content/uploads/example.pdf';
		}
	}

	/**
	 * send_delayed_email.
	 *
	 * @version 4.0.0
	 * @since   1.3.0
	 *
	 * @todo    (dev) better debug info
	 */
	function send_delayed_email( $email, $object_id, $type = '', $order_id = 0 ) {
		$this->debug(
			sprintf(
				/* Translators: %s: Email class name. */
				esc_html__( '%s: Sending delayed email.', 'custom-emails-for-woocommerce' ),
				$email
			)
		);

		if ( 0 === strpos( $email, 'Alg_WC_Custom_Email' ) ) {
			/**
			 * @deprecated since 3.7.3, use `WPFactory_WC_Custom_Email`
			 */
			$email = str_replace(
				'Alg_WC_Custom_Email',
				'WPFactory_WC_Custom_Email',
				$email
			);
		}

		if ( '' === $type ) {
			// Scheduled before version 4.0.0: the type was not saved
			$emails = WC()->mailer()->emails;
			if (
				isset( $emails[ $email ] ) &&
				is_callable( array( $emails[ $email ], 'wpfactory_wc_ce_get_type' ) ) &&
				'user' === $emails[ $email ]->wpfactory_wc_ce_get_type()
			) {
				$type = 'user';
			}
		}

		return $this->send_email(
			$email,
			$object_id,
			__( 'delayed', 'custom-emails-for-woocommerce' ),
			$type,
			$order_id
		);
	}

	/**
	 * Get hooks of the delayed emails.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 *
	 * @return array
	 */
	function get_scheduled_hooks() {
		return array(
			'wpfactory_wc_custom_emails_send_email',
			'alg_wc_custom_emails_send_email', // Emails that were scheduled before version 3.7.3
		);
	}

	/**
	 * Get delayed emails that are not sent yet.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 *
	 * @return array
	 */
	function get_scheduled_emails() {
		$jobs = array();

		// WP Cron
		foreach ( (array) _get_cron_array() as $timestamp => $cron ) {
			foreach ( $this->get_scheduled_hooks() as $hook ) {
				foreach ( ( $cron[ $hook ] ?? array() ) as $event ) {
					$jobs[] = array(
						'scheduler' => 'wp_cron',
						'hook'      => $hook,
						'time'      => $timestamp,
						'args'      => array_values( $event['args'] ),
						'action_id' => 0,
					);
				}
			}
		}

		// Action Scheduler
		if ( function_exists( 'as_get_scheduled_actions' ) ) {
			foreach ( $this->get_scheduled_hooks() as $hook ) {
				$actions = as_get_scheduled_actions( array(
					'hook'     => $hook,
					'per_page' => -1,
					'status'   => ActionScheduler_Store::STATUS_PENDING,
				) );
				foreach ( $actions as $action_id => $action ) {
					$date   = $action->get_schedule()->get_date();
					$jobs[] = array(
						'scheduler' => 'as',
						'hook'      => $hook,
						'time'      => ( $date ? $date->getTimestamp() : 0 ),
						'args'      => array_values( $action->get_args() ),
						'action_id' => $action_id,
					);
				}
			}
		}

		// Result
		$result = array();
		foreach ( $jobs as $job ) {
			if ( count( $job['args'] ) < 2 || ! is_string( $job['args'][0] ) ) {
				continue;
			}
			$job['class']     = str_replace( 'Alg_WC_Custom_Email', 'WPFactory_WC_Custom_Email', $job['args'][0] );
			$job['email_id']  = max( 1, (int) str_replace( 'WPFactory_WC_Custom_Email_', '', $job['class'] ) );
			$job['object_id'] = ( is_scalar( $job['args'][1] ) ? $job['args'][1] : 0 );
			$job['type']      = ( $job['args'][2] ?? '' );
			$job['order_id']  = absint( $job['args'][3] ?? 0 );
			$job['key']       = md5( wp_json_encode( array( $job['scheduler'], $job['hook'], $job['time'], $job['args'], $job['action_id'] ) ) );
			$result[]         = $job;
		}
		usort( $result, function ( $a, $b ) {
			return $a['time'] - $b['time'];
		} );
		return $result;
	}

	/**
	 * Cancel a delayed email.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 *
	 * @param string $key Key from `get_scheduled_emails()`.
	 *
	 * @return array|false Cancelled email, or false if it is not there anymore.
	 */
	function unschedule_email( $key ) {
		foreach ( $this->get_scheduled_emails() as $job ) {
			if ( $key !== $job['key'] ) {
				continue;
			}
			if ( 'as' === $job['scheduler'] ) {
				try {
					ActionScheduler::store()->cancel_action( $job['action_id'] );
				} catch ( Exception $exception ) {
					$this->add_to_log( $exception->getMessage() );
					return false;
				}
				return $job;
			}
			return ( true === wp_unschedule_event( $job['time'], $job['hook'], $job['args'] ) ? $job : false );
		}
		return false;
	}

	/**
	 * Get text for a result of `send_email()`.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 *
	 * @param string $status Status.
	 *
	 * @return string
	 */
	function get_status_title( $status ) {
		$titles = array(
			'sent'      => __( 'Sent', 'custom-emails-for-woocommerce' ),
			'failed'    => __( 'Failed', 'custom-emails-for-woocommerce' ),
			'blocked'   => __( 'Not sent', 'custom-emails-for-woocommerce' ),
			'disabled'  => __( 'Turned off', 'custom-emails-for-woocommerce' ),
			'scheduled' => __( 'Waiting', 'custom-emails-for-woocommerce' ),
		);
		return ( $titles[ $status ] ?? $status );
	}

	/**
	 * send_email.
	 *
	 * @version 4.0.0
	 * @since   1.3.0
	 *
	 * @todo    (dev) what's with `WC()->payment_gateways()` and `WC()->shipping()`?
	 */
	function send_email( $email, $object_id, $note = '', $type = '', $order_id = 0 ) {
		WC()->payment_gateways();
		WC()->shipping();
		if ( ! empty( WC()->mailer()->emails[ $email ] ) ) {
			return WC()->mailer()->emails[ $email ]->wpfactory_wc_ce_send_email( $object_id, true, $note, $type, $order_id );
		}
		return '';
	}

	/**
	 * add_custom_email_trigger_actions.
	 *
	 * @version 3.6.0
	 * @since   1.0.0
	 *
	 * @todo    (dev) [!] maybe we need to add "Subscriptions: Renewals" here (`'woocommerce_order_status_' . $slug . '_renewal'`, `'woocommerce_order_status_' . $slug . '_to_' . $_slug . '_renewal'`)?
	 */
	function add_custom_email_trigger_actions( $email_actions ) {

		// Checkout order processed (new order)
		$email_actions[] = 'woocommerce_checkout_order_processed';
		$email_actions[] = 'alg_wc_ce_store_api_checkout_update_order';

		// Order statuses
		$order_statuses = wc_get_order_statuses();
		foreach ( $order_statuses as $id => $name ) {
			$slug = substr( $id, 3 );
			$email_actions[] = 'woocommerce_order_status_' . $slug;
			foreach ( $order_statuses as $_id => $_name ) {
				if ( $id != $_id ) {
					$_slug = substr( $_id, 3 );
					$email_actions[] = 'woocommerce_order_status_' . $slug . '_to_' . $_slug;
				}
			}
		}

		// Users
		$email_actions[] = 'woocommerce_after_save_address_validation';
		$email_actions[] = 'alg_wc_ce_user_address_changed';

		// Products
		$email_actions[] = 'alg_wc_ce_product_published';
		$email_actions[] = 'woocommerce_update_product';

		// WooCommerce Subscriptions
		$order_statuses = ( function_exists( 'wcs_get_subscription_statuses' ) ? wcs_get_subscription_statuses() : array() );
		foreach ( $order_statuses as $id => $name ) {
			$slug = substr( $id, 3 );
			$email_actions[] = 'woocommerce_subscription_status_' . $slug;
			foreach ( $order_statuses as $_id => $_name ) {
				if ( $id != $_id ) {
					$_slug = substr( $_id, 3 );
					$email_actions[] = 'woocommerce_subscription_status_' . $slug . '_to_' . $_slug;
				}
			}
		}

		// Custom triggers
		$custom_triggers = $this->get_custom_triggers();
		if ( ! empty( $custom_triggers ) ) {
			$email_actions = array_merge( $email_actions, array_keys( $custom_triggers ) );
		}

		// Final email actions
		return $email_actions;

	}

	/**
	 * add_custom_emails.
	 *
	 * @version 3.7.3
	 * @since   1.0.0
	 */
	function add_custom_emails( $emails ) {

		if ( ! class_exists( 'WPFactory_WC_Custom_Email_Order_Validator' ) ) {
			require_once plugin_dir_path( __FILE__ ) . 'classes/class-wpfactory-wc-custom-email-order-validator.php';
		}

		if ( ! class_exists( 'WPFactory_WC_Custom_Email' ) ) {
			require_once plugin_dir_path( __FILE__ ) . 'classes/class-wpfactory-wc-custom-email.php';
		}

		do_action( 'wpfactory_wc_custom_emails_before_add' );

		$emails['WPFactory_WC_Custom_Email'] = new WPFactory_WC_Custom_Email();

		return apply_filters( 'wpfactory_wc_custom_emails_add', $emails );

	}

	/**
	 * process_content.
	 *
	 * @version 4.0.0
	 * @since   1.0.0
	 */
	function process_content( $content, $placeholders, $order, $user, $product, $email ) {

		// Placeholders
		$content = str_replace( array_keys( $placeholders ), $placeholders, $content );

		// Shortcodes
		$this->shortcodes->order   = false;
		$this->shortcodes->user    = false;
		$this->shortcodes->product = false;
		$this->shortcodes->email   = false;

		if ( is_a( $email, 'WC_Email' ) ) {
			$this->shortcodes->email = $email;
		}
		if ( is_a( $order, 'WC_Order' ) ) {
			$this->shortcodes->order = $order;
		}
		if ( is_a( $user, 'WP_User' ) ) {
			$this->shortcodes->user = $user;
		}
		if ( is_a( $product, 'WC_Product' ) ) {
			$this->shortcodes->product = $product;
		}

		$added = $this->shortcodes->add_extra_shortcodes();
		$content = do_shortcode( $content );
		array_map( 'remove_shortcode', $added );

		$this->shortcodes->order   = false;
		$this->shortcodes->user    = false;
		$this->shortcodes->product = false;
		$this->shortcodes->email   = false;

		// Final content
		return $content;

	}

	/**
	 * get_trigger_groups.
	 *
	 * @version 4.0.0
	 * @since   1.5.0
	 *
	 * @todo    (dev) [!] add `subscription_status` and `subscription_status_change` to the default value || remove this option entirely?
	 * @todo    (feature) [!] `_switch_notification`
	 */
	function get_trigger_groups() {
		$groups = array(

			'order_status'                => __( 'Order status updated to', 'custom-emails-for-woocommerce' ),
			'order_status_change'         => __( 'Order status updated from to', 'custom-emails-for-woocommerce' ),
			'new_order'                   => __( 'New order', 'custom-emails-for-woocommerce' ),

			'extra'                       => __( 'Extra', 'custom-emails-for-woocommerce' ),

			'subscription_status'         => __( 'Subscriptions', 'custom-emails-for-woocommerce' ) . ': ' .
				__( 'Subscription status updated to', 'custom-emails-for-woocommerce' ),
			'subscription_status_change'  => __( 'Subscriptions', 'custom-emails-for-woocommerce' ) . ': ' .
				__( 'Subscription status updated from to', 'custom-emails-for-woocommerce' ),

			'renewal_order_status'        => __( 'Subscriptions', 'custom-emails-for-woocommerce' ) . ': ' .
				__( 'Renewal order status updated to', 'custom-emails-for-woocommerce' ),
			'renewal_order_status_change' => __( 'Subscriptions', 'custom-emails-for-woocommerce' ) . ': ' .
				__( 'Renewal order status updated from to', 'custom-emails-for-woocommerce' ),
			'renewal_new_order'           => __( 'Subscriptions', 'custom-emails-for-woocommerce' ) . ': ' .
				__( 'Renewal new order', 'custom-emails-for-woocommerce' ),

		);
		if ( ! in_array( 'renewal_new_order', (array) get_option( 'alg_wc_custom_emails_enabled_trigger_groups', array() ), true ) ) {
			// WooCommerce Subscriptions never runs these triggers: show them only to stores that have chosen the group before
			unset( $groups['renewal_new_order'] );
		}
		return $groups;
	}

	/**
	 * get_custom_triggers.
	 *
	 * @version 4.0.0
	 * @since   2.1.0
	 */
	function get_custom_triggers() {
		$res = array();
		$custom_triggers = array_map(
			'trim',
			explode(
				PHP_EOL,
				get_option( 'alg_wc_custom_emails_custom_triggers', '' )
			)
		);
		foreach ( array_filter( $custom_triggers, 'strlen' ) as $custom_trigger ) {
			$custom_trigger = array_map(
				'trim',
				explode( '|', $custom_trigger, 2 )
			);
			$res[ $custom_trigger[0] ] = ( $custom_trigger[1] ?? $custom_trigger[0] );
		}
		return $res;
	}

	/**
	 * Generate shortcode list.
	 *
	 * @version 3.7.3
	 * @since   3.1.0
	 */
	function generate_shortcode_list_html( $shortcodes = array() ) {
		$default_shortcodes = array_merge( $this->shortcodes->shortcodes ?? array(), $this->shortcodes->extra_shortcodes );

		$shortcodes = ! empty( $shortcodes ) ? $shortcodes : $default_shortcodes;

		$html = '<div class="wpfactory-wc-ce-shortcode-list">';

		$html .= '<input' .
			' type="text"' .
			' class="wpfactory-wc-ce-shortcode-search"' .
			' placeholder="' . __( 'Search for a shortcode&hellip;', 'custom-emails-for-woocommerce' ) . '"' .
		'>';

		$html .= '<ul>';

		foreach ( $shortcodes as $shortcode ) {
			$html .= sprintf(
				'<li data-shortcode="[%1$s]">[%2$s]</li>',
				esc_attr( $shortcode ),
				esc_html( $shortcode )
			);
		}

		$html .= '</ul>';

		$html .= '</div>';

		return $html;
	}

}

endif;

return new WPFactory_WC_Custom_Emails_Core();
