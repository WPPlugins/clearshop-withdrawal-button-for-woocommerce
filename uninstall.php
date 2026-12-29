<?php
/**
 * Runs when the plugin is deleted. Withdrawals are legal records, so they are removed only when the shop asked for it.
 *
 * @package ClearShop
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$cseuc_options = (array) get_option( 'cseuc_options', array() );
if ( 'yes' === ( $cseuc_options['delete_data'] ?? 'no' ) ) {
	global $wpdb;
	foreach ( array( 'cseuc_withdrawals', 'cseuc_prices' ) as $cseuc_table ) {
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . $cseuc_table ) ); // phpcs:ignore WordPress.DB -- Own tables.
	}
	foreach ( array( 'cseuc_options', 'cseuc_db', 'cseuc_seed_from' ) as $cseuc_option ) {
		delete_option( $cseuc_option );
	}
}
