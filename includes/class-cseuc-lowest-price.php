<?php
/**
 * Lowest price of the 30 days before a price reduction, Article 6a of Directive 98/6/EC.
 *
 * @package ClearShop
 */

defined( 'ABSPATH' ) || exit;

/** Price log and display. */
class CSEUC_Lowest_Price {

	/** Hooks. */
	public static function init() {
		if ( ! CSEUC_Options::on( 'lowest_on' ) ) {
			return;
		}
		add_action( 'woocommerce_new_product', array( __CLASS__, 'log_id' ) );
		add_action( 'woocommerce_update_product', array( __CLASS__, 'log_id' ) );
		add_action( 'woocommerce_new_product_variation', array( __CLASS__, 'log_id' ) );
		add_action( 'woocommerce_update_product_variation', array( __CLASS__, 'log_id' ) );
		add_action( 'before_delete_post', array( __CLASS__, 'forget' ) );
		add_filter( 'woocommerce_get_price_html', array( __CLASS__, 'price_html' ), 50, 2 );
		add_action( 'cseuc_seed_prices', array( __CLASS__, 'seed' ) );
		add_action( 'cseuc_daily', array( __CLASS__, 'daily' ) );
		add_action( 'init', array( __CLASS__, 'schedule' ), 20 );
	}

