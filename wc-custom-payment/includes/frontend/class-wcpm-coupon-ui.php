<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WCPM_Coupon_UI {

    public static function init() {
        // حذف فرم پیش‌فرض ووکامرس
        remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10 );

        // رندر توگل و فرم کوپن زیر متد/بیعانه
        add_action( 'woocommerce_checkout_before_customer_details', [
            __CLASS__,
            'render_coupon_form'
        ], 7 );
    }

    public static function render_coupon_form() {
        if ( ! is_checkout() ) {
            return;
        }

        // فقط وقتی cash انتخاب شده
        $method = WC()->session->get( 'wcpm_method', '' );
        if ( 'cash' !== $method ) {
            return;
        }

        if ( ! wc_coupons_enabled() ) {
            return;
        }

        ?>
        <div id="wcpm-coupon-container"
             style="margin:1em 0;padding:1em;border:1px solid #ddd;background:#f9f9f9;">
            <h3 style="margin-top:0;">کوپن تخفیف</h3>

            <?php
            // پیام و لینک استاندارد
            $message = apply_filters(
                'woocommerce_checkout_coupon_message',
                __(
                    'کوپن تخفیف دارید؟ <a href="#" class="showcoupon">برای نوشتن کد اینجا کلیک کنید</a>',
                    'woocommerce'
                )
            );
            wc_print_notice( $message, 'notice' );
            ?>

            <form class="checkout_coupon woocommerce-form-coupon has-border is-dashed"
                  method="post" style="display:none;">
                <p class="form-row form-row-first">
                    <label for="coupon_code" class="screen-reader-text">
                        <?php esc_html_e( 'یک کد تخفیف دارید؟', 'woocommerce' ); ?>
                    </label>
                    <input type="text" name="coupon_code" class="input-text"
                           placeholder="<?php esc_attr_e( 'کد تخفیف', 'woocommerce' ); ?>"
                           id="coupon_code" value="" />
                </p>
                <p class="form-row form-row-last">
                    <button type="submit" class="button" name="apply_coupon"
                            value="<?php esc_attr_e( 'اعمال تخفیف', 'woocommerce' ); ?>">
                        <?php esc_html_e( 'اعمال تخفیف', 'woocommerce' ); ?>
                    </button>
                </p>
                <div class="clear"></div>
            </form>
        </div>
        <?php
    }
}

WCPM_Coupon_UI::init();
