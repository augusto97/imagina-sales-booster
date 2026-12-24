<?php
/**
 * Product helpers shared by the modules that list other products.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Products {

    /** @var array<int,bool> Products already loaded this request. */
    private static $primed = array();

    /**
     * Load everything the cards of these products need — posts, meta, terms,
     * images and WooCommerce's price/children transients — in a handful of
     * queries for the whole list instead of several per product.
     *
     * @param int[] $ids Product IDs.
     */
    public static function prime( array $ids ): void {
        $ids = array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );
        $ids = array_values( array_filter( $ids, static function ( $id ) {
            return ! isset( self::$primed[ $id ] );
        } ) );
        if ( ! $ids ) {
            return;
        }
        foreach ( $ids as $id ) {
            self::$primed[ $id ] = true;
        }

        _prime_post_caches( $ids, true, true );

        $images = array();
        foreach ( $ids as $id ) {
            $images[] = (int) get_post_meta( $id, '_thumbnail_id', true );
        }
        $images = array_values( array_unique( array_filter( $images ) ) );
        if ( $images ) {
            _prime_post_caches( $images, false, true );
        }

        // WordPress 6.4+. With a persistent object cache these are not options.
        if ( function_exists( 'wp_prime_option_caches' ) && ! wp_using_ext_object_cache() ) {
            $options = array();
            foreach ( $ids as $id ) {
                foreach ( array( 'wc_var_prices_', 'wc_product_children_', 'wc_related_', 'wc_child_has_dimensions_', 'wc_child_has_weight_' ) as $name ) {
                    $options[] = '_transient_' . $name . $id;
                    $options[] = '_transient_timeout_' . $name . $id;
                }
            }
            wp_prime_option_caches( $options );
        }
    }

    /**
     * Load all the variations of these products (posts, meta, terms) in four
     * queries. WooCommerce loads them one by one: ~4 queries per variation.
     *
     * @param int[] $ids Product IDs (already primed).
     */
    public static function prime_variations( array $ids ): void {
        $children = array();
        foreach ( $ids as $id ) {
            $p = wc_get_product( $id );
            if ( $p && $p->is_type( 'variable' ) ) {
                $children = array_merge( $children, array_slice( $p->get_children(), 0, 100 ) );
            }
        }
        $children = array_values( array_diff( array_map( 'intval', $children ), array_keys( self::$primed ) ) );
        if ( $children ) {
            self::$primed += array_fill_keys( $children, true );
            _prime_post_caches( $children, true, true );
        }
    }

    /**
     * Best discount of a product in whole percent (0 = none), rounded down.
     *
     * Variable products have no regular/sale price of their own — those are
     * on the variations — so they need the savings calculator's figures.
     *
     * @param WC_Product $product Product.
     */
    public static function discount_percent( $product ): int {
        if ( ! $product instanceof WC_Product || ! $product->is_on_sale() ) {
            return 0;
        }
        require_once WSB_PLUGIN_DIR . 'includes/modules/savings-calculator/class-module.php';
        $data = WSB_Module_Savings_Calculator::calculate( $product );
        if ( ! $data ) {
            return 0;
        }
        return (int) ( 'variable' === $data['type'] ? $data['max_percent'] : $data['percent'] );
    }

    /**
     * Names of a product's terms for a global attribute, in the order set in
     * Products → Attributes. Reads WordPress' term cache (primed with the
     * product), where WC_Product::get_attribute() runs a query every time.
     *
     * @param int    $product_id Product ID.
     * @param string $taxonomy   Attribute taxonomy (pa_…).
     */
    public static function attribute_names( int $product_id, string $taxonomy ): string {
        return implode( ', ', wp_list_pluck( self::attribute_terms( $product_id, $taxonomy ), 'name' ) );
    }

    /**
     * The same terms as objects.
     *
     * @return WP_Term[]
     */
    public static function attribute_terms( int $product_id, string $taxonomy ): array {
        $terms = get_the_terms( $product_id, $taxonomy );
        if ( ! is_array( $terms ) ) {
            return array();
        }
        if ( function_exists( 'wc_attribute_orderby' ) && 'menu_order' === wc_attribute_orderby( $taxonomy ) ) {
            update_termmeta_cache( wp_list_pluck( $terms, 'term_id' ) );
            // Never put in order by hand: sizes from small to large, not A–Z.
            $placed = array_filter( $terms, static function ( $t ) { return (int) get_term_meta( $t->term_id, 'order', true ) > 0; } );
            $ranks  = $placed ? array() : self::size_ranks( wp_list_pluck( $terms, 'name' ) );
            if ( $ranks ) {
                array_multisort( $ranks, $terms );
                return $terms;
            }
            usort( $terms, static function ( $a, $b ) {
                return ( (int) get_term_meta( $a->term_id, 'order', true ) <=> (int) get_term_meta( $b->term_id, 'order', true ) )
                    ?: strnatcasecmp( $a->name, $b->name );
            } );
        }
        return $terms;
    }

    /**
     * Rank of each name when all are clothing sizes or numbers, else empty.
     *
     * @param string[] $names Term names.
     * @return float[]
     */
    private static function size_ranks( array $names ): array {
        $letters = array( 'XXXS' => 1, '3XS' => 1, 'XXS' => 2, '2XS' => 2, 'XS' => 3, 'S' => 4, 'M' => 5, 'L' => 6, 'XL' => 7, 'XXL' => 8, '2XL' => 8, 'XXXL' => 9, '3XL' => 9, '4XL' => 10, '5XL' => 11, '6XL' => 12 );
        $out     = array();
        foreach ( $names as $name ) {
            $name = strtoupper( trim( $name ) );
            if ( isset( $letters[ $name ] ) ) {
                $out[] = $letters[ $name ];
            } elseif ( preg_match( '/^\d+([.,]\d+)?/', $name, $m ) ) {
                $out[] = 100 + (float) str_replace( ',', '.', $m[0] );
            } else {
                return array();
            }
        }
        return count( $out ) > 1 ? $out : array();
    }
}
