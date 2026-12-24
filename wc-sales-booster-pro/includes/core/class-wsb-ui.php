<?php
/**
 * Shared look of the shop blocks: line icons, brand colour, corners.
 *
 * Every block starts from the store's own style (Settings → Store style) so
 * they read as part of the theme; whatever is set in a block wins.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_UI {

	/** 24×24 line icons (inner markup, stroke = currentColor). */
	const ICONS = array(
		'truck'    => '<path d="M14 18V6a1 1 0 0 0-1-1H3a1 1 0 0 0-1 1v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.6a1 1 0 0 0-.2-.6l-3.5-4.4a1 1 0 0 0-.8-.4H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/>',
		'return'   => '<path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/>',
		'refresh'  => '<path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/>',
		'lock'     => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
		'support'  => '<path d="M3 14v-2a9 9 0 0 1 18 0v2"/><path d="M21 15v2a2 2 0 0 1-2 2h-1a1 1 0 0 1-1-1v-4a1 1 0 0 1 1-1h3z"/><path d="M3 15v2a2 2 0 0 0 2 2h1a1 1 0 0 0 1-1v-4a1 1 0 0 0-1-1H3z"/>',
		'verified' => '<path d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76Z"/><path d="m9 12 2 2 4-4"/>',
		'check'    => '<path d="M20 6 9 17l-5-5"/>',
		'check-circle' => '<circle cx="12" cy="12" r="9"/><path d="m8.5 12 2.5 2.5 4.5-5"/>',
		'star'     => '<path d="m12 3 2.75 5.6 6.15.9-4.45 4.33 1.05 6.12L12 17.06l-5.5 2.89 1.05-6.12L3.1 9.5l6.15-.9z"/>',
		'like'     => '<path d="M7 10v11"/><path d="M15 5.9 14 10h5.8a2 2 0 0 1 2 2.6l-2.4 7A2 2 0 0 1 17.5 21H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h2.8a2 2 0 0 0 1.7-1.1L12 2a3.1 3.1 0 0 1 3 3.9Z"/>',
		'heart'    => '<path d="M19 14c1.5-1.5 3-3.2 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.8 0-3 .5-4.5 2-1.5-1.5-2.7-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4 3 5.5l7 7Z"/>',
		'shield'   => '<path d="M20 13c0 5-3.5 7.5-7.7 8.9a1 1 0 0 1-.6 0C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.2-2.700a1.2 1.2 0 0 1 1.6 0C14.5 3.8 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
		'gift'     => '<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13"/><path d="M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7"/><path d="M7.5 8a2.5 2.5 0 0 1 0-5C10 3 12 8 12 8s2-5 4.5-5a2.5 2.5 0 0 1 0 5"/>',
		'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.3 2"/>',
		'timer'    => '<path d="M10 2h4"/><path d="M12 14l3-3"/><circle cx="12" cy="14" r="8"/>',
		'award'    => '<circle cx="12" cy="8" r="6"/><path d="m15.5 12.9 1.5 8.500a.5.5 0 0 1-.8.5l-3.6-2.700a1 1 0 0 0-1.2 0l-3.6 2.700a.5.5 0 0 1-.8-.5l1.5-8.5"/>',
		'tag'      => '<path d="M12.6 2.600A2 2 0 0 0 11.2 2H4a2 2 0 0 0-2 2v7.200a2 2 0 0 0 .6 1.400l8.7 8.700a2.4 2.4 0 0 0 3.4 0l6.6-6.600a2.4 2.4 0 0 0 0-3.400z"/><circle cx="7.5" cy="7.5" r=".75" fill="currentColor"/>',
		'percent'  => '<path d="M19 5 5 19"/><circle cx="6.5" cy="6.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/>',
		'ticket'   => '<path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/><path d="M13 5v2"/><path d="M13 17v2"/><path d="M13 11v2"/>',
		'fire'     => '<path d="M8.5 14.500A2.5 2.5 0 0 0 11 12c0-1.4-.5-2-1-3-1.1-2.1-.2-4.1 2-6 .5 2.5 2 4.9 4 6.500s3 3.5 3 5.500a7 7 0 1 1-14 0c0-1.2.4-2.3 1-3a2.5 2.5 0 0 0 2.5 2.500z"/>',
		'bolt'     => '<path d="M4 14a1 1 0 0 1-.8-1.600l9.9-10.200a.5.5 0 0 1 .9.5l-1.9 6A1 1 0 0 0 13 10h7a1 1 0 0 1 .8 1.600l-9.9 10.200a.5.5 0 0 1-.9-.5l1.9-6A1 1 0 0 0 11 14z"/>',
		'trending' => '<path d="m22 7-8.5 8.5-5-5L2 17"/><path d="M16 7h6v6"/>',
		'eye'      => '<path d="M2.1 12.300a1 1 0 0 1 0-.7 10.750 10.750 0 0 1 19.8 0 1 1 0 0 1 0 .7 10.750 10.750 0 0 1-19.8 0"/><circle cx="12" cy="12" r="3"/>',
		'people'   => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9"/><path d="M16 3.100a4 4 0 0 1 0 7.8"/>',
		'user'     => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
		'cart'     => '<circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2 2h2l2.7 12.400a2 2 0 0 0 2 1.600h9.700a2 2 0 0 0 2-1.600L22 7H5.1"/>',
		'bag'      => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>',
		'box'      => '<path d="M21 8a2 2 0 0 0-1-1.700l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.700l7 4a2 2 0 0 0 2 0l7-4a2 2 0 0 0 1-1.700Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/>',
		'info'     => '<circle cx="12" cy="12" r="9"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
		'alert'    => '<path d="m21.7 18-8-14a2 2 0 0 0-3.5 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.7-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
		'ruler'    => '<path d="M21.3 15.300a2.4 2.4 0 0 1 0 3.400l-2.6 2.600a2.4 2.4 0 0 1-3.4 0L2.7 8.700a2.4 2.4 0 0 1 0-3.400l2.6-2.600a2.4 2.4 0 0 1 3.4 0Z"/><path d="m14.5 12.5 2-2"/><path d="m11.5 9.5 2-2"/><path d="m8.5 6.5 2-2"/><path d="m17.5 15.5 2-2"/>',
		'video'    => '<path d="m16 13 5.2 3.500a.5.5 0 0 0 .8-.4V7.900a.5.5 0 0 0-.8-.4L16 10.5"/><rect x="2" y="6" width="14" height="12" rx="2"/>',
		'play'     => '<path d="M7 4.500v15a1 1 0 0 0 1.5.9l12-7.500a1 1 0 0 0 0-1.700l-12-7.500A1 1 0 0 0 7 4.500z" fill="currentColor"/>',
		'bell'     => '<path d="M10.3 21a2 2 0 0 0 3.4 0"/><path d="M3.3 15.300A1 1 0 0 0 4 17h16a1 1 0 0 0 .7-1.700C19.4 14 18 12.5 18 8A6 6 0 0 0 6 8c0 4.5-1.4 6-2.7 7.3"/>',
		'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/>',
		'plane'    => '<path d="M17.8 19.2 16 11l3.5-3.500C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.500L13 8 4.8 6.200c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.300L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.300c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.200z"/>',
		'card'     => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/><path d="M6 15h3"/>',
		'store'    => '<path d="M3 9.5 4.8 4.200A2 2 0 0 1 6.7 3h10.600a2 2 0 0 1 1.9 1.200L21 9.5"/><path d="M4 12v7a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-7"/><path d="M3 9.500a2.9 2.9 0 0 0 6 0 3 3 0 0 0 6 0 2.9 2.9 0 0 0 6 0Z"/><path d="M15 21v-5a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v5"/>',
		'pin'      => '<path d="M20 10c0 5-5.5 10.2-7.4 11.800a1 1 0 0 1-1.2 0C9.5 20.2 4 15 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/>',
		'leaf'     => '<path d="M11 20A7 7 0 0 1 9.8 6.100C15.5 5 17 4.5 19 2c1 2 2 4.2 2 8 0 5.5-4.8 10-10 10Z"/><path d="M2 21c0-3 1.9-5.4 5.1-6 2.4-.5 4.9-2 5.9-3"/>',
		'sparkles' => '<path d="M9.9 15.500A2 2 0 0 0 8.5 14.100l-6.1-1.600a.5.5 0 0 1 0-1L8.5 9.900A2 2 0 0 0 9.9 8.500l1.6-6.100a.5.5 0 0 1 1 0L14.1 8.500a2 2 0 0 0 1.4 1.400l6.1 1.600a.5.5 0 0 1 0 1l-6.1 1.600a2 2 0 0 0-1.4 1.400l-1.6 6.100a.5.5 0 0 1-1 0z"/>',
		'chat'     => '<path d="M7.9 20A9 9 0 1 0 4 16.100L2 22Z"/>',
		'mail'     => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-9 5.700a2 2 0 0 1-2 0L2 7"/>',
		'phone'    => '<path d="M13.8 16.600a1 1 0 0 0 1.2-.3l.4-.5a2 2 0 0 1 1.6-.8h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.600l-.5.4a1 1 0 0 0-.3 1.2 14 14 0 0 0 6.4 6.4"/>',
		'link'     => '<path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
		'help'     => '<circle cx="12" cy="12" r="9"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3"/><path d="M12 17h.01"/>',
		'hand'     => '<path d="m11 17 2 2a1 1 0 1 0 3-3"/><path d="m14 14 2.5 2.500a1 1 0 1 0 3-3l-3.9-3.900a3 3 0 0 0-4.2 0l-.9.900a1 1 0 1 1-3-3l2.8-2.800a5.8 5.8 0 0 1 7.1-.9l.5.300a2 2 0 0 0 1.4.2L21 4"/><path d="m21 3 1 11h-2"/><path d="M3 3 2 14l6.5 6.500a1 1 0 1 0 3-3"/><path d="M3 4h8"/>',
		'basket'   => '<path d="m5 11 4-7"/><path d="m19 11-4-7"/><path d="M2 11h20"/><path d="m3.5 11 1.6 7.4a2 2 0 0 0 2 1.6h9.8a2 2 0 0 0 2-1.6l1.6-7.4"/><path d="M9 15v2"/><path d="M15 15v2"/>',
		'expand'   => '<path d="M15 3h6v6"/><path d="m21 3-7 7"/><path d="M9 21H3v-6"/><path d="m3 21 7-7"/>',
		'plus'     => '<path d="M5 12h14"/><path d="M12 5v14"/>',
		'minus'    => '<path d="M5 12h14"/>',
		'close'    => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
		'chevron'  => '<path d="m6 9 6 6 6-6"/>',
		'chevron-left'  => '<path d="m15 18-6-6 6-6"/>',
		'chevron-right' => '<path d="m9 18 6-6-6-6"/>',
		'arrow'    => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
		'search'   => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
		'trash'    => '<path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
	);

	/** Names used by earlier versions' saved settings. */
	const ALIASES = array(
		'local_shipping' => 'truck', 'shipping' => 'truck', 'replay' => 'return', 'returns' => 'return', 'headset_mic' => 'support', 'headset' => 'support',
		'thumb_up' => 'like', 'thumbsup' => 'like', 'thumbs_up' => 'like', 'flame' => 'fire', 'users' => 'people', 'group' => 'people', 'person' => 'user',
		'warning' => 'alert', 'package' => 'box', 'party' => 'sparkles', 'whatsapp' => 'chat', 'schedule' => 'clock', 'support_agent' => 'support', 'email' => 'mail', 'lightning' => 'bolt', 'money' => 'tag', 'chart' => 'trending', 'trophy' => 'award', 'cart_check' => 'bag',
	);

	/** @var array|null */
	private static $brand = null;

	/**
	 * A line icon as inline SVG (1.25em, colour of the text).
	 *
	 * @param string $name  Icon name (an earlier name also works).
	 * @param string $class Extra class.
	 * @param int    $size  Pixels; 0 = follows the text.
	 */
	public static function icon( string $name, string $class = '', int $size = 0 ): string {
		$name = self::ALIASES[ $name ] ?? $name;
		if ( ! isset( self::ICONS[ $name ] ) ) {
			return '';
		}
		$dim = $size ? $size . 'px' : '1.25em';
		return '<svg class="wsb-ico' . ( $class ? ' ' . esc_attr( $class ) : '' ) . '" width="' . $dim . '" height="' . $dim . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . self::ICONS[ $name ] . '</svg>';
	}

	/** Store style: accent, text on it, corner radius. */
	public static function brand(): array {
		if ( null === self::$brand ) {
			$g      = json_decode( (string) get_option( 'wsb_global_settings', '{}' ), true );
			$accent = sanitize_hex_color( $g['brand_color'] ?? '' ) ?: '#111827';
			$radius = array( 'square' => 0, 'soft' => 10, 'round' => 18 )[ $g['corners'] ?? 'soft' ] ?? 10;
			/**
			 * The store style every block starts from.
			 *
			 * @param array $brand accent, on_accent (hex), radius (px).
			 */
			self::$brand = apply_filters( 'wsb/brand', array(
				'accent'    => $accent,
				'on_accent' => self::on( $accent ),
				'radius'    => $radius,
			) );
		}
		return self::$brand;
	}

	public static function accent(): string {
		return self::brand()['accent'];
	}

	public static function on_accent(): string {
		return self::brand()['on_accent'];
	}

	public static function radius(): int {
		return (int) self::brand()['radius'];
	}

	/** Forget the memoised style (settings saved). */
	public static function flush(): void {
		self::$brand = null;
	}

	/** Black or white: whichever reads better on a colour. */
	public static function on( string $hex ): string {
		$l = 0.0;
		foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $w ) {
			$c  = hexdec( substr( self::long( $hex ), 1 + $i * 2, 2 ) ) / 255;
			$l += $w * ( $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 ) );
		}
		// Contrast against white vs. against near-black (#111827, L ≈ 0.0095).
		return 1.05 / ( $l + 0.05 ) >= ( $l + 0.05 ) / 0.0595 || $l < 0.183 ? '#FFFFFF' : '#111827';
	}

	private static function long( string $hex ): string {
		return 4 === strlen( $hex ) ? '#' . $hex[1] . $hex[1] . $hex[2] . $hex[2] . $hex[3] . $hex[3] : $hex;
	}

	/** Custom properties for a block's colours; anything not a colour is left out. */
	public static function vars( string $prefix, array $colors ): string {
		$css = '';
		foreach ( $colors as $name => $value ) {
			$value = trim( (string) $value );
			if ( 'transparent' === $value || sanitize_hex_color( $value ) ) {
				$css .= '--' . $prefix . '-' . $name . ':' . $value . ';';
			}
		}
		return $css;
	}

	/** Full content width for blocks under the summary: block themes squeeze them to the text column. */
	public static function wide(): string {
		return function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ? ' alignwide' : '';
	}

	/** Tokens printed once per page, before any block's stylesheet. */
	public static function tokens(): string {
		$b = self::brand();
		return ':root{--wsb-accent:' . $b['accent'] . ';--wsb-on-accent:' . $b['on_accent'] . ';--wsb-radius:' . (int) $b['radius'] . 'px;'
			. '--wsb-radius-sm:' . (int) round( $b['radius'] * .6 ) . 'px;--wsb-ink:#111827;--wsb-muted:#5B6270;--wsb-line:#E5E7EB;--wsb-soft:#F6F7F8;'
			. '--wsb-good:#0B7A4B;--wsb-good-soft:#EDF7F1;--wsb-warn:#9A5B00;--wsb-warn-soft:#FFF7E8;--wsb-bad:#B42318;--wsb-bad-soft:#FEF3F1;'
			. '--wsb-shadow:0 1px 2px rgba(17,24,39,.05),0 8px 24px -12px rgba(17,24,39,.12);--wsb-shadow-lg:0 24px 60px -16px rgba(17,24,39,.32)}'
			. '.wsb-ico{display:block;flex:none}';
	}

	/**
	 * Colours of the active theme (and Elementor), offered in the settings.
	 *
	 * @return string[] Hex colours.
	 */
	public static function theme_colors(): array {
		$found = array();
		if ( function_exists( 'wp_get_global_styles' ) ) {
			$found[] = wp_get_global_styles( array( 'elements', 'button', 'color', 'background' ), array( 'transforms' => array( 'resolve-variables' ) ) );
			$found[] = wp_get_global_styles( array( 'elements', 'link', 'color', 'text' ), array( 'transforms' => array( 'resolve-variables' ) ) );
		}
		$kit = (int) get_option( 'elementor_active_kit' );
		$el  = $kit ? get_post_meta( $kit, '_elementor_page_settings', true ) : array();
		foreach ( array_merge( (array) ( $el['system_colors'] ?? array() ), (array) ( $el['custom_colors'] ?? array() ) ) as $c ) {
			$found[] = $c['color'] ?? '';
		}
		if ( function_exists( 'wp_get_global_settings' ) ) {
			foreach ( (array) wp_get_global_settings( array( 'color', 'palette', 'theme' ) ) as $c ) {
				$found[] = $c['color'] ?? '';
			}
		}
		$out = array();
		foreach ( $found as $c ) {
			$c = is_string( $c ) && sanitize_hex_color( $c ) ? strtoupper( self::long( $c ) ) : '';
			if ( $c && ! in_array( $c, array( '#FFFFFF' ), true ) && ! in_array( $c, $out, true ) ) {
				$out[] = $c;
			}
		}
		return array_slice( $out, 0, 10 );
	}
}