	/** Table name. */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'cseuc_prices';
	}

	/** Background jobs. */
	public static function schedule() {
		if ( ! is_admin() || ! function_exists( 'as_has_scheduled_action' ) ) {
			return;
		}
		if ( false !== get_option( 'cseuc_seed_from' ) && ! as_has_scheduled_action( 'cseuc_seed_prices' ) ) {
			as_enqueue_async_action( 'cseuc_seed_prices', array(), 'cseuc' );
		}
		if ( ! as_has_scheduled_action( 'cseuc_daily' ) ) {
			as_schedule_recurring_action( time() + HOUR_IN_SECONDS, DAY_IN_SECONDS, 'cseuc_daily', array(), 'cseuc' );
		}
	}

	/** Records the current price of every product, 200 at a time. */
	public static function seed() {
		global $wpdb;
		$from = (int) get_option( 'cseuc_seed_from', 0 );
		$ids  = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE ID > %d AND post_type IN ('product','product_variation') AND post_status IN ('publish','private') ORDER BY ID LIMIT 200", $from ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Batch job.
		if ( ! $ids ) {
			delete_option( 'cseuc_seed_from' );
			return;
		}
		array_map( array( __CLASS__, 'log_id' ), $ids );
		update_option( 'cseuc_seed_from', (int) end( $ids ), false );
		as_enqueue_async_action( 'cseuc_seed_prices', array(), 'cseuc' );
	}

	/** Checks all prices once a day, so changes made by imports are not missed, and drops old rows. */
	public static function daily() {
		global $wpdb;
		$table = self::table();
		// The newest row before the limit is still needed: it was in force on that day.
		$old = $wpdb->get_col( $wpdb->prepare( 'SELECT a.id FROM %i a WHERE a.recorded_gmt < %s AND EXISTS (SELECT 1 FROM %i b WHERE b.product_id = a.product_id AND b.id > a.id AND b.recorded_gmt < %s) LIMIT 5000', $table, gmdate( 'Y-m-d H:i:s', time() - 400 * DAY_IN_SECONDS ), $table, gmdate( 'Y-m-d H:i:s', time() - 400 * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
		foreach ( $old as $id ) {
			$wpdb->delete( $table, array( 'id' => (int) $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
		}
		update_option( 'cseuc_seed_from', 0, false );
		as_enqueue_async_action( 'cseuc_seed_prices', array(), 'cseuc' );
	}

	/**
	 * Adds a row when the price or the sale state changed.
	 *
	 * @param int $id Product ID.
	 */
	public static function log_id( $id ) {
		global $wpdb;
		$product = wc_get_product( $id );
		if ( ! $product || $product->is_type( array( 'variable', 'grouped' ) ) || '' === $product->get_price( 'edit' ) ) {
			return;
		}
		$price = wc_format_decimal( $product->get_price( 'edit' ), 8 );
		$sale  = (int) $product->is_on_sale( 'edit' );
		$last  = $wpdb->get_row( $wpdb->prepare( 'SELECT price, on_sale FROM %i WHERE product_id = %d ORDER BY id DESC LIMIT 1', self::table(), $product->get_id() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
		if ( $last && abs( (float) $last->price - (float) $price ) < 0.000001 && (int) $last->on_sale === $sale ) {
			return;
		}
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
			self::table(),
			array(
				'product_id'   => $product->get_id(),
				'price'        => $price,
				'on_sale'      => $sale,
				'recorded_gmt' => gmdate( 'Y-m-d H:i:s' ),
			),
			array( '%d', '%s', '%d', '%s' )
		);
		wp_cache_delete( 'low_' . $product->get_id(), 'cseuc' );
	}

	/**
	 * Removes the log of a deleted product.
	 *
	 * @param int $id Post ID.
	 */
	public static function forget( $id ) {
		global $wpdb;
		if ( in_array( get_post_type( $id ), array( 'product', 'product_variation' ), true ) ) {
			$wpdb->delete( self::table(), array( 'product_id' => $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
		}
	}

	/**
	 * Lowest price in the 30 days before the current reduction started, or null when it is not known.
	 *
	 * @param int $id Product ID.
	 * @return float|null
	 */
	public static function lowest( $id ) {
		global $wpdb;
		$hit = wp_cache_get( 'low_' . $id, 'cseuc' );
		if ( false !== $hit ) {
			return 'none' === $hit ? null : (float) $hit;
		}
		$rows   = $wpdb->get_results( $wpdb->prepare( 'SELECT price, on_sale, recorded_gmt FROM %i WHERE product_id = %d ORDER BY id DESC LIMIT 500', self::table(), $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
		$result = self::calculate( $rows );
		wp_cache_set( 'low_' . $id, null === $result ? 'none' : $result, 'cseuc', HOUR_IN_SECONDS );
		return $result;
	}

	/**
	 * Pure calculation on rows sorted from new to old.
	 *
	 * @param object[] $rows price, on_sale, recorded_gmt.
	 * @return float|null
	 */
	public static function calculate( array $rows ) {
		if ( ! $rows || ! (int) $rows[0]->on_sale ) {
			return null;
		}
		$n = count( $rows );
		$i = 0;
		// Every new price during a running sale is a new reduction, unless the shop allows step-by-step reductions.
		if ( apply_filters( 'cseuc_progressive_reduction', false ) ) {
			while ( $i + 1 < $n && (int) $rows[ $i + 1 ]->on_sale ) {
				++$i;
			}
		}
		$start = strtotime( $rows[ $i ]->recorded_gmt . ' UTC' );
		$from  = $start - 30 * DAY_IN_SECONDS;
		$low   = null;
		for ( $k = $i + 1; $k < $n; $k++ ) {
			$low = null === $low ? (float) $rows[ $k ]->price : min( $low, (float) $rows[ $k ]->price );
			if ( strtotime( $rows[ $k ]->recorded_gmt . ' UTC' ) <= $from ) {
				break; // This price was in force when the 30 days began, older ones do not count.
			}
		}
		return $low;
	}

	/**
	 * Adds the text below a sale price.
	 *
	 * @param string     $html    Price HTML.
	 * @param WC_Product $product Product.
	 */
	public static function price_html( $html, $product ) {
		if ( ( is_admin() && ! wp_doing_ajax() ) || ! $product instanceof WC_Product || $product->is_type( array( 'variable', 'grouped' ) ) || ! $product->is_on_sale() ) {
			return $html;
		}
		$single = is_product() && ( get_queried_object_id() === $product->get_id() || get_queried_object_id() === $product->get_parent_id() );
		if ( ! $single && ! wp_doing_ajax() && ! CSEUC_Options::on( 'lowest_loop' ) ) {
			return $html;
		}
		$low = self::lowest( $product->get_id() );
		if ( null === $low ) {
			return $html;
		}
		$text = trim( (string) CSEUC_Options::get( 'lowest_text' ) );
		/* translators: {price}: price. Keep {price} as it is. */
		$text  = '' !== $text ? $text : __( 'Lowest price in the last 30 days before the reduction: {price}', 'clearshop-withdrawal-button-for-woocommerce' );
		$price = wc_price( wc_get_price_to_display( $product, array( 'price' => $low ) ) );
		return $html . '<small class="cseuc-lowest">' . str_replace( '{price}', $price, esc_html( $text ) ) . '</small>';
	}
}
