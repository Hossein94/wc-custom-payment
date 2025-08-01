<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// فوراً دیباگ را init کن
add_action('plugins_loaded', function(){
    // فقط در Checkout
    if ( ! function_exists('is_checkout') || ! is_checkout() ) {
        return;
    }
    
    // لاگ URL
    error_log("[WCPM DEBUG] Checkout URL: " . esc_url($_SERVER['REQUEST_URI']));
    
    // کپچر همه‌ی هوک‌ها
    add_action('all', function($tag){
        static $seen = [];
        if ( isset($seen[$tag]) ) {
            return;
        }
        $seen[$tag] = true;
        
        // بک‌تریس برای محل فراخوان
        $bt = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 2);
        $loc = '';
        if ( isset($bt[1]['file'], $bt[1]['line']) ) {
            $loc = " @ {$bt[1]['file']}:{$bt[1]['line']}";
        }
        
        error_log( "[WCPM DEBUG] Hook: {$tag}{$loc}" );
    }, 0 );
}, 1);
