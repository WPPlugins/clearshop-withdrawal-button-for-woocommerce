<?php
/**
 * Admin screens: list of withdrawals and settings.
 *
 * @package ClearShop
 */

defined( 'ABSPATH' ) || exit;

/** Admin. */
class CSEUC_Admin {

	const PAGE = 'cseuc';

	/** Hooks. */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 60 );
		add_action( 'admin_post_cseuc_save', array( __CLASS__, 'save' ) );
		add_action( 'admin_post_cseuc_status', array( __CLASS__, 'status' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( CSEUC_FILE ), array( __CLASS__, 'links' ) );
	}

	/** Number of open withdrawals. */
	private static function open_count() {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status = 'new'", CSEUC_Withdrawals::table() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
	}

	/** Menu item under WooCommerce. */
	public static function menu() {
		$n     = self::open_count();
		$badge = $n ? ' <span class="awaiting-mod">' . number_format_i18n( $n ) . '</span>' : '';
		add_submenu_page( 'woocommerce', __( 'EU Shop Tools', 'clearshop-withdrawal-button-for-woocommerce' ), __( 'EU Shop Tools', 'clearshop-withdrawal-button-for-woocommerce' ) . $badge, 'manage_woocommerce', self::PAGE, array( __CLASS__, 'page' ) );
	}

	/**
	 * Settings link in the plugin list.
	 *
	 * @param array $links Links.
	 */
	public static function links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url( 'settings' ) ) . '">' . esc_html__( 'Settings', 'clearshop-withdrawal-button-for-woocommerce' ) . '</a>' );
		return $links;
	}

	/**
	 * Address of a tab.
	 *
	 * @param string $tab Tab.
	 */
	public static function url( $tab = 'list' ) {
		return admin_url( 'admin.php?page=' . self::PAGE . '&tab=' . $tab );
	}

	/**
	 * Media picker on our page only.
	 *
	 * @param string $hook Screen.
	 */
	public static function assets( $hook ) {
		if ( false !== strpos( $hook, '_page_' . self::PAGE ) ) {
			wp_enqueue_media();
			wp_enqueue_script( 'cseuc-admin', plugins_url( 'assets/admin.js', CSEUC_FILE ), array( 'jquery' ), CSEUC_VERSION, true );
			wp_localize_script( 'cseuc-admin', 'cseucAdmin', array( 'title' => __( 'Choose the official notice', 'clearshop-withdrawal-button-for-woocommerce' ) ) );
		}
	}

	/** What the separate Pro plugin adds. Shown only in its own tab. */
	private static function pro() {
		$items = array(
			__( 'Customers can tick single products and quantities, for a partial withdrawal', 'clearshop-withdrawal-button-for-woocommerce' ),
			__( 'Own order status "Withdrawal requested"', 'clearshop-withdrawal-button-for-woocommerce' ),
			__( 'Email reminder before the 14 days end', 'clearshop-withdrawal-button-for-woocommerce' ),
			__( 'Download all withdrawals as a CSV file', 'clearshop-withdrawal-button-for-woocommerce' ),
			__( 'Product safety details (GPSR) for the whole store or for single products', 'clearshop-withdrawal-button-for-woocommerce' ),
			__( 'GARAN durability label on product pages', 'clearshop-withdrawal-button-for-woocommerce' ),
		);
		echo '<h2>' . esc_html__( 'ClearShop Withdrawal Button Pro', 'clearshop-withdrawal-button-for-woocommerce' ) . '</h2>';
		echo '<p>' . esc_html__( 'Everything in this free plugin stays free and complete. Pro is a separate plugin for stores that want less manual work:', 'clearshop-withdrawal-button-for-woocommerce' ) . '</p><ul class="ul-disc">';
		foreach ( $items as $item ) {
			echo '<li>' . esc_html( $item ) . '</li>';
		}
		echo '</ul><p><a class="button button-primary" href="' . esc_url( 'https://checkout.freemius.com/plugin/51653/plan/91681/' ) . '" target="_blank" rel="noopener">' . esc_html__( 'Get Pro', 'clearshop-withdrawal-button-for-woocommerce' ) . '</a></p>';
		echo '<p class="description">' . esc_html__( 'Yearly license for one store, with a 14-day money-back guarantee. Payment is handled by Freemius on its own page.', 'clearshop-withdrawal-button-for-woocommerce' ) . '</p>';
	}

	/** Page with tabs. */
	public static function page() {
		$tabs = apply_filters(
			'cseuc_admin_tabs',
			array(
				'list'     => __( 'Withdrawals', 'clearshop-withdrawal-button-for-woocommerce' ),
				'settings' => __( 'Settings', 'clearshop-withdrawal-button-for-woocommerce' ),
			)
		);
		if ( ! defined( 'CSEUP_FILE' ) ) {
			$tabs['pro'] = __( 'Pro', 'clearshop-withdrawal-button-for-woocommerce' );
		}
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'list'; // phpcs:ignore WordPress.Security.NonceVerification -- Only chooses a tab.
		$tab  = isset( $tabs[ $tab ] ) ? $tab : 'list';
		echo '<div class="wrap"><h1>' . esc_html__( 'EU Shop Tools', 'clearshop-withdrawal-button-for-woocommerce' ) . '</h1><nav class="nav-tab-wrapper">';
		foreach ( $tabs as $key => $name ) {
			echo '<a class="nav-tab' . ( $key === $tab ? ' nav-tab-active' : '' ) . '" href="' . esc_url( self::url( $key ) ) . '">' . esc_html( $name ) . '</a>';
		}
		echo '</nav>';
		if ( isset( $_GET['saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- Only shows a message.
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Saved.', 'clearshop-withdrawal-button-for-woocommerce' ) . '</p></div>';
		}
		if ( 'settings' === $tab ) {
			self::settings();
		} elseif ( 'list' === $tab ) {
			self::table();
		} elseif ( 'pro' === $tab ) {
			self::pro();
		} else {
			do_action( 'cseuc_admin_tab_' . $tab );
		}
		echo '</div>';
	}

	/** List of withdrawals. */
	private static function table() {
		global $wpdb;
		$per   = 30;
		$paged = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification -- Only chooses a page.
		$total = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', CSEUC_Withdrawals::table() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
		$rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY id DESC LIMIT %d OFFSET %d', CSEUC_Withdrawals::table(), $per, ( $paged - 1 ) * $per ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
		do_action( 'cseuc_before_list' );
		if ( ! $rows ) {
			$url = CSEUC_Form::url();
			echo '<p>' . esc_html__( 'No withdrawals yet. They will appear here, and you will get an email for each one.', 'clearshop-withdrawal-button-for-woocommerce' ) . '</p>';
			if ( $url ) {
				echo '<p><a class="button" href="' . esc_url( $url ) . '" target="_blank">' . esc_html__( 'Open the public form', 'clearshop-withdrawal-button-for-woocommerce' ) . '</a></p>';
			}
			return;
		}
		echo '<table class="wp-list-table widefat striped" style="margin-top:1em"><thead><tr>';
		foreach ( array( __( 'Received', 'clearshop-withdrawal-button-for-woocommerce' ), __( 'Customer', 'clearshop-withdrawal-button-for-woocommerce' ), __( 'Order', 'clearshop-withdrawal-button-for-woocommerce' ), __( 'Statement', 'clearshop-withdrawal-button-for-woocommerce' ), __( '14 days end on', 'clearshop-withdrawal-button-for-woocommerce' ), __( 'Status', 'clearshop-withdrawal-button-for-woocommerce' ) ) as $h ) {
			echo '<th scope="col">' . esc_html( $h ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( $rows as $r ) {
			$order = $r->order_id ? wc_get_order( $r->order_id ) : null;
			$due   = strtotime( $r->created_gmt . ' UTC' ) + 14 * DAY_IN_SECONDS;
			$done  = 'done' === $r->status;
			echo '<tr><td>' . esc_html( CSEUC_Withdrawals::when( $r->created_gmt ) ) . '<br><code>' . esc_html( $r->reference ) . '</code></td>';
			echo '<td>' . esc_html( $r->name ) . '<br><a href="mailto:' . esc_attr( $r->email ) . '">' . esc_html( $r->email ) . '</a></td><td>';
			if ( $order ) {
				echo '<a href="' . esc_url( $order->get_edit_order_url() ) . '">#' . esc_html( $order->get_order_number() ) . '</a><br>' . esc_html( wc_get_order_status_name( $order->get_status() ) );
			} else {
				echo esc_html( $r->order_number ) . '<br><em>' . esc_html__( 'no matching order', 'clearshop-withdrawal-button-for-woocommerce' ) . '</em>';
			}
			echo '</td><td>' . nl2br( esc_html( $r->statement ) ) . '</td>';
			echo '<td>' . ( $done ? '–' : '<span' . ( $due < time() ? ' style="color:#b32d2e;font-weight:600"' : '' ) . '>' . esc_html( wp_date( get_option( 'date_format' ), $due ) ) . '</span>' ) . '</td><td>';
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="cseuc_status"><input type="hidden" name="id" value="' . esc_attr( $r->id ) . '"><input type="hidden" name="to" value="' . ( $done ? 'new' : 'done' ) . '">';
			wp_nonce_field( 'cseuc_status_' . $r->id );
			echo ( $done ? esc_html__( 'Handled', 'clearshop-withdrawal-button-for-woocommerce' ) : '<strong>' . esc_html__( 'Open', 'clearshop-withdrawal-button-for-woocommerce' ) . '</strong>' ) . '<br><button class="button button-small">' . ( $done ? esc_html__( 'Open again', 'clearshop-withdrawal-button-for-woocommerce' ) : esc_html__( 'Mark as handled', 'clearshop-withdrawal-button-for-woocommerce' ) ) . '</button></form></td></tr>';
		}
		echo '</tbody></table><p class="description">' . esc_html__( 'As a rule, the shop must pay the money back within 14 days after it was told about the withdrawal. It may wait until the goods, or proof that they were sent, arrive.', 'clearshop-withdrawal-button-for-woocommerce' ) . '</p>';
		echo wp_kses_post(
			(string) paginate_links(
				array(
					'base'    => add_query_arg( 'paged', '%#%' ),
					'format'  => '',
					'current' => $paged,
					'total'   => (int) ceil( $total / $per ),
				)
			)
		);
	}

	/** Changes the status of a withdrawal. */
	public static function status() {
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		check_admin_referer( 'cseuc_status_' . $id );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'clearshop-withdrawal-button-for-woocommerce' ), 403 );
		}
		global $wpdb;
		$to = isset( $_POST['to'] ) && 'done' === $_POST['to'] ? 'done' : 'new';
		$wpdb->update( CSEUC_Withdrawals::table(), array( 'status' => $to ), array( 'id' => $id ), array( '%s' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
		do_action( 'cseuc_status_changed', $id, $to );
		wp_safe_redirect( self::url( 'list' ) . '&saved=1' );
		exit;
	}

	/** Languages the shop uses. */
	private static function languages() {
		$langs = array( substr( get_locale(), 0, 2 ) );
		if ( function_exists( 'pll_languages_list' ) ) {
			$langs = array_merge( $langs, (array) pll_languages_list() );
		}
		$wpml = apply_filters( 'wpml_active_languages', null ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML filter.
		if ( is_array( $wpml ) ) {
			$langs = array_merge( $langs, array_keys( $wpml ) );
		}
		return array_unique(
			array_map(
				static function ( $l ) {
					return strtolower( substr( $l, 0, 2 ) );
				},
				$langs
			)
		);
	}

	/**
	 * Checkbox row.
	 *
	 * @param string $name Option.
	 * @param string $text Label.
	 */
	private static function check( $name, $text ) {
		echo '<p><label><input type="checkbox" name="' . esc_attr( $name ) . '" value="yes" ' . checked( CSEUC_Options::on( $name ), true, false ) . '> ' . esc_html( $text ) . '</label></p>';
	}

	/**
	 * Text row.
	 *
	 * @param string $name        Option.
	 * @param string $text        Label.
	 * @param string $placeholder Placeholder.
	 * @param string $type        Input type.
	 */
	private static function text( $name, $text, $placeholder = '', $type = 'text' ) {
		echo '<p><label>' . esc_html( $text ) . '<br><input class="regular-text" type="' . esc_attr( $type ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( CSEUC_Options::get( $name ) ) . '" placeholder="' . esc_attr( $placeholder ) . '"></label></p>';
	}

	/** Settings form. */
	private static function settings() {
		$set = CSEUC_Labels::OFFICIAL[ substr( get_locale(), 0, 2 ) ] ?? CSEUC_Labels::OFFICIAL['en'];
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="max-width:50rem"><input type="hidden" name="action" value="cseuc_save">';
		wp_nonce_field( 'cseuc_save' );

		echo '<h2>' . esc_html__( '1. Withdrawal button', 'clearshop-withdrawal-button-for-woocommerce' ) . '</h2>';
		self::check( 'withdrawal_on', __( 'Turn on the online withdrawal function', 'clearshop-withdrawal-button-for-woocommerce' ) );
		echo '<p><label>' . esc_html__( 'Page with the form', 'clearshop-withdrawal-button-for-woocommerce' ) . '<br>';
		wp_dropdown_pages(
			array(
				'name'              => 'page_id',
				'selected'          => absint( CSEUC_Options::get( 'page_id' ) ),
				'show_option_none'  => esc_html__( 'Choose a page', 'clearshop-withdrawal-button-for-woocommerce' ),
				'option_none_value' => 0,
			)
		);
		echo '</label><br><span class="description">' . esc_html__( 'The page must contain the shortcode [cseuc_withdrawal_form].', 'clearshop-withdrawal-button-for-woocommerce' ) . '</span></p>';
		self::check( 'footer_link', __( 'Show the link at the bottom of every page', 'clearshop-withdrawal-button-for-woocommerce' ) );
		self::check( 'account_link', __( 'Show the link in the customer account next to each order', 'clearshop-withdrawal-button-for-woocommerce' ) );
		self::check( 'email_link', __( 'Show the link in order emails', 'clearshop-withdrawal-button-for-woocommerce' ) );
		echo '<p class="description">' . esc_html__( 'You can also place the link yourself with [cseuc_withdrawal_link].', 'clearshop-withdrawal-button-for-woocommerce' ) . '</p>';
		self::text( 'label_open', __( 'Text of the link (empty: official EU wording in the language of the page)', 'clearshop-withdrawal-button-for-woocommerce' ), $set[0] );
		self::text( 'label_confirm', __( 'Text of the final button (empty: official EU wording in the language of the page)', 'clearshop-withdrawal-button-for-woocommerce' ), $set[1] );
		self::text( 'admin_email', __( 'Send new withdrawals to', 'clearshop-withdrawal-button-for-woocommerce' ), get_option( 'admin_email' ), 'email' );

		echo '<hr><h2>' . esc_html__( '2. Legal guarantee notice', 'clearshop-withdrawal-button-for-woocommerce' ) . '</h2>';
		self::check( 'guarantee_on', __( 'Show the EU notice about the legal guarantee', 'clearshop-withdrawal-button-for-woocommerce' ) );
		echo '<p>' . wp_kses_post(
			sprintf(
				/* translators: %s: link to the European Commission. */
				__( 'The design is fixed by law and must not be changed. Download the official file in your language from the %s, save it as an image and choose it here.', 'clearshop-withdrawal-button-for-woocommerce' ),
				'<a href="' . esc_url( CSEUC_Guarantee::SOURCE ) . '" target="_blank" rel="noopener">' . esc_html__( 'European Commission', 'clearshop-withdrawal-button-for-woocommerce' ) . '</a>'
			)
		) . '</p>';
		$images = (array) CSEUC_Options::get( 'guarantee_images' );
		foreach ( self::languages() as $lang ) {
			$id = absint( $images[ $lang ] ?? 0 );
			echo '<div class="cseuc-pick" style="margin:1em 0"><strong>' . esc_html( strtoupper( $lang ) ) . '</strong><br><span class="cseuc-preview">' . ( $id ? wp_get_attachment_image( $id, 'thumbnail' ) : '' ) . '</span><br><input type="hidden" name="guarantee_images[' . esc_attr( $lang ) . ']" value="' . esc_attr( $id ) . '"><button type="button" class="button cseuc-choose">' . esc_html__( 'Choose image', 'clearshop-withdrawal-button-for-woocommerce' ) . '</button> <button type="button" class="button-link cseuc-clear">' . esc_html__( 'Remove', 'clearshop-withdrawal-button-for-woocommerce' ) . '</button></div>';
		}
		self::check( 'guarantee_product', __( 'Show on product pages', 'clearshop-withdrawal-button-for-woocommerce' ) );
		self::check( 'guarantee_check', __( 'Show in the checkout', 'clearshop-withdrawal-button-for-woocommerce' ) );

		echo '<hr><h2>' . esc_html__( '3. Lowest price of the last 30 days', 'clearshop-withdrawal-button-for-woocommerce' ) . '</h2>';
		self::check( 'lowest_on', __( 'Record prices and show the lowest earlier price on sale products', 'clearshop-withdrawal-button-for-woocommerce' ) );
		self::check( 'lowest_loop', __( 'Also show it in shop and category lists', 'clearshop-withdrawal-button-for-woocommerce' ) );
		self::text( 'lowest_text', __( 'Text (empty: standard text). Use {price} for the price.', 'clearshop-withdrawal-button-for-woocommerce' ), __( 'Lowest price in the last 30 days before the reduction: {price}', 'clearshop-withdrawal-button-for-woocommerce' ) );
		echo '<p class="description">' . esc_html__( 'Prices are recorded from the day you turn this on. The text appears for reductions that start after that day, so no wrong price is ever shown.', 'clearshop-withdrawal-button-for-woocommerce' ) . '</p>';

		do_action( 'cseuc_settings_after' );
		echo '<hr>';
		self::check( 'delete_data', __( 'Delete all data of this plugin when it is deleted', 'clearshop-withdrawal-button-for-woocommerce' ) );
		echo '<p class="description">' . esc_html__( 'This plugin gives you technical tools. It does not make a store compliant by itself and is not legal advice.', 'clearshop-withdrawal-button-for-woocommerce' ) . '</p>';
		submit_button();
		echo '</form>';
	}

	/** Saves the settings. */
	public static function save() {
		check_admin_referer( 'cseuc_save' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'clearshop-withdrawal-button-for-woocommerce' ), 403 );
		}
		$new = array();
		foreach ( array( 'withdrawal_on', 'footer_link', 'account_link', 'email_link', 'guarantee_on', 'guarantee_product', 'guarantee_check', 'lowest_on', 'lowest_loop', 'delete_data' ) as $k ) {
			$new[ $k ] = isset( $_POST[ $k ] ) ? 'yes' : 'no';
		}
		foreach ( array( 'label_open', 'label_confirm', 'lowest_text' ) as $k ) {
			$new[ $k ] = isset( $_POST[ $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) : '';
		}
		$new['admin_email'] = isset( $_POST['admin_email'] ) ? sanitize_email( wp_unslash( $_POST['admin_email'] ) ) : '';
		$new['page_id']     = isset( $_POST['page_id'] ) ? absint( $_POST['page_id'] ) : 0;
		$images             = isset( $_POST['guarantee_images'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['guarantee_images'] ) ) : array();
		$clean              = array();
		foreach ( $images as $lang => $id ) {
			if ( $id && wp_attachment_is_image( $id ) ) {
				$clean[ sanitize_key( $lang ) ] = $id;
				$clean['default']               = $clean['default'] ?? $id;
			}
		}
		$new['guarantee_images'] = $clean;
		if ( 'yes' === $new['lowest_on'] && ! CSEUC_Options::on( 'lowest_on' ) ) {
			update_option( 'cseuc_seed_from', 0, false );
		}
		CSEUC_Options::save( $new );
		do_action( 'cseuc_settings_saved' );
		wp_safe_redirect( self::url( 'settings' ) . '&saved=1' );
		exit;
	}
}
