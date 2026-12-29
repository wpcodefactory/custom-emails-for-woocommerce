<?php
/**
 * Custom Emails for WooCommerce - Scheduled Section Settings
 *
 * @version 4.0.0
 * @since   1.3.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WPFactory_WC_Custom_Emails_Settings_Scheduled' ) ) :

class WPFactory_WC_Custom_Emails_Settings_Scheduled extends WPFactory_WC_Custom_Emails_Settings_Section {

	/**
	 * Constructor.
	 *
	 * @version 1.3.0
	 * @since   1.3.0
	 */
	function __construct() {
		$this->id   = 'scheduled';
		$this->desc = __( 'Scheduled', 'custom-emails-for-woocommerce' );
		parent::__construct();
	}

	/**
	 * Get what the email is about, with a link.
	 *
	 * @version 4.0.0
	 * @since   4.0.0
	 *
	 * @param   mixed  $object_id Object ID.
	 * @param   string $type      `order`, `user`, `product` or empty.
	 *
	 * @return  string Escaped HTML.
	 */
	static function get_object_html( $object_id, $type ) {
		if ( ! is_numeric( $object_id ) || ! $object_id ) {
			return ( is_scalar( $object_id ) && $object_id ? esc_html( $object_id ) : '' );
		}
		$url = '';
		if ( 'user' === $type ) {
			$user = get_user_by( 'id', $object_id );
			/* Translators: %s: User name or ID. */
			$title = sprintf( __( 'Customer %s', 'custom-emails-for-woocommerce' ), ( $user ? $user->display_name : '#' . $object_id ) );
			$url   = ( $user ? get_edit_user_link( $user->ID ) : '' );
		} elseif ( 'product' !== $type && is_a( ( $order = wc_get_order( $object_id ) ), 'WC_Order' ) ) {
			/* Translators: %s: Order number. */
			$title = sprintf( __( 'Order %s', 'custom-emails-for-woocommerce' ), $order->get_order_number() );
			$url   = $order->get_edit_order_url();
		} elseif ( ( $product = wc_get_product( $object_id ) ) ) {
			$title = $product->get_name();
			$url   = get_edit_post_link( $product->get_parent_id() ? $product->get_parent_id() : $product->get_id(), 'raw' );
		} else {
			$title = '#' . $object_id;
		}
		return ( $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $title ) . '</a>' : esc_html( $title ) );
	}

	/**
	 * Get the list.
	 *
	 * @version 4.0.0
	 * @since   1.3.0
	 *
	 * @return  string Escaped HTML.
	 */
	function get_delayed_emails_info() {
		$core   = wpfactory_wc_custom_emails()->core;
		$jobs   = $core->get_scheduled_emails();
		$emails = WC()->mailer()->get_emails();
		$format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
		if ( empty( $jobs ) ) {
			return '<p>' . esc_html__( 'No emails are waiting. Emails with a "Delay" are listed here until they are sent.', 'custom-emails-for-woocommerce' ) . '</p>';
		}
		$rows = '';
		foreach ( $jobs as $job ) {
			$title   = $core->email_settings->get_title( $job['email_id'] );
			$is_gone = ! isset( $emails[ $job['class'] ] );
			$type    = $job['type'];
			if ( '' === $type && ! $is_gone && 'user' === $emails[ $job['class'] ]->wpfactory_wc_ce_get_type() ) {
				$type = 'user';
			}
			$url      = wp_nonce_url( add_query_arg( 'wpfactory_wc_ce_unschedule', $job['key'], WPFactory_WC_Custom_Emails_Admin_Page::get_url( 'scheduled' ) ), 'wpfactory_wc_ce_unschedule' );
			$actions  = ( $is_gone ? '' : apply_filters( 'wpfactory_wc_custom_emails_scheduled_actions', '', $job ) );
			$actions .= '<a class="button wpfactory-wc-ce-confirm" data-confirm="' . esc_attr__( 'This email will not be sent. Continue?', 'custom-emails-for-woocommerce' ) . '" href="' . esc_url( $url ) . '">' . esc_html__( 'Cancel', 'custom-emails-for-woocommerce' ) . '</a>';
			$rows    .= '<tr>' .
				'<td class="is-title">' .
					( $is_gone ? esc_html( $title ) . '<br><small>' . esc_html__( 'This email was removed, so it will not be sent.', 'custom-emails-for-woocommerce' ) . '</small>' :
					'<a href="' . esc_url( WPFactory_WC_Custom_Emails_Admin_Page::get_email_url( $job['email_id'] ) ) . '">' . esc_html( $title ) . '</a>' ) .
				'</td>' .
				'<td data-label="' . esc_attr__( 'Date', 'custom-emails-for-woocommerce' ) . '">' . esc_html( wp_date( $format, $job['time'] ) ) .
					( $job['time'] < time() ? '<br><small>' . esc_html__( 'Due now', 'custom-emails-for-woocommerce' ) . '</small>' : '' ) .
				'</td>' .
				'<td data-label="' . esc_attr__( 'About', 'custom-emails-for-woocommerce' ) . '">' . self::get_object_html( $job['object_id'], $type ) . '</td>' .
				'<td class="is-actions">' . $actions . '</td>' .
			'</tr>';
		}
		return '<table class="wpfactory-wc-ce-list"><thead><tr>' .
				'<th>' . esc_html__( 'Email', 'custom-emails-for-woocommerce' ) . '</th>' .
				'<th>' . esc_html__( 'Date', 'custom-emails-for-woocommerce' ) . '</th>' .
				'<th>' . esc_html__( 'About', 'custom-emails-for-woocommerce' ) . '</th>' .
				'<th></th>' .
			'</tr></thead><tbody>' . $rows . '</tbody></table>' .
			'<p class="description">' . esc_html( sprintf(
				/* Translators: %s: Time. */
				__( 'Current time: %s', 'custom-emails-for-woocommerce' ),
				wp_date( $format )
			) ) . '</p>';
	}

	/**
	 * get_settings.
	 *
	 * @version 4.0.0
	 * @since   1.3.0
	 */
	function get_settings() {
		return array(
			array(
				'title' => __( 'Scheduled Emails', 'custom-emails-for-woocommerce' ),
				'type'  => 'title',
				'id'    => 'wpfactory_wc_custom_emails_scheduled',
			),
			array(
				'type'     => 'wpfactory_wc_ce_html',
				'callback' => array( $this, 'get_delayed_emails_info' ),
			),
			array(
				'type'  => 'sectionend',
				'id'    => 'wpfactory_wc_custom_emails_scheduled',
			),
		);
	}

}

endif;

return new WPFactory_WC_Custom_Emails_Settings_Scheduled();
