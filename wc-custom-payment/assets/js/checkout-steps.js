// فایل: assets/js/checkout-steps.js

// برای اطمینان از لود شدن اسکریپت
console.log('✅ checkout-steps.js: loaded');

jQuery(function($) {
  console.log('✅ wcpm checkout-steps.js running');

  // المان‌های مرحله دوم
  var step2 = $(
    '.wcpm-method-selector,' +
    '#wcpm-deposit-selector,' +
    '#wcpm-custom-coupon-container,' +
    '#wcpm-payment-info,' +
    '.woocommerce-shipping-totals,' +
    '.payment_methods,' +
    '#place_order'
  );
  console.log('WCPM_Steps: step2 elements count =', step2.length);
  step2.hide();

  // دکمه‌های مرحله‌بندی
  var $next = $('<button>', {
    id:    'wcpm-next-btn',
    type:  'button',
    class: 'button',
    text:  'مرحله بعد',
    css:   { margin: '1em 0' }
  });
  var $back = $('<button>', {
    id:    'wcpm-back-btn',
    type:  'button',
    class: 'button',
    text:  'بازگشت',
    css:   { margin: '1em 0', display: 'none' }
  });
  $('form.checkout').prepend($back).prepend($next);

  // کلیک «مرحله بعد»
  $next.on('click', function() {
    console.log('WCPM_Steps: Next clicked');
    $('#customer_details').slideUp(300);
    step2.slideDown(300);
    $next.hide();
    $back.show();
    $('body').trigger('update_checkout');
    $('html, body').animate({
      scrollTop: $('.wcpm-method-selector').offset().top - 50
    }, 300);
  });

  // کلیک «بازگشت»
  $back.on('click', function() {
    console.log('WCPM_Steps: Back clicked');
    step2.slideUp(300);
    $('#customer_details').slideDown(300);
    $back.hide();
    $next.show();
    $('body').trigger('update_checkout');
    $('html, body').animate({
      scrollTop: $('form.checkout').offset().top
    }, 300);
  });

});  // <-- این خط باعث بسته شدن jQuery(function) می‌شود
