<?php
/**
 * Personalized Recommendations Module
 *
 * Shows product recommendations based on browsing history, same category,
 * similar tags, or mixed (category + tags). Falls back to popular/recent.
 * Platform styles: Amazon carousel, Temu grid, AliExpress grid, MercadoLibre carousel.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Personalized_Recommendations {

    const MODULE_ID = 'personalized_recommendations';

    /** Looks inspired by the large marketplaces; the first three use the colours chosen. */
    const PALETTES = array(
        'card'         => array(),
        'minimal'      => array(),
        'carousel'     => array(),
        'amazon'       => array( 'title_color' => '#0F1111', 'card_bg' => '#FFFFFF', 'card_border' => '#FFFFFF', 'price_color' => '#0F1111', 'button_bg' => '#FFD814', 'button_text' => '#0F1111', 'border_radius' => 8 ),
        'temu'         => array( 'title_color' => '#222222', 'card_bg' => '#FFFFFF', 'card_border' => '#F0E6E3', 'price_color' => '#C2410C', 'button_bg' => '#C2410C', 'button_text' => '#FFFFFF', 'border_radius' => 14 ),
        'aliexpress'   => array( 'title_color' => '#191919', 'card_bg' => '#FFFFFF', 'card_border' => '#E8E8E8', 'price_color' => '#C81E10', 'button_bg' => '#C81E10', 'button_text' => '#FFFFFF', 'border_radius' => 4 ),
        'mercadolibre' => array( 'title_color' => '#333333', 'card_bg' => '#FFFFFF', 'card_border' => '#E6E6E6', 'price_color' => '#333333', 'button_bg' => '#2968C8', 'button_text' => '#FFFFFF', 'border_radius' => 6 ),
    );

    /** Styles laid out as one row that scrolls sideways. */
    const CAROUSELS = array( 'carousel', 'amazon', 'mercadolibre' );

    /** Settings with their defaults (shared by render() and has_content()). */
    public function settings( array $config ): array {
        return wp_parse_args( $config['settings'] ?? array(), array(
            'title'          => __( 'Recommended for You', 'wsb-pro' ),
            'count'          => 4,
            'columns'        => 4,
            'source'         => 'mixed',
            'fallback'       => 'popular',
            'show_price'     => true,
            'show_button'    => true,
            'show_rating'    => false,
            'show_sold'      => false,
            'show_shipping'  => false,
            'button_text'    => __( 'Add to Cart', 'wsb-pro' ),
            'options_text'   => __( 'Choose options', 'wsb-pro' ),
            'button_style'   => 'outline',
            'image_ratio'    => '3/4',
            'show_colors'    => true,
            'show_discount'  => true,
            'shipping_text'  => __( 'Free shipping', 'wsb-pro' ),
            'sold_text'      => __( '{count} sold', 'wsb-pro' ),
            'see_all_text'     => '',
            'see_all_url'      => '',
            'show_load_more'   => false,
            'load_more_text'   => __( 'Load more', 'wsb-pro' ),
            'load_more_count'  => 6,
            'margin_top'       => 32,
            'margin_bottom'    => 32,
        ) );
    }

    public function render( $product, array $config ): void {
        $s = $this->settings( $config );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'         => 'card',
            'bg_color'      => 'transparent',
            'title_color'   => '#111827',
            'card_bg'       => '#FFFFFF',
            'card_border'   => '#E5E7EB',
            'price_color'   => '#111827',
            'button_bg'     => WSB_UI::accent(),
            'button_text'   => WSB_UI::on_accent(),
            'border_radius' => WSB_UI::radius(),
        ) );

        // "Recently viewed" is known by the browser only (cached pages are the
        // same for everybody): the block stays hidden until the script fills it.
        $viewed   = 'recently_viewed' === $s['source'];
        $waiting  = $viewed && did_action( 'wp_head' );
        $products = $waiting ? array() : $this->get_recommendations( $product, $viewed ? array_merge( $s, array( 'source' => 'mixed' ) ) : $s );
        if ( empty( $products ) && ! $waiting ) return;

        $style       = isset( self::PALETTES[ $d['style'] ] ) ? $d['style'] : 'card';
        $is_carousel = in_array( $style, self::CAROUSELS, true );
        $load_more   = ! $is_carousel && ! $viewed && ! empty( $s['show_load_more'] );
        $c           = array_merge( $d, self::PALETTES[ $style ] );
        $ratio       = in_array( $s['image_ratio'], array( '1/1', '3/4', '2/3', '4/3' ), true ) ? $s['image_ratio'] : '3/4';

        $css = WSB_UI::vars( 'wsb-pr', array(
            'title'       => $c['title_color'],
            'bg'          => $c['bg_color'],
            'card-bg'     => $c['card_bg'],
            'card-border' => $c['card_border'],
            'price'       => $c['price_color'],
            'btn-bg'      => $c['button_bg'],
            'btn-text'    => $c['button_text'],
        ) ) . sprintf(
            '--wsb-pr-columns:%d;--wsb-pr-radius:%dpx;--wsb-pr-ratio:%s;margin-top:%dpx;margin-bottom:%dpx;',
            min( 6, max( 2, absint( $s['columns'] ) ) ), absint( $c['border_radius'] ), $ratio, absint( $s['margin_top'] ), absint( $s['margin_bottom'] )
        );

        $data = array(
            'productId'  => $product->get_id(),
            'categories' => $product->get_category_ids(),
            'source'     => $s['source'],
            'count'      => absint( $s['count'] ),
        );
        $boxed = 'transparent' !== $c['bg_color'] && '#FFFFFF' !== strtoupper( (string) $c['bg_color'] );
        ?>
        <section class="wsb-recs wsb-recs--<?php echo esc_attr( $style . ( $is_carousel ? ' wsb-recs--row' : ' wsb-recs--grid' ) . ( $boxed ? ' wsb-recs--boxed' : '' ) . ' wsb-recs--btn-' . sanitize_html_class( $s['button_style'] ) . WSB_UI::wide() ); ?>"
             data-wsb-module="personalized_recommendations"
             data-wsb-recommendations
             data-wsb-product="<?php echo esc_attr( $product->get_id() ); ?>"
             data-wsb-history="<?php echo esc_attr( wp_json_encode( $data ) ); ?>"
             <?php if ( '' !== $s['title'] ) : ?>aria-label="<?php echo esc_attr( $s['title'] ); ?>"<?php endif; ?>
             style="<?php echo esc_attr( $css ); ?>"<?php echo $waiting ? ' hidden' : ''; ?>>

            <div class="wsb-recs__header">
                <?php if ( ! empty( $s['title'] ) ) : ?>
                    <h3 class="wsb-recs__title"><?php echo esc_html( $s['title'] ); ?></h3>
                <?php endif; ?>
                <?php if ( ! empty( $s['see_all_text'] ) && ! empty( $s['see_all_url'] ) ) : ?>
                    <a href="<?php echo esc_url( $s['see_all_url'] ); ?>" class="wsb-recs__see-all"><?php echo esc_html( $s['see_all_text'] ) . WSB_UI::icon( 'arrow', '', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
                <?php endif; ?>
                <?php if ( $is_carousel ) : ?>
                <div class="wsb-recs__arrows">
                    <button type="button" class="wsb-recs__arrow" data-wsb-recs-prev aria-label="<?php esc_attr_e( 'Previous', 'wsb-pro' ); ?>"><?php echo WSB_UI::icon( 'chevron-left', '', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
                    <button type="button" class="wsb-recs__arrow" data-wsb-recs-next aria-label="<?php esc_attr_e( 'Next', 'wsb-pro' ); ?>"><?php echo WSB_UI::icon( 'chevron-right', '', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
                </div>
                <?php endif; ?>
            </div>

            <ul class="wsb-recs__grid" data-wsb-recs-grid><?php echo $this->cards( $products, $s ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in cards(). ?></ul>

            <?php if ( $load_more ) : ?>
                <div class="wsb-recs__load-more-wrap">
                    <button type="button" class="wsb-recs__load-more"
                            data-wsb-recs-load-more
                            data-wsb-recs-lm-config="<?php echo esc_attr( wp_json_encode( array(
                                'product_id' => $product->get_id(),
                                'exclude'    => array_map( static function ( $p ) { return $p->get_id(); }, $products ),
                                'per_load'   => absint( $s['load_more_count'] ),
                            ) ) ); ?>"><?php echo esc_html( $s['load_more_text'] ); ?></button>
                </div>
            <?php endif; ?>
        </section>
        <?php
    }

    /**
     * Cards of these products (also used by the "load more" request).
     *
     * @param WC_Product[] $products Products.
     * @param array        $s        Settings.
     */
    public function cards( array $products, array $s ): string {
        ob_start();
        foreach ( $products as $rec ) :
            $off     = $s['show_discount'] ? WSB_Products::discount_percent( $rec ) : 0;
            $sold    = (int) $rec->get_total_sales();
            $reviews = (int) $rec->get_review_count();
            $name    = wp_strip_all_tags( $rec->get_name() );
            $dots    = $s['show_colors'] && $rec->is_type( 'variable' ) ? WSB_Picker::dots( $rec ) : '';
            $can_buy = $rec->is_purchasable() && $rec->is_in_stock();
            $icon    = 'icon' === $s['button_style'];
            ?>
            <li class="wsb-recs__card" data-product-id="<?php echo esc_attr( $rec->get_id() ); ?>">
                <div class="wsb-recs__media">
                    <a href="<?php echo esc_url( $rec->get_permalink() ); ?>" class="wsb-recs__img" tabindex="-1" aria-hidden="true"><?php echo $rec->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy', 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
                    <?php if ( $off > 0 ) : ?><span class="wsb-recs__badge">-<?php echo esc_html( $off ); ?>%</span><?php endif; ?>
                </div>
                <div class="wsb-recs__info">
                    <?php echo $dots; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in dots(). ?>
                    <a href="<?php echo esc_url( $rec->get_permalink() ); ?>" class="wsb-recs__name"><?php echo esc_html( $name ); ?></a>
                    <?php if ( $s['show_rating'] && $reviews > 0 ) :
                        $avg = (float) $rec->get_average_rating();
                        /* translators: 1: average rating, 2: number of reviews */
                        $label = sprintf( __( 'Rated %1$s out of 5 (%2$s reviews)', 'wsb-pro' ), number_format_i18n( $avg, 1 ), number_format_i18n( $reviews ) );
                        ?>
                    <span class="wsb-recs__rating" role="img" aria-label="<?php echo esc_attr( $label ); ?>"><?php echo WSB_Picker::stars( $avg ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span class="wsb-recs__rating-count" aria-hidden="true">(<?php echo esc_html( number_format_i18n( $reviews ) ); ?>)</span></span>
                    <?php endif; ?>
                    <?php if ( $s['show_price'] ) : ?><span class="wsb-recs__price"><?php echo wp_kses_post( $rec->get_price_html() ); ?></span><?php endif; ?>
                    <?php if ( $s['show_sold'] && $sold > 0 ) : ?><span class="wsb-recs__sold"><?php echo esc_html( str_replace( '{count}', number_format_i18n( $sold ), $s['sold_text'] ) ); ?></span><?php endif; ?>
                    <?php if ( $s['show_shipping'] && $s['shipping_text'] ) : ?><span class="wsb-recs__shipping"><?php echo WSB_UI::icon( 'truck', '', 15 ) . esc_html( $s['shipping_text'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><?php endif; ?>
                </div>
                <?php if ( $s['show_button'] && $can_buy && $rec->supports( 'ajax_add_to_cart' ) ) : ?>
                    <button type="button" class="wsb-recs__btn" data-wsb-add-to-cart="<?php echo esc_attr( $rec->get_id() ); ?>"
                        aria-label="<?php echo esc_attr( $s['button_text'] . ': ' . $name ); ?>"><?php echo $icon ? WSB_UI::icon( 'plus', '', 20 ) : esc_html( $s['button_text'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
                <?php elseif ( $s['show_button'] && WSB_Picker::can_quick( $rec ) ) : ?>
                    <a class="wsb-recs__btn" href="<?php echo esc_url( $rec->get_permalink() ); ?>" role="button" data-wsb-quick="<?php echo esc_attr( $rec->get_id() ); ?>" data-wsb-quick-src="personalized_recommendations"
                        aria-label="<?php echo esc_attr( $s['options_text'] . ': ' . $name ); ?>"><?php echo $icon ? WSB_UI::icon( 'plus', '', 20 ) : esc_html( $s['options_text'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
                <?php endif; ?>
            </li>
            <?php
        endforeach;
        return (string) ob_get_clean();
    }

    /**
     * Next products for the "load more" button, or the shopper's own ones
     * (browsing history, recently viewed) on pages served from a cache.
     *
     * @param int[] $exclude Already shown.
     * @param int[] $viewed  Products seen by this shopper, last first.
     */
    public function more( $product, array $s, int $limit, array $exclude, array $viewed ): array {
        if ( 'recently_viewed' === $s['source'] ) {
            $ids = array_slice( array_diff( $viewed, array( $product->get_id() ) ), 0, $limit );
            WSB_Products::prime( $ids );
            return array_values( array_filter( array_map( 'wc_get_product', $ids ), static function ( $p ) {
                return $p instanceof WC_Product && 'publish' === $p->get_status() && $p->is_visible();
            } ) );
        }
        return $this->find_recommendations( $product, array_merge( $s, array( 'count' => $limit ) ), $exclude );
    }

    public function has_content( $product, array $config ): bool {
        $s = $this->settings( $config );
        return 'recently_viewed' === $s['source'] || $this->get_recommendations( $product, $s );
    }

    public function get_ajax_data( $product ) {
        return array( 'product_ids' => array() );
    }

    public function is_critical() {
        return false;
    }

    /** Memoised per request: has_content() and render() share the result. */
    private function get_recommendations( $product, $s ) {
        static $memo = array();
        $k = $product->get_id() . '|' . md5( wp_json_encode( array( $s, array( $product->get_category_ids(), $product->get_tag_ids() ) ) ) );
        if ( ! array_key_exists( $k, $memo ) ) {
            $memo[ $k ] = $this->get_recommendations_uncached( $product, $s );
        }
        return $memo[ $k ];
    }

    private function get_recommendations_uncached( $product, $s ) {
        // The choice only depends on the catalogue (except browsing history):
        // cache the product IDs; any product change bumps WooCommerce's
        // product cache version and with it this key.
        if ( 'browsing_history' !== $s['source'] && class_exists( 'WC_Cache_Helper' ) ) {
            $ids = $this->product_ids( $product, $s );
            WSB_Products::prime( $ids );
            return array_values( array_filter( array_map( 'wc_get_product', $ids ), static function ( $p ) {
                return $p && $p->is_visible() && $p->is_in_stock();
            } ) );
        }
        return $this->find_recommendations( $product, $s );
    }

    /** IDs of the recommended products, cached. */
    private function product_ids( $product, $s ): array {
        $key = 'wsb_recs_' . md5( wp_json_encode( array( $product->get_id(), $product->get_category_ids(), $product->get_tag_ids(), $s['source'], $s['fallback'], absint( $s['count'] ), WC_Cache_Helper::get_transient_version( 'product' ) ) ) );
        $ids = get_transient( $key );
        if ( ! is_array( $ids ) ) {
            $ids = array_map( static function ( $p ) { return $p->get_id(); }, $this->find_recommendations( $product, $s ) );
            set_transient( $key, $ids, 12 * HOUR_IN_SECONDS );
        }
        return array_map( 'intval', $ids );
    }

    /** IDs this block will show (loaded together with the other blocks'). */
    public function related_ids( $product, array $config ): array {
        $s = $this->settings( $config );
        return in_array( $s['source'], array( 'browsing_history', 'recently_viewed' ), true ) ? array() : $this->product_ids( $product, $s );
    }

    private function find_recommendations( $product, $s, array $shown = array() ) {
        $count      = absint( $s['count'] );
        $exclude_id = $product->get_id();
        $products   = array();

        switch ( $s['source'] ) {
            case 'browsing_history':
                $products = $this->query_products( $exclude_id, $count, $this->get_browsing_categories(), array(), $shown );
                break;
            case 'same_category':
                $products = $this->query_products( $exclude_id, $count, $product->get_category_ids(), array(), $shown );
                break;
            case 'similar_tags':
                $products = $this->query_products( $exclude_id, $count, array(), $product->get_tag_ids(), $shown );
                break;
            case 'mixed':
                // Same category first, then products sharing a tag.
                $products = $this->query_products( $exclude_id, $count, $product->get_category_ids(), array(), $shown );
                if ( count( $products ) < $count ) {
                    $have     = array_map( static function ( $p ) { return $p->get_id(); }, $products );
                    $products = array_merge( $products, $this->query_products( $exclude_id, $count - count( $products ), array(), $product->get_tag_ids(), array_merge( $have, $shown ) ) );
                }
                break;
        }

        if ( count( $products ) < $count ) {
            $ids = array_merge( array( $exclude_id ), $shown );
            foreach ( $products as $p ) $ids[] = $p->get_id();
            $remaining = $count - count( $products );
            $products = array_merge( $products, wc_get_products( array(
                'status' => 'publish', 'visibility' => 'catalog', 'stock_status' => 'instock', 'limit' => $remaining, 'exclude' => $ids,
                'orderby' => 'popular' === $s['fallback'] ? 'popularity' : 'date', 'order' => 'DESC',
            ) ) );
        }

        return array_slice( $products, 0, $count );
    }

    private function query_products( $exclude_id, $count, $cat_ids, $tag_ids, array $also_exclude = array() ) {
        if ( empty( $cat_ids ) && empty( $tag_ids ) ) return array();

        $args = array(
            'status'     => 'publish',
            'visibility' => 'catalog', 'stock_status' => 'instock',
            'limit'      => $count,
            'exclude'    => array_merge( array( $exclude_id ), $also_exclude ),
            'orderby'    => 'popularity',
            'order'      => 'DESC',
        );

        // wc_get_products() matches term slugs, not IDs (with IDs it found nothing).
        $slugs = static function ( array $ids, string $tax ): array {
            $ids   = array_filter( array_map( 'absint', $ids ) );
            $terms = $ids ? get_terms( array( 'taxonomy' => $tax, 'include' => $ids, 'fields' => 'id=>slug', 'hide_empty' => false ) ) : array();
            return is_array( $terms ) ? array_values( $terms ) : array();
        };
        if ( ! empty( $cat_ids ) ) $args['category'] = $slugs( (array) $cat_ids, 'product_cat' );
        if ( ! empty( $tag_ids ) ) $args['tag'] = $slugs( (array) $tag_ids, 'product_tag' );
        if ( empty( $args['category'] ) && empty( $args['tag'] ) ) return array();

        return wc_get_products( $args );
    }

    private function get_browsing_categories() {
        if ( ! isset( $_COOKIE['wsb_browsing_cats'] ) ) return array();
        $ids = json_decode( sanitize_text_field( wp_unslash( $_COOKIE['wsb_browsing_cats'] ) ), true );
        return is_array( $ids ) ? array_map( 'absint', array_slice( $ids, 0, 20 ) ) : array();
    }
}
