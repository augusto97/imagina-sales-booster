<?php
/**
 * Best Seller Badge Module
 *
 * Shows a small "#1 in [Category]" tag: next to the title, and on the
 * picture in the shop, category and search pages.
 * Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Best_Seller_Badge {

    /** Settings with their defaults (shared by render() and has_content()). */
    public function settings( array $config ): array {
        return wp_parse_args( $config['settings'] ?? array(), array(
            'top_n'             => 10,
            'period'            => 'month',
            'badge_text'        => __( 'Best Seller', 'wsb-pro' ),
            'show_rank'         => true,
            'show_category'     => true,
            'rank_category_text' => __( '#{rank} in {category}', 'wsb-pro' ),
            'rank_only_text'    => __( '#{rank} Best Seller', 'wsb-pro' ),
            'fallback_category' => __( 'All Products', 'wsb-pro' ),
            'show_on_catalog'   => true,
            'show_on_single'    => true,
            'link_category'     => false,
            'show_icon'         => true,
            'icon'              => 'award',
            'image_corner'      => 'top-left',
            'manual_ids'        => '',
            'min_sales'         => 1,
            'size'              => 'medium',
            'width'             => 'auto',
        ) );
    }

    public function render( $product, array $config ): void {
        $s = $this->settings( $config );

        $design = (array) ( $config['design'] ?? array() );
        $d      = wp_parse_args( $design, array(
            'style'         => 'tag',
            'bg_color'      => '#FFFFFF',
            'text_color'    => '#111827',
            'icon_color'    => '#B45309',
            'rank_bg'       => 'transparent',
            'font_size'     => '12',
            'border_radius' => 6,
            'padding'       => '5px 10px',
        ) );
        $style  = in_array( $d['style'], array( 'tag', 'pill', 'ribbon', 'banner', 'minimal', 'amazon', 'temu', 'aliexpress', 'mercadolibre' ), true ) ? $d['style'] : 'tag';

        $rank_data = $this->get_rank( $product->get_id(), $s );
        if ( ! $rank_data ) {
            return;
        }

        $rank          = $rank_data['rank'];
        $category_name = $rank_data['category'];

        // Build badge label based on toggles — each variant has its own editable text.
        $cat_name = $category_name ?: $s['fallback_category'];

        if ( null === $rank ) {
            // Manually selected: generic label only.
            $tpl = $s['badge_text'];
        } elseif ( $s['show_rank'] && $s['show_category'] && ! empty( $cat_name ) ) {
            $tpl = $s['rank_category_text']; // "#1 in Television"
        } elseif ( $s['show_rank'] ) {
            $tpl = $s['rank_only_text']; // "#1 Best Seller"
        } else {
            $tpl = $s['badge_text']; // "Best Seller"
        }

        // The number with its sign ("#1", "N.º 1") is one piece: it can have
        // its own background and never breaks across lines.
        $label = (string) preg_replace_callback( '/((?:#|n(?:\.?\s?[º°]|[º°]|\.))\s*)?\{rank\}/iu', static function ( $m ) use ( $rank ) {
            return '<span class="wsb-bsb__rank">' . ( $m[1] ?? '' ) . (int) $rank . '</span>';
        }, esc_html( $tpl ) );
        $label = str_replace( '{category}', '<span class="wsb-bsb__cat">' . esc_html( $cat_name ) . '</span>', $label );

        // Solid shapes start from the store's colour; the marketplace looks
        // keep theirs (in the stylesheet).
        $market = in_array( $style, array( 'amazon', 'temu', 'aliexpress', 'mercadolibre' ), true );
        $solid  = in_array( $style, array( 'ribbon', 'banner' ), true );
        if ( $solid && ! isset( $design['bg_color'] ) ) {
            $d['bg_color'] = WSB_UI::accent();
        }
        if ( $solid && ! isset( $design['text_color'] ) ) {
            $d['text_color'] = WSB_UI::on( sanitize_hex_color( $d['bg_color'] ) ?: '#111827' );
        }
        // On a dark background the default amber would not read.
        if ( ! isset( $design['icon_color'] ) && '#FFFFFF' === WSB_UI::on( sanitize_hex_color( $d['bg_color'] ) ?: '#FFFFFF' ) ) {
            $d['icon_color'] = $d['text_color'];
        }
        // Outline: earlier versions drew it with the main colour.
        if ( 'minimal' === $style && isset( $design['bg_color'] ) && ! isset( $design['icon_color'] ) ) {
            $d['text_color'] = $d['bg_color'];
            $d['icon_color'] = $d['bg_color'];
        }

        $css = $market ? '' : WSB_UI::vars( 'wsb-bsb', array(
            'bg'      => $d['bg_color'],
            'text'    => $d['text_color'],
            'icon'    => $d['icon_color'],
        ) );
        $css .= WSB_UI::vars( 'wsb-bsb', array( 'rank-bg' => $d['rank_bg'] ) );
        $font = max( 9, absint( $d['font_size'] ) ?: 12 ) + ( array( 'small' => -1, 'large' => 2 )[ $s['size'] ] ?? 0 );
        $pad  = trim( (string) $d['padding'] );
        $css .= sprintf(
            '--wsb-bsb-radius:%dpx;font-size:%dpx;padding:%s;',
            absint( $d['border_radius'] ), $font, preg_match( '/^(\d+(\.\d+)?(px|em|rem)?\s*){1,4}$/', $pad ) ? $pad : '5px 10px'
        );
        if ( 'full' === $s['width'] ) {
            $css .= 'width:100%;';
        } elseif ( preg_match( '/^\d+px$/', (string) $s['width'] ) ) {
            $css .= 'max-width:' . $s['width'] . ';';
        }

        $icon   = $s['show_icon'] ? ( WSB_UI::icon( (string) $s['icon'] ) ?: WSB_UI::icon( 'award' ) ) : '';
        $corner = in_array( $s['image_corner'], array( 'top-left', 'top-right', 'bottom-left', 'bottom-right' ), true ) ? $s['image_corner'] : 'top-left';
        $class  = 'wsb-bsb wsb-bsb--' . $style . ( $market ? ' wsb-bsb--market' : '' ) . ' wsb-bsb--at-' . $corner
            . ( in_array( $d['rank_bg'], array( '', 'transparent' ), true ) ? '' : ' wsb-bsb--chip' );

        // A link inside a product card's own link would break it: page of the product only.
        $url = '';
        if ( $s['link_category'] && ! empty( $rank_data['term_id'] ) && ! doing_action( 'woocommerce_before_shop_loop_item_title' ) && is_product() && get_queried_object_id() === $product->get_id() ) {
            $url = get_term_link( (int) $rank_data['term_id'], 'product_cat' );
            $url = is_wp_error( $url ) ? '' : $url;
        }
        $tag = $url ? 'a' : 'div';
        ?>
        <<?php echo $tag; ?> class="<?php echo esc_attr( $class ); ?>"<?php echo $url ? ' href="' . esc_url( $url ) . '"' : ''; ?>
             data-wsb-module="best_seller_badge"
             style="<?php echo esc_attr( $css ); ?>">
            <?php if ( $icon ) : ?>
            <span class="wsb-bsb__icon" aria-hidden="true"><?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput -- own SVG ?></span>
            <?php endif; ?>
            <span class="wsb-bsb__text"><?php echo $label; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above ?></span>
        </<?php echo $tag; ?>>
        <?php
    }

    /** Also used on related-product grids of the page: only skipped when catalog badges are off. */
    public function has_content( $product, array $config ): bool {
        $s = $this->settings( $config );
        if ( $s['show_on_catalog'] ?? true ) return true;
        return null !== $this->get_rank( $product->get_id(), $s );
    }

    public function get_ajax_data( $product ): array {
        return array();
    }

    public function is_critical(): bool {
        return true;
    }

    /**
     * Get rank for a product. Returns ['rank' => N, 'category' => 'Name'] or null.
     * Products below the minimum sales for the period are excluded unless
     * manually overridden.
     */
    private function get_rank( int $product_id, array $s ): ?array {
        $rank = $this->find_rank( $product_id, $s );

        /**
         * Filter the badge rank for a product.
         *
         * @param array|null $rank       ['rank' => int, 'category' => string] or null to hide.
         * @param int        $product_id Product ID.
         * @param array      $settings   Module settings.
         */
        return apply_filters( 'wsb/best_seller_badge/rank', $rank, $product_id, $s );
    }

    private function find_rank( int $product_id, array $s ): ?array {
        // Manual override: badge without a rank. A hand-picked product has no
        // real position, and several products all reading "#1" would mislead.
        $manual = (string) ( $s['manual_ids'] ?? '' );
        if ( '' !== $manual ) {
            $ids = array_map( 'absint', array_filter( array_map( 'trim', explode( ',', $manual ) ) ) );
            if ( in_array( $product_id, $ids, true ) ) {
                return array( 'rank' => null, 'category' => $this->get_primary_category( $product_id ) );
            }
        }

        $period    = in_array( $s['period'] ?? 'month', array( 'week', 'month', 'quarter', 'year' ), true ) ? $s['period'] : 'month';
        $top_n     = max( 1, absint( $s['top_n'] ?? 10 ) );
        $min_sales = max( 1, absint( $s['min_sales'] ?? 1 ) );

        // Units sold per product in the period, best first. Shared with the
        // `wsb_recalculate_best_sellers` cron, which refreshes it every 6 hours.
        $sales = self::get_period_sales( $period );
        $sales = array_filter( $sales, static function ( $qty ) use ( $min_sales ) {
            return $qty >= $min_sales;
        } );

        if ( ! isset( $sales[ $product_id ] ) ) {
            return null;
        }

        // Category-level ranking: position among products of the same category.
        if ( $s['show_category'] ?? true ) {
            foreach ( wc_get_product_cat_ids( $product_id ) as $cat_id ) {
                $rank = $this->category_rank( $product_id, $sales, (int) $cat_id, $top_n );
                if ( $rank ) {
                    $term = get_term( $cat_id, 'product_cat' );
                    $name = ( $term && ! is_wp_error( $term ) ) ? $term->name : '';
                    return array( 'rank' => $rank, 'category' => $name, 'term_id' => (int) $cat_id );
                }
            }
        }

        // Global ranking.
        $pos = array_search( $product_id, array_keys( $sales ), true );
        if ( false !== $pos && $pos < $top_n ) {
            return array( 'rank' => $pos + 1, 'category' => '' );
        }

        return null;
    }

    /**
     * Position of the product among its category's sellers (1-based), or 0
     * when it falls outside the category's top N.
     */
    private function category_rank( int $product_id, array $sales, int $cat_id, int $top_n ): int {
        $rank = 0;
        foreach ( array_keys( $sales ) as $pid ) {
            // Term cache primed in get_period_sales(). has_term() would also
            // load every post: one query per ranked product.
            $terms = get_object_term_cache( $pid, 'product_cat' );
            if ( ! is_array( $terms ) ) $terms = wc_get_product_cat_ids( $pid );
            if ( ! in_array( $cat_id, array_map( 'intval', is_object( reset( $terms ) ) ? wp_list_pluck( $terms, 'term_id' ) : $terms ), true ) ) {
                continue;
            }
            $rank++;
            if ( $pid === $product_id ) {
                return $rank;
            }
            if ( $rank >= $top_n ) {
                return 0;
            }
        }
        return 0;
    }

    private function get_primary_category( int $product_id ): string {
        $cats = wc_get_product_cat_ids( $product_id );
        if ( empty( $cats ) ) return '';
        $term = get_term( $cats[0], 'product_cat' );
        return ( $term && ! is_wp_error( $term ) ) ? $term->name : '';
    }

    /**
     * Units sold per product in a period, sorted best first (product_id => qty).
     *
     * Read from cache; computed on a miss and kept for 6 hours. Term caches for
     * the ranked products are primed in one query so category checks are free.
     *
     * @param string $period week|month|quarter|year.
     * @return array<int,int>
     */
    public static function get_period_sales( string $period ): array {
        static $memo = array();
        if ( isset( $memo[ $period ] ) ) {
            return $memo[ $period ];
        }

        $key   = 'wsb_bsb_sales_' . $period;
        $sales = get_transient( $key );
        if ( ! is_array( $sales ) ) {
            $days  = array( 'week' => 7, 'month' => 30, 'quarter' => 90, 'year' => 365 );
            $sales = self::compute_period_sales( $days[ $period ] ?? 30 );
            set_transient( $key, $sales, 6 * HOUR_IN_SECONDS );
        }

        if ( $sales ) {
            update_object_term_cache( array_keys( $sales ), 'product' );
        }

        $memo[ $period ] = $sales;
        return $sales;
    }

    /**
     * Compute units sold per product over the last N days (top 100).
     *
     * Uses WooCommerce's analytics lookup tables when present (one indexed
     * query, HPOS-safe); otherwise falls back to the order CRUD.
     *
     * @param int $days Period length.
     * @return array<int,int>
     */
    public static function compute_period_sales( int $days ): array {
        global $wpdb;

        $since  = gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );
        $lookup = $wpdb->prefix . 'wc_order_product_lookup';
        $stats  = $wpdb->prefix . 'wc_order_stats';

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $has_lookup = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $lookup ) ) === $lookup;

        $sales = array();
        if ( $has_lookup ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $rows = $wpdb->get_results( $wpdb->prepare(
                "SELECT l.product_id, SUM(l.product_qty) AS qty
                 FROM {$lookup} l
                 INNER JOIN {$stats} s ON s.order_id = l.order_id
                 WHERE l.date_created >= %s
                   AND s.status IN ('wc-completed','wc-processing')
                 GROUP BY l.product_id
                 ORDER BY qty DESC
                 LIMIT 100",
                $since
            ) );
            foreach ( (array) $rows as $row ) {
                $sales[ (int) $row->product_id ] = (int) $row->qty;
            }
        }

        // Lookup tables missing or not yet synced: read the orders themselves.
        if ( ! $sales ) {
            $orders = wc_get_orders( array(
                'status'       => array( 'wc-completed', 'wc-processing' ),
                'date_created' => '>' . $since,
                'limit'        => 300,
                'return'       => 'objects',
            ) );
            foreach ( $orders as $order ) {
                foreach ( $order->get_items() as $item ) {
                    $pid = (int) $item->get_product_id();
                    if ( $pid ) {
                        $sales[ $pid ] = ( $sales[ $pid ] ?? 0 ) + (int) $item->get_quantity();
                    }
                }
            }
            arsort( $sales );
            $sales = array_slice( $sales, 0, 100, true );
        }

        return $sales;
    }
}
