<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

error_log( 'WCPM/Core: class-wcpm-core.php loaded' );

class WCPM_Core {

    public static function init() {
        error_log( 'WCPM/Core: init() started' );

        if ( ! class_exists( 'WooCommerce' ) ) {
            error_log( 'WCPM/Core: WooCommerce not found, adding admin notice' );
            add_action( 'admin_notices', [ __CLASS__, 'wc_missing_notice' ] );
            return;
        }
        error_log( 'WCPM/Core: WooCommerce is active' );

        // 1) تعریف ثابت رنج‌های قیمتی
        $price_json = get_option( 'wcpm_price_ranges', '[]' );
        error_log( 'WCPM/Core: wcpm_price_ranges from option = ' . $price_json );
        if ( ! defined( 'WCPM_PRICE_RANGES' ) ) {
            define( 'WCPM_PRICE_RANGES', $price_json );
            error_log( 'WCPM/Core: defined WCPM_PRICE_RANGES' );
        }

        // 2) Admin UI
        if ( is_admin() ) {
            error_log( 'WCPM/Core: is_admin = true, loading admin modules' );
            $admin_files = [
                'admin/class-wcpm-admin.php',
                'admin/class-wcpm-product-meta.php',
                'admin/class-wcpm-admin-custom-coupon.php',
            ];
            foreach ( $admin_files as $file ) {
                $path = __DIR__ . '/' . $file;
                error_log( "WCPM/Core: require_admin $file (exists? " . ( file_exists( $path ) ? 'yes' : 'no' ) . ")" );
                require $path;
            }
            WCPM_Admin::init();
            WCPM_Product_Meta::init();
            WCPM_Admin_Custom_Coupon::init();
        } else {
            error_log( 'WCPM/Core: is_admin = false, skipping admin modules' );
        }

        // 3) Utils
        $utils_files = [
            'utils/class-wcpm-farsi-calendar.php',
            'utils/jdf.php',
        ];
        foreach ( $utils_files as $file ) {
            $path = __DIR__ . '/' . $file;
            error_log( "WCPM/Core: require_utils $file (exists? " . ( file_exists( $path ) ? 'yes' : 'no' ) . ")" );
            require $path;
        }

        // 4) Order Meta
        $om = __DIR__ . '/frontend/class-wcpm-order-meta.php';
        error_log( 'WCPM/Core: require ' . $om . ' (exists? ' . ( file_exists( $om ) ? 'yes' : 'no' ) . ')' );
        require $om;
        WCPM_Order_Meta::init();

        // 5) Checkout UI
        $cui = __DIR__ . '/frontend/class-wcpm-checkout-ui.php';
        error_log( 'WCPM/Core: require ' . $cui . ' (exists? ' . ( file_exists( $cui ) ? 'yes' : 'no' ) . ')' );
        require $cui;
        WCPM_Checkout_UI::init();

        // 6) Gateway Filters
        $gf = __DIR__ . '/frontend/class-wcpm-gateway-filters.php';
        error_log( 'WCPM/Core: require ' . $gf . ' (exists? ' . ( file_exists( $gf ) ? 'yes' : 'no' ) . ')' );
        require $gf;
        WCPM_Gateway_Filters::init();

        // 7) Deposit UI
        $dui = __DIR__ . '/frontend/class-wcpm-deposit-ui.php';
        error_log( 'WCPM/Core: require ' . $dui . ' (exists? ' . ( file_exists( $dui ) ? 'yes' : 'no' ) . ')' );
        require $dui;
        WCPM_Deposit_UI::init();

        // 8) Custom Coupon
        $cc = __DIR__ . '/frontend/class-wcpm-custom-coupon.php';
        error_log( 'WCPM/Core: require ' . $cc . ' (exists? ' . ( file_exists( $cc ) ? 'yes' : 'no' ) . ')' );
        require $cc;
        WCPM_Custom_Coupon::init();

        // 9) Payment Info UI
        $piu = __DIR__ . '/frontend/class-wcpm-payment-info-ui.php';
        error_log( 'WCPM/Core: require ' . $piu . ' (exists? ' . ( file_exists( $piu ) ? 'yes' : 'no' ) . ')' );
        require $piu;
        WCPM_Payment_Info_UI::init();
        
        // coupon-ui
        require_once WC_CUSTOM_PAYMENT_PLUGIN_DIR
            . 'includes/frontend/class-wcpm-coupon-ui.php';

        // 10) Checkout Wizard
        $wiz = __DIR__ . '/frontend/class-wcpm-checkout-wizard.php';
        error_log( 'WCPM/Core: require ' . $wiz . ' (exists? ' . ( file_exists( $wiz ) ? 'yes' : 'no' ) . ')' );
        if ( file_exists( $wiz ) ) {
            require $wiz;
            WCPM_Checkout_Wizard::init();
        }

        // ===== Structure Debug for Checkout =====
        require_once WC_CUSTOM_PAYMENT_PLUGIN_DIR
            . 'includes/frontend/class-wcpm-checkout-structure-debug.php';
        // ========================================

        // 11) Checkout Single Column
        $csc = __DIR__ . '/frontend/class-wcpm-checkout-single-column.php';
        error_log( 'WCPM/Core: require ' . $csc . ' (exists? ' . ( file_exists( $csc ) ? 'yes' : 'no' ) . ')' );
        require $csc;
        WCPM_Checkout_Single_Column::init();

        // 12) Gateway Status (اختیاری)
        $gss = __DIR__ . '/frontend/class-wcpm-gateway-status.php';
        error_log( 'WCPM/Core: checking optional ' . $gss . ' (exists? ' . ( file_exists( $gss ) ? 'yes' : 'no' ) . ')' );
        if ( file_exists( $gss ) ) {
            require $gss;
            WCPM_Gateway_Status::init();
        }

        // 13) کارت‌محور کردن نمایش سفارش‌ها
        error_log( 'WCPM/Core: registering order-cards hooks' );
        add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue_order_cards_style' ] );
        add_action( 'woocommerce_order_details_after_order_table', [ __CLASS__, 'render_order_cards' ], 5 );

        error_log( 'WCPM/Core: init() complete' );
    }

