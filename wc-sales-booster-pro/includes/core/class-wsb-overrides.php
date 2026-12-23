<?php
/**
 * Exceptions per product and per category.
 *
 * For each module an exception can hide it, show it whatever its rules say,
 * and/or change some of its settings. Stored as
 * { module_id: { mode: ''|'show'|'hide', settings: {…} } } in the product's
 * `_wsb_overrides` meta, and for categories in one option,
 * { category_id: { module_id: {…} } }, whose name makes the module manager
 * load it in the same query as the module settings.
 *
 * The product wins over its categories; between categories the deepest one
 * wins, and a category's exceptions reach its subcategories.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Overrides {

	const META = '_wsb_overrides';

	/** Key inside the module manager's configs (option wsb_module_{KEY}). */
	const CATEGORY_KEY = 'category_overrides';

	/** @var array<string,array> "product:module" => exception in force. */
	private static $memo = array();

	/** Exceptions set on the product itself. */
	public static function for_product( WC_Product $product ): array {
		$raw = get_post_meta( $product->get_parent_id() ?: $product->get_id(), self::META, true );
		$all = is_string( $raw ) && '' !== $raw ? json_decode( $raw, true ) : $raw;
		return is_array( $all ) ? $all : array();
	}

	/** Exceptions of every category: category ID => module => exception. */
	public static function for_categories(): array {
		$manager = WSB_Module_Manager::current();
		return $manager ? $manager->get_config( self::CATEGORY_KEY ) : array();
	}

	/**
	 * The exception in force for a module on a product:
	 * { mode, settings }, with the product's own on top of its category's.
	 */
	public static function resolve( string $module_id, WC_Product $product ): array {
		$pid = $product->get_parent_id() ?: $product->get_id();
		$key = $pid . ':' . $module_id;
		if ( isset( self::$memo[ $key ] ) ) {
			return self::$memo[ $key ];
		}

		$out  = array( 'mode' => '', 'settings' => array() );
		$cats = array_filter( self::for_categories(), static function ( $modules ) use ( $module_id ) {
			return isset( $modules[ $module_id ] );
		} );

		if ( $cats ) {
			$depths = array();
			foreach ( wc_get_product_term_ids( $pid, 'product_cat' ) as $term_id ) {
				$chain = array_merge( array( (int) $term_id ), array_map( 'intval', get_ancestors( $term_id, 'product_cat', 'taxonomy' ) ) );
				foreach ( $chain as $i => $id ) {
					if ( isset( $cats[ $id ] ) ) {
						$depths[ $id ] = count( $chain ) - $i;
					}
				}
			}
			// General category first, the most specific one on top.
			asort( $depths );
			foreach ( array_keys( $depths ) as $id ) {
				$out = self::merge( $out, (array) $cats[ $id ][ $module_id ] );
			}
		}

		$own = self::for_product( $product );
		if ( isset( $own[ $module_id ] ) ) {
			$out = self::merge( $out, (array) $own[ $module_id ] );
		}
		return self::$memo[ $key ] = $out;
	}

	private static function merge( array $base, array $top ): array {
		if ( ! empty( $top['mode'] ) ) {
			$base['mode'] = $top['mode'];
		}
		if ( ! empty( $top['settings'] ) && is_array( $top['settings'] ) ) {
			$base['settings'] = array_merge( $base['settings'], $top['settings'] );
		}
		return $base;
	}

	/** 'show', 'hide' or '' (the module's own rules decide). */
	public static function mode( string $module_id, WC_Product $product ): string {
		return (string) self::resolve( $module_id, $product )['mode'];
	}

	/** A module's config with the settings changed for this product. */
	public static function apply( string $module_id, array $config, $product ): array {
		if ( ! $product instanceof WC_Product ) {
			return $config;
		}
		$changes = self::resolve( $module_id, $product )['settings'];
		if ( $changes ) {
			$config['settings'] = array_merge( $config['settings'] ?? array(), $changes );
		}
		return $config;
	}

	/**
	 * Save (or remove, when empty) one exception.
	 *
	 * @param string $scope     product|category.
	 * @param int    $id        Product or category ID.
	 * @param string $module_id Module ID.
	 * @param array  $exception { mode, settings }, already sanitized.
	 */
	public static function save( string $scope, int $id, string $module_id, array $exception ): void {
		self::$memo = array();
		$empty      = empty( $exception['mode'] ) && empty( $exception['settings'] );

		if ( 'category' === $scope ) {
			$all = self::for_categories();
			if ( $empty ) {
				unset( $all[ $id ][ $module_id ] );
				if ( empty( $all[ $id ] ) ) {
					unset( $all[ $id ] );
				}
			} else {
				$all[ $id ][ $module_id ] = $exception;
			}
			WSB_Module_Manager::current()->save_config( self::CATEGORY_KEY, $all );
			return;
		}

		$all = self::for_product( wc_get_product( $id ) );
		if ( $empty ) {
			unset( $all[ $module_id ] );
		} else {
			$all[ $module_id ] = array_merge( $all[ $module_id ] ?? array(), $exception );
		}
		if ( $all ) {
			update_post_meta( $id, self::META, wp_slash( wp_json_encode( $all ) ) );
		} else {
			delete_post_meta( $id, self::META );
		}
	}

	/** Every exception of a module, for the admin panel. */
	public static function list_for( string $module_id ): array {
		$rows = array();
		foreach ( self::for_categories() as $id => $modules ) {
			$term = isset( $modules[ $module_id ] ) ? get_term( (int) $id, 'product_cat' ) : null;
			if ( $term instanceof WP_Term ) {
				$rows[] = array( 'scope' => 'category', 'id' => (int) $id, 'name' => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ) ) + self::shape( $modules[ $module_id ] );
			}
		}

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$found = $wpdb->get_results( $wpdb->prepare(
			"SELECT pm.post_id, pm.meta_value, p.post_title FROM {$wpdb->postmeta} pm
			 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id AND p.post_status <> 'trash'
			 WHERE pm.meta_key = %s AND pm.meta_value LIKE %s ORDER BY p.post_title LIMIT 200",
			self::META,
			'%' . $wpdb->esc_like( '"' . $module_id . '"' ) . '%'
		) );
		foreach ( (array) $found as $row ) {
			$all = json_decode( (string) $row->meta_value, true );
			if ( isset( $all[ $module_id ] ) ) {
				$rows[] = array( 'scope' => 'product', 'id' => (int) $row->post_id, 'name' => html_entity_decode( $row->post_title, ENT_QUOTES, 'UTF-8' ) ) + self::shape( $all[ $module_id ] );
			}
		}
		return $rows;
	}

	private static function shape( $exception ): array {
		return array(
			'mode'     => (string) ( $exception['mode'] ?? '' ),
			'settings' => (object) ( $exception['settings'] ?? array() ),
		);
	}
}
