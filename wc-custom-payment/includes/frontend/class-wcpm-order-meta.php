<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// بارگذاری توابع JDF و کلاس تقویم کاری
require_once WC_CUSTOM_PAYMENT_PLUGIN_DIR . 'includes/utils/jdf.php';
require_once WC_CUSTOM_PAYMENT_PLUGIN_DIR . 'includes/utils/class-wcpm-farsi-calendar.php';

class WCPM_Order_Meta {

    public static function init() {
        // گام ۳: ذخیرهٔ روش پرداخت انتخاب‌شده
        add_action( 'woocommerce_checkout_update_order_meta', [
            __CLASS__,
            'save_selected_method_to_order'
        ], 20, 2 );

        // فاز ۵: ذخیرهٔ تاریخ آماده‌سازی در thankyou
        add_action( 'woocommerce_thankyou', [
            __CLASS__,
            'save_prep_date_immediately'
        ], 20, 1 );

        if ( is_admin() ) {
            // فاز ۶: نمایش فیلدهای From/To در لیست سفارش‌ها
            add_action( 'restrict_manage_posts', [
                __CLASS__,
                'render_date_filters'
            ], 20 );
            add_action( 'pre_get_posts', [
                __CLASS__,
                'filter_orders_by_prep_date'
            ], 20 );

            // فاز ۵: ستون «تاریخ آماده‌سازی» و مرتب‌سازی
            add_action( 'current_screen', [
                __CLASS__,
                'setup_admin_columns'
            ] );
            add_action( 'pre_get_posts', [
                __CLASS__,
                'apply_prep_date_sorting'
            ], 10 );
            add_filter( 'woocommerce_shop_order_query_args', [
                __CLASS__,
                'modify_shop_order_query'
            ], 20 );
            add_filter( 'woocommerce_page_wc-orders_query_args', [
                __CLASS__,
                'modify_shop_order_query'
            ], 20 );
        }
    }

    /**
     * گام ۳
     * ذخیرهٔ روش پرداخت انتخاب‌شده در متای سفارش
     *
     * @param int   $order_id شناسه سفارش
     * @param array $data     اطلاعات POST
     */
    public static function save_selected_method_to_order( $order_id, $data ) {
        $method = WC()->session->get( 'wcpm_method' );
        if ( $method ) {
            update_post_meta(
                $order_id,
                '_wcpm_chosen_method',
                sanitize_key( $method )
            );
        }
    }

    /**
     * فاز ۵
     * ثبت تاریخ آماده‌سازی سفارش
     */
    public static function save_prep_date_immediately( $order_id ) {
        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            return;
        }

        $today        = current_time( 'Y-m-d' );
        $dates        = [];
        $default_days = (int) get_option( 'wcpm_default_prep_days', 2 );

        foreach ( $order->get_items() as $item ) {
            $pid  = $item->get_variation_id() ?: $item->get_product_id();
            $days = (int) get_post_meta( $pid, '_wcpm_prep_days', true );
            if ( $days < 1 ) {
                $days = $default_days;
            }
            $dates[] = WCPM_Farsi_Calendar::get_working_date( $today, $days );
        }

        if ( empty( $dates ) ) {
            return;
        }

