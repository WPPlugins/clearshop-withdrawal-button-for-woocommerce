<?php
/**
 * Plugin options.
 *
 * @package ClearShop
 */

defined( 'ABSPATH' ) || exit;

/** Reads options with defaults. */
class CSEUC_Options {

	const KEY = 'cseuc_options';

	/** Default values. */
	public static function defaults() {
		return array(
			'withdrawal_on'     => 'yes',
			'page_id'           => 0,
			'footer_link'       => 'yes',
			'account_link'      => 'yes',
			'email_link'        => 'yes',
			'label_open'        => '',
			'label_confirm'     => '',
			'admin_email'       => '',
			'guarantee_on'      => 'no',
			'guarantee_images'  => array(),
			'guarantee_product' => 'yes',
			'guarantee_check'   => 'yes',
			'lowest_on'         => 'yes',
			'lowest_loop'       => 'no',
			'lowest_text'       => '',
			'delete_data'       => 'no',
		);
	}

	/** All options. */
	public static function all() {
		return wp_parse_args( (array) get_option( self::KEY, array() ), self::defaults() );
	}

	/**
	 * One option.
	 *
	 * @param string $name Option name.
	 */
	public static function get( $name ) {
		$all = self::all();
		return $all[ $name ] ?? null;
	}

	/**
	 * Whether a yes/no option is on.
	 *
	 * @param string $name Option name.
	 */
	public static function on( $name ) {
		return 'yes' === self::get( $name );
	}

	/**
	 * Save some options and keep the others.
	 *
	 * @param array $values New values.
	 */
	public static function save( array $values ) {
		update_option( self::KEY, array_merge( self::all(), $values ) );
	}
}