    public static function enqueue_order_cards_style() {
        error_log( 'WCPM/Core: enqueue_order_cards_style() fired' );
        if ( function_exists( 'is_wc_endpoint_url' )
             && is_wc_endpoint_url( 'view-order' ) ) {
            error_log( 'WCPM/Core: enqueue CSS assets/css/products-style.css' );
            wp_enqueue_style(
                'wcpm-order-cards-style',
                plugin_dir_url( dirname( __FILE__ ) ) . 'assets/css/products-style.css',
                [],
                '1.0.0'
            );
        } else {
            error_log( 'WCPM/Core: not on view-order, skip enqueue_order_cards_style' );
        }
    }

    public static function render_order_cards( $order ) {
        error_log( 'WCPM/Core: render_order_cards() called' );
        if ( ! $order instanceof WC_Order ) {
            error_log( 'WCPM/Core: invalid order instance' );
            return;
        }
        error_log( 'WCPM/Core: hiding default table and including template for order #' . $order->get_id() );
        echo '<style>.woocommerce-order-details .shop_table { display: none !important; }</style>';

        $template = plugin_dir_path( dirname( __FILE__ ) ) . 'templates/order-items-layout.php';
        error_log( 'WCPM/Core: looking for template at ' . $template . ' (exists? ' . ( file_exists( $template ) ? 'yes' : 'no' ) . ')' );

        if ( file_exists( $template ) ) {
            include $template;
            error_log( 'WCPM/Core: template included successfully' );
        } else {
            error_log( 'WCPM/Core: ERROR – template missing' );
        }
    }

    public static function wc_missing_notice() {
        echo '<div class="error"><p>افزونه <strong>WC Custom Payment Flow</strong> نیازمند WooCommerce است.</p></div>';
    }
}

add_action( 'plugins_loaded', [ 'WCPM_Core', 'init' ], 20 );
