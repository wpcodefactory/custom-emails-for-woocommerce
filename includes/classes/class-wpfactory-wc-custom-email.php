<?php
/**
 * Custom Emails for WooCommerce - Custom Email Class
 *
 * @version 4.0.0
 * @since   1.0.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WPFactory_WC_Custom_Email' ) ) :

class WPFactory_WC_Custom_Email extends WC_Email {

	/**
	 * wpfactory_wc_ce_id.
	 *
	 * @version 3.7.3
	 * @since   2.7.1
	 */
	public $wpfactory_wc_ce_id;

	/**
	 * wpfactory_wc_ce_original_recipient.
	 *
	 * @version 3.7.3
	 * @since   2.7.1
	 */
	public $wpfactory_wc_ce_original_recipient;

	/**
	 * wpfactory_wc_ce_delay.
	 *
	 * @version 3.7.3
	 * @since   2.7.1
	 */
	public $wpfactory_wc_ce_delay;

	/**
	 * wpfactory_wc_ce_delay_unit.
	 *
	 * @version 3.7.3
	 * @since   2.7.1
	 */
	public $wpfactory_wc_ce_delay_unit;

	/**
	 * wpfactory_wc_ce_order_validator.
	 *
	 * @version 3.7.3
	 * @since   2.7.1
	 */
	public $wpfactory_wc_ce_order_validator;

	/**
	 * Recipient and placeholders before the first email, i.e., without data of an order or a customer.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 */
	public $wpfactory_wc_ce_initial = array();

	/**
	 * User and product of the current email. The order is in `object`.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 */
	public $wpfactory_wc_ce_data = array();

	/**
	 * Orders that this email was sent (or scheduled) for in the current request.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 */
	public $wpfactory_wc_ce_done = array();

	/**
	 * Is the content needed with its shortcodes?
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 */
	public $wpfactory_wc_ce_is_raw = false;

	/**
	 * Is it a preview or a test?
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 */
	public $wpfactory_wc_ce_is_test = false;

	/**
	 * What happened with the last email: `sent`, `failed`, `blocked`, `scheduled`, `disabled`.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 */
	public $wpfactory_wc_ce_status = '';

	/**
	 * Subject of the last email.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 */
	public $wpfactory_wc_ce_last_subject = '';

	/**
	 * Constructor.
	 *
	 * @version 4.0.0
	 * @since   1.0.0
	 *
	 * @see     https://woocommerce.github.io/code-reference/classes/WC-Email.html
	 */
	function __construct( $id = 1 ) {

		// `WC_Email` properties
		$this->id                 = ( 1 == $id ? 'alg_wc_custom' : "alg_wc_custom_{$id}" );
		$this->title              = wpfactory_wc_custom_emails()->core->email_settings->get_title( $id );
		$this->description        = wpfactory_wc_custom_emails()->core->email_settings->get_description( $id );
		$this->heading            = wpfactory_wc_custom_emails()->core->email_settings->get_default_heading();
		$this->subject            = wpfactory_wc_custom_emails()->core->email_settings->get_default_subject();
		$this->customer_email     = ( '%customer%' === $this->get_option( 'recipient' ) );

		// `WPFactory_WC_Custom_Email` properties
		$this->wpfactory_wc_ce_id                 = $id;
		$this->wpfactory_wc_ce_order_validator    = new WPFactory_WC_Custom_Email_Order_Validator( $this );

		// Triggers for this email
		$this->wpfactory_wc_ce_hook_triggers();

		// Call parent constructor
		parent::__construct();

		// Properties from the settings
		$this->wpfactory_wc_ce_refresh();

		// Admin actions
		add_action(
			'woocommerce_update_options_email_' . $this->id,
			array( $this, 'wpfactory_wc_ce_admin_settings_tools' )
		);

		// Stop emails
		$stop_emails = $this->get_option( 'alg_wc_ce_stop_emails', array() );
		if ( ! empty( $stop_emails ) ) {
			foreach ( $stop_emails as $stop_email ) {
				add_filter(
					'woocommerce_email_enabled_' . $stop_email,
					array( $this, 'wpfactory_wc_ce_stop_email' ),
					PHP_INT_MAX,
					2
				);
			}
		}

	}

	/**
	 * Get the from name for outgoing emails.
	 *
	 * @version 3.7.3
	 * @since   2.9.9
	 *
	 * @return  string
	 */
	function get_from_name( $from_name = '' ) {

		$_from_name = $this->wpfactory_wc_ce_process_content( $this->get_option( 'alg_wc_ce_from_name', '' ) );

		$from_name = ( '' === $_from_name ?
			parent::get_from_name( $from_name ) :
			wp_specialchars_decode( esc_html( $_from_name ), ENT_QUOTES )
		);

		return apply_filters( 'wpfactory_wc_custom_emails_from_name', $from_name, $this );

	}

	/**
	 * Get the from address for outgoing emails.
	 *
	 * @version 3.7.3
	 * @since   2.9.9
	 *
	 * @return  string
	 */
	function get_from_address( $from_email = '' ) {

		$_from_email = $this->wpfactory_wc_ce_process_content( $this->get_option( 'alg_wc_ce_from_address', '' ) );

		$from_email = ( '' === $_from_email ?
			parent::get_from_address( $from_email ) :
			sanitize_email( $_from_email )
		);

		return apply_filters( 'wpfactory_wc_custom_emails_from_address', $from_email, $this );

	}

	/**
	 * Set the properties that come from the settings.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 */
	function wpfactory_wc_ce_refresh() {
		$this->enabled                            = $this->get_option( 'enabled' );
		$this->email_type                         = $this->get_option( 'email_type' );
		$this->customer_email                     = ( '%customer%' === $this->get_option( 'recipient' ) );
		$this->wpfactory_wc_ce_original_recipient = $this->get_option( 'recipient' );
		$this->wpfactory_wc_ce_delay              = $this->get_option( 'delay', 0 );
		$this->wpfactory_wc_ce_delay_unit         = $this->get_option( 'delay_unit', 1 );

		// Recipient
		if ( ! $this->customer_email ) {
			$this->recipient = $this->get_option( 'recipient' );
			if ( ! $this->recipient ) {
				$this->recipient = get_option( 'admin_email' );
			}
		}

		// Initial values
		$this->wpfactory_wc_ce_initial = array(
			'recipient'    => $this->recipient,
			'placeholders' => $this->placeholders,
		);
	}

	/**
	 * Print the settings as cards. The fields and their names are not changed.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 */
	function admin_options() {
		echo '<div class="wpfactory-wc-ce is-email">';
		parent::admin_options();
		echo '</div>';
	}

	/**
	 * generate_settings_html.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 *
	 * @param   array $form_fields Form fields. All fields of the email if empty.
	 * @param   bool  $echo        Print or return?
	 *
	 * @return  string
	 */
	function generate_settings_html( $form_fields = array(), $echo = true ) {
		if ( ! empty( $form_fields ) || ! $echo ) {
			return parent::generate_settings_html( $form_fields, $echo );
		}

		// Cards: each `title` starts a new one
		$cards = array( '' => array( 'fields' => array() ) );
		$card  = '';
		foreach ( $this->get_form_fields() as $key => $field ) {
			if ( 'title' === $this->get_field_type( $field ) ) {
				$card           = $key;
				$cards[ $card ] = array( 'title' => $field, 'fields' => array() );
			} else {
				$cards[ $card ]['fields'][ $key ] = $field;
			}
		}

		$core = wpfactory_wc_custom_emails()->core;
		echo '</table>'; // Opened by WooCommerce
		echo '<div class="wpfactory-wc-ce-columns"><div class="wpfactory-wc-ce-main">';
		foreach ( $cards as $key => $card ) {
			if ( empty( $card['fields'] ) ) {
				continue;
			}
			$title = ( $card['title'] ?? array() );
			$table = '<table class="form-table">' . parent::generate_settings_html( $card['fields'], false ) . '</table>';
			$desc  = ( ! empty( $title['description'] ) ? '<p class="wpfactory-wc-ce-intro">' . wp_kses_post( $title['description'] ) . '</p>' : '' );
			$id    = $this->get_field_key( $key );
			if ( in_array( $key, array( 'order_options', 'email_sender_options', 'admin_options', 'advanced_options', 'settings_tools' ), true ) ) {
				// Less used: closed if nothing is set
				$count = $this->wpfactory_wc_ce_count_changed( $card['fields'] );
				echo '<details class="wpfactory-wc-ce-card"' . ( $count > 0 ? ' open' : '' ) . '>' .
					'<summary><h2 id="' . esc_attr( $id ) . '">' . esc_html( $title['title'] ) . '</h2>' .
					( $count > 0 ? '<span>' . esc_html( sprintf(
						/* Translators: %d: Number of options. */
						_n( '%d option set', '%d options set', $count, 'custom-emails-for-woocommerce' ),
						$count
					) ) . '</span>' : '' ) .
					'</summary>' . $desc . $table . // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				'</details>';
			} else {
				echo '<div class="wpfactory-wc-ce-card">' .
					( ! empty( $title['title'] ) ? '<h2 id="' . esc_attr( $id ) . '">' . esc_html( $title['title'] ) . '</h2>' : '' ) .
					$desc . $table . // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				'</div>';
			}
			if ( '' === $key ) {
				$core->ready_emails->output( $this );
			}
		}
		echo '</div><div class="wpfactory-wc-ce-side">';
		$core->tools->output( $this );
		echo wp_kses_post( WPFactory_WC_Custom_Emails_Admin_Page::get_pro_box() );
		echo '</div></div>';
		echo '<table class="form-table">'; // Closed by WooCommerce
	}

	/**
	 * Count options that are not on their default.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 *
	 * @param   array $fields Fields.
	 *
	 * @return  int
	 */
	function wpfactory_wc_ce_count_changed( $fields ) {
		$count = 0;
		foreach ( $fields as $key => $field ) {
			$value   = $this->get_option( $key );
			$default = ( $field['default'] ?? '' );
			if ( ( empty( $value ) ? '' : $value ) != ( empty( $default ) ? '' : $default ) ) { // phpcs:ignore Universal.Operators.StrictComparisons
				$count++;
			}
		}
		return $count;
	}

	/**
	 * Get email headers (`Reply-to`, `Cc`, `Bcc`).
	 *
	 * @version 4.0.0
	 * @since   2.9.9
	 *
	 * @return  string
	 */
	function get_headers() {

		$reply_to_name    = $this->wpfactory_wc_ce_process_content( $this->get_option( 'alg_wc_ce_reply_to_name',    '' ) );
		$reply_to_address = $this->wpfactory_wc_ce_process_content( $this->get_option( 'alg_wc_ce_reply_to_address', '' ) );

		if ( '' === $reply_to_name && '' === $reply_to_address ) {
			$headers = parent::get_headers();
		} else {
			$reply_to = 'Reply-to: ' .
				       ( '' !== $reply_to_name    ? $reply_to_name    : $this->get_from_name() ) .
				' <' . ( '' !== $reply_to_address ? $reply_to_address : $this->get_from_address() ) . '>' .
			"\r\n";
			if ( wpfactory_wc_custom_emails()->core->is_improved() ) {
				// Keep the other headers, e.g., `Cc` from WooCommerce or from another plugin.
				$reply_to = str_replace( array( "\r", "\n" ), '', $reply_to ) . "\r\n";
				$headers  = preg_replace( '/^Reply-to:[^\n]*\n/mi', '', parent::get_headers() );
				$headers  = rtrim( $headers ) . "\r\n" . $reply_to;
			} else {
				$headers = 'Content-Type: ' . $this->get_content_type() . "\r\n" . $reply_to;
			}
		}

		// Test: only to the entered address
		if ( $this->wpfactory_wc_ce_is_test ) {
			return preg_replace( '/^b?cc:[^\n]*\n?/mi', '', $headers );
		}

		// Cc, Bcc
		foreach ( array( 'Cc' => 'alg_wc_ce_cc', 'Bcc' => 'alg_wc_ce_bcc' ) as $header => $option ) {
			$recipients = $this->wpfactory_wc_ce_get_copy_recipients( $option );
			if ( ! empty( $recipients ) ) {
				$headers = rtrim( $headers ) . "\r\n" . $header . ': ' . implode( ', ', $recipients ) . "\r\n";
			}
		}

		return apply_filters( 'wpfactory_wc_custom_emails_headers', $headers, $this );

	}

	/**
	 * Get the email addresses of the "Cc" or the "Bcc" option.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 *
	 * @param   string $option Option.
	 *
	 * @return  array
	 */
	function wpfactory_wc_ce_get_copy_recipients( $option ) {
		$recipients = $this->get_option( $option, '' );
		if ( '' === $recipients ) {
			return array();
		}
		$recipients = $this->wpfactory_wc_ce_process_content(
			str_replace( '%customer%', $this->wpfactory_wc_ce_get_customer_email(), $recipients )
		);
		return array_values( array_filter( array_map( 'trim', explode( ',', $recipients ) ), 'is_email' ) );
	}

	/**
	 * Get email address of the customer that the current email is about.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 *
	 * @return  string
	 */
	function wpfactory_wc_ce_get_customer_email() {
		$order = $this->wpfactory_wc_ce_get_order();
		$user  = $this->wpfactory_wc_ce_get_user();
		return ( $order ? $order->get_billing_email() : ( $user ? $user->user_email : '' ) );
	}

	/**
	 * Get email attachments.
	 *
	 * @version 3.7.3
	 * @since   1.9.2
	 *
	 * @return  array
	 */
	function get_attachments() {

		// Attachments
		$attachments     = array();
		$raw_attachments = $this->get_option( 'attachments', '' );
		$raw_attachments = array_filter( array_map( 'trim', explode( PHP_EOL, $raw_attachments ) ) );
		foreach ( $raw_attachments as $attachment ) {
			$attachments[] = wpfactory_wc_custom_emails()->core->get_base_dir() . $attachment;
		}

		// Debug
		if ( wpfactory_wc_custom_emails()->core->do_debug ) {
			foreach ( $attachments as $attachment ) {
				$this->wpfactory_wc_ce_debug(
					sprintf(
						/* Translators: %1$s: Attachment file path, %2$s: Status ("ok" or "does not exist!"). */
						__( 'Email attachment: %1$s [%2$s].', 'custom-emails-for-woocommerce' ),
						$attachment,
						(
							file_exists( $attachment ) ?
							__( 'ok', 'custom-emails-for-woocommerce' ) :
							__( 'does not exist!', 'custom-emails-for-woocommerce' )
						)
					)
				);
			}
		}

		// Apply filters
		return apply_filters( 'woocommerce_email_attachments', $attachments, $this->id, $this->object, $this ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

	}

	/**
	 * get_content_html.
	 *
	 * @version 4.0.0
	 * @since   1.0.0
	 */
	function get_content_html() {
		$content = (
			'yes' === get_option( 'alg_wc_custom_emails_wpautop', 'yes' ) ?
			wpautop( $this->get_option( 'content' ) ) :
			$this->get_option( 'content' )
		);
		return $this->wpfactory_wc_ce_maybe_process_content( wc_get_template_html(
			'emails/wpfactory-wc-custom-email.php',
			array(
				'order'         => $this->object,
				'email_heading' => $this->get_heading(),
				'content'       => $content,
				'plain_text'    => false,
				'email'         => $this,
			)
		) );
	}

	/**
	 * get_content_plain.
	 *
	 * @version 4.0.0
	 * @since   1.0.0
	 */
	function get_content_plain() {
		$content = wc_get_template_html(
			'emails/plain/wpfactory-wc-custom-email.php',
			array(
				'order'         => $this->object,
				'email_heading' => $this->get_heading(),
				'content'       => $this->get_option( 'content' ),
				'plain_text'    => true,
				'email'         => $this,
			)
		);
		$shortcodes                = wpfactory_wc_custom_emails()->core->shortcodes;
		$shortcodes->is_plain_part = ( 'multipart' === $this->get_email_type() );
		$content                   = $this->wpfactory_wc_ce_maybe_process_content( $content );
		$shortcodes->is_plain_part = false;
		return $content;
	}

	/**
	 * Get subject.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 */
	function get_subject() {
		return $this->wpfactory_wc_ce_maybe_process_content( parent::get_subject() );
	}

	/**
	 * Fill in the shortcodes for everything that asks WooCommerce for the content, i.e., the preview and the text part of "Multipart" emails.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 *
	 * @param   string $content Content.
	 *
	 * @return  string
	 */
	function wpfactory_wc_ce_maybe_process_content( $content ) {
		if ( $this->wpfactory_wc_ce_is_raw ) {
			return $content;
		}
		$this->wpfactory_wc_ce_is_raw = true;
		$content = $this->wpfactory_wc_ce_process_content( $content );
		$this->wpfactory_wc_ce_is_raw = false;
		return $content;
	}

	/**
	 * Initialise settings form fields.
	 *
	 * @version 3.7.3
	 * @since   1.0.0
	 */
	function init_form_fields() {
		$this->form_fields = wpfactory_wc_custom_emails()->core->email_settings->get_form_fields( $this );
	}

	/**
	 * wpfactory_wc_ce_stop_email.
	 *
	 * @version 4.0.0
	 * @since   2.7.3
	 *
	 * @todo    (dev) add all emails, i.e., not only `order`
	 * @todo    (dev) `wpfactory_wc_ce_do_send()`: should include `$this->wpfactory_wc_ce_order_validator->validate( $object )`?
	 */
	function wpfactory_wc_ce_stop_email( $is_enabled, $object ) {
		if (
			! $is_enabled ||
			! $object ||
			! is_a( $object, 'WC_Order' ) ||
			! $this->is_enabled()
		) {
			return $is_enabled;
		}
		$is_done = isset( $this->wpfactory_wc_ce_done[ $object->get_id() ] );
		if ( wpfactory_wc_custom_emails()->core->is_improved() ) {
			if ( $is_done ) {
				return false;
			}
			if ( ! $this->wpfactory_wc_ce_is_triggered_now() ) {
				return $is_enabled;
			}
		}
		$recipient = $this->recipient;
		if ( wpfactory_wc_custom_emails()->core->is_improved() ) {
			// The recipient of this order, and not of the previous one
			$this->recipient = $this->wpfactory_wc_ce_get_order_recipient( $object );
		}
		$do_stop = (
			$this->wpfactory_wc_ce_order_validator->validate( $object ) &&
			$this->wpfactory_wc_ce_do_send()
		);
		$this->recipient = $recipient;
		return ! $do_stop;
	}

	/**
	 * Is one of the selected triggers running now, or will it run for the current change of the order status?
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 *
	 * @return  bool
	 */
	function wpfactory_wc_ce_is_triggered_now() {
		global $wp_current_filter;
		$triggers = $this->get_option( 'trigger' );
		if ( empty( $triggers ) || ! is_array( $triggers ) ) {
			return false;
		}
		foreach ( (array) $wp_current_filter as $filter ) {
			$filter = preg_replace( '/_notification$/', '', $filter );
			if ( in_array( $filter . '_notification', $triggers, true ) ) {
				return true;
			}
			if ( 0 !== strpos( $filter, 'woocommerce_order_status_' ) ) {
				continue;
			}
			$status = substr( $filter, strlen( 'woocommerce_order_status_' ) );
			$pos    = strrpos( $status, '_to_' );
			if ( false !== $pos ) {
				// E.g., `pending_to_processing`: there is a trigger for `processing` as well
				$status = substr( $status, $pos + 4 );
				if ( in_array( "woocommerce_order_status_{$status}_notification", $triggers, true ) ) {
					return true;
				}
			} else {
				// E.g., `completed`: there are triggers for `..._to_completed` as well
				foreach ( $triggers as $trigger ) {
					if (
						0 === strpos( $trigger, 'woocommerce_order_status_' ) &&
						"_to_{$status}_notification" === substr( $trigger, -strlen( "_to_{$status}_notification" ) )
					) {
						return true;
					}
				}
			}
		}
		return false;
	}

	/**
	 * wpfactory_wc_ce_do_add_header_and_footer.
	 *
	 * @version 3.7.3
	 * @since   2.4.0
	 */
	function wpfactory_wc_ce_do_add_header_and_footer() {
		return ( 'yes' === $this->get_option( 'wrap_in_wc_template', 'yes' ) );
	}

	/**
	 * wpfactory_wc_ce_admin_settings_tools.
	 *
	 * @version 3.7.3
	 * @since   1.7.2
	 *
	 * @todo    (dev) move this to another class/file?
	 */
	function wpfactory_wc_ce_admin_settings_tools() {

		// Copy settings
		if ( 0 != ( $email_id_from = $this->get_option( 'copy_settings', 0 ) ) ) {
			$this->update_option( 'copy_settings', 0 );
			if ( ( $email_from = new WPFactory_WC_Custom_Email( $email_id_from ) ) ) {
				foreach ( $email_from->form_fields as $field_id => $field_data ) {
					if ( isset( $field_data['default'] ) ) {
						$this->update_option( $field_id, $email_from->get_option( $field_id, $field_data['default'] ) );
					}
				}
				$this->init_form_fields();
				if ( method_exists( 'WC_Admin_Settings', 'add_message' ) ) {
					WC_Admin_Settings::add_message( __( 'Your settings have been copied.', 'custom-emails-for-woocommerce' ) );
				}
			}
		}

		// Reset settings
		if ( 'yes' === $this->get_option( 'reset_settings', 'no' ) ) {
			$this->update_option( 'reset_settings', 'no' );
			foreach ( $this->form_fields as $field_id => $field_data ) {
				if ( isset( $field_data['default'] ) ) {
					$this->update_option( $field_id, $field_data['default'] );
				}
			}
			if ( method_exists( 'WC_Admin_Settings', 'add_message' ) ) {
				WC_Admin_Settings::add_message( __( 'Your settings have been reset.', 'custom-emails-for-woocommerce' ) );
			}
		}

	}

	/**
	 * wpfactory_wc_ce_hook_triggers.
	 *
	 * @version 3.7.3
	 * @since   1.0.0
	 */
	function wpfactory_wc_ce_hook_triggers() {
		$triggers = $this->get_option( 'trigger' );
		if ( ! empty( $triggers ) && is_array( $triggers ) ) {
			$is_new_order_hook_added = false;
			foreach ( $triggers as $trigger ) {
				if ( false !== strpos( $trigger, 'woocommerce_new_order_notification_' ) ) {
					if ( ! $is_new_order_hook_added ) {
						$new_order_hooks = array(
							'woocommerce_checkout_order_processed_notification',
							'alg_wc_ce_store_api_checkout_update_order_notification',
						);
						foreach ( $new_order_hooks as $new_order_hook ) {
							add_action(
								$new_order_hook,
								array( $this, 'wpfactory_wc_ce_trigger' ),
								PHP_INT_MAX
							);
						}
						$is_new_order_hook_added = true;
					}
				} else {
					add_action( $trigger, array( $this, 'wpfactory_wc_ce_trigger' ), PHP_INT_MAX );
				}
			}
		}
	}

	/**
	 * What are the selected triggers about?
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 *
	 * @return  string `user` or `product` if all triggers are about it, `order` otherwise.
	 */
	function wpfactory_wc_ce_get_type() {
		return wpfactory_wc_custom_emails()->core->email_settings->get_type( (array) $this->get_option( 'trigger' ) );
	}

	/**
	 * Find out what the trigger is about.
	 *
	 * Triggers pass different things: ID, object, user name, or an array.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 *
	 * @param   mixed  $object What the trigger has passed.
	 * @param   string $type   `user`, or empty if it is not known.
	 *
	 * @return  array ID (or the original value), type (`user` or empty), order ID (for products on backorder).
	 */
	function wpfactory_wc_ce_parse_object( $object, $type = '' ) {
		$order_id = 0;
		if ( is_array( $object ) ) {
			if ( isset( $object['product'] ) ) {
				// `woocommerce_product_on_backorder`
				$order_id = ( $object['order_id'] ?? 0 );
				$object   = $object['product'];
			} elseif ( isset( $object['order_id'] ) ) {
				// `woocommerce_new_customer_note`
				$object = $object['order_id'];
			}
		}
		if (
			'user' === $type ||
			is_a( $object, 'WP_User' ) ||
			in_array( current_filter(), wpfactory_wc_custom_emails()->core->email_settings->get_user_triggers(), true ) ||
			apply_filters( 'wpfactory_wc_custom_emails_is_user_email', false, current_filter() )
		) {
			$type = 'user';
			if ( is_a( $object, 'WP_User' ) ) {
				$object = $object->ID;
			} elseif ( 'woocommerce_reset_password_notification' === current_filter() ) {
				$user   = get_user_by( 'login', $object );
				$object = ( $user ? $user->ID : 0 );
			}
		}
		if ( is_callable( array( $object, 'get_id' ) ) ) {
			$object = $object->get_id();
		}
		return array( $object, $type, $order_id );
	}

	/**
	 * Get recipient for the order.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 *
	 * @param   WC_Order $order Order.
	 *
	 * @return  string
	 */
	function wpfactory_wc_ce_get_order_recipient( $order ) {
		if ( $this->customer_email ) {
			return $order->get_billing_email();
		}
		if ( false !== strpos( $this->wpfactory_wc_ce_original_recipient, '%customer%' ) ) {
			return str_replace(
				'%customer%',
				$order->get_billing_email(),
				$this->wpfactory_wc_ce_original_recipient
			);
		}
		return $this->wpfactory_wc_ce_initial['recipient'];
	}

	/**
	 * Get recipient for a customer account.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 *
	 * @param   WP_User $user User.
	 *
	 * @return  string
	 */
	function wpfactory_wc_ce_get_user_recipient( $user ) {
		$is_reset_password = ( array( 'woocommerce_reset_password_notification' ) === array_values( array_filter( (array) $this->get_option( 'trigger' ) ) ) );
		if ( ! $is_reset_password && ! wpfactory_wc_custom_emails()->core->is_improved() ) {
			return $user->user_email;
		}
		return str_replace(
			'%customer%',
			$user->user_email,
			( '' !== (string) $this->wpfactory_wc_ce_original_recipient ? $this->wpfactory_wc_ce_original_recipient : get_option( 'admin_email' ) )
		);
	}

	/**
	 * Prepare the email for an order, a customer account or a product.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 *
	 * @param   WC_Order|false   $order   Order.
	 * @param   WP_User|false    $user    User.
	 * @param   WC_Product|false $product Product.
	 */
	function wpfactory_wc_ce_set_data( $order, $user, $product ) {
		$this->object               = ( $order ? $order : false );
		$this->placeholders         = $this->wpfactory_wc_ce_initial['placeholders'];
		$this->recipient            = $this->wpfactory_wc_ce_initial['recipient'];
		$this->wpfactory_wc_ce_data = array(
			'user'    => $user,
			'product' => $product,
		);
		if ( $user ) {
			$this->recipient = $this->wpfactory_wc_ce_get_user_recipient( $user );
		}
		if ( $order ) {
			$this->placeholders['{order_date}']   = wc_format_datetime( $order->get_date_created() );
			$this->placeholders['{order_number}'] = $order->get_order_number();
			$this->recipient                      = $this->wpfactory_wc_ce_get_order_recipient( $order );
		}
	}

	/**
	 * Tell others what happened with the email, e.g., for the list of emails.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 *
	 * @param   string $status    `sent`, `failed`, `blocked`, `scheduled` or `disabled`.
	 * @param   string $reason    Reason.
	 * @param   mixed  $object_id Object ID.
	 * @param   string $type      `order`, `user`, `product` or empty.
	 * @param   int    $order_id  Order of a product on backorder.
	 *
	 * @return  string Status.
	 */
	function wpfactory_wc_ce_result( $status, $reason, $object_id, $type, $order_id = 0 ) {
		$this->wpfactory_wc_ce_status = $status;
		do_action(
			'wpfactory_wc_custom_emails_result',
			$status,
			array(
				'reason'    => $reason,
				'recipient' => ( in_array( $status, array( 'sent', 'failed', 'blocked' ), true ) ? $this->get_recipient() : '' ),
				'subject'   => ( in_array( $status, array( 'sent', 'failed' ), true ) ? $this->wpfactory_wc_ce_last_subject : '' ),
				'object_id' => ( is_scalar( $object_id ) ? $object_id : 0 ),
				'type'      => $type,
				'order_id'  => $order_id,
			),
			$this
		);
		return $status;
	}

	/**
	 * wpfactory_wc_ce_trigger.
	 *
	 * @version 3.7.3
	 * @since   1.0.0
	 *
	 * @todo    (dev) `is_callable( array( $object_id, 'get_id' )`?
	 */
	function wpfactory_wc_ce_trigger( $object_id ) {
		$this->wpfactory_wc_ce_send_email( $object_id, false );
	}

	/**
	 * wpfactory_wc_ce_schedule_single.
	 *
	 * @version 3.7.3
	 * @since   2.7.0
	 *
	 * @see     https://developer.wordpress.org/reference/functions/wp_schedule_single_event/
	 * @see     https://actionscheduler.org/api/
	 *
	 * @todo    (dev) `alg_wc_custom_emails_scheduler`: default to `as`
	 */
	function wpfactory_wc_ce_schedule_single( $timestamp, $hook, $args ) {
		$scheduler = get_option( 'alg_wc_custom_emails_scheduler', 'wp_cron' );
		if ( 'wp_cron' === $scheduler ) {
			wp_schedule_single_event( $timestamp, $hook, $args );
		} elseif ( 'as' === $scheduler ) {
			as_schedule_single_action( $timestamp, $hook, $args );
		}
	}

	/**
	 * wpfactory_wc_ce_get_delay_start_time.
	 *
	 * @version 3.7.3
	 * @since   2.9.1
	 */
	function wpfactory_wc_ce_get_delay_start_time( $object_id ) {
		return apply_filters( 'wpfactory_wc_custom_emails_delay_start_time', time(), $this, $object_id );
	}

	/**
	 * wpfactory_wc_ce_send_email.
	 *
	 * @version 4.0.0
	 * @since   1.3.0
	 *
	 * @todo    (dev) `wc_get_product( $object_id )`: better solution, e.g., use `current_filter()`?
	 * @todo    (dev) [!] block (by products, amounts, etc.) only if it's not sent manually
	 * @todo    (dev) "Order note": add "email delayed until..." note
	 * @todo    (dev) "Order note": better description
	 * @todo    (dev) `delay`: better debug info
	 * @todo    (dev) `delay`: `wp_next_scheduled()`?
	 * @todo    (dev) check if it's already sent for the current `$object_id`?
	 * @todo    (dev) `debug`: add more info?
	 *
	 * @param   mixed  $object_id     Object ID, object, or what the trigger has passed.
	 * @param   bool   $do_force_send Send now, i.e., without the delay.
	 * @param   string $note          Optional note.
	 * @param   string $type          `user` if it is a user ID.
	 * @param   int    $order_id      Order of a product on backorder, if `$object_id` is only the product ID.
	 *
	 * @return  string `sent`, `failed`, `blocked`, `scheduled` or `disabled`.
	 */
	function wpfactory_wc_ce_send_email( $object_id, $do_force_send, $note = '', $type = '', $order_id = 0 ) {

		// Debug
		$this->wpfactory_wc_ce_debug(
			sprintf(
				/* Translators: %s: Current filter name. */
				__( 'Triggered [%s].', 'custom-emails-for-woocommerce' ),
				current_filter()
			)
		);

		// Object ID
		list( $object_id, $type, $backorder_order_id ) = $this->wpfactory_wc_ce_parse_object( $object_id, $type );
		$backorder_order_id = absint( $backorder_order_id ? $backorder_order_id : $order_id );

		// Check if it's enabled
		if (
			! $this->is_enabled() ||
			! apply_filters(
				'wpfactory_wc_custom_emails_is_enabled',
				true,
				$this,
				$object_id,
				$do_force_send
			)
		) {
			$this->wpfactory_wc_ce_debug( __( 'Disabled.', 'custom-emails-for-woocommerce' ) );
			return $this->wpfactory_wc_ce_result( 'disabled', '', $object_id, $type );
		}

		// Many changes of the same product in one request, e.g., an import
		if ( 'woocommerce_update_product_notification' === current_filter() && wpfactory_wc_custom_emails()->core->is_improved() ) {
			if ( isset( $this->wpfactory_wc_ce_done[ "product_{$object_id}" ] ) ) {
				return $this->wpfactory_wc_ce_status;
			}
			$this->wpfactory_wc_ce_done[ "product_{$object_id}" ] = true;
		}

		// Delay
		if ( ! $do_force_send && ! empty( $this->wpfactory_wc_ce_delay ) ) {

			// New order: the status can be checked only now
			$order = ( 'user' !== $type ? wc_get_order( $object_id ) : false );
			if ( $order && $this->wpfactory_wc_ce_order_validator->is_wrong_new_order_status( $order ) ) {
				return $this->wpfactory_wc_ce_result( 'blocked', $this->wpfactory_wc_ce_order_validator->reason, $object_id, 'order' );
			}

			$class = str_replace( 'alg_wc_custom', 'WPFactory_WC_Custom_Email', $this->id );
			$args  = array( $class, $object_id );
			if ( 'user' === $type ) {
				$args[] = 'user';
			} elseif ( $backorder_order_id ) {
				$args[] = 'product';
				$args[] = $backorder_order_id;
			}
			$delay = intval( $this->wpfactory_wc_ce_delay * $this->wpfactory_wc_ce_delay_unit );
			$time  = $this->wpfactory_wc_ce_get_delay_start_time( $object_id ) + $delay;
			$this->wpfactory_wc_ce_schedule_single(
				$time,
				'wpfactory_wc_custom_emails_send_email',
				$args
			);
			$this->wpfactory_wc_ce_debug(
				sprintf(
					/* Translators: %1$s: Class name, %2$d: Number of seconds. */
					__( 'Delayed (%1$s): In %2$d seconds.', 'custom-emails-for-woocommerce' ),
					$class,
					$delay
				)
			);
			if ( $order ) {
				$this->wpfactory_wc_ce_done[ $order->get_id() ] = true;
			}
			return $this->wpfactory_wc_ce_result( 'scheduled', '', $object_id, $type );

		}

		// Email
		$order   = false;
		$user    = false;
		$product = false;
		$this->wpfactory_wc_ce_set_data( false, false, false );
		if ( $object_id && is_scalar( $object_id ) ) {

			if ( 'user' === $type ) {

				// User email
				$user = get_user_by( 'ID', $object_id );
				if ( ! $user ) {
					return $this->wpfactory_wc_ce_result( 'blocked', __( 'The customer account was not found.', 'custom-emails-for-woocommerce' ), $object_id, 'user' );
				}
				$this->wpfactory_wc_ce_set_data( false, $user, false );

			} elseif ( ( $_product = wc_get_product( $object_id ) ) && is_a( $_product, 'WC_Product' ) ) {

				// Product email
				$product = $_product;
				$type    = 'product';
				$this->wpfactory_wc_ce_set_data( false, false, $product );

				// Debug
				$this->wpfactory_wc_ce_debug(
					sprintf(
						/* Translators: %s: Product ID. */
						__( 'Product #%s.', 'custom-emails-for-woocommerce' ),
						$product->get_id()
					)
				);

			} elseif ( ( $_order = wc_get_order( $object_id ) ) && is_a( $_order, 'WC_Order' ) ) {

				// Order email
				$order = $_order;
				$type  = 'order';

				// Setting object (must be named `object` as it's named so in the parent class (`WC_Email`), e.g., for attachments), recipient and placeholders
				$this->wpfactory_wc_ce_set_data( $order, false, false );

				// Debug
				$this->wpfactory_wc_ce_debug(
					sprintf(
						/* Translators: %s: Order ID. */
						__( 'Order #%s.', 'custom-emails-for-woocommerce' ),
						$order->get_id()
					)
				);

				// Filters
				$filter = $this->wpfactory_wc_ce_get_blocking_filter( 'do_send_order_email', $order );
				if ( '' !== $filter ) {
					return $this->wpfactory_wc_ce_result( 'blocked', $filter, $object_id, $type );
				}

				// Validate order
				if ( ! $this->wpfactory_wc_ce_order_validator->validate( $order ) ) {
					return $this->wpfactory_wc_ce_result( 'blocked', $this->wpfactory_wc_ce_order_validator->reason, $object_id, $type );
				}

			}

		}

		// Checks
		$this->wpfactory_wc_ce_order_validator->reason = '';
		if ( ! $this->wpfactory_wc_ce_do_send() ) {
			return $this->wpfactory_wc_ce_result( 'blocked', $this->wpfactory_wc_ce_order_validator->reason, $object_id, $type, $backorder_order_id );
		}

		// Order note
		if ( $order ) {
			$order_note = (
				sprintf(
					/* Translators: %s: Email title. */
					esc_html__( 'Sending "%s" email.', 'custom-emails-for-woocommerce' ),
					$this->get_title()
				) .
				(
					'' != $note ?
					' ' . sprintf(
						/* Translators: %s: Note text. */
						esc_html__( 'Description: %s.', 'custom-emails-for-woocommerce' ),
						$note
					) :
					''
				)
			);
			$order->add_order_note( $order_note );
		}

		// Order of a product on backorder, for the order shortcodes only
		$content_order = ( $product && $backorder_order_id ? wc_get_order( $backorder_order_id ) : $order );

		// Send
		$recipient                          = $this->get_recipient();
		$this->wpfactory_wc_ce_last_subject = $this->wpfactory_wc_ce_get_processed_subject( $content_order, $user, $product );
		$res                                = $this->send(
			$recipient,
			$this->wpfactory_wc_ce_last_subject,
			$this->wpfactory_wc_ce_get_style() . $this->wpfactory_wc_ce_get_processed_content( $content_order, $user, $product ),
			$this->get_headers(),
			$this->get_attachments()
		);

		// Action
		do_action( 'wpfactory_wc_custom_emails_email_sent', $this );

		// Debug
		$this->wpfactory_wc_ce_debug(
			sprintf(
				/* Translators: %s: Status ("success" or "failed"). */
				__( 'Sent: %s', 'custom-emails-for-woocommerce' ),
				(
					$res ?
					__( 'success', 'custom-emails-for-woocommerce' ) :
					__( 'failed', 'custom-emails-for-woocommerce' )
				)
			)
		);

		// Result
		if ( $order ) {
			$this->wpfactory_wc_ce_done[ $order->get_id() ] = true;
		}
		return $this->wpfactory_wc_ce_result(
			( $res ? 'sent' : 'failed' ),
			( ! $res && '' === $recipient ? __( 'There is no valid recipient.', 'custom-emails-for-woocommerce' ) : '' ),
			$object_id,
			$type,
			$backorder_order_id
		);

	}

	/**
	 * Get the reason if custom code blocks the email with a filter.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 *
	 * @param   string         $filter `do_send` or `do_send_order_email`.
	 * @param   WC_Order|false $order  Order, for `do_send_order_email`.
	 *
	 * @return  string Empty if it is not blocked.
	 */
	function wpfactory_wc_ce_get_blocking_filter( $filter, $order = false ) {
		$args    = ( $order ? array( true, $this, $order ) : array( true, $this ) );
		$filters = array(
			'alg_wc_custom_emails_' . $filter, // @deprecated since 3.7.3, use `wpfactory_wc_custom_emails_...`
			'wpfactory_wc_custom_emails_' . $filter,
		);
		foreach ( $filters as $filter_name ) {
			if ( ! apply_filters_ref_array( $filter_name, $args ) ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
				$reason = sprintf(
					/* Translators: %s: Filter name. */
					__( 'Blocked by the "%s" filter.', 'custom-emails-for-woocommerce' ),
					$filter_name
				);
				$this->wpfactory_wc_ce_debug( $reason );
				return $reason;
			}
		}
		return '';
	}

	/**
	 * wpfactory_wc_ce_get_style.
	 *
	 * @version 4.0.0
	 * @since   2.7.1
	 */
	function wpfactory_wc_ce_get_style() {
		return (
			'plain' !== $this->get_email_type() && ( $style = $this->get_option( 'alg_wc_ce_style', '' ) ) ?
			"<style>{$style}</style>" :
			''
		);
	}

	/**
	 * wpfactory_wc_ce_do_send.
	 *
	 * @version 4.0.0
	 * @since   1.9.6
	 */
	function wpfactory_wc_ce_do_send() {

		// Filters
		$reason = $this->wpfactory_wc_ce_get_blocking_filter( 'do_send' );
		if ( '' !== $reason ) {
			$this->wpfactory_wc_ce_order_validator->reason = $reason;
			return false;
		}

		// Exclude recipients
		$exclude_recipients = apply_filters(
			'wpfactory_wc_custom_emails_exclude_recipients',
			$this->get_option( 'exclude_recipients', '' ),
			$this
		);
		if ( '' !== $exclude_recipients ) {
			$exclude_recipients = array_filter(
				array_map(
					'trim',
					explode( ',', str_replace( PHP_EOL, ',', $exclude_recipients ) )
				)
			);
			foreach ( $exclude_recipients as $exclude_recipient ) {
				if ( $this->wpfactory_wc_ce_is_excluded_recipient( $exclude_recipient ) ) {
					$this->wpfactory_wc_ce_order_validator->blocked( __( 'Exclude recipients', 'custom-emails-for-woocommerce' ) );
					return false;
				}
			}
		}

		// All checks passed
		return true;

	}

	/**
	 * Is the recipient excluded?
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 *
	 * @param   string $pattern Email address, can have wildcards.
	 *
	 * @return  bool
	 */
	function wpfactory_wc_ce_is_excluded_recipient( $pattern ) {
		$recipient = $this->get_recipient();
		if ( ! wpfactory_wc_custom_emails()->core->is_improved() ) {
			return ( $pattern === $recipient || $this->wpfactory_wc_ce_wildcard_match( $pattern, $recipient ) );
		}
		// The email is blocked only if nobody is left. The excluded ones are removed from the list
		$recipients = array_filter( array_map( 'trim', explode( ',', $recipient ) ) );
		$left       = array();
		foreach ( $recipients as $_recipient ) {
			if ( ! $this->wpfactory_wc_ce_wildcard_match( $pattern, $_recipient, true ) ) {
				$left[] = $_recipient;
			}
		}
		if ( empty( $left ) && ! empty( $recipients ) ) {
			return true;
		}
		if ( count( $left ) < count( $recipients ) ) {
			$this->recipient = implode( ', ', $left );
		}
		return false;
	}

	/**
	 * wpfactory_wc_ce_wildcard_match.
	 *
	 * @version 4.0.0
	 * @since   1.9.6
	 */
	function wpfactory_wc_ce_wildcard_match( $pattern, $subject, $is_exact = false ) {
		if ( $is_exact ) {
			$pattern = strtr( preg_quote( $pattern, '/' ), array( '\\*' => '.*', '\\?' => '.' ) );
			return preg_match( "/^{$pattern}$/i", $subject );
		}
		$pattern = strtr( $pattern, array(
			'*' => '.*?', // 0 or more (lazy) - asterisk (*)
			'?' => '.',   // 1 character - question mark (?)
			'/' => '\\/',
		) );
		return preg_match( "/$pattern/", $subject );
	}

	/**
	 * wpfactory_wc_ce_get_processed_subject.
	 *
	 * @version 4.0.0
	 * @since   1.0.0
	 */
	function wpfactory_wc_ce_get_processed_subject( $order, $user, $product ) {
		$this->wpfactory_wc_ce_is_raw = true;
		$subject = $this->get_subject();
		$this->wpfactory_wc_ce_is_raw = false;
		$subject = wpfactory_wc_custom_emails()->core->process_content(
			$subject,
			$this->placeholders,
			$order,
			$user,
			$product,
			$this
		);
		return apply_filters(
			'wpfactory_wc_custom_emails_subject',
			$subject,
			$this,
			$order,
			$user,
			$product
		);
	}

	/**
	 * wpfactory_wc_ce_get_processed_content.
	 *
	 * @version 4.0.0
	 * @since   1.0.0
	 */
	function wpfactory_wc_ce_get_processed_content( $order, $user, $product ) {
		$this->wpfactory_wc_ce_is_raw = true;
		$content = $this->get_content();
		$this->wpfactory_wc_ce_is_raw = false;
		$content = wpfactory_wc_custom_emails()->core->process_content(
			$content,
			$this->placeholders,
			$order,
			$user,
			$product,
			$this
		);
		return apply_filters(
			'wpfactory_wc_custom_emails_content',
			$content,
			$this,
			$order,
			$user,
			$product
		);
	}

	/**
	 * wpfactory_wc_ce_process_content.
	 *
	 * @version 3.7.3
	 * @since   2.9.9
	 */
	function wpfactory_wc_ce_process_content( $content ) {
		return wpfactory_wc_custom_emails()->core->process_content(
			$content,
			$this->placeholders,
			$this->wpfactory_wc_ce_get_order(),
			$this->wpfactory_wc_ce_get_user(),
			$this->wpfactory_wc_ce_get_product(),
			$this
		);
	}

	/**
	 * wpfactory_wc_ce_get_order.
	 *
	 * @version 3.7.3
	 * @since   2.9.9
	 */
	function wpfactory_wc_ce_get_order() {
		return ( $this->object && is_a( $this->object, 'WC_Order' ) ? $this->object : false );
	}

	/**
	 * wpfactory_wc_ce_get_user.
	 *
	 * @version 4.0.0
	 * @since   2.9.9
	 */
	function wpfactory_wc_ce_get_user() {
		if ( ! empty( $this->wpfactory_wc_ce_data['user'] ) ) {
			return $this->wpfactory_wc_ce_data['user'];
		}
		return ( $this->object && is_a( $this->object, 'WP_User' ) ? $this->object : false );
	}

	/**
	 * wpfactory_wc_ce_get_product.
	 *
	 * @version 4.0.0
	 * @since   2.9.9
	 */
	function wpfactory_wc_ce_get_product() {
		if ( ! empty( $this->wpfactory_wc_ce_data['product'] ) ) {
			return $this->wpfactory_wc_ce_data['product'];
		}
		return ( $this->object && is_a( $this->object, 'WC_Product' ) ? $this->object : false );
	}

	/**
	 * wpfactory_wc_ce_debug.
	 *
	 * @version 3.7.3
	 * @since   1.9.6
	 */
	function wpfactory_wc_ce_debug( $message ) {
		wpfactory_wc_custom_emails()->core->debug(
			sprintf(
				'%s: %s',
				$this->title,
				$message
			)
		);
	}

	/**
	 * Generate rich text editor HTML.
	 *
	 * @version 3.7.3
	 * @since   3.1.0
	 */
	public function generate_wpfactory_wc_ce_editor_html( $key, $data ) {
		$field_key = $this->get_field_key( $key );
		$defaults  = array(
			'title'             => '',
			'disabled'          => false,
			'class'             => '',
			'css'               => '',
			'placeholder'       => '',
			'type'              => 'text',
			'desc_tip'          => false,
			'description'       => '',
			'custom_attributes' => array(),
		);

		$data = wp_parse_args( $data, $defaults );

		ob_start();
		?>
		<tr valign="top">
			<th scope="row" class="titledesc">
				<label for="<?php echo esc_attr( $field_key ); ?>"><?php echo wp_kses_post( $data['title'] ); ?> <?php echo $this->get_tooltip_html( $data ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></label>
			</th>
			<td class="forminp wpfactory-wc-ce-editor">
				<fieldset>
					<legend class="screen-reader-text"><span><?php echo wp_kses_post( $data['title'] ); ?></span>
					</legend>
					<?php
					$editor_id = esc_attr( $field_key );
					$settings  = array(
						'textarea_name' => esc_attr( $field_key ),
						'editor_class'  => esc_attr( $data['class'] ),
					);
					wp_editor( htmlspecialchars_decode( $this->get_option( $key ), ENT_QUOTES ), $editor_id, $settings );
					echo $this->get_description_html( $data ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					?>
				</fieldset>
			</td>
		</tr>
		<?php

		return ob_get_clean();
	}

	/**
	 * Validate rich text editor field.
	 *
	 * @version 3.7.3
	 * @since   3.1.0
	 */
	public function validate_wpfactory_wc_ce_editor_field( $key, $value ) {
		$value = is_null( $value ) ? '' : $value;
		return wp_kses_post( trim( stripslashes( $value ) ) );
	}

}

endif;
