<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WCPM_Checkout_Single_Column {

    public static function init() {
        // با اولویت بالاتر در head تزریق CSS شود
        add_action( 'wp_head', [ __CLASS__, 'print_css' ], 99 );
    }

    public static function print_css() {
        // فقط در صفحهٔ Checkout
        if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
            return;
        }

        // CSS برای یک ستونی کردن ساختار Foundation
        echo '<style type="text/css">
            /* wrapper اصلی */
            .woocommerce form.checkout .row.pt-0 {
                display: block !important;
            }
            /* ستون سمت چپ و ستون سمت راست را 100% عرض بده */
            .woocommerce form.checkout .row.pt-0 > .large-7.col,
            .woocommerce form.checkout .row.pt-0 > .large-5.col {
                float: none !important;
                width: 100% !important;
                max-width: 100% !important;
                margin-bottom: 1.5em !important;
            }
        </style>';
    }
}

WCPM_Checkout_Single_Column::init();
