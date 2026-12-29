<?php
/**
 * Tables, the withdrawal page and scheduled jobs.
 *
 * @package ClearShop
 */

defined( 'ABSPATH' ) || exit;

/** Install and upgrade steps. */
class CSEUC_Install {

	const DB_VERSION = '1';

	/** Runs on activation. */
	public static function activate() {
		self::tables();
		$page = (int) CSEUC_Options::get( 'page_id' );
		if ( ! $page || ! get_post( $page ) ) {
			$page = wp_insert_post(
				array(
					'post_title'     => CSEUC_Labels::open(),
					'post_name'      => 'withdraw-from-contract',
					'post_content'   => '<!-- wp:shortcode -->[cseuc_withdrawal_form]<!-- /wp:shortcode -->',
					'post_status'    => 'publish',
					'post_type'      => 'page',
					'comment_status' => 'closed',
				)
			);
			if ( $page && ! is_wp_error( $page ) ) {
				CSEUC_Options::save( array( 'page_id' => (int) $page ) );
			}
		}
		update_option( 'cseuc_seed_from', 0, false );
	}

	/** Runs on deactivation. */
	public static function deactivate() {
		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			as_unschedule_all_actions( 'cseuc_seed_prices' );
			as_unschedule_all_actions( 'cseuc_daily' );
		}
	}

	/** Creates missing tables after an update. */
	public static function maybe_upgrade() {
		if ( self::DB_VERSION !== get_option( 'cseuc_db' ) ) {
			self::tables();
		}
	}

	/** Creates or updates the tables. */
	private static function tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE {$wpdb->prefix}cseuc_withdrawals (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			reference varchar(20) NOT NULL,
			order_id bigint(20) unsigned NOT NULL DEFAULT 0,
			order_number varchar(100) NOT NULL DEFAULT '',
			name varchar(200) NOT NULL,
			email varchar(200) NOT NULL,
			items longtext NOT NULL,
			statement longtext NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'new',
			created_gmt datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY reference (reference),
			KEY email (email),
			KEY status (status)
			) $charset;"
		);
		dbDelta(
			"CREATE TABLE {$wpdb->prefix}cseuc_prices (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			product_id bigint(20) unsigned NOT NULL,
			price decimal(26,8) NOT NULL,
			on_sale tinyint(1) NOT NULL DEFAULT 0,
			recorded_gmt datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY product (product_id,recorded_gmt)
			) $charset;"
		);
		update_option( 'cseuc_db', self::DB_VERSION );
	}
}
