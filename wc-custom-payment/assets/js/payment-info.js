jQuery(function($) {
  // هر تغییر در روش پرداخت، بیعانه یا اعمال/حذف کوپن اختصاصی، Checkout را رفرش می‌کند
  $('form.checkout').on(
    'change',
    'input[name="wcpm_method"], input[name="wcpm_deposit_option"]',
    function() {
      $('body').trigger('update_checkout');
    }
  );

  // هنگام کلیک روی دکمه اعمال/حذف کوپن اختصاصی، هم رفرش Checkout کنیم
  $('#wcpm_apply_custom_coupon, #wcpm_remove_custom_coupon').on('click', function(){
    $('body').trigger('update_checkout');
  });
});
