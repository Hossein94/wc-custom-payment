<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WCPM_Gateway_Filters {

    public static function init() {
        add_filter( 'woocommerce_available_payment_gateways', [ __CLASS__, 'filter_gateways' ], 20 );
        add_action( 'wp_enqueue_scripts',                          [ __CLASS__, 'enqueue_scripts' ] );
    }

    public static function filter_gateways( $gateways ) {
        if ( ! is_checkout() ) {
            return $gateways;
        }
        // روش انتخاب‌شده (POST یا سشن)
        if ( isset( $_POST['wcpm_method'] ) ) {
            $method = sanitize_key( wp_unslash( $_POST['wcpm_method'] ) );
            WC()->session->set( 'wcpm_method', $method );
        } else {
            $method = WC()->session->get( 'wcpm_method', '' );
        }

        // اگر روش خالی یا تنظیمات خالی باشد، همه را برگردان
        if ( empty( $method ) ) {
            return WC()->payment_gateways()->payment_gateways();
        }

        $all     = WC()->payment_gateways()->payment_gateways();
        $allowed = (array) get_option( "wcpm_gateways_{$method}", [] );
        if ( empty( $allowed ) ) {
            return $all;
        }

        $filtered = [];
        foreach ( $all as $key => $gw ) {
            if ( in_array( $key, $allowed, true ) ) {
                $filtered[ $key ] = $gw;
            }
        }
        return $filtered;
    }

    public static function enqueue_scripts() {
        if ( ! is_checkout() ) {
            return;
        }
        // نگاشت تنظیمات درگاه
        $map = [
            'cash'        => (array) get_option( 'wcpm_gateways_cash', [] ),
            'credit'      => (array) get_option( 'wcpm_gateways_credit', [] ),
            'installment' => (array) get_option( 'wcpm_gateways_installment', [] ),
        ];

        wp_register_script( 'wcpm-gateway-filters', '', [ 'jquery', 'wc-checkout' ], false, true );
        wp_enqueue_script(  'wcpm-gateway-filters' );

        $inline = '
jQuery(function($){
    console.log("Gateway Filters initialized");
    var map = ' . wp_json_encode( $map ) . ';

    function filterUI(){
        var method = $("input[name=\'wcpm_method\']:checked").val() || "";

        // نمایش/مخفی کردن درگاه‌ها
        $("ul.payment_methods li").each(function(){
            var key = $(this).find("input[name=\'payment_method\']").val();
            if ( map[method] && map[method].indexOf(key) !== -1 ) {
                $(this).show();
            } else {
                $(this).hide();
            }
        });

        // بیعانه
        if ( method === "cash" ) {
            $("#wcpm-deposit-selector").show();
        } else {
            $("#wcpm-deposit-selector").hide();
        }

        // کوپن سفارشی
        if ( method === "cash" ) {
            $("#wcpm-custom-coupon-container").show();
        } else {
            $("#wcpm-custom-coupon-container").hide();
            // پاک‌سازی کوپن سشن
            $("body").trigger("wcpm_remove_coupon_batch");
        }
    }

    filterUI();

    // ارسال wcpm_method در AJAX update_checkout
    $.ajaxPrefilter(function( options ){
        if ( options.url && options.url.indexOf("update_order_review") > -1 ) {
            var m = $("input[name=\'wcpm_method\']:checked").val() || "";
            options.data = (options.data ? options.data + "&" : "") + "wcpm_method=" + encodeURIComponent(m);
        }
    });

    // هنگام تغییر روش پرداخت
    $(document).on("change", "input[name=\'wcpm_method\']", function(){
        filterUI();
        $("body").trigger("update_checkout");
    });

    // پس از هر آپدیت AJAX checkout
    $(document.body).on("updated_checkout wcpm_gateway_refreshed", filterUI);
});
';
        wp_add_inline_script( 'wcpm-gateway-filters', $inline );
    }
}

WCPM_Gateway_Filters::init();
