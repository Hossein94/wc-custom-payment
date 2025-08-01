<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WCPM_Admin {

    public static function init() {
        add_action( 'admin_menu', [ __CLASS__, 'add_submenu' ] );
        add_action( 'admin_init', [ __CLASS__, 'register_settings' ] );
    }

    public static function add_submenu() {
        add_submenu_page(
            'woocommerce',
            'WC Payment Flow Settings',
            'WC Payment Flow',
            'manage_woocommerce',
            'wcpm_settings',
            [ __CLASS__, 'render_page' ]
        );
    }

    public static function register_settings() {
        $group = 'wcpm_group';

        // 1) فعال/غیرفعال روش‌ها و نگاشت درگاه‌ها
        $methods = [ 'cash', 'credit', 'installment' ];
        foreach ( $methods as $m ) {
            register_setting( $group, "wcpm_enable_{$m}", [
                'type'    => 'boolean',
                'default' => false,
            ] );
            register_setting( $group, "wcpm_gateways_{$m}", [
                'type'    => 'array',
                'default' => [],
            ] );
        }

        // 2) رنج‌های قیمتی (JSON)
        register_setting( $group, 'wcpm_price_ranges', [
            'default'           => '[]',
            'sanitize_callback' => [ __CLASS__, 'sanitize_json' ],
        ] );

        // 3) آماده‌سازی محصول پیش‌فرض
        register_setting( $group, 'wcpm_default_prep_status', [
            'type'    => 'string',
            'default' => 'ready',
        ] );
        register_setting( $group, 'wcpm_default_prep_days', [
            'type'    => 'integer',
            'default' => 2,
        ] );

        // 4) Override وضعیت پس از پرداخت برای هر درگاه
        if ( class_exists( 'WooCommerce' ) ) {
            $gws      = WC()->payment_gateways()->payment_gateways();
            $statuses = array_keys( wc_get_order_statuses() );
            foreach ( $gws as $slug => $gw ) {
                register_setting( $group, "wcpm_{$slug}_status_success", [
                    'type'    => 'string',
                    'default' => $statuses[0],
                ] );
                register_setting( $group, "wcpm_{$slug}_status_fail", [
                    'type'    => 'string',
                    'default' => $statuses[0],
                ] );
            }
        }

        // 5) درصد بیعانه پرداخت نقدی
        register_setting( $group, 'wcpm_deposit_percent', [
            'type'              => 'integer',
            'default'           => 50,
            'sanitize_callback' => 'absint',
        ] );
    }

    public static function sanitize_json( $input ) {
        $raw = wp_unslash( $input );
        $arr = json_decode( $raw, true );

        if ( json_last_error() !== JSON_ERROR_NONE || ! is_array( $arr ) ) {
            add_settings_error(
                'wcpm_price_ranges',
                'wcpm_price_ranges_error',
                'فرمت JSON رنج‌های قیمتی نامعتبر است.',
                'error'
            );
            return get_option( 'wcpm_price_ranges', '[]' );
        }

        return wp_json_encode( $arr );
    }

    public static function render_page() {
        $gws             = class_exists( 'WooCommerce' ) ? WC()->payment_gateways()->payment_gateways() : [];
        $methods         = [ 'cash' => 'نقدی', 'credit' => 'اعتباری', 'installment' => 'اقساطی' ];
        $price           = get_option( 'wcpm_price_ranges', '[]' );
        $prep_st         = get_option( 'wcpm_default_prep_status', 'ready' );
        $prep_days       = get_option( 'wcpm_default_prep_days', 2 );
        $deposit_percent = get_option( 'wcpm_deposit_percent', 50 );
        $statuses        = wc_get_order_statuses();
        ?>
        <div class="wrap">
            <h1>تنظیمات WC Payment Flow</h1>
            <form method="post" action="options.php">
                <?php
                settings_fields( 'wcpm_group' );
                do_settings_sections( 'wcpm_group' );
                ?>

                <h2>۱. روش‌های پرداخت و درگاه‌ها</h2>
                <table class="form-table">
                    <?php foreach ( $methods as $key => $label ) :
                        $enabled = get_option( "wcpm_enable_{$key}", false );
                        $sel     = (array) get_option( "wcpm_gateways_{$key}", [] );
                    ?>
                    <tr valign="top">
                        <th><?php echo esc_html( $label ); ?></th>
                        <td>
                            <label>
                                <input type="checkbox"
                                       name="wcpm_enable_<?php echo esc_attr( $key ); ?>"
                                       value="1" <?php checked( $enabled ); ?>>
                                فعال
                            </label>
                            <p>درگاه‌های مجاز:</p>
                            <?php foreach ( $gws as $slug => $gw ) : ?>
                                <label style="display:block;">
                                    <input type="checkbox"
                                           name="wcpm_gateways_<?php echo esc_attr( $key ); ?>[]"
                                           value="<?php echo esc_attr( $slug ); ?>"
                                           <?php checked( in_array( $slug, $sel, true ) ); ?>>
                                    <?php echo esc_html( $gw->get_method_title() ); ?>
                                </label>
                            <?php endforeach; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>

                <h2>۲. رنج‌های قیمتی (JSON)</h2>
                <textarea name="wcpm_price_ranges" rows="6" class="large-text code"><?php echo esc_textarea( $price ); ?></textarea>
                <?php settings_errors( 'wcpm_price_ranges' ); ?>

                <h2>۳. آماده‌سازی محصول پیش‌فرض</h2>
                <table class="form-table">
                    <tr valign="top">
                        <th>وضعیت</th>
                        <td>
                            <select name="wcpm_default_prep_status">
                                <option value="ready"  <?php selected( $prep_st, 'ready' ); ?>>آماده ارسال</option>
                                <option value="prepare"<?php selected( $prep_st, 'prepare' ); ?>>نیازمند آماده‌سازی</option>
                            </select>
                        </td>
                    </tr>
                    <tr valign="top">
                        <th>روز کاری</th>
                        <td>
                            <input type="number"
                                   name="wcpm_default_prep_days"
                                   value="<?php echo esc_attr( $prep_days ); ?>"
                                   min="0">
                        </td>
                    </tr>
                </table>

                <h2>۴. درصد بیعانه پرداخت نقدی</h2>
                <table class="form-table">
                  <tr valign="top">
                    <th>درصد بیعانه</th>
                    <td>
                      <input type="number"
                             name="wcpm_deposit_percent"
                             value="<?php echo esc_attr( $deposit_percent ); ?>"
                             min="0" max="100"> %
                      <p class="description">
                        درصدی از مبلغ کل سبد که در صورت انتخاب «پرداخت بیعانه» دریافت می‌شود.
                      </p>
                    </td>
                  </tr>
                </table>

                <h2>۵. Override وضعیت پس از پرداخت</h2>
                <table class="form-table">
                    <?php foreach ( $gws as $slug => $gw ) :
                        $succ = get_option( "wcpm_{$slug}_status_success", '' );
                        $fail = get_option( "wcpm_{$slug}_status_fail", '' );
                    ?>
                        <tr><th colspan="2"><strong><?php echo esc_html( $gw->get_method_title() ); ?></strong></th></tr>
                        <tr>
                            <th>موفق</th>
                            <td>
                                <select name="wcpm_<?php echo esc_attr( $slug ); ?>_status_success">
                                    <?php foreach ( $statuses as $st => $lbl ) : ?>
                                        <option value="<?php echo esc_attr( $st ); ?>"
                                                <?php selected( $succ, $st ); ?>>
                                            <?php echo esc_html( $lbl ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th>ناموفق</th>
                            <td>
                                <select name="wcpm_<?php echo esc_attr( $slug ); ?>_status_fail">
                                    <?php foreach ( $statuses as $st => $lbl ) : ?>
                                        <option value="<?php echo esc_attr( $st ); ?>"
                                                <?php selected( $fail, $st ); ?>>
                                            <?php echo esc_html( $lbl ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>

                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
}

WCPM_Admin::init();
