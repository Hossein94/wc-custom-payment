<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="products-container">
  <div class="products-grid">
    <?php foreach ( $order->get_items() as $item ) :
      $product    = $item->get_product();
      $title      = $item->get_name();
      $qty        = $item->get_quantity();
      $unit_price = wc_price( $item->get_total() / $qty );
      $total      = wc_price( $item->get_total() );
      $status     = wc_get_order_status_name( $order->get_status() );
    ?>
      <div class="product-card">
        <h3 class="product-title"><?php echo esc_html( $title ); ?></h3>
        <p class="product-meta">
          <span class="label">وضعیت:</span>
          <span class="value"><?php echo esc_html( $status ); ?></span>
        </p>
        <p class="product-meta">
          <span class="label">قیمت واحد:</span>
          <span class="value"><?php echo esc_html( $unit_price ); ?></span>
        </p>
        <p class="product-meta">
          <span class="label">تعداد:</span>
          <span class="value"><?php echo esc_html( $qty ); ?></span>
        </p>
        <p class="product-total"><?php echo esc_html( $total ); ?></p>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="order-summary">
    <h4>خلاصهٔ هزینه‌ها</h4>
    <div class="summary-item">
      <span>جمع کالاها</span>
      <span><?php echo wc_price( $order->get_subtotal() ); ?></span>
    </div>
    <?php if ( $order->get_discount_total() > 0 ) : ?>
    <div class="summary-item discount">
      <span>تخفیف</span>
      <span><?php echo '-' . wc_price( $order->get_discount_total() ); ?></span>
    </div>
    <?php endif; ?>
    <div class="summary-item">
      <span>حمل و نقل</span>
      <span><?php echo wc_price( $order->get_shipping_total() ); ?></span>
    </div>
    <div class="summary-item total">
      <span>مبلغ نهایی</span>
      <span><?php echo wc_price( $order->get_total() ); ?></span>
    </div>
  </div>
</div>
