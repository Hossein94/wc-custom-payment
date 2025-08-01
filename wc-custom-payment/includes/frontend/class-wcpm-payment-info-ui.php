<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WCPM_Payment_Info_UI {

    const FRAGMENT_SELECTOR = 'div#wcpm-payment-info';

    public static function init() {
        add_action( 'wp_enqueue_scripts',                           [ __CLASS__, 'enqueue_assets' ] );
        add_action( 'woocommerce_checkout_before_customer_details', [ __CLASS__, 'render_container' ], 9 );
        add_action( 'woocommerce_checkout_update_order_review',     [ __CLASS__, 'capture_payment_selection' ], 10, 1 );
        add_filter( 'woocommerce_update_order_review_fragments',    [ __CLASS__, 'add_fragments' ], 20 );
        add_filter( 'woocommerce_ajax_get_refreshed_fragments',     [ __CLASS__, 'add_fragments' ], 20 );
    }

    public static function enqueue_assets() {
        if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
            return;
        }
        wp_enqueue_style(
            'wcpm-payment-info-style',
            plugin_dir_url( dirname( __FILE__, 2 ) ) . 'assets/css/products-style.css',
            [],
            '1.0.6'
        );
        wp_enqueue_script(
            'wcpm-payment-info-js',
            plugin_dir_url( dirname( __FILE__, 2 ) ) . 'assets/js/payment-info.js',
            [ 'jquery', 'wc-checkout' ],
            '1.0.6',
            true
        );
    }

    public static function render_container() {
        echo '<div id="wcpm-payment-info">';
        echo self::get_card_html();
        echo '</div>';
    }

    public static function add_fragments( $fragments ) {
        ob_start();
        echo '<div id="wcpm-payment-info">';
        echo self::get_card_html();
        echo '</div>';
        $fragments[ self::FRAGMENT_SELECTOR ] = ob_get_clean();
        return $fragments;
    }

    public static function capture_payment_selection( $posted_data ) {
        parse_str( $posted_data, $output );
        if ( isset( $output['payment_method'] ) ) {
            WC()->session->set( 'wcpm_method', sanitize_text_field( $output['payment_method'] ) );
        }
        if ( isset( $output['wcpm_deposit_option'] ) ) {
            WC()->session->set( 'wcpm_deposit_option', sanitize_text_field( $output['wcpm_deposit_option'] ) );
        }
    }

    private static function get_card_html() {
        if ( ! WC()->cart ) {
            return '';
        }

        $cart    = WC()->cart;
        $session = WC()->session;

        // کالاها
        $rows = [];
        foreach ( $cart->get_cart() as $item ) {
            $prod       = $item['data'];
            $qty        = intval( $item['quantity'] );
            $unit_html  = wc_price( $prod->get_price() );
            $total_html = wc_price( $prod->get_price() * $qty );
            $rows[]     = [
                'name'       => $prod->get_name(),
                'unit_price' => $unit_html,
                'qty'        => $qty,
                'line_total' => $total_html,
            ];
        }

        // جمع کل
        $subtotal = $cart->get_subtotal();

        // تخفیف اختصاصی
        $sess     = $session->get( 'wcpm_custom_coupon', [] );
        $discount = ! empty( $sess['amount'] ) ? floatval( $sess['amount'] ) : 0;
        $code     = ! empty( $sess['code'] )   ? $sess['code']           : '';

        // ارسال
        $ship_codes = $session->get( 'chosen_shipping_methods', [] );
        $ship_code  = $ship_codes[0] ?? '';
        $ship_label = '';
        $ship_cost  = $cart->get_shipping_total();
        foreach ( WC()->shipping->get_packages() as $package ) {
            foreach ( $package['rates'] as $rate_id => $rate ) {
                if ( $rate_id === $ship_code ) {
                    $ship_label = $rate->get_label();
                    $ship_cost  = $rate->get_cost();
                }
            }
        }

        // روش پرداخت
        $method  = $session->get( 'wcpm_method', '' );
        $deposit = $session->get( 'wcpm_deposit_option', '' );
        if ( 'cash' === $method && ! $deposit ) {
            $pay_label = 'پرداخت نقدی';
        } elseif ( 'cash' === $method ) {
            $pay_label = ( 'deposit' === $deposit )
                ? 'پرداخت نقدی - پرداخت بیعانه'
                : 'پرداخت نقدی - پرداخت کامل';
        } elseif ( 'credit' === $method ) {
            $pay_label = 'پرداخت اعتباری';
        } elseif ( 'installment' === $method ) {
            $pay_label = 'پرداخت اقساطی';
        } else {
            $gw         = WC()->payment_gateways->get_available_payment_gateways();
            $pay_label  = isset( $gw[ $method ] ) ? $gw[ $method ]->get_title() : $method;
        }

        ob_start();
        ?>
        <div class="products-container">
          <div class="products-grid">
            <?php foreach ( $rows as $r ) : ?>
              <div class="product-card">
                <h3 class="product-title"><?php echo esc_html( $r['name'] ); ?></h3>
                <p class="product-meta">
                  <span class="label">قیمت واحد:</span>
                  <span class="value"><?php echo wp_kses_post( $r['unit_price'] ); ?></span>
                </p>
                <p class="product-meta">
                  <span class="label">تعداد:</span>
                  <span class="value"><?php echo esc_html( $r['qty'] ); ?></span>
                </p>
                <p class="product-meta">
                  <span class="label">قیمت کل:</span>
                  <span class="value"><?php echo wp_kses_post( $r['line_total'] ); ?></span>
                </p>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="order-summary">
            <h4>خلاصهٔ هزینه‌ها</h4>

            <div class="summary-item">
              <span class="label">جمع کالاها</span>
              <span class="value"><?php echo wc_price( $subtotal ); ?></span>
            </div>

            <?php if ( $discount > 0 ) : ?>
              <div class="summary-item discount">
                <span class="label">تخفیف (<?php echo esc_html( $code ); ?>)</span>
                <span class="value" style="color: #d00 !important;">-<?php echo wc_price( $discount ); ?></span>
              </div>
            <?php endif; ?>

            <div class="summary-item">
              <span class="label">حمل و نقل</span>
              <span class="value"><?php echo esc_html( $ship_label ); ?> <?php echo wc_price( $ship_cost ); ?></span>
            </div>

            <div class="summary-item">
              <span class="label">روش پرداخت</span>
              <span class="value"><?php echo esc_html( $pay_label ); ?></span>
            </div>
          </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

WCPM_Payment_Info_UI::init();
