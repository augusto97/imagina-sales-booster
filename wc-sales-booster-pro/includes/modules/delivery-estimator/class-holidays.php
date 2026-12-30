<?php
/**
 * Public holidays (national ones) of the countries whose dates follow a rule.
 * Regional holidays and one-off days are added by hand in the settings.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Holidays {

    const COUNTRIES = array( 'CO', 'ES', 'MX', 'PE' );

    /** @return string[] Dates "Y-m-d". $country: a code, "auto" (the store's own) or "none". */
    public static function dates( string $country, int $year ): array {
        if ( 'auto' === $country ) {
            $country = function_exists( 'WC' ) && WC()->countries ? (string) WC()->countries->get_base_country() : '';
        }
        if ( ! in_array( $country, self::COUNTRIES, true ) ) {
            return array();
        }

        $day    = static function ( string $md ) use ( $year ) { return new DateTimeImmutable( $year . '-' . $md, new DateTimeZone( 'UTC' ) ); };
        $easter = static function ( int $offset ) use ( $year ) { return self::easter( $year )->modify( sprintf( '%+d days', $offset ) ); };
        $rule   = static function ( string $text ) use ( $year ) { return new DateTimeImmutable( $text . ' ' . $year, new DateTimeZone( 'UTC' ) ); };

        switch ( $country ) {
            case 'CO':
                $out = array_map( $day, array( '01-01', '05-01', '07-20', '08-07', '12-08', '12-25' ) );
                // Moved to the following Monday (Law 51 of 1983).
                foreach ( array( '01-06', '03-19', '06-29', '08-15', '10-12', '11-01', '11-11' ) as $md ) {
                    $d     = $day( $md );
                    $out[] = 1 === (int) $d->format( 'N' ) ? $d : $d->modify( 'next monday' );
                }
                array_push( $out, $easter( -3 ), $easter( -2 ), $easter( 43 ), $easter( 64 ), $easter( 71 ) );
                break;
            case 'MX':
                $out = array_map( $day, array( '01-01', '05-01', '09-16', '12-25' ) );
                array_push( $out, $rule( 'first monday of february' ), $rule( 'third monday of march' ), $rule( 'third monday of november' ) );
                break;
            case 'PE':
                $out = array_map( $day, array( '01-01', '05-01', '06-07', '06-29', '07-23', '07-28', '07-29', '08-06', '08-30', '10-08', '11-01', '12-08', '12-09', '12-25' ) );
                array_push( $out, $easter( -3 ), $easter( -2 ) );
                break;
            default: // ES
                $out = array_map( $day, array( '01-01', '01-06', '05-01', '08-15', '10-12', '11-01', '12-06', '12-08', '12-25' ) );
                $out[] = $easter( -2 );
        }
        return array_map( static function ( $d ) { return $d->format( 'Y-m-d' ); }, $out );
    }

    /** Easter Sunday (Gregorian). PHP's easter_date() needs an extension many hosts lack. */
    private static function easter( int $y ): DateTimeImmutable {
        $a = $y % 19;
        $b = intdiv( $y, 100 );
        $c = $y % 100;
        $h = ( 19 * $a + $b - intdiv( $b, 4 ) - intdiv( $b - intdiv( $b + 8, 25 ) + 1, 3 ) + 15 ) % 30;
        $l = ( 32 + 2 * ( $b % 4 ) + 2 * intdiv( $c, 4 ) - $h - $c % 4 ) % 7;
        $m = intdiv( $a + 11 * $h + 22 * $l, 451 );
        $n = $h + $l - 7 * $m + 114;
        return new DateTimeImmutable( sprintf( '%04d-%02d-%02d', $y, intdiv( $n, 31 ), $n % 31 + 1 ), new DateTimeZone( 'UTC' ) );
    }
}
