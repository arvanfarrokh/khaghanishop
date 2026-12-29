jQuery(function ($) {
  const cart = document.querySelector('.kh-checkout-cart');
  if (!cart) return;

  const inputs = [...cart.querySelectorAll('input.qty')];
  const hint = cart.querySelector('.kh-checkout-cart__hint');
  const updateButton = cart.querySelector('[name="update_cart"]');
  const hasChanges = () => inputs.some(input => input.value !== input.defaultValue);

  cart.addEventListener('input', () => { hint.hidden = !hasChanges(); });
  $('form.checkout').on('checkout_place_order.khaghani', () => {
    if (!hasChanges()) return true;
    hint.hidden = false;
    updateButton.focus();
    return false;
  });
});
