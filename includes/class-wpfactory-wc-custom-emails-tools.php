<?php
/**
 * Custom Emails for WooCommerce - Tools Class
 *
 * On the settings page of an email: preview with a real order, test email, "Why was this not sent?".
 * Works with what is in the form, i.e., before it is saved.
 *
 * @version 4.0.0
 * @since   4.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Custom_Emails
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WPFactory_WC_Custom_Emails_Tools' ) ) :

	/**
	 * WPFactory_WC_Custom_Emails_Tools class.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 */
	class WPFactory_WC_Custom_Emails_Tools {

		/**
		 * Error of the last test email.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @var string
		 */
		public $mail_error = '';

		/**
		 * Constructor.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public function __construct() {
			add_action( 'wp_ajax_wpfactory_wc_ce_preview', array( $this, 'ajax_preview' ) );
			add_action( 'wp_ajax_wpfactory_wc_ce_test', array( $this, 'ajax_test' ) );
			add_action( 'woocommerce_email_settings_after', array( $this, 'remove_wc_preview' ), 0 );
		}

		/**
		 * Our preview replaces the one of WooCommerce, which shows a made-up order.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param WC_Email $email Email.
		 */
		public function remove_wc_preview( $email ) {
			global $wp_filter;
			if ( ! is_a( $email, 'WPFactory_WC_Custom_Email' ) || empty( $wp_filter['woocommerce_email_settings_after'] ) ) {
				return;
			}
			foreach ( $wp_filter['woocommerce_email_settings_after']->callbacks as $priority => $callbacks ) {
				foreach ( $callbacks as $callback ) {
					$function = $callback['function'];
					if ( is_array( $function ) && is_a( $function[0], 'WC_Settings_Emails' ) && 'email_preview_single' === $function[1] ) {
						remove_action( 'woocommerce_email_settings_after', $function, $priority );
					}
				}
			}
		}

		/**
		 * Output.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param WPFactory_WC_Custom_Email $email Email.
		 */
		public function output( $email ) {
			?>
			<div class="wpfactory-wc-ce-card wpfactory-wc-ce-tools" data-email="<?php echo esc_attr( $email->wpfactory_wc_ce_id ); ?>">
				<h2><?php esc_html_e( 'Preview and test', 'custom-emails-for-woocommerce' ); ?></h2>
				<div class="wpfactory-wc-ce-body">
					<div class="wpfactory-wc-ce-row">
						<label for="wpfactory-wc-ce-object"><?php esc_html_e( 'Order number', 'custom-emails-for-woocommerce' ); ?></label>
						<input type="text" id="wpfactory-wc-ce-object" placeholder="<?php esc_attr_e( 'Latest', 'custom-emails-for-woocommerce' ); ?>" autocomplete="off">
						<button type="button" class="button" id="wpfactory-wc-ce-preview"><?php esc_html_e( 'Show', 'custom-emails-for-woocommerce' ); ?></button>
					</div>
					<p class="wpfactory-wc-ce-status" role="status" hidden></p>
					<div class="wpfactory-wc-ce-result" hidden>
						<p class="wpfactory-wc-ce-subject"></p>
						<iframe sandbox="" title="<?php esc_attr_e( 'Preview', 'custom-emails-for-woocommerce' ); ?>"></iframe>
					</div>
					<div class="wpfactory-wc-ce-row">
						<label for="wpfactory-wc-ce-test-to"><?php esc_html_e( 'Send a test to', 'custom-emails-for-woocommerce' ); ?></label>
						<input type="email" id="wpfactory-wc-ce-test-to" value="<?php echo esc_attr( wp_get_current_user()->user_email ); ?>">
						<button type="button" class="button" id="wpfactory-wc-ce-test"><?php esc_html_e( 'Send me a test', 'custom-emails-for-woocommerce' ); ?></button>
					</div>
					<p class="wpfactory-wc-ce-status" role="status" hidden></p>
					<div class="wpfactory-wc-ce-why" hidden>
						<h3><?php esc_html_e( 'Why was this not sent?', 'custom-emails-for-woocommerce' ); ?></h3>
						<p class="wpfactory-wc-ce-verdict"></p>
						<ul></ul>
					</div>
				</div>
			</div>
			<?php
		}

		/**
		 * Get the email with the settings from the form.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param int   $email_id Email ID.
		 * @param array $form     Form fields. The saved settings are used if empty.
		 *
		 * @return WPFactory_WC_Custom_Email|false
		 */
		public function get_email( $email_id, $form = array() ) {
			$class  = apply_filters( 'wpfactory_wc_custom_emails_class', 'WPFactory_WC_Custom_Email', $email_id );
			$emails = WC()->mailer()->get_emails();
			if ( ! isset( $emails[ $class ] ) ) {
				return false;
			}
			$email = clone $emails[ $class ];
			$email->wpfactory_wc_ce_order_validator = new WPFactory_WC_Custom_Email_Order_Validator( $email );
			if ( ! empty( $form ) ) {
				$email->init_settings();
				foreach ( $email->get_form_fields() as $key => $field ) {
					if ( 'title' === $email->get_field_type( $field ) || in_array( $key, array( 'copy_settings', 'reset_settings' ), true ) ) {
						continue;
					}
					try {
						$email->settings[ $key ] = $email->get_field_value( $key, $field, $form );
					} catch ( Exception $exception ) {
						continue;
					}
				}
				$email->wpfactory_wc_ce_refresh();
			}
			return $email;
		}

		/**
		 * Get what the email is shown with.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param WPFactory_WC_Custom_Email $email  Email.
		 * @param string                    $number What the merchant entered. The latest one is used if empty.
		 *
		 * @return array|WP_Error `order`, `user`, `product`, `title`, `label` (of the input).
		 */
		public function get_object( $email, $number ) {
			$type   = $email->wpfactory_wc_ce_get_type();
			$object = array(
				'type'    => $type,
				'order'   => false,
				'user'    => false,
				'product' => false,
			);
			$number = ltrim( trim( $number ), '#' );
			if ( 'user' === $type ) {
				$object['label'] = __( 'User ID or email', 'custom-emails-for-woocommerce' );
				if ( '' === $number ) {
					$object['user'] = wp_get_current_user();
				} else {
					$object['user'] = get_user_by( ( is_email( $number ) ? 'email' : 'id' ), $number );
				}
				if ( ! $object['user'] ) {
					return new WP_Error( 'not_found', __( 'There is no such user.', 'custom-emails-for-woocommerce' ), $object );
				}
				/* Translators: %s: User name. */
				$object['title'] = sprintf( __( 'account "%s"', 'custom-emails-for-woocommerce' ), $object['user']->display_name );
			} elseif ( 'product' === $type ) {
				$object['label'] = __( 'Product ID', 'custom-emails-for-woocommerce' );
				if ( '' === $number ) {
					$products          = wc_get_products(
						array(
							'limit'   => 1,
							'orderby' => 'date',
							'order'   => 'DESC',
							'status'  => 'publish',
						)
					);
					$object['product'] = ( $products ? $products[0] : false );
				} else {
					$object['product'] = wc_get_product( absint( $number ) );
				}
				if ( ! $object['product'] ) {
					return new WP_Error( 'not_found', __( 'There is no such product.', 'custom-emails-for-woocommerce' ), $object );
				}
				/* Translators: %s: Product name. */
				$object['title'] = sprintf( __( 'product "%s"', 'custom-emails-for-woocommerce' ), $object['product']->get_name() );
			} else {
				$object['label'] = __( 'Order number', 'custom-emails-for-woocommerce' );
				if ( '' === $number ) {
					$orders          = wc_get_orders(
						array(
							'limit'   => 1,
							'orderby' => 'date',
							'order'   => 'DESC',
							'type'    => 'shop_order',
							'status'  => array_keys( wc_get_order_statuses() ),
						)
					);
					$object['order'] = ( $orders ? $orders[0] : false );
				} else {
					/**
					 * Find an order by its number, for plugins that change order numbers.
					 *
					 * @since 4.0.0
					 */
					$object['order'] = wc_get_order( apply_filters( 'wpfactory_wc_custom_emails_find_order_id', absint( $number ), $number ) );
				}
				if ( ! is_a( $object['order'], 'WC_Order' ) ) {
					return new WP_Error(
						'not_found',
						(
							'' === $number ?
							__( 'There are no orders yet. The preview needs one.', 'custom-emails-for-woocommerce' ) :
							__( 'There is no such order.', 'custom-emails-for-woocommerce' )
						),
						$object
					);
				}
				/* Translators: %s: Order number. */
				$object['title'] = sprintf( __( 'order %s', 'custom-emails-for-woocommerce' ), $object['order']->get_order_number() );
			}
			return $object;
		}

		/**
		 * Get subject and content.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param WPFactory_WC_Custom_Email $email  Email.
		 * @param array                     $object Object from `get_object()`.
		 *
		 * @return array
		 */
		public function render( $email, $object ) {
			$shortcodes                     = wpfactory_wc_custom_emails()->core->shortcodes;
			$shortcodes->is_test            = true;
			$email->wpfactory_wc_ce_is_test = true;
			$email->wpfactory_wc_ce_set_data( $object['order'], $object['user'], $object['product'] );
			$result              = array(
				'subject' => $email->wpfactory_wc_ce_get_processed_subject( $object['order'], $object['user'], $object['product'] ),
				'content' => $email->wpfactory_wc_ce_get_style() . $email->wpfactory_wc_ce_get_processed_content( $object['order'], $object['user'], $object['product'] ),
			);
			$shortcodes->is_test = false;
			return $result;
		}

		/**
		 * Would the email be sent? Goes through the same checks as a real email.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param WPFactory_WC_Custom_Email $email  Email.
		 * @param array                     $object Object from `get_object()`.
		 *
		 * @return array `is_sent`, `checks`: array of arrays with `ok` (true, false, or null for information) and `text`.
		 */
		public function get_checks( $email, $object ) {
			$core      = wpfactory_wc_custom_emails()->core;
			$validator = $email->wpfactory_wc_ce_order_validator;
			$order     = $object['order'];
			$checks    = array();
			$is_debug  = $core->do_debug;
			$add       = function ( $ok, $text ) use ( &$checks ) {
				$checks[] = array(
					'ok'   => $ok,
					'text' => $text,
				);
			};

			$core->do_debug = false;
			$email->wpfactory_wc_ce_set_data( $order, $object['user'], $object['product'] );

			// On or off.
			$is_enabled = $email->is_enabled();
			$add( $is_enabled, ( $is_enabled ? __( 'The email is turned on.', 'custom-emails-for-woocommerce' ) : __( 'The email is turned off.', 'custom-emails-for-woocommerce' ) ) );
			$is_sent = $is_enabled;

			// Triggers.
			$this->add_trigger_checks( $add, $email, $order );

			// Order options.
			if ( $order ) {
				$is_or = ( 'AND' !== $email->get_option( 'order_conditions_logical_operator', 'AND' ) );
				$rows  = array();
				foreach ( $validator->get_checks() as $function => $option ) {
					$result = $validator->{$function}( $order );
					if ( null !== $result ) {
						$title  = $email->form_fields[ $option ]['title'] ?? $option;
						$rows[] = array( $result, $title );
					}
				}
				$is_valid = $validator->validate( $order );
				foreach ( $rows as $row ) {
					$add(
						( $row[0] ? true : ( $is_or && $is_valid ? null : false ) ),
						sprintf(
							/* Translators: %s: Option title. */
							( $row[0] ? __( '"%s" fits this order.', 'custom-emails-for-woocommerce' ) : __( '"%s" does not fit this order.', 'custom-emails-for-woocommerce' ) ),
							$row[1]
						)
					);
				}
				if ( $is_or && count( $rows ) > 1 ) {
					$add( null, __( 'One fitting option is enough, because "Logical operator" is set to OR.', 'custom-emails-for-woocommerce' ) );
				}
				if ( ! $is_valid ) {
					$is_sent = false;
					if ( ! in_array( false, wp_list_pluck( $rows, 0 ), true ) ) {
						$add( false, $validator->reason );
					}
				}
				$filter = $email->wpfactory_wc_ce_get_blocking_filter( 'do_send_order_email', $order );
				if ( '' !== $filter ) {
					$is_sent = false;
					$add( false, $filter );
				}
			}

			// Filters and excluded recipients.
			$validator->reason = '';
			if ( ! $email->wpfactory_wc_ce_do_send() ) {
				$is_sent = false;
				$add( false, $validator->reason );
			}

			// Recipient.
			$recipient = $email->get_recipient();
			if ( '' === $recipient ) {
				$is_sent = false;
				$add( false, __( 'There is no valid email address to send to.', 'custom-emails-for-woocommerce' ) );
			} else {
				/* Translators: %s: Email addresses. */
				$add( true, sprintf( __( 'Goes to: %s', 'custom-emails-for-woocommerce' ), $recipient ) );
			}

			// Content.
			if ( '' === trim( $email->get_option( 'content', '' ) ) ) {
				$add( null, __( 'The text of the email is empty.', 'custom-emails-for-woocommerce' ) );
			}

			// Delay.
			if ( ! empty( $email->wpfactory_wc_ce_delay ) ) {
				$units = $email->form_fields['delay_unit']['options'];
				$add(
					null,
					sprintf(
						/* Translators: %1$s: Number, %2$s: Unit, e.g., "days". */
						__( 'Delay after the trigger: %1$s %2$s. The conditions are checked again then.', 'custom-emails-for-woocommerce' ),
						wc_format_localized_decimal( $email->wpfactory_wc_ce_delay ),
						$units[ $email->wpfactory_wc_ce_delay_unit ] ?? ''
					)
				);
			}

			// This order.
			if ( $order ) {
				foreach ( $core->get_scheduled_emails() as $job ) {
					if ( $email->wpfactory_wc_ce_id == $job['email_id'] && $order->get_id() == $job['object_id'] && 'user' !== $job['type'] ) { // phpcs:ignore Universal.Operators.StrictComparisons
						/* Translators: %s: Date and time. */
						$add( null, sprintf( __( 'It is waiting for this order and will be sent on %s.', 'custom-emails-for-woocommerce' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $job['time'] ) ) );
					}
				}
				$note = html_entity_decode( sprintf( /* Translators: %s: Email title. */ esc_html__( 'Sending "%s" email.', 'custom-emails-for-woocommerce' ), $email->get_title() ), ENT_QUOTES );
				foreach ( wc_get_order_notes( array( 'order_id' => $order->get_id() ) ) as $order_note ) {
					if ( 0 === strpos( html_entity_decode( $order_note->content, ENT_QUOTES ), $note ) ) {
						/* Translators: %s: Date and time. */
						$add( null, sprintf( __( 'It was already sent for this order on %s.', 'custom-emails-for-woocommerce' ), $order_note->date_created->date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ) );
						break;
					}
				}
			}

			$core->do_debug = $is_debug;
			return array(
				'is_sent' => $is_sent,
				'checks'  => $checks,
			);
		}

		/**
		 * Add checks of the triggers.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param callable                  $add   Function that adds a check.
		 * @param WPFactory_WC_Custom_Email $email Email.
		 * @param WC_Order|false            $order Order.
		 */
		public function add_trigger_checks( $add, $email, $order ) {
			$core     = wpfactory_wc_custom_emails()->core;
			$triggers = array_filter( (array) $email->get_option( 'trigger' ) );
			if ( empty( $triggers ) ) {
				$add( null, __( 'No trigger is chosen, so it is sent only by hand.', 'custom-emails-for-woocommerce' ) );
				return;
			}
			/* Translators: %s: List of triggers. */
			$add( null, sprintf( __( 'It is sent on: %s', 'custom-emails-for-woocommerce' ), implode( ', ', $core->email_settings->get_trigger_titles( $triggers ) ) ) );

			$new_order = array();
			$statuses  = array();
			foreach ( $triggers as $trigger ) {
				if ( 0 === strpos( $trigger, 'woocommerce_new_order_notification_' ) ) {
					$new_order[] = substr( $trigger, 35 );
				} elseif ( preg_match( '/^woocommerce_order_status_(?:.+_to_)?(.+)_notification$/', $trigger, $matches ) ) {
					$statuses[] = $matches[1];
				}
			}

			// "New order" with a status needs the new sending rules.
			if (
				! empty( $new_order ) &&
				! in_array( 'alg_wc_ce_any', $new_order, true ) &&
				empty( $email->wpfactory_wc_ce_delay ) &&
				! $core->is_improved()
			) {
				$add( false, __( '"New order" triggers with a status work only with the new sending rules. Turn them on under Custom Emails > General, or choose "New order (Any status)".', 'custom-emails-for-woocommerce' ) );
			}

			// The same for the hook of a new order as a custom trigger.
			if (
				array( 'woocommerce_checkout_order_processed_notification' ) === array_values( $triggers ) &&
				empty( $email->wpfactory_wc_ce_delay ) &&
				! $core->is_improved()
			) {
				$add( false, __( 'Without a delay, the trigger "woocommerce_checkout_order_processed" works only with the new sending rules. Turn them on under Custom Emails > General, or choose "New order (Any status)".', 'custom-emails-for-woocommerce' ) );
			}

			// Status of the order.
			if ( $order && count( $statuses ) === count( $triggers ) && ! $order->has_status( $statuses ) ) {
				/* Translators: %s: Order status. */
				$add( null, sprintf( __( 'The order has the status "%s" now. The email is sent at the moment when the status changes.', 'custom-emails-for-woocommerce' ), wc_get_order_status_name( $order->get_status() ) ) );
			}
		}

		/**
		 * Read the request.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @return array Email and object. Stops with an error if there are none.
		 */
		public function read_request() {
			check_ajax_referer( 'wpfactory_wc_ce_tools', 'nonce' );
			if ( ! current_user_can( 'manage_woocommerce' ) ) { // phpcs:ignore WordPress.WP.Capabilities.Unknown
				wp_send_json_error( null, 403 );
			}
			WC()->payment_gateways();
			WC()->shipping();
			$form = array();
			if ( isset( $_POST['form'] ) && is_string( $_POST['form'] ) ) {
				wp_parse_str( wp_unslash( $_POST['form'] ), $form ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each field is validated by the settings API.
				$form = wp_slash( $form );
			}
			$email = $this->get_email( ( isset( $_POST['email'] ) ? absint( $_POST['email'] ) : 0 ), $form );
			if ( ! $email ) {
				wp_send_json_error( array( 'message' => __( 'This email does not exist.', 'custom-emails-for-woocommerce' ) ) );
			}
			$object = $this->get_object( $email, ( isset( $_POST['object'] ) ? sanitize_text_field( wp_unslash( $_POST['object'] ) ) : '' ) );
			if ( is_wp_error( $object ) ) {
				wp_send_json_error(
					array(
						'message' => $object->get_error_message(),
						'label'   => $object->get_error_data()['label'],
					)
				);
			}
			return array( $email, $object );
		}

		/**
		 * AJAX: preview.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public function ajax_preview() {
			list( $email, $object ) = $this->read_request();
			$result                 = $this->render( $email, $object );
			$checks                 = $this->get_checks( $email, $object );
			$is_plain               = ( 'plain' === $email->get_email_type() );
			wp_send_json_success(
				array(
					'label'   => $object['label'],
					'subject' => wp_specialchars_decode( wp_strip_all_tags( $result['subject'] ), ENT_QUOTES ),
					'html'    => ( $is_plain ? '<pre style="white-space:pre-wrap;font:13px/1.5 monospace">' . esc_html( wp_specialchars_decode( wp_strip_all_tags( $result['content'] ), ENT_QUOTES ) ) . '</pre>' : $email->style_inline( $result['content'] ) ),
					/* Translators: %s: What the preview is shown with, e.g., "order 123". */
					'message' => sprintf( __( 'Shown with %s.', 'custom-emails-for-woocommerce' ), $object['title'] ),
					'verdict' => sprintf(
						(
							$checks['is_sent'] ?
							/* Translators: %s: What the email is about, e.g., "order 123". */
							__( 'Nothing blocks this email for %s.', 'custom-emails-for-woocommerce' ) :
							/* Translators: %s: What the email is about, e.g., "order 123". */
							__( 'This email is not sent for %s.', 'custom-emails-for-woocommerce' )
						),
						$object['title']
					),
					'is_sent' => $checks['is_sent'],
					'checks'  => $checks['checks'],
				)
			);
		}

		/**
		 * AJAX: test email. Goes only to the address that was entered.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 */
		public function ajax_test() {
			list( $email, $object ) = $this->read_request();
			$to                     = ( isset( $_POST['to'] ) ? sanitize_email( wp_unslash( $_POST['to'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			if ( ! is_email( $to ) ) {
				wp_send_json_error( array( 'message' => __( 'Please enter a valid email address.', 'custom-emails-for-woocommerce' ) ) );
			}
			$result = $this->render( $email, $object );

			// Not a real email of the order.
			add_filter( 'woocommerce_email_log_add_order_note', '__return_false' );
			add_filter( 'woocommerce_email_log_context', array( $this, 'mark_as_test' ) );
			add_action( 'wp_mail_failed', array( $this, 'save_mail_error' ) );

			wpfactory_wc_custom_emails()->core->shortcodes->is_test = true;
			$is_sent = $email->send(
				$to,
				/* Translators: %s: Email subject. */
				sprintf( __( '[Test] %s', 'custom-emails-for-woocommerce' ), $result['subject'] ),
				$result['content'],
				$email->get_headers(),
				$email->get_attachments()
			);
			wpfactory_wc_custom_emails()->core->shortcodes->is_test = false;

			if ( ! $is_sent ) {
				wp_send_json_error( array( 'message' => trim( __( 'Your site could not send the email.', 'custom-emails-for-woocommerce' ) . ' ' . $this->mail_error ) ) );
			}
			/* Translators: %s: Email address. */
			wp_send_json_success( array( 'message' => sprintf( __( 'Your site has sent the test to %s. If it does not arrive, look in the spam folder.', 'custom-emails-for-woocommerce' ), $to ) ) );
		}

		/**
		 * Mark as test in the WooCommerce logs.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param array $context Context.
		 *
		 * @return array
		 */
		public function mark_as_test( $context ) {
			$context['is_test'] = true;
			return $context;
		}

		/**
		 * Save mail error.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param WP_Error $error Error.
		 */
		public function save_mail_error( $error ) {
			$this->mail_error = $error->get_error_message();
		}
	}

endif;

return new WPFactory_WC_Custom_Emails_Tools();
