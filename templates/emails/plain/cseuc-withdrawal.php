<?php
/**
 * Withdrawal email (plain text).
 *
 * @package ClearShop
 *
 * @var object $row           Withdrawal.
 * @var string $when          Date and time.
 * @var string $email_heading Heading.
 * @var bool   $sent_to_admin For the shop.
 */

defined( 'ABSPATH' ) || exit;

echo esc_html( wp_strip_all_tags( $email_heading ) ) . "\n\n";
echo esc_html( $row->statement ) . "\n\n";
echo esc_html__( 'Received on:', 'clearshop-withdrawal-button-for-woocommerce' ) . ' ' . esc_html( $when ) . "\n";
echo esc_html__( 'Reference:', 'clearshop-withdrawal-button-for-woocommerce' ) . ' ' . esc_html( $row->reference ) . "\n";
echo esc_html__( 'Order number:', 'clearshop-withdrawal-button-for-woocommerce' ) . ' ' . esc_html( $row->order_number ) . "\n";
echo esc_html__( 'Email:', 'clearshop-withdrawal-button-for-woocommerce' ) . ' ' . esc_html( $row->email ) . "\n\n";
if ( ! $sent_to_admin ) {
	echo esc_html__( 'This email confirms receipt only. We will check your withdrawal and contact you about the next steps.', 'clearshop-withdrawal-button-for-woocommerce' ) . "\n";
}
