<?php
/**
 * File: class-wcpm-checkout-steps.php
 * Path: wp-content/plugins/wc-custom-payment/includes/frontend/class-wcpm-checkout-steps.php
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// فقط برای دیباگ می‌نویسیم که فایل بارگذاری شده
error_log( 'WCPM/Checkout_Steps: class-wcpm-checkout-steps.php loaded' );

// اگر کلاس قبلا تعریف‌شده، از تعریف مجدد جلوگیری کن
if ( class_exists( 'WCPM_Checkout_Steps', false ) ) {
    error_log( 'WCPM/Checkout_Steps: class already exists, skipping.' );
    return;
}

class WCPM_Checkout_Steps {

    /**
     * این کلاس فقط محلی برای نگهداری لاگ و 
     * واکشی فایل JS است. enqueue توسط فایل اصلی انجام می‌شود.
     */
    public static function init() {
        error_log( 'WCPM/Checkout_Steps: init() called' );
        // هیچ هوکی اینجا نمی‌زنیم
    }

} // end class

// بوت‌استرپ نمایشی
WCPM_Checkout_Steps::init();
