<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WCPM_Admin_Custom_Coupon {

    public static function init() {
        // ثبت هوک‌ها
        add_action( 'admin_menu',                                [ __CLASS__, 'admin_menu' ] );
        add_action( 'admin_post_wcpm_save_custom_coupons',       [ __CLASS__, 'save_coupons' ] );
        add_action( 'admin_post_wcpm_delete_custom_coupon',      [ __CLASS__, 'delete_coupon' ] );
    }

    /**
     * افزودن زیرمنوی مدیریت کوپن‌های اختصاصی
     */
    public static function admin_menu() {
        add_submenu_page(
            'woocommerce',                       // زیر منوی ووکامرس
            'کدهای تخفیف اختصاصی',              // عنوان صفحه
            'کدهای تخفیف اختصاصی',              // عنوان منو
            'manage_options',                    // capability
            'wcpm-custom-coupons',               // slug
            [ __CLASS__, 'render_admin_page' ]   // callback
        );
    }

    /**
     * نمایش صفحه ادمین: فرم افزودن/ویرایش و لیست کوپن‌ها
     */
    public static function render_admin_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'دسترسی غیرمجاز' );
        }

        $coupons = get_option( 'wcpm_custom_discounts', [] );
        $edit    = isset( $_GET['edit'] ) ? sanitize_text_field( wp_unslash( $_GET['edit'] ) ) : '';
        $update  = false;
        $form    = [];

        // اگر در حالت ویرایش هستیم، مقادیر اولیه را برای فرم بگیریم
        if ( $edit && isset( $coupons[ $edit ] ) ) {
            $update      = true;
            $form        = $coupons[ $edit ];
            $form['code']= $edit;
        }

        // پیام ذخیره‌شدن
        if ( isset( $_GET['updated'] ) ) {
            echo '<div class="updated notice"><p>تغییرات ذخیره شد.</p></div>';
        }
        ?>
        <div class="wrap">
            <h1>مدیریت کدهای تخفیف اختصاصی</h1>

            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <?php wp_nonce_field( 'wcpm_save_custom_coupons', 'wcpm_save_coupons_nonce' ); ?>
                <input type="hidden" name="action" value="wcpm_save_custom_coupons" />
                <?php if ( $update ): ?>
                    <input type="hidden" name="original_code" value="<?php echo esc_attr( $edit ); ?>" />
                <?php endif; ?>

                <table class="form-table">
                    <tr>
                        <th><label for="code">کد</label></th>
                        <td><input name="code" id="code" type="text" required
                                   value="<?php echo esc_attr( $form['code'] ?? '' ); ?>" /></td>
                    </tr>
                    <tr>
                        <th><label for="type">نوع</label></th>
                        <td>
                            <select name="type" id="type">
                                <option value="percent" <?php selected( $form['type'] ?? '', 'percent' ); ?>>درصدی</option>
                                <option value="fixed"   <?php selected( $form['type'] ?? '', 'fixed' );   ?>>مبلغ ثابت</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="amount">مقدار</label></th>
                        <td><input name="amount" id="amount" type="number" step="0.01" required
                                   value="<?php echo esc_attr( $form['amount'] ?? '' ); ?>" /></td>
                    </tr>
                    <tr>
                        <th><label for="max_amount">سقف درصد</label></th>
                        <td><input name="max_amount" id="max_amount" type="number" step="0.01"
                                   value="<?php echo esc_attr( $form['max_amount'] ?? '' ); ?>" /></td>
                    </tr>
                    <tr>
                        <th><label for="min_total">حداقل سبد</label></th>
                        <td><input name="min_total" id="min_total" type="number" step="0.01"
                                   value="<?php echo esc_attr( $form['min_total'] ?? '' ); ?>" /></td>
                    </tr>
                    <tr>
                        <th><label for="first_order">اولین خرید</label></th>
                        <td><input name="first_order" id="first_order" type="checkbox" value="1"
                                   <?php checked( $form['first_order'] ?? '', 1 ); ?> /></td>
                    </tr>
                    <tr>
                        <th><label for="limit_total">محدودیت کلی</label></th>
                        <td><input name="limit_total" id="limit_total" type="number"
                                   value="<?php echo esc_attr( $form['limit_total'] ?? '' ); ?>" /></td>
                    </tr>
                    <tr>
                        <th><label for="limit_per_user">محدودیت کاربر</label></th>
                        <td><input name="limit_per_user" id="limit_per_user" type="number"
                                   value="<?php echo esc_attr( $form['limit_per_user'] ?? '' ); ?>" /></td>
                    </tr>
                    <tr>
                        <th><label for="expires">انقضاء</label></th>
                        <td><input name="expires" id="expires" type="date"
                                   value="<?php echo esc_attr( $form['expires'] ?? '' ); ?>" /></td>
                    </tr>
                </table>

                <?php submit_button( $update ? 'ذخیره' : 'افزودن' ); ?>
            </form>

            <h2>لیست کدها</h2>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>کد</th><th>نوع</th><th>مقدار</th><th>سقف</th>
                        <th>حداقل سبد</th><th>اولین خرید</th>
                        <th>کل مجاز</th><th>هر کاربر</th><th>انقضاء</th><th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ( $coupons ): foreach ( $coupons as $key => $c ): ?>
                    <tr>
                        <td><?php echo esc_html( $key ); ?></td>
                        <td><?php echo esc_html( $c['type'] ); ?></td>
                        <td><?php echo esc_html( $c['amount'] ); ?></td>
                        <td><?php echo esc_html( $c['max_amount'] ); ?></td>
                        <td><?php echo esc_html( $c['min_total'] ); ?></td>
                        <td><?php echo empty( $c['first_order'] ) ? 'خیر' : 'بله'; ?></td>
                        <td><?php echo esc_html( $c['limit_total'] ); ?></td>
                        <td><?php echo esc_html( $c['limit_per_user'] ); ?></td>
                        <td><?php echo esc_html( $c['expires'] ); ?></td>
                        <td>
                            <a href="<?php echo esc_url( add_query_arg( 'edit', $key ) ); ?>">ویرایش</a> |
                            <a href="<?php
                                echo esc_url( wp_nonce_url(
                                    admin_url( 'admin-post.php?action=wcpm_delete_custom_coupon&code=' . urlencode( $key ) ),
                                    'wcpm_delete_custom_coupon'
                                ) );
                            ?>" onclick="return confirm('آیا حذف شود؟');">حذف</a>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="10">هیچ کدی تعریف نشده</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    /**
     * ذخیره یا بروزرسانی کوپن
     */
    public static function save_coupons() {
        if ( ! current_user_can( 'manage_options' )
          || ! check_admin_referer( 'wcpm_save_custom_coupons', 'wcpm_save_coupons_nonce' )
        ) {
            wp_die( 'دسترسی غیرمجاز' );
        }

        $coupons = (array) get_option( 'wcpm_custom_discounts', [] );
        $orig    = sanitize_text_field( wp_unslash( $_POST['original_code'] ?? '' ) );
        $code    = sanitize_text_field( wp_unslash( $_POST['code'] ) );

        $data = [
            'type'           => in_array( $_POST['type'], [ 'percent', 'fixed' ], true ) ? $_POST['type'] : 'fixed',
            'amount'         => floatval( $_POST['amount'] ),
            'max_amount'     => floatval( $_POST['max_amount'] ?? 0 ),
            'min_total'      => floatval( $_POST['min_total'] ?? 0 ),
            'first_order'    => isset( $_POST['first_order'] ) ? 1 : 0,
            'limit_total'    => intval( $_POST['limit_total'] ?? 0 ),
            'limit_per_user' => intval( $_POST['limit_per_user'] ?? 0 ),
            'expires'        => sanitize_text_field( $_POST['expires'] ?? '' ),
        ];

        if ( $orig && $orig !== $code ) {
            unset( $coupons[ $orig ] );
        }

        $coupons[ $code ] = $data;
        update_option( 'wcpm_custom_discounts', $coupons );

        // ری‌دایرکت امن
        wp_safe_redirect( esc_url_raw(
            add_query_arg( 'updated', 'true', admin_url( 'admin.php?page=wcpm-custom-coupons' ) )
        ) );
        exit;
    }

    /**
     * حذف کوپن
     */
    public static function delete_coupon() {
        if ( ! current_user_can( 'manage_options' )
          || ! check_admin_referer( 'wcpm_delete_custom_coupon' )
        ) {
            wp_die( 'دسترسی غیرمجاز' );
        }

        $coupons = (array) get_option( 'wcpm_custom_discounts', [] );
        $code    = sanitize_text_field( wp_unslash( $_GET['code'] ?? '' ) );

        if ( isset( $coupons[ $code ] ) ) {
            unset( $coupons[ $code ] );
            update_option( 'wcpm_custom_discounts', $coupons );
        }

        wp_safe_redirect( admin_url( 'admin.php?page=wcpm-custom-coupons' ) );
        exit;
    }
}

// فراخوان init
WCPM_Admin_Custom_Coupon::init();
