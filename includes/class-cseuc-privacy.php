<?php
/**
 * Personal data: policy text, export and erasure.
 *
 * @package ClearShop
 */

defined( 'ABSPATH' ) || exit;

/** WordPress privacy tools. */
class CSEUC_Privacy {

	/** Hooks. */
	public static function init() {
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'exporters' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'erasers' ) );
		add_action( 'admin_init', array( __CLASS__, 'policy' ) );
	}

	/** Suggested text for the privacy policy. */
	public static function policy() {
		if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
			wp_add_privacy_policy_content( 'ClearShop Withdrawal Button for WooCommerce', '<p>' . esc_html__( 'When you withdraw from a contract online, we store your name, email address, order number, your statement and the time you sent it. We need this data to handle your withdrawal and to prove that we received it.', 'clearshop-withdrawal-button-for-woocommerce' ) . '</p>' );
		}
	}

	/**
	 * Exporter.
	 *
	 * @param array $list Exporters.
	 */
	public static function exporters( $list ) {
		$list['cseuc'] = array(
			'exporter_friendly_name' => __( 'Withdrawals', 'clearshop-withdrawal-button-for-woocommerce' ),
			'callback'               => array( __CLASS__, 'export' ),
		);
		return $list;
	}

	/**
	 * Eraser.
	 *
	 * @param array $list Erasers.
	 */
	public static function erasers( $list ) {
		$list['cseuc'] = array(
			'eraser_friendly_name' => __( 'Withdrawals', 'clearshop-withdrawal-button-for-woocommerce' ),
			'callback'             => array( __CLASS__, 'erase' ),
		);
		return $list;
	}

	/**
	 * Rows of one person.
	 *
	 * @param string $email Email.
	 */
	private static function rows( $email ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE email = %s ORDER BY id', CSEUC_Withdrawals::table(), $email ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
	}

	/**
	 * Export.
	 *
	 * @param string $email Email.
	 */
	public static function export( $email ) {
		$data = array();
		foreach ( self::rows( $email ) as $r ) {
			$data[] = array(
				'group_id'    => 'cseuc',
				'group_label' => __( 'Withdrawals', 'clearshop-withdrawal-button-for-woocommerce' ),
				'item_id'     => 'cseuc-' . $r->id,
				'data'        => array(
					array(
						'name'  => __( 'Reference', 'clearshop-withdrawal-button-for-woocommerce' ),
						'value' => $r->reference,
					),
					array(
						'name'  => __( 'Statement', 'clearshop-withdrawal-button-for-woocommerce' ),
						'value' => $r->statement,
					),
					array(
						'name'  => __( 'Received', 'clearshop-withdrawal-button-for-woocommerce' ),
						'value' => CSEUC_Withdrawals::when( $r->created_gmt ),
					),
				),
			);
		}
		return array(
			'data' => $data,
			'done' => true,
		);
	}

	/**
	 * Erases handled withdrawals. Open ones are kept, because the shop still has to act on them.
	 *
	 * @param string $email Email.
	 */
	public static function erase( $email ) {
		global $wpdb;
		$removed = 0;
		$kept    = 0;
		foreach ( self::rows( $email ) as $r ) {
			if ( 'done' !== $r->status ) {
				++$kept;
				continue;
			}
			$wpdb->delete( CSEUC_Withdrawals::table(), array( 'id' => $r->id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
			++$removed;
		}
		return array(
			'items_removed'  => $removed,
			'items_retained' => $kept,
			'messages'       => $kept ? array( __( 'Withdrawals that are not handled yet were kept.', 'clearshop-withdrawal-button-for-woocommerce' ) ) : array(),
			'done'           => true,
		);
	}
}