        $final = date( 'Y-m-d', max( array_map( 'strtotime', $dates ) ) );
        $order->update_meta_data( '_wcpm_prep_date', $final );
        $order->save();
    }

    /**
     * فاز ۶
     * نمایش فیلدهای «از/تا تاریخ آماده‌سازی»
     */
    public static function render_date_filters( $post_type ) {
        global $pagenow;

        $show_classic = ( 'edit.php' === $pagenow && 'shop_order' === $post_type );
        $show_custom  = ( 'admin.php' === $pagenow
                        && isset( $_GET['page'] )
                        && 'wc-orders' === $_GET['page'] );

        if ( ! $show_classic && ! $show_custom ) {
            return;
        }

        $from = isset( $_GET['prep_date_from'] )
            ? sanitize_text_field( $_GET['prep_date_from'] )
            : '';
        $to   = isset( $_GET['prep_date_to'] )
            ? sanitize_text_field( $_GET['prep_date_to'] )
            : '';

        echo '<input type="text" name="prep_date_from" '
            . 'placeholder="از YYYY/MM/DD" '
            . 'value="' . esc_attr( $from ) . '" '
            . 'style="width:110px; margin-right:6px;" />';

        echo '<input type="text" name="prep_date_to" '
            . 'placeholder="تا YYYY/MM/DD" '
            . 'value="' . esc_attr( $to ) . '" '
            . 'style="width:110px; margin-right:6px;" />';

        submit_button( 'فیلتر', 'secondary', '', false, [
            'style' => 'margin-left:6px;'
        ] );
    }

    /**
     * فاز ۶
     * تبدیل ورودی جلالی یا ISO به YYYY-MM-DD
     */
    protected static function convert_input_to_gregorian( $input ) {
        if ( preg_match( '/^(\d{4})\/(\d{1,2})\/(\d{1,2})$/', $input, $m ) ) {
            list(, $jy, $jm, $jd) = $m;
            list( $gy, $gm, $gd ) = jalali_to_gregorian( $jy, $jm, $jd );
            return sprintf( '%04d-%02d-%02d', $gy, $gm, $gd );
        }
        if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $input ) ) {
            return $input;
        }
        return '';
    }

    /**
     * فاز ۶
     * افزودن meta_query برای فیلتر Orders
     */
    public static function filter_orders_by_prep_date( $query ) {
        global $pagenow;
        if ( ! is_admin() || ! $query->is_main_query() ) {
            return;
        }

        $is_classic = ( 'edit.php' === $pagenow
                     && 'shop_order' === $query->get( 'post_type' ) );
        $is_custom  = ( 'admin.php' === $pagenow
                     && isset( $_GET['page'] )
                     && 'wc-orders' === $_GET['page'] );

        if ( ! $is_classic && ! $is_custom ) {
            return;
        }

        $raw_from = $_GET['prep_date_from'] ?? '';
        $raw_to   = $_GET['prep_date_to']   ?? '';

        $from = self::convert_input_to_gregorian( trim( $raw_from ) );
        $to   = self::convert_input_to_gregorian( trim( $raw_to   ) );

        if ( ! $from && ! $to ) {
            return;
        }

        $mq = (array) $query->get( 'meta_query', [] );
        if ( $from ) {
            $mq[] = [
                'key'     => '_wcpm_prep_date',
                'value'   => $from,
                'compare' => '>=',
                'type'    => 'DATE',
            ];
        }
        if ( $to ) {
            $mq[] = [
                'key'     => '_wcpm_prep_date',
                'value'   => $to,
                'compare' => '<=',
                'type'    => 'DATE',
            ];
        }
        $query->set( 'meta_query', $mq );
    }

    /**
     * فاز ۵
     * تنظیم ستون‌ها و مرتب‌سازی در Admin Orders
     */
    public static function setup_admin_columns( $screen ) {
        if ( ! in_array( $screen->id, [
            'edit-shop_order',
            'woocommerce_page_wc-orders'
        ], true ) ) {
            return;
        }

        add_action( 'woocommerce_admin_order_data_after_order_details',
            [ __CLASS__, 'display_prep_date_admin' ], 10, 1 );
        add_filter( 'manage_edit-shop_order_columns',
            [ __CLASS__, 'add_prep_date_column' ], 20 );
        add_action( 'manage_shop_order_posts_custom_column',
            [ __CLASS__, 'render_prep_date_column' ], 10, 2 );
        add_filter( 'manage_woocommerce_page_wc-orders_columns',
            [ __CLASS__, 'add_prep_date_column' ], 20 );
        add_action( 'manage_woocommerce_page_wc-orders_custom_column',
            [ __CLASS__, 'render_prep_date_column' ], 10, 2 );
        add_filter( 'manage_edit-shop_order_sortable_columns',
            [ __CLASS__, 'make_prep_date_sortable' ] );
        add_filter( 'manage_woocommerce_page_wc-orders_sortable_columns',
            [ __CLASS__, 'make_prep_date_sortable' ] );
    }

    public static function display_prep_date_admin( $order ) {
        $date = $order->get_meta( '_wcpm_prep_date' );
        printf(
            '<div class="order_data_column"><h4>تاریخ آماده‌سازی</h4><p>%s</p></div>',
            $date
             ? esc_html( date_i18n( get_option( 'date_format' ), strtotime( $date ) ) )
             : '<em>ثبت نشده</em>'
        );
    }

    public static function add_prep_date_column( $columns ) {
        $new = [];
        foreach ( $columns as $key => $label ) {
            $new[ $key ] = $label;
            if ( 'order_total' === $key ) {
                $new['wcpm_prep_date'] = 'تاریخ آماده‌سازی';
            }
        }
        return $new;
    }

    public static function render_prep_date_column( $column, $post_id ) {
        if ( 'wcpm_prep_date' !== $column ) {
            return;
        }
        $order = wc_get_order( $post_id );
        $date  = $order ? $order->get_meta( '_wcpm_prep_date' ) : '';
        echo $date
            ? esc_html( date_i18n( get_option( 'date_format' ), strtotime( $date ) ) )
            : '—';
    }

    public static function make_prep_date_sortable( $columns ) {
        $columns['wcpm_prep_date'] = 'wcpm_prep_date';
        return $columns;
    }

    public static function apply_prep_date_sorting( $query ) {
        if ( ! is_admin() || ! $query->is_main_query() ) {
            return;
        }
        if ( 'wcpm_prep_date' !== $query->get( 'orderby' ) ) {
            return;
        }
        $screen = get_current_screen();
        if ( ! in_array( $screen->id, [
            'edit-shop_order',
            'woocommerce_page_wc-orders'
        ], true ) ) {
            return;
        }
        $query->set( 'meta_key',   '_wcpm_prep_date' );
        $query->set( 'orderby',    'meta_value' );
        $query->set( 'meta_type',  'DATE' );
    }

    public static function modify_shop_order_query( $args ) {
        if ( ! empty( $_GET['orderby'] )
          && 'wcpm_prep_date' === sanitize_text_field( $_GET['orderby'] )
        ) {
            $args['meta_key'] = '_wcpm_prep_date';
            $args['orderby']  = 'meta_value';
            if ( ! empty( $_GET['order'] )
              && in_array( strtoupper( $_GET['order'] ), [ 'ASC', 'DESC' ], true )
            ) {
                $args['order'] = strtoupper( $_GET['order'] );
            }
        }
        return $args;
    }
}

// بوت‌استرپ
add_action( 'init', [ 'WCPM_Order_Meta', 'init' ] );
