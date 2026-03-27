<?php
/**
 * Best Seller Badge Module
 *
 * Shows "#1 Best Seller in [Category]" badge like Amazon/MercadoLibre.
 * Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Best_Seller_Badge {

    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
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
            'show_icon'         => true,
            'manual_ids'        => '',
            'min_sales'         => 1,
            'size'              => 'medium',
            'width'             => 'auto',
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'         => 'amazon',
            'bg_color'      => '#E67E22',
            'text_color'    => '#FFFFFF',
            'rank_bg'       => '#CC6A10',
            'font_size'     => '12',
            'border_radius' => '4',
            'padding'       => '5px 10px',
        ) );

        $rank_data = $this->get_rank( $product->get_id(), $s );
        if ( ! $rank_data ) {
            return;
        }

        $rank          = $rank_data['rank'];
        $category_name = $rank_data['category'];

        // Build badge label based on toggles — each variant has its own editable text.
        $cat_name = $category_name ?: $s['fallback_category'];

        if ( $s['show_rank'] && $s['show_category'] && ! empty( $cat_name ) ) {
            // Full: "#1 in Television"
            $badge_label = str_replace(
                array( '{rank}', '{category}' ),
                array( $rank, $cat_name ),
                $s['rank_category_text']
            );
        } elseif ( $s['show_rank'] ) {
            // Rank only: "#1 Best Seller"
            $badge_label = str_replace( '{rank}', $rank, $s['rank_only_text'] );
        } else {
            // Generic: "Best Seller"
            $badge_label = $s['badge_text'];
        }

        $style_class = 'wsb-bsb--' . sanitize_html_class( $d['style'] );
        $size_class  = 'wsb-bsb--size-' . sanitize_html_class( $s['size'] );

        // Width.
        $width_css = 'auto' === $s['width'] ? '' : ( 'full' === $s['width'] ? 'width:100%;' : 'max-width:' . esc_attr( $s['width'] ) . ';' );

        $css = sprintf(
            '--wsb-bsb-bg:%s;--wsb-bsb-text:%s;--wsb-bsb-rank-bg:%s;font-size:%spx;border-radius:%spx;padding:%s;%s',
            esc_attr( $d['bg_color'] ),
            esc_attr( $d['text_color'] ),
            esc_attr( $d['rank_bg'] ),
            absint( $d['font_size'] ),
            absint( $d['border_radius'] ),
            esc_attr( $d['padding'] ),
            $width_css
        );

        ?>
        <div class="wsb-bsb <?php echo esc_attr( $style_class . ' ' . $size_class ); ?>"
             data-wsb-module="best_seller_badge"
             style="<?php echo $css; ?>">
            <?php if ( $s['show_icon'] ) : ?>
            <span class="wsb-bsb__icon" aria-hidden="true">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M12 17.27 18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/></svg>
            </span>
            <?php endif; ?>
            <span class="wsb-bsb__text"><?php echo esc_html( $badge_label ); ?></span>
        </div>
        <?php
    }

    public function get_ajax_data( $product ): array {
        return array();
    }

    public function is_critical(): bool {
        return true;
    }

    /**
     * Get rank for a product. Returns ['rank' => N, 'category' => 'Name'] or null.
     * Products with 0 sales are excluded unless manually overridden.
     */
    private function get_rank( int $product_id, array $s ): ?array {
        // Manual override — always rank #1.
        $manual = $s['manual_ids'] ?? '';
        if ( ! empty( $manual ) ) {
            $ids = array_map( 'absint', array_filter( explode( ',', $manual ) ) );
            if ( in_array( $product_id, $ids, true ) ) {
                return array( 'rank' => 1, 'category' => $this->get_primary_category( $product_id ) );
            }
        }

        $period    = sanitize_key( $s['period'] ?? 'month' );
        $top_n     = absint( $s['top_n'] ?? 10 );
        $min_sales = absint( $s['min_sales'] ?? 1 );

        // Check if product has enough sales.
        $product_obj = wc_get_product( $product_id );
        if ( ! $product_obj || (int) $product_obj->get_total_sales() < $min_sales ) {
            return null;
        }

        // Category-level ranking.
        if ( $s['show_category'] ?? true ) {
            $cats = wc_get_product_cat_ids( $product_id );
            foreach ( $cats as $cat_id ) {
                $key    = 'wsb_bsb_cat_' . $cat_id . '_' . $period;
                $cached = get_transient( $key );

                if ( ! is_array( $cached ) ) {
                    $cached = $this->calculate_category_ranking( $cat_id, $period, $top_n, $min_sales );
                    set_transient( $key, $cached, 6 * HOUR_IN_SECONDS );
                }

                $pos = array_search( $product_id, $cached, true );
                if ( false !== $pos && $pos < $top_n ) {
                    $term = get_term( $cat_id, 'product_cat' );
                    $name = ( $term && ! is_wp_error( $term ) ) ? $term->name : '';
                    return array( 'rank' => $pos + 1, 'category' => $name );
                }
            }
        }

        // Global ranking fallback.
        $global_key = 'wsb_best_sellers_' . $period;
        $global     = get_transient( $global_key );
        if ( ! is_array( $global ) ) {
            $global = $this->calculate_global( $period, $top_n, $min_sales );
            set_transient( $global_key, $global, 6 * HOUR_IN_SECONDS );
        }

        $pos = array_search( $product_id, $global, true );
        if ( false !== $pos && $pos < $top_n ) {
            return array( 'rank' => $pos + 1, 'category' => '' );
        }

        return null;
    }

    private function get_primary_category( int $product_id ): string {
        $cats = wc_get_product_cat_ids( $product_id );
        if ( empty( $cats ) ) return '';
        $term = get_term( $cats[0], 'product_cat' );
        return ( $term && ! is_wp_error( $term ) ) ? $term->name : '';
    }

    /**
     * Ranking per category — only includes products with >= min_sales.
     */
    private function calculate_category_ranking( int $cat_id, string $period, int $top_n, int $min_sales ): array {
        $term = get_term( $cat_id, 'product_cat' );
        if ( ! $term || is_wp_error( $term ) ) return array();

        $products = wc_get_products( array(
            'limit'    => 100,
            'status'   => 'publish',
            'category' => array( $term->slug ),
            'return'   => 'objects',
        ) );

        $sales = array();
        foreach ( $products as $p ) {
            $count = (int) $p->get_total_sales();
            if ( $count >= $min_sales ) {
                $sales[ $p->get_id() ] = $count;
            }
        }

        if ( empty( $sales ) ) return array();

        arsort( $sales );
        return array_slice( array_keys( $sales ), 0, $top_n );
    }

    private function calculate_global( string $period, int $top_n, int $min_sales ): array {
        $days  = array( 'week' => 7, 'month' => 30, 'quarter' => 90, 'year' => 365 );
        $after = gmdate( 'Y-m-d H:i:s', time() - ( $days[ $period ] ?? 30 ) * DAY_IN_SECONDS );

        $orders = wc_get_orders( array(
            'status'       => array( 'wc-completed', 'wc-processing' ),
            'date_created' => '>' . $after,
            'limit'        => 200,
            'return'       => 'objects',
        ) );

        $counts = array();
        foreach ( $orders as $order ) {
            foreach ( $order->get_items() as $item ) {
                $pid = $item->get_product_id();
                $counts[ $pid ] = ( $counts[ $pid ] ?? 0 ) + $item->get_quantity();
            }
        }

        // Filter out products below min_sales.
        $counts = array_filter( $counts, static function ( $c ) use ( $min_sales ) {
            return $c >= $min_sales;
        } );

        if ( empty( $counts ) ) return array();

        arsort( $counts );
        return array_slice( array_keys( $counts ), 0, $top_n );
    }
}
