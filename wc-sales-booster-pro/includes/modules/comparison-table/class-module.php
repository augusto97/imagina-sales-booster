<?php
/**
 * Comparison Table Module
 *
 * Amazon-style table comparing 3-5 products side by side.
 * Shows image, name, price, rating, and selected WooCommerce attributes.
 * Current product highlighted. Auto-detects attributes or uses configured list.
 * Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Comparison_Table {

    const MODULE_ID = 'comparison_table';

    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'title'              => __( 'Compare Products', 'wsb-pro' ),
            'max_products'       => 4,
            'show_price'         => true,
            'show_rating'        => true,
            'show_button'        => true,
            'highlight_current'  => true,
            'label_product'      => __( 'Product', 'wsb-pro' ),
            'label_price'        => __( 'Price', 'wsb-pro' ),
            'label_rating'       => __( 'Rating', 'wsb-pro' ),
            'this_item_text'     => __( 'This item', 'wsb-pro' ),
            'button_text'        => __( 'Add to Cart', 'wsb-pro' ),
            'view_text'          => __( 'View Product', 'wsb-pro' ),
            'margin_top'         => 24,
            'margin_bottom'      => 24,
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'            => 'default',
            'bg_color'         => '#FFFFFF',
            'border_color'     => '#E2E8F0',
            'text_color'       => '#1E293B',
            'header_bg'        => '#F8FAFC',
            'highlight_bg'     => '#EEF2FF',
            'highlight_border' => '#6366F1',
            'button_bg'        => '#6366F1',
            'button_text'      => '#FFFFFF',
        ) );

        $products = $this->get_products( $product, $s );

        /**
         * Filter the products shown in the comparison table.
         *
         * @param array      $products Products to compare (current one first).
         * @param WC_Product $product  Product being rendered.
         */
        $products = apply_filters( 'wsb/comparison_table/products', $products, $product );
        if ( count( $products ) < 2 ) return;

        // Auto-detect shared attributes.
        $attr_slugs = $this->detect_shared_attributes( $products );

        $style = sanitize_html_class( $d['style'] );
        $css = sprintf(
            '--wsb-ct-bg:%s;--wsb-ct-border:%s;--wsb-ct-text:%s;--wsb-ct-header:%s;--wsb-ct-hl-bg:%s;--wsb-ct-hl-border:%s;--wsb-ct-btn-bg:%s;--wsb-ct-btn-text:%s;margin-top:%dpx;margin-bottom:%dpx;',
            esc_attr( $d['bg_color'] ), esc_attr( $d['border_color'] ),
            esc_attr( $d['text_color'] ), esc_attr( $d['header_bg'] ),
            esc_attr( $d['highlight_bg'] ), esc_attr( $d['highlight_border'] ),
            esc_attr( $d['button_bg'] ), esc_attr( $d['button_text'] ),
            (int) $s['margin_top'], (int) $s['margin_bottom']
        );

        $hl = (bool) $s['highlight_current'];
        $pid = $product->get_id();

        ?>
        <div class="wsb-ct wsb-ct--<?php echo esc_attr( $style ); ?>"
             data-wsb-module="comparison_table"
             style="<?php echo $css; ?>">

            <?php if ( ! empty( $s['title'] ) ) : ?>
                <h3 class="wsb-ct__title"><?php echo esc_html( $s['title'] ); ?></h3>
            <?php endif; ?>

            <div class="wsb-ct__scroll">
                <table class="wsb-ct__table">
                    <thead>
                        <tr>
                            <th class="wsb-ct__label">&nbsp;</th>
                            <?php foreach ( $products as $p ) :
                                $cur = $p->get_id() === $pid;
                                $cls = $hl && $cur ? ' wsb-ct__cell--hl wsb-ct__cell--hl-top' : '';
                            ?>
                                <td class="wsb-ct__cell wsb-ct__cell--img<?php echo esc_attr( $cls ); ?>">
                                    <?php echo $p->get_image( 'woocommerce_thumbnail', array( 'class' => 'wsb-ct__img' ) ); // phpcs:ignore ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php // Name row ?>
                        <tr>
                            <th class="wsb-ct__label"><?php echo esc_html( $s['label_product'] ); ?></th>
                            <?php foreach ( $products as $p ) :
                                $cur = $p->get_id() === $pid;
                                $cls = $hl && $cur ? ' wsb-ct__cell--hl' : '';
                            ?>
                                <td class="wsb-ct__cell<?php echo esc_attr( $cls ); ?>">
                                    <a href="<?php echo esc_url( $p->get_permalink() ); ?>" class="wsb-ct__link"><?php echo esc_html( $p->get_name() ); ?></a>
                                    <?php if ( $cur && $hl ) : ?>
                                        <span class="wsb-ct__badge"><?php echo esc_html( $s['this_item_text'] ); ?></span>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>

                        <?php if ( $s['show_price'] ) : ?>
                        <tr>
                            <th class="wsb-ct__label"><?php echo esc_html( $s['label_price'] ); ?></th>
                            <?php foreach ( $products as $p ) :
                                $cls = $hl && $p->get_id() === $pid ? ' wsb-ct__cell--hl' : '';
                            ?>
                                <td class="wsb-ct__cell wsb-ct__cell--price<?php echo esc_attr( $cls ); ?>"><?php echo wp_kses_post( $p->get_price_html() ); ?></td>
                            <?php endforeach; ?>
                        </tr>
                        <?php endif; ?>

                        <?php if ( $s['show_rating'] ) : ?>
                        <tr>
                            <th class="wsb-ct__label"><?php echo esc_html( $s['label_rating'] ); ?></th>
                            <?php foreach ( $products as $p ) :
                                $cls = $hl && $p->get_id() === $pid ? ' wsb-ct__cell--hl' : '';
                                $avg = $p->get_average_rating();
                            ?>
                                <td class="wsb-ct__cell<?php echo esc_attr( $cls ); ?>">
                                    <?php echo $avg > 0 ? '⭐ ' . esc_html( number_format( (float) $avg, 1 ) ) . ' <span class="wsb-ct__rc">(' . $p->get_review_count() . ')</span>' : '—'; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                        <?php endif; ?>

                        <?php foreach ( $attr_slugs as $slug ) :
                            $label = wc_attribute_label( $slug );
                        ?>
                        <tr>
                            <th class="wsb-ct__label"><?php echo esc_html( $label ); ?></th>
                            <?php foreach ( $products as $p ) :
                                $cls = $hl && $p->get_id() === $pid ? ' wsb-ct__cell--hl' : '';
                                $val = $p->get_attribute( $slug );
                            ?>
                                <td class="wsb-ct__cell<?php echo esc_attr( $cls ); ?>"><?php echo $val ? esc_html( $val ) : '—'; ?></td>
                            <?php endforeach; ?>
                        </tr>
                        <?php endforeach; ?>

                        <?php if ( $s['show_button'] ) : ?>
                        <tr>
                            <th class="wsb-ct__label">&nbsp;</th>
                            <?php foreach ( $products as $p ) :
                                $cur = $p->get_id() === $pid;
                                $cls = $hl && $cur ? ' wsb-ct__cell--hl wsb-ct__cell--hl-bottom' : '';
                            ?>
                                <td class="wsb-ct__cell wsb-ct__cell--action<?php echo esc_attr( $cls ); ?>">
                                    <?php if ( $p->is_in_stock() && $p->is_type( 'simple' ) ) : ?>
                                        <a href="<?php echo esc_url( $p->add_to_cart_url() ); ?>" class="wsb-ct__btn" data-product_id="<?php echo esc_attr( $p->get_id() ); ?>">
                                            <?php echo esc_html( $s['button_text'] ); ?>
                                        </a>
                                    <?php else : ?>
                                        <a href="<?php echo esc_url( $p->get_permalink() ); ?>" class="wsb-ct__btn wsb-ct__btn--outline">
                                            <?php echo esc_html( $s['view_text'] ); ?>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php
    }

    public function get_ajax_data( $product ) {
        return array();
    }

    public function is_critical() {
        return false;
    }

    private function get_products( $product, $s ) {
        $max = min( 5, max( 2, absint( $s['max_products'] ) ) );
        $products = array( $product );

        $cat_ids = $product->get_category_ids();
        if ( empty( $cat_ids ) ) return $products;

        $term = get_term( $cat_ids[0], 'product_cat' );
        if ( ! $term || is_wp_error( $term ) ) return $products;

        $related = wc_get_products( array(
            'status'   => 'publish',
            'limit'    => $max,
            'exclude'  => array( $product->get_id() ),
            'category' => array( $term->slug ),
            'orderby'  => 'popularity',
            'order'    => 'DESC',
        ) );

        foreach ( $related as $p ) {
            if ( count( $products ) >= $max ) break;
            if ( $p->is_visible() ) $products[] = $p;
        }

        return $products;
    }

    private function detect_shared_attributes( $products ) {
        $attr_counts = array();
        foreach ( $products as $p ) {
            foreach ( $p->get_attributes() as $slug => $attr ) {
                if ( ! isset( $attr_counts[ $slug ] ) ) $attr_counts[ $slug ] = 0;
                $attr_counts[ $slug ]++;
            }
        }

        $shared = array();
        foreach ( $attr_counts as $slug => $count ) {
            if ( $count >= 2 ) $shared[] = $slug;
        }

        return array_slice( $shared, 0, 6 );
    }
}
