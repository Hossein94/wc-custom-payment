<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WCPM_Custom_Coupon {

    public static function init() {
        // حذف فرم پیش‌فرض کوپن ووکامرس
        remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10 );

        add_action( 'wp', [ __CLASS__, 'clear_coupon_on_refresh' ] );
        add_action( 'wp_ajax_wcpm_apply_custom_coupon',         [ __CLASS__, 'ajax_apply_coupon' ] );
        add_action( 'wp_ajax_nopriv_wcpm_apply_custom_coupon',  [ __CLASS__, 'ajax_apply_coupon' ] );
        add_action( 'wp_ajax_wcpm_remove_custom_coupon',        [ __CLASS__, 'ajax_remove_coupon' ] );
        add_action( 'wp_ajax_nopriv_wcpm_remove_custom_coupon', [ __CLASS__, 'ajax_remove_coupon' ] );
        add_action( 'woocommerce_cart_calculate_fees',          [ __CLASS__, 'apply_discount_fee' ], 20, 1 );

        add_action( 'wp_enqueue_scripts',                          [ __CLASS__, 'enqueue_scripts' ] );
        add_action( 'woocommerce_checkout_before_customer_details', [ __CLASS__, 'render_coupon_ui' ], 7 );
    }

    public static function clear_coupon_on_refresh() {
        if ( ! is_admin() && is_checkout() && ! wp_doing_ajax() ) {
            WC()->session->__unset( 'wcpm_custom_coupon' );
        }
    }

    public static function enqueue_scripts() {
        if ( ! is_checkout() ) {
            return;
        }

        wp_register_script( 'wcpm-custom-coupon', '', [ 'jquery' ], false, true );
        wp_enqueue_script( 'wcpm-custom-coupon' );

        wp_localize_script( 'wcpm-custom-coupon', 'wcpm_custom_coupon_params', [
            'ajax_url'        => admin_url( 'admin-ajax.php' ),
            'apply_action'    => 'wcpm_apply_custom_coupon',
            'remove_action'   => 'wcpm_remove_custom_coupon',
            'method_selector' => 'input[name="wcpm_method"]'
        ] );

        $inline = <<<'JS'
jQuery(function($){
    function getMethod(){
        return $(wcpm_custom_coupon_params.method_selector + ':checked').val() || '';
    }
    function isCash(){
        return getMethod() === 'cash';
    }
    function showLoader(){
        $('#wcpm_custom_coupon_loader').show();
    }
    function hideLoader(){
        $('#wcpm_custom_coupon_loader').hide();
    }
    function styleDiscountRow(){
        $('tr.fee .value').attr('style','color:red !important;font-weight:bold !important;');
    }

    function showForm(){
        $('#wcpm_coupon_feedback').hide().empty();
        $('#wcpm_custom_coupon_form').show();
    }
    function showApplied(code, amt){
        var html = '<p>کد <strong>'+code+'</strong> با مبلغ '+amt+' اعمال شد.</p>'
                 + '<button id="wcpm_remove_custom_coupon" class="button">حذف تخفیف</button>';
        $('#wcpm_custom_coupon_form').hide();
        $('#wcpm_coupon_feedback').html(html).show();
        bindRemove();
    }

    function bindApply(){
        $('#wcpm_apply_custom_coupon').off('click').on('click', function(e){
            e.preventDefault();
            var code = $('#wcpm_custom_coupon_code').val().trim();
            if (! code) {
                alert('لطفاً یک کد وارد کنید.');
                return;
            }
            showLoader();
            $.post(wcpm_custom_coupon_params.ajax_url, {
                action: wcpm_custom_coupon_params.apply_action,
                coupon_code: code
            }, function(res){
                hideLoader();
                if (res.success) {
                    showApplied(res.data.code, res.data.formatted_amount);
                    $(document.body).trigger('update_checkout');
                } else {
                    alert(res.data);
                }
            }, 'json');
        });
    }

    function bindRemove(){
        $('#wcpm_remove_custom_coupon').off('click').on('click', function(e){
            e.preventDefault();
            removeCoupon();
        });
    }

    function removeCoupon(){
        showLoader();
        $.post(wcpm_custom_coupon_params.ajax_url, {
            action: wcpm_custom_coupon_params.remove_action
        }, function(){
            hideLoader();
            showForm();
            $(document.body).trigger('update_checkout');
        }, 'json');
    }

    // وقتی روش پرداخت تغییر کرد
    $(document).on('change', wcpm_custom_coupon_params.method_selector, function(){
        var m = getMethod();
        if ((m === 'credit' || m === 'installment') && $('#wcpm_remove_custom_coupon').length) {
            removeCoupon();
        }
    });

    // بعد از هر بروزرسانی checkout
    $(document.body).on('updated_checkout', function(){
        if (isCash()) {
            $('#wcpm-custom-coupon-container').show();
            $('tr.fee').show();
        } else {
            $('#wcpm-custom-coupon-container').hide();
            $('tr.fee').hide();
        }
        styleDiscountRow();
        bindApply();
        bindRemove();
    });

    // load اولیه
    if (isCash()) {
        $('#wcpm-custom-coupon-container').show();
        showForm();
    } else {
        $('#wcpm-custom-coupon-container').hide();
        $('tr.fee').hide();
    }
    bindApply();
    bindRemove();
    styleDiscountRow();
});
JS;
        wp_add_inline_script( 'wcpm-custom-coupon', $inline );
    }

    public static function render_coupon_ui() {
        if ( ! is_checkout() ) {
            return;
        }
        ?>
        <div id="wcpm-custom-coupon-container" style="position:relative;margin:1em 0;padding:1em;border:1px solid #ddd;background:#f9f9f9;">
            <h3 style="margin-top:0;">کوپن تخفیف اختصاصی</h3>
            <div id="wcpm_custom_coupon_form" style="display:flex;gap:1em;align-items:center;">
                <input type="text" id="wcpm_custom_coupon_code" class="input-text" placeholder="کد تخفیف" style="flex:1;" />
                <button type="button" class="button" id="wcpm_apply_custom_coupon">اعمال تخفیف</button>
            </div>
            <div id="wcpm_coupon_feedback" style="margin-top:1em;display:none;"></div>
            <div id="wcpm_custom_coupon_loader" style="
                display:none;
                position:absolute;
                top:0; left:0;
                width:100%; height:100%;
                background:rgba(255,255,255,0.7);
                text-align:center;
            ">
                <div class="spinner is-active" style="
                    position:absolute;
                    top:50%; left:50%;
                    transform:translate(-50%,-50%);
                "></div>
            </div>
        </div>
        <?php
    }

    public static function ajax_apply_coupon() {
        $code    = sanitize_text_field( wp_unslash( $_POST['coupon_code'] ?? '' ) );
        $coupons = (array) get_option( 'wcpm_custom_discounts', [] );

        if ( ! isset( $coupons[ $code ] ) ) {
            wp_send_json_error( 'کد نامعتبر است.' );
        }

        $data  = $coupons[ $code ];
        $total = WC()->cart->get_subtotal();

        if ( $total < $data['min_total'] ) {
            wp_send_json_error( 'حداقل سبد ' . wc_price( $data['min_total'] ) . ' است.' );
        }

        $amt = $data['type'] === 'percent'
             ? min( $total * $data['amount'] / 100, $data['max_amount'] )
             : $data['amount'];

        WC()->session->set( 'wcpm_custom_coupon', [
            'code'   => $code,
            'amount' => $amt,
        ]);

        wp_send_json_success([
            'code'             => $code,
            'formatted_amount' => wc_price( $amt ),
        ]);
    }

    public static function ajax_remove_coupon() {
        WC()->session->__unset( 'wcpm_custom_coupon' );
        wp_send_json_success();
    }

    public static function apply_discount_fee( $cart ) {
        if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
            return;
        }
        $sess = WC()->session->get( 'wcpm_custom_coupon', [] );
        if ( empty( $sess['amount'] ) ) {
            return;
        }
        $cart->add_fee( sprintf( 'تخفیف (%s)', esc_html( $sess['code'] ) ), - floatval( $sess['amount'] ) );
    }
}

WCPM_Custom_Coupon::init();
