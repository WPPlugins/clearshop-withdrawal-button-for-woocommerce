<?php
/**
 * The public withdrawal function: link, two-step form and receipt.
 *
 * @package ClearShop
 */

defined( 'ABSPATH' ) || exit;

/** Public form. It works without JavaScript and without a login. */
class CSEUC_Form {

	/**
	 * State of the current request.
	 *
	 * @var array
	 */
	private static $state = array( 'step' => 'form' );

	/** Hooks. */
	public static function init() {
		add_shortcode( 'cseuc_withdrawal_form', array( __CLASS__, 'shortcode' ) );
		add_shortcode( 'cseuc_withdrawal_link', array( __CLASS__, 'link_shortcode' ) );
		if ( ! CSEUC_Options::on( 'withdrawal_on' ) ) {
			return;
		}
		add_action( 'template_redirect', array( __CLASS__, 'handle' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		if ( CSEUC_Options::on( 'footer_link' ) ) {
			add_action( 'wp_footer', array( __CLASS__, 'footer' ), 5 );
		}
		if ( CSEUC_Options::on( 'account_link' ) ) {
			add_filter( 'woocommerce_my_account_my_orders_actions', array( __CLASS__, 'account_action' ), 10, 2 );
			add_action( 'woocommerce_order_details_after_order_table', array( __CLASS__, 'order_link' ) );
		}
		if ( CSEUC_Options::on( 'email_link' ) ) {
			add_action( 'woocommerce_email_after_order_table', array( __CLASS__, 'email_link' ), 20, 4 );
		}
	}

	/** Styles. */
	public static function assets() {
		wp_register_style( 'cseuc', plugins_url( 'assets/front.css', CSEUC_FILE ), array(), CSEUC_VERSION );
		wp_enqueue_style( 'cseuc' );
	}

	/**
	 * Address of the withdrawal page.
	 *
	 * @param WC_Order|null $order Order to fill in.
	 */
	public static function url( $order = null ) {
		$id = (int) CSEUC_Options::get( 'page_id' );
		$id = (int) apply_filters( 'wpml_object_id', $id, 'page', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML filter, also supported by Polylang.
		if ( ! $id || 'publish' !== get_post_status( $id ) ) {
			return '';
		}
		$url = get_permalink( $id );
		return $order ? add_query_arg(
			array(
				'cseuc_order' => $order->get_id(),
				'cseuc_key'   => $order->get_order_key(),
			),
			$url
		) : $url;
	}

	/** Link in the footer of every page. */
	public static function footer() {
		$url = self::url();
		if ( $url ) {
			echo '<div class="cseuc-footer"><a href="' . esc_url( $url ) . '">' . esc_html( CSEUC_Labels::open() ) . '</a></div>';
		}
	}

	/** [cseuc_withdrawal_link] */
	public static function link_shortcode() {
		$url = self::url();
		return $url ? '<a class="cseuc-link" href="' . esc_url( $url ) . '">' . esc_html( CSEUC_Labels::open() ) . '</a>' : '';
	}

	/**
	 * Whether an order can still be withdrawn from.
	 *
	 * @param WC_Order $order Order.
	 */
	private static function open_order( $order ) {
		return $order instanceof WC_Order && ! $order->has_status( array( 'failed', 'cancelled', 'refunded', 'pending', 'checkout-draft' ) );
	}

	/**
	 * Button in the order list.
	 *
	 * @param array    $actions Actions.
	 * @param WC_Order $order   Order.
	 */
	public static function account_action( $actions, $order ) {
		$url = self::url( $order );
		if ( $url && self::open_order( $order ) ) {
			$actions['cseuc'] = array(
				'url'  => $url,
				'name' => CSEUC_Labels::open(),
			);
		}
		return $actions;
	}

	/**
	 * Link under the order details.
	 *
	 * @param WC_Order $order Order.
	 */
	public static function order_link( $order ) {
		$url = self::url( $order );
		if ( $url && self::open_order( $order ) ) {
			echo '<p class="cseuc-order"><a href="' . esc_url( $url ) . '">' . esc_html( CSEUC_Labels::open() ) . '</a></p>';
		}
	}

	/**
	 * Link in customer emails.
	 *
	 * @param WC_Order $order Order.
	 * @param bool     $admin Sent to the shop.
	 * @param bool     $plain Plain text.
	 * @param WC_Email $email Email.
	 */
	public static function email_link( $order, $admin = false, $plain = false, $email = null ) {
		$url = $admin ? '' : self::url( $order );
		if ( ! $url || ! self::open_order( $order ) ) {
			return;
		}
		if ( $plain ) {
			echo "\n" . esc_html( CSEUC_Labels::open() ) . ': ' . esc_url_raw( $url ) . "\n";
		} else {
			echo '<p><a href="' . esc_url( $url ) . '">' . esc_html( CSEUC_Labels::open() ) . '</a></p>';
		}
	}

	/** Reads the form fields of this request. */
	private static function fields() {
		// phpcs:disable WordPress.Security.NonceVerification -- The nonce is checked in handle() before anything is saved.
		$text = static function ( $key ) {
			return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
		};
		$data = array(
			'name'         => mb_substr( $text( 'cseuc_name' ), 0, 190 ),
			'email'        => isset( $_POST['cseuc_email'] ) && is_string( $_POST['cseuc_email'] ) ? sanitize_email( wp_unslash( $_POST['cseuc_email'] ) ) : '',
			'order_number' => mb_substr( $text( 'cseuc_number' ), 0, 90 ),
			'items'        => isset( $_POST['cseuc_items'] ) && is_string( $_POST['cseuc_items'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_POST['cseuc_items'] ) ), 0, 3000 ) : '',
		);
		// phpcs:enable
		return apply_filters( 'cseuc_form_data', $data );
	}

	/** Runs before the page is shown. */
	public static function handle() {
		$post = get_post();
		if ( ! is_singular() || ! $post || ! has_shortcode( $post->post_content, 'cseuc_withdrawal_form' ) ) {
			return;
		}
		// The page holds personal data and one-time keys, so it must not be cached.
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Known by all cache plugins.
		}
		nocache_headers();
		// phpcs:disable WordPress.Security.NonceVerification -- Read-only values; the nonce is checked below before saving.
		if ( isset( $_GET['cseuc_done'] ) ) {
			$ref         = get_transient( 'cseuc_done_' . sanitize_key( wp_unslash( $_GET['cseuc_done'] ) ) );
			$row         = $ref ? CSEUC_Withdrawals::get( $ref ) : null;
			self::$state = $row ? array(
				'step' => 'done',
				'row'  => $row,
			) : array( 'step' => 'form' );
			return;
		}
		if ( ! isset( $_POST['cseuc_step'] ) ) {
			self::$state = array(
				'step' => 'form',
				'data' => self::prefill(),
			);
			return;
		}
		$step = sanitize_key( wp_unslash( $_POST['cseuc_step'] ) );
		$bot  = ! empty( $_POST['cseuc_website'] );
		$ok   = isset( $_POST['cseuc_nonce'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_POST['cseuc_nonce'] ) ), 'cseuc' );
		// phpcs:enable
		$data   = self::fields();
		$errors = self::errors( $data );
		if ( $errors || 'back' === $step ) {
			self::$state = array(
				'step'   => 'form',
				'data'   => $data,
				'errors' => 'back' === $step ? array() : $errors,
			);
			return;
		}
		// An expired key never loses the customer's text: the review step is shown again with a new key.
		if ( 'confirm' !== $step || ! $ok || $bot ) {
			self::$state = array(
				'step' => 'review',
				'data' => $data,
			);
			return;
		}
		$lock = 'cseuc_n_' . md5( strtolower( $data['email'] ) );
		$sent = (int) get_transient( $lock );
		if ( $sent >= 10 ) {
			self::$state = array(
				'step'   => 'form',
				'data'   => $data,
				'errors' => array( __( 'Too many requests were sent with this email address. Please try again in one hour or contact us by email.', 'clearshop-withdrawal-button-for-woocommerce' ) ),
			);
			return;
		}
		$row = CSEUC_Withdrawals::create( $data );
		if ( ! $row ) {
			self::$state = array(
				'step'   => 'review',
				'data'   => $data,
				/* translators: %s: email address of the shop. */
				'errors' => array( sprintf( __( 'Your withdrawal could not be saved. Please try again or write to %s.', 'clearshop-withdrawal-button-for-woocommerce' ), get_option( 'admin_email' ) ) ),
			);
			return;
		}
		set_transient( $lock, $sent + 1, HOUR_IN_SECONDS );
		$token = strtolower( wp_generate_password( 24, false ) );
		set_transient( 'cseuc_done_' . $token, $row->reference, HOUR_IN_SECONDS );
		wp_safe_redirect( add_query_arg( 'cseuc_done', $token, get_permalink( $post ) ) );
		exit;
	}

