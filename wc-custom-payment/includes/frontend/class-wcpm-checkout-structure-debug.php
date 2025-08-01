<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'wp', function(){
    if ( ! is_checkout() ) {
        return;
    }

    error_log( "[WCPM DEBUG] === START Checkout Structure Debug ===" );

    // لاگ همه‌ی هوک‌ها (بدون تأثیر بر output)
    add_action( 'all', function( $tag ){
        static $seen = [];
        if ( isset( $seen[ $tag ] ) ) {
            return;
        }
        $seen[ $tag ] = true;
        $bt = debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 2 );
        $loc = isset($bt[1]['file'],$bt[1]['line'])
             ? " @ {$bt[1]['file']}:{$bt[1]['line']}"
             : '';
        error_log( "[WCPM DEBUG] Hook executed: {$tag}{$loc}" );
    }, 0 );

    // قبل از wizard wrapper
    add_action( 'woocommerce_before_checkout_form', function(){
        ob_start();
    }, 4 );
    add_action( 'woocommerce_before_checkout_form', function(){
        $html = ob_get_clean();
        error_log( "[WCPM DEBUG] before_wizard HTML:\n{$html}" );
        echo $html;
    }, 6 );

    // داخل step-1
    add_action( 'woocommerce_before_checkout_form', function(){
        ob_start();
    }, 9 );
    add_action( 'woocommerce_before_checkout_form', function(){
        $html = ob_get_clean();
        error_log( "[WCPM DEBUG] inside_step1 HTML:\n{$html}" );
        echo $html;
    }, 12 );

    // ابتدای step-2 (قبل از order_review)
    add_action( 'woocommerce_checkout_before_order_review', function(){
        ob_start();
    }, 9 );
    add_action( 'woocommerce_checkout_before_order_review', function(){
        $html = ob_get_clean();
        error_log( "[WCPM DEBUG] inside_step2_start HTML:\n{$html}" );
        echo $html;
    }, 12 );

    // بعد از order_review (دکمه‌های مرحله ۲)
    add_action( 'woocommerce_checkout_after_order_review', function(){
        ob_start();
    }, 4 );
    add_action( 'woocommerce_checkout_after_order_review', function(){
        $html = ob_get_clean();
        error_log( "[WCPM DEBUG] inside_step2_buttons HTML:\n{$html}" );
        echo $html;
    }, 7 );

    // بعد از wizard wrapper
    add_action( 'woocommerce_after_checkout_form', function(){
        ob_start();
    }, 14 );
    add_action( 'woocommerce_after_checkout_form', function(){
        $html = ob_get_clean();
        error_log( "[WCPM DEBUG] after_wizard HTML:\n{$html}" );
        echo $html;
        error_log( "[WCPM DEBUG] === END Checkout Structure Debug ===" );
    }, 16 );
});
