<?php
/**
 * Stores withdrawal statements and sends the emails.
 *
 * @package ClearShop
 */

defined( 'ABSPATH' ) || exit;

/** Data and email handling. */
class CSEUC_Withdrawals {

	/** Hooks. */
	public static function init() {
		add_filter( 'woocommerce_email_classes', array( __CLASS__, 'emails' ) );
	}

	/** Table name. */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'cseuc_withdrawals';
	}

	/**
	 * Register emails.
	 *
	 * @param array $emails WooCommerce emails.
	 */
	public static function emails( $emails ) {
		require_once CSEUC_DIR . 'includes/class-cseuc-email.php';
		$emails['CSEUC_Email_Customer'] = new CSEUC_Email_Customer();
		$emails['CSEUC_Email_Admin']    = new CSEUC_Email_Admin();
		return $emails;
	}

	/**
	 * Finds the order that belongs to a number and an email address.
	 *
	 * @param string $number Order number typed by the customer.
	 * @param string $email  Email typed by the customer.
	 * @return WC_Order|null
	 */
	public static function match_order( $number, $email ) {
		$clean = ltrim( trim( $number ), '#' );
		$id    = absint( apply_filters( 'woocommerce_shortcode_order_tracking_order_id', $clean ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce filter used by order number plugins.
		$order = $id ? wc_get_order( $id ) : null;
		if ( $order instanceof WC_Order && 0 === strcasecmp( $order->get_billing_email(), $email ) ) {
			return $order;
		}
		return null;
	}

	/**
	 * Saves a statement and sends both emails.
	 *
	 * @param array $data name, email, order_number, items.
	 * @return object|null Saved row.
	 */
	public static function create( array $data ) {
		global $wpdb;
		$order = self::match_order( $data['order_number'], $data['email'] );
		$row   = array(
			'reference'    => 'W-' . strtoupper( wp_generate_password( 10, false ) ),
			'order_id'     => $order ? $order->get_id() : 0,
			'order_number' => $data['order_number'],
			'name'         => $data['name'],
			'email'        => $data['email'],
			'items'        => $data['items'],
			'statement'    => self::statement( $data ),
			'status'       => 'new',
			'created_gmt'  => gmdate( 'Y-m-d H:i:s' ),
		);
		$row   = apply_filters( 'cseuc_new_withdrawal', $row, $order );
		if ( ! $wpdb->insert( self::table(), $row ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
			return null;
		}
		$saved = self::get( $row['reference'] );
		if ( $order ) {
			/* translators: %s: reference of the withdrawal. */
			$order->add_order_note( sprintf( __( 'The customer withdrew from this contract online. Reference: %s', 'clearshop-withdrawal-button-for-woocommerce' ), $row['reference'] ) );
		}
		$mails = WC()->mailer()->get_emails();
		$mails['CSEUC_Email_Customer']->trigger( $saved );
		$mails['CSEUC_Email_Admin']->trigger( $saved );
		do_action( 'cseuc_withdrawal_created', $saved, $order );
		return $saved;
	}

	/**
	 * Text of the statement.
	 *
	 * @param array $data Form data.
	 */
	public static function statement( array $data ) {
		$what = '' !== $data['items'] ? $data['items'] : __( 'the whole order', 'clearshop-withdrawal-button-for-woocommerce' );
		/* translators: 1: customer name, 2: order number, 3: goods or services. */
		return sprintf( __( 'I, %1$s, withdraw from my contract under order number %2$s for: %3$s.', 'clearshop-withdrawal-button-for-woocommerce' ), $data['name'], $data['order_number'], $what );
	}

	/**
	 * Reads one row.
	 *
	 * @param string $reference Reference.
	 */
	public static function get( $reference ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE reference = %s', self::table(), $reference ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
	}

	/**
	 * Local date and time with time zone.
	 *
	 * @param string $gmt GMT time from the database.
	 */
	public static function when( $gmt ) {
		$t = strtotime( $gmt . ' UTC' );
		return wp_date( get_option( 'date_format' ) . ' H:i:s T', $t );
	}
}