	/** Values known from the order link. */
	private static function prefill() {
		$data = array(
			'name'         => '',
			'email'        => '',
			'order_number' => '',
			'items'        => '',
		);
		// phpcs:disable WordPress.Security.NonceVerification -- The order key proves access to the order.
		$order = isset( $_GET['cseuc_order'], $_GET['cseuc_key'] ) ? wc_get_order( absint( $_GET['cseuc_order'] ) ) : null;
		if ( $order instanceof WC_Order && hash_equals( $order->get_order_key(), sanitize_text_field( wp_unslash( $_GET['cseuc_key'] ) ) ) ) {
			// phpcs:enable
			$data['name']         = $order->get_formatted_billing_full_name();
			$data['email']        = $order->get_billing_email();
			$data['order_number'] = $order->get_order_number();
		}
		return $data;
	}

	/**
	 * Checks the fields.
	 *
	 * @param array $data Form data.
	 */
	private static function errors( array $data ) {
		$e = array();
		if ( '' === $data['name'] ) {
			$e[] = __( 'Please enter your name.', 'clearshop-withdrawal-button-for-woocommerce' );
		}
		if ( ! is_email( $data['email'] ) ) {
			$e[] = __( 'Please enter a valid email address. We send the confirmation there.', 'clearshop-withdrawal-button-for-woocommerce' );
		}
		if ( '' === $data['order_number'] ) {
			$e[] = __( 'Please enter your order number.', 'clearshop-withdrawal-button-for-woocommerce' );
		}
		return apply_filters( 'cseuc_form_errors', $e, $data );
	}

	/** [cseuc_withdrawal_form] */
	public static function shortcode() {
		if ( ! CSEUC_Options::on( 'withdrawal_on' ) ) {
			return '';
		}
		$s = self::$state;
		ob_start();
		wc_get_template(
			'cseuc/withdrawal-form.php',
			array(
				'step'   => $s['step'],
				'data'   => $s['data'] ?? self::prefill(),
				'errors' => $s['errors'] ?? array(),
				'row'    => $s['row'] ?? null,
			),
			'',
			CSEUC_DIR . 'templates/'
		);
		return ob_get_clean();
	}
}
