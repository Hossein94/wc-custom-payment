<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WCPM_Checkout_Wizard {

    public static function init() {
        // Remove default WooCommerce notices so nothing prints outside our windows
        remove_action( 'woocommerce_before_checkout_form', 'woocommerce_output_all_notices', 10 );

        // Register our step-wizard assets
        add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue_assets' ] );

        // Wrap the form in our wizard container
        add_action( 'woocommerce_before_checkout_form',      [ __CLASS__, 'start_wizard' ],       5 );
        add_action( 'woocommerce_before_checkout_form',      [ __CLASS__, 'render_step1' ],      10 );
        add_action( 'woocommerce_checkout_before_order_review', [ __CLASS__, 'render_step2_start' ], 10 );
        add_action( 'woocommerce_checkout_after_order_review',  [ __CLASS__, 'render_step2_buttons' ],  5 );
        add_action( 'woocommerce_after_checkout_form',       [ __CLASS__, 'end_wizard' ],        15 );
    }

    public static function enqueue_assets() {
        if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
            return;
        }
        wp_enqueue_style(
            'wcpm-wizard-css',
            plugin_dir_url( dirname( __FILE__, 2 ) ) . 'assets/css/wizard.css',
            [],
            '1.0.0'
        );
        wp_enqueue_script(
            'wcpm-wizard-js',
            plugin_dir_url( dirname( __FILE__, 2 ) ) . 'assets/js/wizard.js',
            [ 'jquery' ],
            '1.0.0',
            true
        );
    }

    public static function start_wizard() {
        echo '<div class="wcpm-checkout-wizard">';
    }

    public static function end_wizard() {
        echo '</div><!-- .wcpm-checkout-wizard -->';
    }

    /**
     * STEP 1: payment info + customer details (single column) + Next button
     */
    public static function render_step1() {
        if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
            return;
        }

        echo '<div class="wcpm-step-window step-1">';

        // 1) Cart & summary
        WCPM_Payment_Info_UI::render_container();

        // 2) Customer details, merged into one column
        $checkout = WC()->checkout();
        echo '<div id="customer_details">';
            echo '<div class="woocommerce-billing-fields">';
                do_action( 'woocommerce_checkout_billing',  $checkout );
            echo '</div>';
            echo '<div class="woocommerce-shipping-fields">';
                do_action( 'woocommerce_checkout_shipping', $checkout );
            echo '</div>';
            echo '<div class="woocommerce-additional-fields">';
                do_action( 'woocommerce_after_checkout_shipping_form', $checkout );
            echo '</div>';
        echo '</div>';

        // 3) Next button
        echo '<div class="wcpm-step-buttons">';
          echo '<button type="button" id="wcpm-next-btn" class="button">مرحله بعد</button>';
        echo '</div>';

        echo '</div><!-- .step-1 -->';
    }

    /**
     * STEP 2 start: payment method, deposit, custom-coupon
     */
    public static function render_step2_start() {
        echo '<div class="wcpm-step-window step-2" style="display:none">';

            // 1) Payment method selector
            WCPM_Checkout_UI::output_method_selector();

            // 2) Deposit options
            WCPM_Deposit_UI::output_deposit_selector();

            // 3) Remove default coupon entirely (skipped)

            // 4) Custom coupon
            WCPM_Custom_Coupon::render_coupon_ui();

            // The rest of WooCommerce order review (cart, shipping, total, gateways) prints here
    }

    /**
     * STEP 2 buttons: only Back
     */
    public static function render_step2_buttons() {
        echo '<div class="wcpm-step-buttons">';
          echo '<button type="button" id="wcpm-prev-btn" class="button">بازگشت</button>';
        echo '</div>';
        echo '</div><!-- .step-2 -->';
    }
}

WCPM_Checkout_Wizard::init();
