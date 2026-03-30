<?php
/**
 * Personalized Recommendations Module
 *
 * Shows "For You" product recommendations based on browsing history
 * (categories stored in cookies), same category, or similar tags.
 * Falls back to popular or recent products.
 * Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Personalized_Recommendations {

    const MODULE_ID = 'personalized_recommendations';

    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'title'          => __( 'Recommended for You', 'wsb-pro' ),
            'count'          => 4,
            'columns'        => 4,
            'source'         => 'browsing_history',
            'fallback'       => 'popular',
            'show_price'     => true,
            'show_button'    => true,
            'button_text'    => __( 'Add to Cart', 'wsb-pro' ),
            'show_rating'    => false,
            'margin_top'     => 24,
            'margin_bottom'  => 24,
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'        => 'card',
            'bg_color'     => '#FFFFFF',
            'title_color'  => '#111827',
            'card_bg'      => '#FFFFFF',
            'card_border'  => '#E5E7EB',
            'price_color'  => '#111827',
            'button_bg'    => '#4F46E5',
            'button_text'  => '#FFFFFF',
            'border_radius' => '8',
        ) );

        $products = $this->get_recommendations( $product, $s );
        if ( empty( $products ) ) return;

        $style   = sanitize_html_class( $d['style'] );
        $columns = min( 6, max( 2, absint( $s['columns'] ) ) );

        $css = sprintf(
            '--wsb-pr-title:%s;--wsb-pr-bg:%s;--wsb-pr-card-bg:%s;--wsb-pr-card-border:%s;--wsb-pr-price:%s;--wsb-pr-btn-bg:%s;--wsb-pr-btn-text:%s;--wsb-pr-columns:%d;--wsb-pr-radius:%spx;margin-top:%dpx;margin-bottom:%dpx;',
            esc_attr( $d['title_color'] ),
            esc_attr( $d['bg_color'] ),
            esc_attr( $d['card_bg'] ),
            esc_attr( $d['card_border'] ),
            esc_attr( $d['price_color'] ),
            esc_attr( $d['button_bg'] ),
            esc_attr( $d['button_text'] ),
            $columns,
            (int) $d['border_radius'],
            (int) $s['margin_top'],
            (int) $s['margin_bottom']
        );

        $history_data = wp_json_encode( array(
            'productId'  => $product->get_id(),
            'categories' => $product->get_category_ids(),
        ) );

        ?>
        <div class="wsb-recs wsb-recs--<?php echo esc_attr( $style ); ?>"
             data-wsb-module="personalized_recommendations"
             data-wsb-recommendations
             data-wsb-product="<?php echo esc_attr( $product->get_id() ); ?>"
             data-wsb-history="<?php echo esc_attr( $history_data ); ?>"
             style="<?php echo $css; ?>">

            <?php if ( ! empty( $s['title'] ) ) : ?>
                <h3 class="wsb-recs__title"><?php echo esc_html( $s['title'] ); ?></h3>
            <?php endif; ?>

            <div class="wsb-recs__grid">
                <?php foreach ( $products as $rec ) : ?>
                    <div class="wsb-recs__card" data-product-id="<?php echo esc_attr( $rec->get_id() ); ?>">
                        <a href="<?php echo esc_url( $rec->get_permalink() ); ?>" class="wsb-recs__link">
                            <div class="wsb-recs__img">
                                <?php echo $rec->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy' ) ); // phpcs:ignore ?>
                            </div>
                            <div class="wsb-recs__info">
                                <h4 class="wsb-recs__name"><?php echo esc_html( $rec->get_name() ); ?></h4>
                                <?php if ( $s['show_rating'] && $rec->get_review_count() > 0 ) : ?>
                                    <span class="wsb-recs__rating">⭐ <?php echo esc_html( number_format( (float) $rec->get_average_rating(), 1 ) ); ?></span>
                                <?php endif; ?>
                                <?php if ( $s['show_price'] ) : ?>
                                    <span class="wsb-recs__price"><?php echo $rec->get_price_html(); // phpcs:ignore ?></span>
                                <?php endif; ?>
                            </div>
                        </a>
                        <?php if ( $s['show_button'] && $rec->is_purchasable() && $rec->is_in_stock() ) : ?>
                            <button class="wsb-recs__btn"
                                    data-wsb-add-to-cart="<?php echo esc_attr( $rec->get_id() ); ?>"
                                    aria-label="<?php echo esc_attr( sprintf( __( 'Add %s to cart', 'wsb-pro' ), $rec->get_name() ) ); ?>">
                                <?php echo esc_html( $s['button_text'] ); ?>
                            </button>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }

    public function get_ajax_data( $product ) {
        return array( 'product_ids' => array() );
    }

    public function is_critical() {
        return false;
    }

    private function get_recommendations( $product, $s ) {
        $count      = absint( $s['count'] );
        $exclude_id = $product->get_id();

        $products = array();
        switch ( $s['source'] ) {
            case 'browsing_history':
                $products = $this->get_from_browsing_history( $exclude_id, $count );
                break;
            case 'same_category':
                $products = $this->get_from_same_category( $product, $count );
                break;
            case 'similar_tags':
                $products = $this->get_from_similar_tags( $product, $count );
                break;
        }

        // Fallback if not enough.
        if ( count( $products ) < $count ) {
            $ids = array( $exclude_id );
            foreach ( $products as $p ) $ids[] = $p->get_id();
            $products = array_merge( $products, $this->get_fallback( $s['fallback'], $ids, $count - count( $products ) ) );
        }

        return array_slice( $products, 0, $count );
    }

    private function get_from_browsing_history( $exclude_id, $count ) {
        $cats = $this->get_browsing_categories();
        if ( empty( $cats ) ) return array();
        return wc_get_products( array(
            'status' => 'publish', 'limit' => $count, 'exclude' => array( $exclude_id ),
            'category' => $cats, 'orderby' => 'popularity', 'order' => 'DESC',
        ) );
    }

    private function get_from_same_category( $product, $count ) {
        $cats = $product->get_category_ids();
        if ( empty( $cats ) ) return array();
        return wc_get_products( array(
            'status' => 'publish', 'limit' => $count, 'exclude' => array( $product->get_id() ),
            'category' => $cats, 'orderby' => 'popularity', 'order' => 'DESC',
        ) );
    }

    private function get_from_similar_tags( $product, $count ) {
        $tags = $product->get_tag_ids();
        if ( empty( $tags ) ) return array();
        return wc_get_products( array(
            'status' => 'publish', 'limit' => $count, 'exclude' => array( $product->get_id() ),
            'tag' => $tags, 'orderby' => 'popularity', 'order' => 'DESC',
        ) );
    }

    private function get_fallback( $type, $exclude_ids, $count ) {
        if ( $count <= 0 ) return array();
        return wc_get_products( array(
            'status' => 'publish', 'limit' => $count, 'exclude' => $exclude_ids,
            'orderby' => 'popular' === $type ? 'popularity' : 'date', 'order' => 'DESC',
        ) );
    }

    private function get_browsing_categories() {
        if ( ! isset( $_COOKIE['wsb_browsing_cats'] ) ) return array();
        $ids = json_decode( sanitize_text_field( wp_unslash( $_COOKIE['wsb_browsing_cats'] ) ), true );
        return is_array( $ids ) ? array_map( 'absint', array_slice( $ids, 0, 20 ) ) : array();
    }
}
