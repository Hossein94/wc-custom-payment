<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class WCPM_Product_Meta {

    public static function init() {
        // تک‌متاباکس برای محصولات ساده و متغیر
        add_action( 'add_meta_boxes',    [ __CLASS__, 'add_prep_metabox' ] );
        add_action( 'save_post_product', [ __CLASS__, 'save_prep_metabox' ], 10, 2 );

        // JS نمایش/مخفی
        add_action( 'admin_footer', [ __CLASS__, 'admin_scripts' ] );
    }

    public static function add_prep_metabox() {
        add_meta_box(
            'wcpm_prep_metabox',
            'تنظیمات آماده‌سازی',
            [ __CLASS__, 'render_prep_metabox' ],
            'product',
            'side',
            'default'
        );
    }

    public static function render_prep_metabox( $post ) {
        wp_nonce_field( 'wcpm_prep_box', 'wcpm_prep_nonce' );
        $product = wc_get_product( $post->ID );

        // SIMPLE PRODUCT
        if ( ! $product->is_type( 'variable' ) ) {
            $status = get_post_meta( $post->ID, '_wcpm_prep_status', true );
            if ( ! in_array( $status, ['ready','prepare'], true ) ) {
                $status = get_option( 'wcpm_default_prep_status', 'ready' );
            }
            $days = get_post_meta( $post->ID, '_wcpm_prep_days', true );
            if ( ! is_numeric( $days ) ) {
                $days = get_option( 'wcpm_default_prep_days', 2 );
            }

            echo '<p><label for="wcpm_prep_status">وضعیت آماده‌سازی</label><br>';
            echo '<select id="wcpm_prep_status" name="wcpm_prep_status">';
            echo '<option value="ready"'   . selected( $status, 'ready', false )   . '>آماده ارسال</option>';
            echo '<option value="prepare"' . selected( $status, 'prepare', false ) . '>نیازمند آماده‌سازی</option>';
            echo '</select></p>';

            echo '<p id="wcpm_prep_days_wrap" style="display:' . ( $status==='prepare'?'block':'none' ) . ';">';
            echo '<label for="wcpm_prep_days">روزهای آماده‌سازی</label><br>';
            echo '<input type="number" id="wcpm_prep_days" name="wcpm_prep_days" value="' 
                 . esc_attr( $days ) . '" min="0" style="width:100%;">';
            echo '</p>';
            return;
        }

        // VARIABLE PRODUCT
        echo '<div style="max-height:300px;overflow:auto;">';
        $vars = $product->get_children(); // array of variant IDs
        foreach ( $vars as $vid ) {
            $variation = wc_get_product( $vid );
            $label = implode( ' / ', $variation->get_variation_attributes() );
            if ( ! $label ) {
                $label = sprintf( 'واریاسیون #%d', $vid );
            }
            $status = get_post_meta( $vid, '_wcpm_prep_status', true );
            if ( ! in_array( $status, ['ready','prepare'], true ) ) {
                $status = get_option( 'wcpm_default_prep_status', 'ready' );
            }
            $days = get_post_meta( $vid, '_wcpm_prep_days', true );
            if ( ! is_numeric( $days ) ) {
                $days = get_option( 'wcpm_default_prep_days', 2 );
            }

            echo '<hr style="margin:8px 0;">';
            echo '<p><strong>' . esc_html( $label ) . '</strong></p>';

            // وضعیت
            echo '<p><label>وضعیت:</label><br>';
            echo '<select class="wcpm_var_status" data-vid="' . esc_attr( $vid ) . '" name="wcpm_prep_status_var[' . esc_attr( $vid ) . ']">';
            echo '<option value="ready"'   . selected( $status, 'ready', false )   . '>آماده ارسال</option>';
            echo '<option value="prepare"' . selected( $status, 'prepare', false ) . '>نیازمند آماده‌سازی</option>';
            echo '</select></p>';

            // روزها
            echo '<p class="wcpm_var_days_wrap" data-vid="' . esc_attr( $vid ) . '" style="display:' 
                 . ( $status==='prepare'?'block':'none' ) . ';">';
            echo '<label>روزهای آماده‌سازی:</label><br>';
            echo '<input type="number" name="wcpm_prep_days_var[' . esc_attr( $vid ) . ']" value="' 
                 . esc_attr( $days ) . '" min="0" style="width:100%;">';
            echo '</p>';
        }
        echo '</div>';
    }

    public static function save_prep_metabox( $post_id, $post ) {
        if ( ! isset( $_POST['wcpm_prep_nonce'] ) ||
             ! wp_verify_nonce( $_POST['wcpm_prep_nonce'], 'wcpm_prep_box' ) ) {
            return;
        }
        $product = wc_get_product( $post_id );
        // SIMPLE
        if ( ! $product->is_type( 'variable' ) ) {
            $status = sanitize_text_field( wp_unslash( $_POST['wcpm_prep_status'] ?? 'ready' ) );
            $days   = intval( wp_unslash( $_POST['wcpm_prep_days'] ?? 0 ) );
            update_post_meta( $post_id, '_wcpm_prep_status', $status );
            update_post_meta( $post_id, '_wcpm_prep_days',   $days );
            return;
        }
        // VARIABLE
        if ( ! empty( $_POST['wcpm_prep_status_var'] ) ) {
            foreach ( $_POST['wcpm_prep_status_var'] as $vid => $st ) {
                update_post_meta( $vid, '_wcpm_prep_status', sanitize_text_field( wp_unslash( $st ) ) );
            }
        }
        if ( ! empty( $_POST['wcpm_prep_days_var'] ) ) {
            foreach ( $_POST['wcpm_prep_days_var'] as $vid => $dy ) {
                update_post_meta( $vid, '_wcpm_prep_days', intval( wp_unslash( $dy ) ) );
            }
        }
    }

    public static function admin_scripts() {
        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        if ( ! $screen || $screen->id !== 'product' ) return;
        ?>
        <script>
        jQuery(function($){
            // simple
            $('#wcpm_prep_status').on('change', function(){
                $('#wcpm_prep_days_wrap').toggle( $(this).val()==='prepare' );
            }).trigger('change');

            // variable
            $('.wcpm_var_status').on('change', function(){
                var vid = $(this).data('vid');
                $('.wcpm_var_days_wrap[data-vid="'+vid+'"]').toggle( $(this).val()==='prepare' );
            }).trigger('change');
        });
        </script>
        <?php
    }
}

WCPM_Product_Meta::init();
