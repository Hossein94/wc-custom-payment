<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WCPM_Deposit_UI {

    public static function init() {
        // چاپ همیشه زیر selector روش‌ها
        add_action( 'woocommerce_checkout_before_customer_details', [
            __CLASS__,
            'output_deposit_selector'
        ], 6 );

        // ذخیره انتخاب بیعانه/کامل
        add_action( 'woocommerce_checkout_update_order_meta', [
            __CLASS__,
            'save_deposit_option'
        ], 30, 2 );
    }

    public static function output_deposit_selector() {
        if ( ! is_checkout() ) {
            return;
        }

        // تشخیص روش (POST > Session)
        if ( isset( $_POST['wcpm_method'] ) ) {
            $method = sanitize_text_field( wp_unslash( $_POST['wcpm_method'] ) );
            WC()->session->set( 'wcpm_method', $method );
        } else {
            $method = WC()->session->get( 'wcpm_method', '' );
        }

        // آیا حداقل یک آیتم نیاز به آماده‌سازی دارد؟
        $needs_prepare = false;
        foreach ( WC()->cart->get_cart() as $item ) {
            $pid    = $item['variation_id'] ?: $item['product_id'];
            $status = get_post_meta( $pid, '_wcpm_prep_status', true );
            if ( 'prepare' === $status ) {
                $needs_prepare = true;
                break;
            }
        }

        // گزینه‌های پرداخت نقدی
        $options = [
            'full'    => 'پرداخت کامل وجه',
            'deposit' => 'پرداخت بیعانه',
        ];

        // خواندن انتخاب جاری (POST > Session > پیش‌فرض full)
        if ( isset( $_POST['wcpm_deposit_option'] ) ) {
            $chosen = sanitize_key( wp_unslash( $_POST['wcpm_deposit_option'] ) );
        } else {
            $chosen = WC()->session->get( 'wcpm_deposit_option', 'full' );
        }
        if ( ! isset( $options[ $chosen ] ) ) {
            $chosen = 'full';
        }
        WC()->session->set( 'wcpm_deposit_option', $chosen );

        // چاپ کانتینر همیشه
        echo '<div id="wcpm-deposit-selector" style="margin:1em 0;padding:1em;border:1px solid #ddd;background:#f9f9f9;display:none;">';

        // در صورت روش نقدی و نیاز به آماده‌سازی، رادیوها را چاپ کن
        if ( 'cash' === $method && $needs_prepare ) {
            echo '<p><strong>نحوهٔ پرداخت نقدی:</strong></p>';
            foreach ( $options as $key => $label ) {
                printf(
                    '<label style="display:block; margin:4px 0;">'
                  . '<input type="radio" name="wcpm_deposit_option" value="%1$s" %2$s> %3$s'
                  . '</label>',
                    esc_attr( $key ),
                    checked( $chosen, $key, false ),
                    esc_html( $label )
                );
            }
        }

        echo '</div>';
    }

    public static function save_deposit_option( $order_id, $data ) {
        if ( isset( $_POST['wcpm_deposit_option'] ) ) {
            update_post_meta(
                $order_id,
                '_wcpm_deposit_option',
                sanitize_key( wp_unslash( $_POST['wcpm_deposit_option'] ) )
            );
        }
    }
}

WCPM_Deposit_UI::init();
