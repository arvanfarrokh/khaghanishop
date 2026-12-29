<?php
defined( 'ABSPATH' ) || exit;
?>
<form class="kh-checkout-cart" method="post" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" aria-labelledby="kh-checkout-cart-title">
	<h2 id="kh-checkout-cart-title">سبد خرید</h2>
	<ul class="kh-checkout-cart__items">
		<?php foreach ( WC()->cart->get_cart() as $key => $item ) :
			$product = apply_filters( 'woocommerce_cart_item_product', $item['data'], $item, $key );
			if ( ! $product || ! $product->exists() || $item['quantity'] <= 0 || ! apply_filters( 'woocommerce_checkout_cart_item_visible', true, $item, $key ) ) {
				continue;
			}
			$name = WC()->cart->get_item_product_name( $item, $product );
			?>
			<li class="kh-checkout-cart__item">
				<div class="kh-checkout-cart__product">
					<strong><?php echo wp_kses_post( apply_filters( 'woocommerce_cart_item_name', $name, $item, $key ) ); ?></strong>
					<?php echo wp_kses_post( wc_get_formatted_cart_item_data( $item ) ); ?>
				</div>
				<div class="kh-checkout-cart__actions">
					<?php if ( $product->is_sold_individually() ) : ?>
						<span>× ۱</span>
					<?php else :
						woocommerce_quantity_input( array(
							'input_name'   => "cart[{$key}][qty]",
							'input_value'  => $item['quantity'],
							'min_value'    => $product->get_min_purchase_quantity(),
							'max_value'    => $product->get_max_purchase_quantity(),
							'product_name' => $name,
						), $product );
					endif; ?>
					<a class="kh-checkout-remove" href="<?php echo esc_url( wc_get_cart_remove_url( $key ) ); ?>" aria-label="<?php echo esc_attr( sprintf( 'حذف %s از سبد خرید', wp_strip_all_tags( $name ) ) ); ?>">حذف</a>
				</div>
				<span class="kh-checkout-cart__price">
					<?php echo wp_kses_post( apply_filters( 'woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal( $product, $item['quantity'] ), $item, $key ) ); ?>
				</span>
			</li>
		<?php endforeach; ?>
	</ul>
	<?php wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce' ); ?>
	<button class="kh-checkout-cart__update" type="submit" name="update_cart" value="1">به‌روزرسانی سبد</button>
	<p class="kh-checkout-cart__hint" role="status" hidden>برای محاسبه مبلغ جدید، سبد خرید را به‌روزرسانی کنید.</p>
</form>
