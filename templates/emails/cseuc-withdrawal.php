<?php
/**
 * Withdrawal email (HTML). Copy to yourtheme/woocommerce/emails/cseuc-withdrawal.php to change it.
 *
 * @package ClearShop
 *
 * @var object   $row                Withdrawal.
 * @var string   $when               Date and time.
 * @var string   $email_heading      Heading.
 * @var string   $additional_content Extra text.
 * @var bool     $sent_to_admin      For the shop.
 * @var WC_Email $email              Email.
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_email_header', $email_heading, $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook. ?>
<p>
<?php
if ( $sent_to_admin ) {
	esc_html_e( 'A customer sent this withdrawal on your website. Please check it and answer the customer.', 'clearshop-withdrawal-button-for-woocommerce' );
} else {
	/* translators: %s: customer name. */
	printf( esc_html__( 'Hello %s, this email confirms that we received your withdrawal. Keep it for your records.', 'clearshop-withdrawal-button-for-woocommerce' ), esc_html( $row->name ) );
}
?>
</p>
<blockquote><?php echo nl2br( esc_html( $row->statement ) ); ?></blockquote>
<p>
	<strong><?php esc_html_e( 'Received on:', 'clearshop-withdrawal-button-for-woocommerce' ); ?></strong> <?php echo esc_html( $when ); ?><br>
	<strong><?php esc_html_e( 'Reference:', 'clearshop-withdrawal-button-for-woocommerce' ); ?></strong> <?php echo esc_html( $row->reference ); ?><br>
	<strong><?php esc_html_e( 'Order number:', 'clearshop-withdrawal-button-for-woocommerce' ); ?></strong> <?php echo esc_html( $row->order_number ); ?><br>
	<strong><?php esc_html_e( 'Email:', 'clearshop-withdrawal-button-for-woocommerce' ); ?></strong> <?php echo esc_html( $row->email ); ?>
</p>
<?php if ( $sent_to_admin ) : ?>
	<p>
	<?php
	if ( $row->order_id ) {
		$cseuc_order = wc_get_order( $row->order_id );
		if ( $cseuc_order ) {
			echo '<a href="' . esc_url( $cseuc_order->get_edit_order_url() ) . '">' . esc_html__( 'Open the order', 'clearshop-withdrawal-button-for-woocommerce' ) . '</a>';
		}
	} else {
		esc_html_e( 'No order with this number and email address was found. Please look for it by hand.', 'clearshop-withdrawal-button-for-woocommerce' );
	}
	?>
	</p>
<?php else : ?>
	<p><?php esc_html_e( 'This email confirms receipt only. We will check your withdrawal and contact you about the next steps.', 'clearshop-withdrawal-button-for-woocommerce' ); ?></p>
	<?php
endif;
if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}
do_action( 'woocommerce_email_footer', $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook.
