<?php
/**
 * Date helpers for admin-entered times.
 *
 * Dates typed in the admin ("2026-10-07T18:00") are the store's wall-clock
 * time. PHP's strtotime() would read them as UTC and JavaScript's Date as the
 * visitor's local time — both wrong for any store or visitor outside UTC.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Time {

    /**
     * Unix timestamp for an admin-entered date, read in the site's timezone
     * (an explicit offset in the string, if any, wins).
     *
     * @param mixed $value Date string or timestamp.
     * @return int|false
     */
    public static function to_timestamp( $value ) {
        if ( is_int( $value ) || ( is_string( $value ) && ctype_digit( $value ) ) ) {
            return (int) $value;
        }
        if ( ! is_string( $value ) || '' === trim( $value ) ) {
            return false;
        }
        try {
            return ( new DateTimeImmutable( $value, wp_timezone() ) )->getTimestamp();
        } catch ( \Exception $e ) {
            return false;
        }
    }

    /**
     * ISO 8601 with offset (e.g. 2026-10-07T18:00:00-04:00), which every
     * browser parses to the same instant regardless of its own timezone.
     *
     * @param mixed $value Date string or timestamp.
     * @return string Empty string when the value is not a valid date.
     */
    public static function to_iso( $value ): string {
        $ts = self::to_timestamp( $value );
        return false === $ts ? '' : wp_date( 'c', $ts );
    }
}
