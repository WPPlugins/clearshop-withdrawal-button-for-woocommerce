<?php
/**
 * Emails: receipt for the customer, notice for the shop.
 *
 * @package ClearShop
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable Generic.Files.OneObjectStructurePerFile.MultipleFound -- Two small sibling classes.

/** Receipt sent to the customer. */
class CSEUC_Email_Customer extends WC_Email {

	/** Setup. */
	public function __construct() {
		$this->id             = 'cseuc_customer';
		$this->customer_email = true;
		$this->title          = __( 'Withdrawal received (customer)', 'clearshop-withdrawal-button-for-woocommerce' );
		$this->description    = __( 'Confirms the receipt of a withdrawal with its content, date and time. EU law requires this email.', 'clearshop-withdrawal-button-for-woocommerce' );
		$this->template_base  = CSEUC_DIR . 'templates/';
		$this->template_html  = 'emails/cseuc-withdrawal.php';
		$this->template_plain = 'emails/plain/cseuc-withdrawal.php';
		$this->placeholders   = array( '{reference}' => '' );
		parent::__construct();
	}

	/** Default subject. */
	public function get_default_subject() {
		return __( 'We received your withdrawal {reference}', 'clearshop-withdrawal-button-for-woocommerce' );
	}

	/** Default heading. */
	public function get_default_heading() {
		return __( 'We received your withdrawal', 'clearshop-withdrawal-button-for-woocommerce' );
	}

	/** This receipt is required by law, so it cannot be switched off by mistake. */
	public function is_enabled() {
		return true;
	}

	/**
	 * Send.
	 *
	 * @param object $row Withdrawal.
	 */
	public function trigger( $row ) {
		$this->object                      = $row;
		$this->recipient                   = $row->email;
		$this->placeholders['{reference}'] = $row->reference;
		return $this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
	}

	/**
	 * Template variables.
	 *
	 * @param bool $plain Plain text.
	 */
	protected function vars( $plain ) {
		return array(
			'row'                => $this->object,
			'when'               => CSEUC_Withdrawals::when( $this->object->created_gmt ),
			'email_heading'      => $this->get_heading(),
			'additional_content' => $this->get_additional_content(),
			'sent_to_admin'      => ! $this->customer_email,
			'plain_text'         => $plain,
			'email'              => $this,
		);
	}

	/** HTML body. */
	public function get_content_html() {
		return wc_get_template_html( $this->template_html, $this->vars( false ), '', $this->template_base );
	}

	/** Plain body. */
	public function get_content_plain() {
		return wc_get_template_html( $this->template_plain, $this->vars( true ), '', $this->template_base );
	}
}

/** Notice sent to the shop. */
class CSEUC_Email_Admin extends CSEUC_Email_Customer {

	/** Setup. */
	public function __construct() {
		parent::__construct();
		$this->id             = 'cseuc_admin';
		$this->customer_email = false;
		$this->title          = __( 'New withdrawal (shop)', 'clearshop-withdrawal-button-for-woocommerce' );
		$this->description    = __( 'Tells the shop that a customer withdrew from a contract.', 'clearshop-withdrawal-button-for-woocommerce' );
		$this->init_form_fields();
		$this->init_settings();
	}

	/** Default subject. */
	public function get_default_subject() {
		return __( 'New withdrawal {reference}', 'clearshop-withdrawal-button-for-woocommerce' );
	}

	/** Default heading. */
	public function get_default_heading() {
		return __( 'A customer withdrew from a contract', 'clearshop-withdrawal-button-for-woocommerce' );
	}

	/**
	 * Send.
	 *
	 * @param object $row Withdrawal.
	 */
	public function trigger( $row ) {
		$to                                = CSEUC_Options::get( 'admin_email' );
		$this->object                      = $row;
		$this->recipient                   = is_email( $to ) ? $to : get_option( 'admin_email' );
		$this->placeholders['{reference}'] = $row->reference;
		return $this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
	}
}
