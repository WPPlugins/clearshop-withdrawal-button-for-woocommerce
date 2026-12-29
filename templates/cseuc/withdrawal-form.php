<?php
/**
 * Withdrawal form. Copy to yourtheme/woocommerce/cseuc/withdrawal-form.php to change it.
 *
 * @package ClearShop
 *
 * @var string      $step   form, review or done.
 * @var array       $data   Values.
 * @var string[]    $errors Problems.
 * @var object|null $row    Saved withdrawal.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="cseuc-box">
<?php if ( $errors ) : ?>
	<ul class="cseuc-errors" role="alert">
		<?php foreach ( $errors as $cseuc_error ) : ?>
			<li><?php echo esc_html( $cseuc_error ); ?></li>
		<?php endforeach; ?>
	</ul>
<?php endif; ?>

<?php if ( 'done' === $step ) : ?>
	<div role="status">
		<h2><?php esc_html_e( 'We received your withdrawal', 'clearshop-withdrawal-button-for-woocommerce' ); ?></h2>
		<blockquote><?php echo nl2br( esc_html( $row->statement ) ); ?></blockquote>
		<p>
			<strong><?php esc_html_e( 'Received on:', 'clearshop-withdrawal-button-for-woocommerce' ); ?></strong> <?php echo esc_html( CSEUC_Withdrawals::when( $row->created_gmt ) ); ?><br>
			<strong><?php esc_html_e( 'Reference:', 'clearshop-withdrawal-button-for-woocommerce' ); ?></strong> <?php echo esc_html( $row->reference ); ?>
		</p>
		<?php /* translators: %s: email address. */ ?>
		<p><?php printf( esc_html__( 'A confirmation was sent to %s.', 'clearshop-withdrawal-button-for-woocommerce' ), esc_html( $row->email ) ); ?></p>
	</div>

<?php elseif ( 'review' === $step ) : ?>
	<form method="post">
		<p><?php esc_html_e( 'Please check your statement. It is sent when you press the button below.', 'clearshop-withdrawal-button-for-woocommerce' ); ?></p>
		<blockquote><?php echo nl2br( esc_html( CSEUC_Withdrawals::statement( $data ) ) ); ?></blockquote>
		<?php /* translators: %s: email address. */ ?>
		<p><?php printf( esc_html__( 'The confirmation goes to: %s', 'clearshop-withdrawal-button-for-woocommerce' ), esc_html( $data['email'] ) ); ?></p>
		<?php wp_nonce_field( 'cseuc', 'cseuc_nonce', false ); ?>
		<input type="hidden" name="cseuc_name" value="<?php echo esc_attr( $data['name'] ); ?>">
		<input type="hidden" name="cseuc_email" value="<?php echo esc_attr( $data['email'] ); ?>">
		<input type="hidden" name="cseuc_number" value="<?php echo esc_attr( $data['order_number'] ); ?>">
		<input type="hidden" name="cseuc_items" value="<?php echo esc_attr( $data['items'] ); ?>">
		<?php do_action( 'cseuc_review_fields', $data ); ?>
		<p class="cseuc-hp" aria-hidden="true"><label>Website <input type="text" name="cseuc_website" value="" tabindex="-1" autocomplete="off"></label></p>
		<p class="cseuc-actions">
			<button type="submit" name="cseuc_step" value="confirm" class="button alt wp-element-button"><?php echo esc_html( CSEUC_Labels::confirm() ); ?></button>
			<button type="submit" name="cseuc_step" value="back" class="cseuc-back"><?php esc_html_e( 'Change', 'clearshop-withdrawal-button-for-woocommerce' ); ?></button>
		</p>
	</form>

<?php else : ?>
	<form method="post">
		<p><?php esc_html_e( 'Here you can withdraw from your contract online. You do not have to give a reason.', 'clearshop-withdrawal-button-for-woocommerce' ); ?></p>
		<p>
			<label for="cseuc_name"><?php esc_html_e( 'Your name', 'clearshop-withdrawal-button-for-woocommerce' ); ?></label>
			<input type="text" id="cseuc_name" name="cseuc_name" required maxlength="190" autocomplete="name" value="<?php echo esc_attr( $data['name'] ); ?>">
		</p>
		<p>
			<label for="cseuc_email"><?php esc_html_e( 'Email address', 'clearshop-withdrawal-button-for-woocommerce' ); ?></label>
			<input type="email" id="cseuc_email" name="cseuc_email" required maxlength="190" autocomplete="email" value="<?php echo esc_attr( $data['email'] ); ?>">
		</p>
		<p>
			<label for="cseuc_number"><?php esc_html_e( 'Order number', 'clearshop-withdrawal-button-for-woocommerce' ); ?></label>
			<input type="text" id="cseuc_number" name="cseuc_number" required maxlength="90" value="<?php echo esc_attr( $data['order_number'] ); ?>">
		</p>
		<?php do_action( 'cseuc_form_before_items', $data ); ?>
		<p>
			<label for="cseuc_items"><?php esc_html_e( 'Goods or services (optional)', 'clearshop-withdrawal-button-for-woocommerce' ); ?></label>
			<textarea id="cseuc_items" name="cseuc_items" rows="3" maxlength="3000" aria-describedby="cseuc_items_help"><?php echo esc_textarea( $data['items'] ); ?></textarea>
			<small id="cseuc_items_help"><?php esc_html_e( 'Leave this empty to withdraw from the whole order.', 'clearshop-withdrawal-button-for-woocommerce' ); ?></small>
		</p>
		<p class="cseuc-actions"><button type="submit" name="cseuc_step" value="review" class="button alt wp-element-button"><?php esc_html_e( 'Continue', 'clearshop-withdrawal-button-for-woocommerce' ); ?></button></p>
	</form>
<?php endif; ?>
</div>
