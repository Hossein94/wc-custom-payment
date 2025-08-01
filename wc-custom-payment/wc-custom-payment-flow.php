<?php
/**
 * Plugin Name: WC Custom Payment Flow
 * Description: پیاده‌سازی تجربه پرداخت مرحله‌ای با انتخاب روش، کوپن اختصاصی، بیعانه و فعال‌سازی لاگ پیشرفته.
 * Version:     1.0.0
 * Author:      Your Name
 * Text Domain: wc-custom-payment-flow
 */

defined( 'ABSPATH' ) || exit;

// فعال‌سازی لاگ در wp-content/debug.log
if ( ! defined( 'WP_DEBUG_LOG' ) ) {
    define( 'WP_DEBUG_LOG', true );
}

// دایرکتوری و URL پلاگین
define( 'WC_CUSTOM_PAYMENT_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WC_CUSTOM_PAYMENT_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// لاگ اولیه بارگذاری پلاگین
error_log( 'WCPM/Main: Plugin loaded. Dir=' . WC_CUSTOM_PAYMENT_PLUGIN_DIR );

/**
 * Activation Hook – ست کردن رنج قیمت پیش‌فرض
 */
function wcpm_activation() {
    if ( ! get_option( 'wcpm_price_ranges' ) ) {
        $ranges = [
            [ 'min' =>         0, 'max' => 10000000,    'methods' => [ 'cash' ] ],
            [ 'min' => 10000001, 'max' => 30000000,    'methods' => [ 'cash', 'credit' ] ],
            [ 'min' => 30000001, 'max' => PHP_INT_MAX, 'methods' => [ 'cash', 'credit', 'installment' ] ],
        ];
        update_option( 'wcpm_price_ranges', wp_json_encode( $ranges ) );
        error_log( 'WCPM/Main: Activation set wcpm_price_ranges = ' . wp_json_encode( $ranges ) );
    }
}
register_activation_hook( __FILE__, 'wcpm_activation' );

// -----------------------------------------------------------------------------
// 1) بارگذاری کلاس Core
$core = WC_CUSTOM_PAYMENT_PLUGIN_DIR . 'includes/class-wcpm-core.php';
if ( file_exists( $core ) ) {
    require_once $core;
    error_log( 'WCPM/Main: Loaded core class from ' . $core );
} else {
    error_log( 'WCPM/Main: Core file missing at ' . $core );
    return; // بدون Core ادامه نمی‌دهیم
}

// 2) بارگذاری تنظیمات ادمین (در صورت وجود)
$admin = WC_CUSTOM_PAYMENT_PLUGIN_DIR . 'includes/admin/class-wcpm-admin.php';
if ( file_exists( $admin ) ) {
    require_once $admin;
    if ( class_exists( 'WCPM_Admin' ) ) {
        WCPM_Admin::init();
        error_log( 'WCPM/Main: Initialized WCPM_Admin' );
    } else {
        error_log( 'WCPM/Main: Class WCPM_Admin not found in ' . $admin );
    }
} else {
    error_log( 'WCPM/Main: Admin file missing at ' . $admin );
}

// 3) بارگذاری Single Column و سایر ماژول‌ها (تمام توسط Core انجام می‌شود)

// 4) enqueue فایل‌های CSS و JS Wizard
add_action( 'wp_enqueue_scripts', 'wcpm_enqueue_checkout_wizard', 20 );
function wcpm_enqueue_checkout_wizard() {
    if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
        error_log( 'WCPM/Main: enqueue_checkout_wizard skipped (not checkout)' );
        return;
    }

    error_log( 'WCPM/Main: enqueue_checkout_wizard fired — loading wizard assets' );

    // CSS Wizard
    wp_enqueue_style(
        'wcpm-checkout-wizard',
        WC_CUSTOM_PAYMENT_PLUGIN_URL . 'assets/css/checkout-wizard.css',
        [],
        '1.0.0'
    );

    // JS Wizard
    wp_enqueue_script(
        'wcpm-checkout-wizard',
        WC_CUSTOM_PAYMENT_PLUGIN_URL . 'assets/js/checkout-wizard.js',
        [ 'jquery' ],
        '1.0.0',
        true
    );
}
