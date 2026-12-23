<?php
/**
 * A/B tests: half of the visitors see a module, the other half do not, and
 * the orders of both halves are compared.
 *
 * The page is the same for everybody (it may come from a full-page cache);
 * a short script in the head decides in the browser which half the visitor
 * is in and hides the module before anything is painted.
 *
 * Results live in the analytics table under "ab_a:module:start" (sees it) and
 * "ab_b:module:start" (does not), as `visit` and `order` events.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_AB_Tests {

	/** Key inside the module manager's configs (option wsb_module_{KEY}). */
	const KEY = 'ab_tests';

	/** Cookie with the tests this visitor takes part in: "idx.start.half|…". */
	const COOKIE = 'wsb_ab';

	/**
	 * Modules that cannot simply be hidden for half of the visitors: they
	 * change prices, replace WooCommerce's own controls or drive the cart.
	 */
	const EXCLUDED = array( 'flash_sale_scheduler', 'quantity_discounts', 'variation_swatches', 'review_filters', 'added_to_cart_popup', 'back_in_stock' );

	/** All tests: module ID => { start, end }. */
	public static function all(): array {
		$manager = WSB_Module_Manager::current();
		return $manager ? $manager->get_config( self::KEY ) : array();
	}

	/** Tests in progress: module ID => start (base 36). */
	public static function running(): array {
		$manager = WSB_Module_Manager::current();
		if ( ! $manager || ! $manager->analytics_enabled() ) {
			return array();
		}
		$out = array();
		foreach ( self::all() as $module_id => $test ) {
			if ( empty( $test['end'] ) && ! empty( $test['start'] ) && ! empty( $manager->get_config( $module_id )['enabled'] ) ) {
				$out[ $module_id ] = base_convert( (string) (int) $test['start'], 10, 36 );
			}
		}
		return $out;
	}

	public static function register_hooks(): void {
		add_action( 'wp_head', array( __CLASS__, 'print_script' ), 0 );
	}

	/** Decide the visitor's half before the first paint. */
	public static function print_script(): void {
		$tests = self::running();
		if ( ! $tests ) {
			return;
		}
		// (data-cfasync / data-no-optimize: Cloudflare Rocket Loader and cache
		// plugins must not postpone it, or the module would flash.)
		// A shopper keeps the same half on every page and visit: a random
		// number per browser, mixed with the test so that tests are independent.
		$js = 'window.wsbAB=function(t){var k="wsb_abid",id;try{id=localStorage.getItem(k);if(!id){id=String(Math.random()).slice(2);localStorage.setItem(k,id)}}catch(e){id=(document.cookie.match(/wsb_abid=(\d+)/)||[])[1];if(!id){id=String(Math.random()).slice(2);document.cookie="wsb_abid="+id+";path=/;max-age=7776000;SameSite=Lax"}}'
			. 'var o={},css="";for(var m in t){var s=id+m+t[m],h=2166136261;for(var i=0;i<s.length;i++){h^=s.charCodeAt(i);h=Math.imul(h,16777619)}h^=h>>>16;h=Math.imul(h,2246822507);h^=h>>>13;o[m]={s:t[m],h:(h>>>0)%2?"b":"a"};if(o[m].h==="b")css+=\'[data-wsb-module="\'+m+\'"]{display:none!important}\'}'
			. 'if(css){var e=document.createElement("style");e.textContent=css;document.head.appendChild(e)}return o}(' . wp_json_encode( $tests ) . ');';
		wp_print_inline_script_tag( $js, array( 'id' => 'wsb-ab', 'data-cfasync' => 'false', 'data-no-optimize' => '1' ) );
	}

	/** Key of one half in the analytics table. */
	public static function key( string $module_id, string $start36, string $half ): string {
		return 'ab_' . ( 'b' === $half ? 'b' : 'a' ) . ':' . $module_id . ':' . $start36;
	}

	/**
	 * The order just placed, for each test the buyer takes part in.
	 *
	 * @return array Events for WSB_DB::record_events_batch().
	 */
	public static function order_events( WC_Order $order, float $amount ): array {
		if ( empty( $_COOKIE[ self::COOKIE ] ) ) {
			return array();
		}
		$running = self::running();
		$ids     = array_keys( WSB_Module_Manager::current()->get_registry() );
		$events  = array();
		foreach ( explode( '|', sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE ] ) ) ) as $chunk ) {
			$parts  = explode( '.', $chunk );
			$module = 3 === count( $parts ) && ctype_digit( $parts[0] ) ? ( $ids[ (int) $parts[0] ] ?? '' ) : '';
			if ( $module && isset( $running[ $module ] ) && $running[ $module ] === $parts[1] ) {
				$key            = self::key( $module, $parts[1], $parts[2] );
				$events[ $key ] = array( 'module' => $key, 'product_id' => 0, 'event_type' => 'order', 'amount' => $amount );
			}
		}
		return array_values( $events );
	}

	/** Start (or restart) a test. */
	public static function start( string $module_id ): void {
		$all               = self::all();
		$all[ $module_id ] = array( 'start' => time(), 'end' => 0 );
		WSB_Module_Manager::current()->save_config( self::KEY, $all );
	}

	/** Stop a test, keeping its result; $forget removes it altogether. */
	public static function stop( string $module_id, bool $forget = false ): void {
		$all = self::all();
		if ( $forget ) {
			unset( $all[ $module_id ] );
		} elseif ( isset( $all[ $module_id ] ) && empty( $all[ $module_id ]['end'] ) ) {
			$all[ $module_id ]['end'] = time();
		}
		WSB_Module_Manager::current()->save_config( self::KEY, $all );
	}

	/**
	 * Result of each test: visitors, orders and money of both halves, and how
	 * sure it is that the difference is not chance.
	 */
	public static function results(): array {
		global $wpdb;
		$out = array();
		foreach ( self::all() as $module_id => $test ) {
			$start = base_convert( (string) (int) $test['start'], 10, 36 );
			$half  = array(
				'a' => array( 'visitors' => 0, 'orders' => 0, 'revenue' => 0.0 ),
				'b' => array( 'visitors' => 0, 'orders' => 0, 'revenue' => 0.0 ),
			);
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$rows = $wpdb->get_results( $wpdb->prepare(
				"SELECT module, event_type, SUM(count) AS total, SUM(revenue) AS revenue FROM {$wpdb->prefix}wsb_analytics
				 WHERE module IN (%s, %s) GROUP BY module, event_type LIMIT 10",
				self::key( $module_id, $start, 'a' ),
				self::key( $module_id, $start, 'b' )
			) );
			foreach ( (array) $rows as $r ) {
				$h = $r->module[3];
				if ( 'visit' === $r->event_type ) {
					$half[ $h ]['visitors'] = (int) $r->total;
				} elseif ( 'order' === $r->event_type ) {
					$half[ $h ]['orders']  = (int) $r->total;
					$half[ $h ]['revenue'] = (float) $r->revenue;
				}
			}
			$out[] = array(
				'module'     => $module_id,
				'start'      => (int) $test['start'],
				'end'        => (int) ( $test['end'] ?? 0 ),
				'a'          => $half['a'],
				'b'          => $half['b'],
				'confidence' => self::confidence( $half['a'], $half['b'] ),
			);
		}
		return $out;
	}

	/**
	 * Two-proportion z-test on orders per visitor, as a percentage (95 = one
	 * chance in twenty of seeing this difference by luck). Null while there
	 * are too few orders for the test to mean anything.
	 */
	public static function confidence( array $a, array $b ): ?float {
		$na = $a['visitors'];
		$nb = $b['visitors'];
		$xa = min( $a['orders'], $na );
		$xb = min( $b['orders'], $nb );
		if ( $na < 100 || $nb < 100 || $xa + $xb < 20 || $xa + $xb >= $na + $nb ) {
			return null;
		}
		$p  = ( $xa + $xb ) / ( $na + $nb );
		$se = sqrt( $p * ( 1 - $p ) * ( 1 / $na + 1 / $nb ) );
		$z  = abs( $xa / $na - $xb / $nb ) / $se;
		// Error function (Abramowitz & Stegun 7.1.26).
		$x = $z / M_SQRT2;
		$t = 1 / ( 1 + 0.3275911 * $x );
		$y = 1 - ( ( ( ( 1.061405429 * $t - 1.453152027 ) * $t + 1.421413741 ) * $t - 0.284496736 ) * $t + 0.254829592 ) * $t * exp( -$x * $x );
		return round( 100 * $y, 1 );
	}
}
