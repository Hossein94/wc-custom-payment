<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WCPM_Checkout_UI {

    public static function init() {
        // فقط یک بار قبل از <form> تسویه اجرا کن
        add_action( 'woocommerce_before_checkout_form', [
            __CLASS__,
            'output_method_selector'
        ], 10 );
    }

    public static function output_method_selector() {
        if ( ! is_checkout() ) {
            return;
        }

        // بارگذاری و decode رنج‌های قیمتی
        $raw    = get_option( 'wcpm_price_ranges', '[]' );
        $ranges = json_decode( wp_unslash( $raw ), true ) ?: [];

        // جمع کل سبد
        $total  = WC()->cart ? floatval( WC()->cart->get_total( 'edit' ) ) : 0;

        // انتخاب روش‌های مجاز بر اساس رنج
        $methods_by_price = [];
        foreach ( $ranges as $r ) {
            $min = floatval( $r['min'] ?? 0 );
            $max = floatval( $r['max'] ?? PHP_INT_MAX );
            if ( $total >= $min && $total <= $max ) {
                $methods_by_price = (array) $r['methods'];
                break;
            }
        }
        if ( empty( $methods_by_price ) ) {
            return;
        }

        // لیبل همه روش‌ها و غیرفعال‌سازی بر اساس تنظیمات
        $all     = [
            'cash'        => 'پرداخت نقدی',
            'credit'      => 'پرداخت اعتباری',
            'installment' => 'پرداخت اقساطی',
        ];
        $enabled = array_filter( array_keys( $all ), function( $m ) {
            return get_option( "wcpm_enable_{$m}", false );
        } );
        $enabled = array_intersect( $enabled, $methods_by_price );
        if ( empty( $enabled ) ) {
            return;
        }

        // انتخاب پیش‌فرض
        $chosen = in_array( 'cash', $enabled, true ) ? 'cash' : reset( $enabled );
        WC()->session->set( 'wcpm_method', $chosen );

        // رندر HTML
        echo '<div class="wcpm-method-selector" style="margin-bottom:1.5em;padding:1em;border:1px solid #ddd;">';
        echo '<h2>لطفاً روش پرداخت را انتخاب نمایید</h2>';
        echo '<div class="wcpm-description" style="margin:0 0 1em;">'
           .  '<p>در این بخش می‌توانید روش پرداخت مورد نظر خود را انتخاب کنید. هر روش شرایط و درگاه مخصوص به خود را دارد.</p>'
           .  '</div>';
        foreach ( $enabled as $key ) {
            printf(
                '<label style="display:block; margin:4px 0;">'
              .  '<input type="radio" name="wcpm_method" value="%1$s" %2$s /> %3$s'
              .  '</label>',
                esc_attr( $key ),
                checked( $chosen, $key, false ),
                esc_html( $all[ $key ] )
            );
        }
        echo '</div>';
    }
}

WCPM_Checkout_UI::init();
