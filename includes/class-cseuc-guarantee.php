<?php
/**
 * Harmonised notice on the legal guarantee, Implementing Regulation (EU) 2025/1960.
 *
 * @package ClearShop
 */

defined( 'ABSPATH' ) || exit;

/** Shows the official notice that the shop uploaded. */
class CSEUC_Guarantee {

	const SOURCE = 'https://commission.europa.eu/publications/harmonised-notice-legal-guarantee-conformity-and-harmonised-label-commercial-guarantee-durability_en';

	/** Hooks. */
	public static function init() {
		add_shortcode( 'cseuc_guarantee_notice', array( __CLASS__, 'html' ) );
		if ( ! CSEUC_Options::on( 'guarantee_on' ) ) {
			return;
		}
		if ( CSEUC_Options::on( 'guarantee_product' ) ) {
			add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'product' ), 45 );
		}
		if ( CSEUC_Options::on( 'guarantee_check' ) ) {
			add_action( 'woocommerce_review_order_before_submit', array( __CLASS__, 'show' ) );
			add_filter( 'render_block_woocommerce/checkout-actions-block', array( __CLASS__, 'block' ) );
		}
	}

	/** Image for the current language. */
	public static function image_id() {
		$images = (array) CSEUC_Options::get( 'guarantee_images' );
		$lang   = CSEUC_Labels::language();
		return absint( $images[ $lang ] ?? $images['default'] ?? 0 );
	}

	/** Notice HTML. */
	public static function html() {
		$id   = self::image_id();
		$full = $id ? wp_get_attachment_url( $id ) : '';
		if ( ! $full ) {
			return '';
		}
		$alt = get_post_meta( $id, '_wp_attachment_image_alt', true );
		$alt = $alt ? $alt : __( 'EU notice about the legal guarantee of conformity. Open the full-size notice.', 'clearshop-withdrawal-button-for-woocommerce' );
		return '<div class="cseuc-guarantee"><a href="' . esc_url( $full ) . '" target="_blank" rel="noopener">' . wp_get_attachment_image( $id, 'large', false, array( 'alt' => $alt ) ) . '</a></div>';
	}

	/** Prints the notice. */
	public static function show() {
		echo wp_kses_post( self::html() );
	}

	/** Product page: goods only, not downloads or services. */
	public static function product() {
		global $product;
		if ( $product instanceof WC_Product && ! $product->is_virtual() && ! $product->is_type( 'external' ) ) {
			self::show();
		}
	}

	/**
	 * Block checkout: above the order button.
	 *
	 * @param string $content Block HTML.
	 */
	public static function block( $content ) {
		return self::html() . $content;
	}
}
