<?php
/**
 * Custom Emails for WooCommerce - Ready Emails Class
 *
 * Emails that fill in the form on the settings page. Nothing is saved until the merchant saves the form.
 *
 * @version 4.0.0
 * @since   4.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Custom_Emails
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WPFactory_WC_Custom_Emails_Ready_Emails' ) ) :

	/**
	 * WPFactory_WC_Custom_Emails_Ready_Emails class.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 */
	class WPFactory_WC_Custom_Emails_Ready_Emails {

		/**
		 * Get ready emails.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @return array ID => `title`, `desc`, `note` (what to check before saving), `fields` (setting => value).
		 */
		public function get() {
			$hello  = sprintf(
				/* Translators: %s: Shortcode with the first name. */
				__( 'Hi %s,', 'custom-emails-for-woocommerce' ),
				'[order_billing_first_name]'
			);
			$emails = array(
				'pickup'   => array(
					'title'  => __( 'Ready for pickup', 'custom-emails-for-woocommerce' ),
					'desc'   => __( 'Tells the customer that the order can be collected.', 'custom-emails-for-woocommerce' ),
					'note'   => __( 'Add your opening hours to the text.', 'custom-emails-for-woocommerce' ),
					'fields' => array(
						'recipient' => '%customer%',
						/* Translators: %s: Order number placeholder. */
						'subject'   => sprintf( __( 'Your order %s is ready for pickup', 'custom-emails-for-woocommerce' ), '{order_number}' ),
						'heading'   => __( 'Ready for pickup', 'custom-emails-for-woocommerce' ),
						'content'   => $this->get_text(
							array(
								$hello,
								/* Translators: %s: Order number shortcode. */
								sprintf( __( 'Your order %s is ready. You can collect it here:', 'custom-emails-for-woocommerce' ), '[order_number]' ),
								'[site_title]' . "\n" . '[site_address]',
								__( 'Please bring the order number with you.', 'custom-emails-for-woocommerce' ),
								'[order_details]',
							)
						),
					) + $this->get_pickup_fields(),
				),
				'cod'      => array(
					'title'  => __( 'Cash on delivery', 'custom-emails-for-woocommerce' ),
					'desc'   => __( 'Asks the customer to have the amount ready.', 'custom-emails-for-woocommerce' ),
					'note'   => '',
					'fields' => array(
						'trigger'   => array( 'woocommerce_order_status_processing_notification' ),
						'recipient' => '%customer%',
						'required_order_payment_gateway_ids' => array( 'cod' ),
						/* Translators: %s: Order number placeholder. */
						'subject'   => sprintf( __( 'Order %s: you pay on delivery', 'custom-emails-for-woocommerce' ), '{order_number}' ),
						'heading'   => __( 'You pay on delivery', 'custom-emails-for-woocommerce' ),
						'content'   => $this->get_text(
							array(
								$hello,
								/* Translators: %s: Order total shortcode. */
								sprintf( __( 'Thank you for your order. You pay when it arrives: please have %s ready.', 'custom-emails-for-woocommerce' ), '[order_total format="price"]' ),
								__( 'We deliver to:', 'custom-emails-for-woocommerce' ) . "\n" . '[order_shipping_address]',
								'[order_details]',
							)
						),
					),
				),
				'thanks'   => array(
					'title'  => __( 'Thank you after 7 days', 'custom-emails-for-woocommerce' ),
					'desc'   => __( 'A short thank you, one week after the order is completed.', 'custom-emails-for-woocommerce' ),
					'note'   => '',
					'fields' => array(
						'trigger'                 => array( 'woocommerce_order_status_completed_notification' ),
						'delay'                   => 7,
						'delay_unit'              => DAY_IN_SECONDS,
						'recipient'               => '%customer%',
						'required_order_statuses' => array( 'wc-completed' ),
						'subject'                 => __( 'Thank you for your order', 'custom-emails-for-woocommerce' ),
						'heading'                 => __( 'Thank you', 'custom-emails-for-woocommerce' ),
						'content'                 => $this->get_text(
							array(
								$hello,
								/* Translators: %s: Site title shortcode. */
								sprintf( __( 'Thank you for shopping at %s. We hope that you enjoy what you bought.', 'custom-emails-for-woocommerce' ), '[site_title]' ),
								__( 'Is something not right? Reply to this email and tell us about it.', 'custom-emails-for-woocommerce' ),
							)
						),
					),
				),
				'review'   => array(
					'title'  => __( 'Ask for a review', 'custom-emails-for-woocommerce' ),
					'desc'   => __( 'Links to the reviews of the products, two weeks after the order is completed.', 'custom-emails-for-woocommerce' ),
					'note'   => ( wc_reviews_enabled() ? '' : __( 'Product reviews are turned off in WooCommerce > Settings > Products.', 'custom-emails-for-woocommerce' ) ),
					'fields' => array(
						'trigger'                 => array( 'woocommerce_order_status_completed_notification' ),
						'delay'                   => 14,
						'delay_unit'              => DAY_IN_SECONDS,
						'recipient'               => '%customer%',
						'required_order_statuses' => array( 'wc-completed' ),
						'subject'                 => __( 'How do you like your order?', 'custom-emails-for-woocommerce' ),
						'heading'                 => __( 'Tell us what you think', 'custom-emails-for-woocommerce' ),
						'content'                 => $this->get_text(
							array(
								$hello,
								__( 'Would you write a short review? It helps other customers to choose.', 'custom-emails-for-woocommerce' ),
								'[order_item_review_links]',
								__( 'Thank you!', 'custom-emails-for-woocommerce' ),
							)
						),
					),
				),
				'backorder' => array(
					'title'  => __( 'Product on backorder', 'custom-emails-for-woocommerce' ),
					'desc'   => __( 'Tells you when a customer buys more than you have.', 'custom-emails-for-woocommerce' ),
					'note'   => '',
					'fields' => array(
						'trigger'   => array( 'woocommerce_product_on_backorder_notification' ),
						'recipient' => get_option( 'admin_email' ),
						/* Translators: %s: Product name shortcode. */
						'subject'   => sprintf( __( 'Backorder: %s', 'custom-emails-for-woocommerce' ), '[product_name]' ),
						'heading'   => __( 'Product on backorder', 'custom-emails-for-woocommerce' ),
						'content'   => $this->get_text(
							array(
								/* Translators: %1$s: Product name shortcode, %2$s: Order number shortcode. */
								sprintf( __( '%1$s was sold on backorder in order %2$s.', 'custom-emails-for-woocommerce' ), '<strong>[product_name]</strong>', '[order_number]' ),
								/* Translators: %s: SKU shortcode. */
								sprintf( __( 'SKU: %s', 'custom-emails-for-woocommerce' ), '[product_sku]' ) . "\n" .
								/* Translators: %s: Stock shortcode. */
								sprintf( __( 'In stock now: %s', 'custom-emails-for-woocommerce' ), '[product_stock_quantity]' ),
								'<a href="[product_edit_url]">' . __( 'Open the product', 'custom-emails-for-woocommerce' ) . '</a>',
							)
						),
					),
				),
				'supplier' => array(
					'title'  => __( 'Notice to a supplier', 'custom-emails-for-woocommerce' ),
					'desc'   => __( 'What to send and where, without prices.', 'custom-emails-for-woocommerce' ),
					'note'   => __( 'Write the address of your supplier into "Recipients". You can choose their products under "Order Options".', 'custom-emails-for-woocommerce' ),
					'fields' => array(
						'trigger'   => array( 'woocommerce_order_status_processing_notification' ),
						'recipient' => '',
						/* Translators: %1$s: Site title placeholder, %2$s: Order number placeholder. */
						'subject'   => sprintf( __( '%1$s: order %2$s to send', 'custom-emails-for-woocommerce' ), '{site_title}', '{order_number}' ),
						'heading'   => __( 'Order to send', 'custom-emails-for-woocommerce' ),
						'content'   => $this->get_text(
							array(
								/* Translators: %s: Order number shortcode. */
								sprintf( __( 'Please send these products for order %s:', 'custom-emails-for-woocommerce' ), '[order_number]' ),
								'[order_items_list]',
								__( 'Send to:', 'custom-emails-for-woocommerce' ) . "\n" . '[order_shipping_address]',
							)
						),
					),
				),
			);

			/**
			 * Ready emails.
			 *
			 * @since 4.0.0
			 */
			return apply_filters( 'wpfactory_wc_custom_emails_ready_emails', $emails );
		}

		/**
		 * Get text from paragraphs.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @param array $paragraphs Paragraphs.
		 *
		 * @return string
		 */
		public function get_text( $paragraphs ) {
			return implode( "\n\n", $paragraphs );
		}

		/**
		 * Get the trigger and the shipping methods of the pickup email.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @return array
		 */
		public function get_pickup_fields() {
			// Stores with their own status, e.g., "Ready for pickup".
			$trigger = array();
			foreach ( array_keys( wc_get_order_statuses() ) as $status ) {
				if ( preg_match( '/pick-?up|collect|ready/', $status ) ) {
					$trigger = array( 'woocommerce_order_status_' . substr( $status, 3 ) . '_notification' );
					break;
				}
			}
			if ( ! empty( $trigger ) ) {
				return array( 'trigger' => $trigger );
			}

			// Sent by hand from the order.
			return array(
				'trigger'       => array(),
				'admin_actions' => array( 'order_actions_single', 'order_actions_bulk', 'order_actions_preview' ),
			);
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
			<div class="wpfactory-wc-ce-card wpfactory-wc-ce-ready" data-prefix="<?php echo esc_attr( $email->get_field_key( '' ) ); ?>" data-is-new="<?php echo ( false === get_option( $email->get_option_key(), false ) ? '1' : '0' ); ?>">
				<h2><?php esc_html_e( 'Start from a ready email', 'custom-emails-for-woocommerce' ); ?></h2>
				<div class="wpfactory-wc-ce-body">
					<p class="wpfactory-wc-ce-intro"><?php esc_html_e( 'Choose one to fill in the form. Change what you like, then save.', 'custom-emails-for-woocommerce' ); ?></p>
					<div class="wpfactory-wc-ce-ready__list">
						<?php foreach ( $this->get() as $id => $ready ) : ?>
							<button type="button" data-ready="<?php echo esc_attr( $id ); ?>">
								<strong><?php echo esc_html( $ready['title'] ); ?></strong>
								<span><?php echo esc_html( $ready['desc'] ); ?></span>
							</button>
						<?php endforeach; ?>
					</div>
					<p class="wpfactory-wc-ce-status" role="status" hidden></p>
					<?php do_action( 'wpfactory_wc_custom_emails_after_ready_emails', $email ); ?>
				</div>
			</div>
			<?php
		}

		/**
		 * Get data for the script.
		 *
		 * @version 4.0.0
		 * @since   4.0.0
		 *
		 * @return array
		 */
		public function get_js_data() {
			$data = array();
			foreach ( $this->get() as $id => $ready ) {
				$message = __( 'The form is filled in and not saved yet.', 'custom-emails-for-woocommerce' );
				if ( empty( $ready['fields']['trigger'] ) ) {
					$message .= ' ' . __( 'You send this email yourself: open the order and choose it in "Order actions".', 'custom-emails-for-woocommerce' );
				}
				$data[ $id ] = array(
					// A field that is not listed goes back to its default, e.g., the delay of the email that was chosen before.
					'fields'  => $ready['fields'] + array(
						'delay'                              => 0,
						'delay_unit'                         => 1,
						'required_order_payment_gateway_ids' => array(),
						'required_order_statuses'            => array(),
					),
					'message' => trim( $message . ' ' . $ready['note'] ),
				);
			}
			return $data;
		}
	}

endif;

return new WPFactory_WC_Custom_Emails_Ready_Emails();
