<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WCPM_Farsi_Calendar {

    private static $api_endpoint = 'https://pnldev.com/api/calender';

    /**
     * با دادن تاریخ شروع (Y-m-d) و تعداد روز کاری،
     * تاریخ پایان را (Y-m-d) برمی‌گرداند.
     * پنجشنبه (w=4)، جمعه (w=5) و تعطیلات رسمی نادیده گرفته می‌شوند.
     */
    public static function get_working_date( $start_date, $work_days ) {
        $current = $start_date;
        $added   = 0;
        $cache   = [];

        while ( $added < $work_days ) {
            // یک روز جلو برو
            $current = date( 'Y-m-d', strtotime( "$current +1 day" ) );
            $ts      = strtotime( $current );
            $weekday = (int) date( 'w', $ts ); // 0=یکشنبه … 4=پنجشنبه, 5=جمعه, 6=شنبه

            // تبدیل میلادی به شمسی
            list( $jY, $jM, $jD ) = self::gregorian_to_jalali(
                date( 'Y', $ts ), date( 'm', $ts ), date( 'd', $ts )
            );

            // بارگذاری تعطیلات رسمی یک‌بار برای هر ماه
            $key = "{$jY}-{$jM}";
            if ( ! isset( $cache[ $key ] ) ) {
                $cal      = self::fetch_calendar( $jY, $jM );
                $days_off = [];
                if ( isset( $cal['result'] ) && is_array( $cal['result'] ) ) {
                    foreach ( $cal['result'] as $day ) {
                        // ممکن است بعضی API روز را با کلید متفاوت برگرداند
                        $num = isset( $day['day'] ) ? (int) $day['day'] : null;
                        if ( $num && ! empty( $day['holiday'] ) ) {
                            $days_off[] = $num;
                        }
                    }
                }
                $cache[ $key ] = $days_off;
            }

            // اگر پنج‌شنبه یا جمعه است، یا روز رسمی تعطیل
            if (
                in_array( $weekday, [4, 5], true ) ||
                in_array( (int) $jD, $cache[ $key ], true )
            ) {
                continue;
            }

            $added++;
        }

        return $current;
    }

    /**
     * از API تعطیلات رسمی یک ماه می‌گیرد
     */
    private static function fetch_calendar( $year, $month ) {
        $resp = wp_remote_get(
            add_query_arg( [ 'year' => $year, 'month' => $month ], self::$api_endpoint ),
            [ 'timeout' => 10 ]
        );
        if ( is_wp_error( $resp ) ) {
            return [];
        }
        return json_decode( wp_remote_retrieve_body( $resp ), true );
    }

    /**
     * تبدیل تاریخ میلادی به شمسی با jdf.php
     */
    private static function gregorian_to_jalali( $gy, $gm, $gd ) {
        if ( ! function_exists( 'gregorian_to_jalali' ) ) {
            require_once WC_CUSTOM_PAYMENT_PLUGIN_DIR . 'includes/utils/jdf.php';
        }
        $jalali = gregorian_to_jalali( $gy, $gm, $gd );
        if ( is_array( $jalali ) ) {
            return $jalali;
        }
        return explode( '-', $jalali );
    }
}
