<?php
/**
 * Bought Together Module — platform-specific layouts.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Bought_Together {

    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'max_products'       => 3,
            'analysis_period'    => '90',
            'discount_percent'   => 0,
            'section_title'      => __( 'Frequently Bought Together', 'wsb-pro' ),
            'this_item_text'     => __( 'This item', 'wsb-pro' ),
            'total_text'         => __( 'Total:', 'wsb-pro' ),
            'save_text'          => __( 'Save {percent}%', 'wsb-pro' ),
            'button_text'        => __( 'Add all to cart', 'wsb-pro' ),
            'adding_text'        => __( 'Adding...', 'wsb-pro' ),
            'added_text'         => __( '✓ Added!', 'wsb-pro' ),
            'manual_product_ids' => '',
            'show_related'       => false,
            'size'               => 'medium',
            'width'              => 'auto',
            'margin_top'         => 16,
            'margin_bottom'      => 16,
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'         => 'default',
            'layout'        => 'horizontal',
            'bg_color'      => '#FFFFFF',
            'border_color'  => '#E5E7EB',
            'accent_color'  => '#4F46E5',
            'text_color'    => '#111827',
            'price_color'   => '#111827',
            'btn_bg'        => '#4F46E5',
            'btn_text'      => '#FFFFFF',
            'border_radius' => '8',
            'padding'       => '16px',
        ) );

        $suggestions = $this->get_suggestion_products( $product, $s );

        /**
         * Filter the products suggested alongside the current one.
         *
         * @param array      $suggestions Suggested products.
         * @param WC_Product $product     Product being rendered.
         */
        $suggestions = apply_filters( 'wsb/bought_together/suggestions', $suggestions, $product );
        if ( empty( $suggestions ) ) return;

        $discount     = floatval( $s['discount_percent'] );
        $all_products = array_merge( array( $product ), $suggestions );
        $total        = 0.0;
        foreach ( $all_products as $p ) $total += floatval( $p->get_price() );
        $final_total = $discount > 0 ? $total - ( $total * $discount / 100 ) : $total;
        $save_text   = str_replace( '{percent}', $discount, $s['save_text'] );
        $style       = in_array( $d['style'], array( 'default', 'amazon', 'temu', 'aliexpress', 'mercadolibre' ), true ) ? $d['style'] : 'default';
        $layout      = 'vertical' === $d['layout'] ? 'vertical' : 'horizontal';
        $width_css   = 'auto' === $s['width'] ? '' : ( 'full' === $s['width'] ? 'width:100%;' : 'max-width:' . esc_attr( $s['width'] ) . ';' );

        $css = sprintf( 'margin-top:%dpx;margin-bottom:%dpx;%s', absint( $s['margin_top'] ), absint( $s['margin_bottom'] ), $width_css );

        // Custom colours drive the "default" style; platform presets keep their own palette.
        if ( 'default' === $style ) {
            $vars = array(
                '--wsb-bt-bg'       => $d['bg_color'],
                '--wsb-bt-border'   => $d['border_color'],
                '--wsb-bt-text'     => $d['text_color'],
                '--wsb-bt-price'    => $d['price_color'],
                '--wsb-bt-accent'   => $d['accent_color'],
                '--wsb-bt-btn-bg'   => $d['btn_bg'],
                '--wsb-bt-btn-text' => $d['btn_text'],
            );
            foreach ( $vars as $var => $value ) {
                $color = sanitize_hex_color( $value );
                if ( $color ) {
                    $css .= $var . ':' . $color . ';';
                }
            }
            $css .= '--wsb-bt-radius:' . absint( $d['border_radius'] ) . 'px;';
            $css .= '--wsb-bt-padding:' . ( in_array( $d['padding'], array( '8px', '16px', '24px' ), true ) ? $d['padding'] : '16px' ) . ';';
        }

        ?>
        <div class="wsb-bt wsb-bt--<?php echo esc_attr( $style ); ?> wsb-bt--<?php echo esc_attr( $layout ); ?> wsb-bt--size-<?php echo esc_attr( $s['size'] ); ?>"
             data-wsb-module="bought_together"
             data-wsb-bt-discount="<?php echo esc_attr( $discount ); ?>"
             style="<?php echo esc_attr( $css ); ?>">

            <h3 class="wsb-bt__title"><?php echo esc_html( $s['section_title'] ); ?></h3>

            <?php if ( 'amazon' === $style || 'default' === $style ) : // AMAZON/DEFAULT: horizontal images + checkboxes + "+" separators ?>
            <div class="wsb-bt__row">
                <?php foreach ( $all_products as $i => $p ) :
                    $is_current = $p->get_id() === $product->get_id();
                ?>
                    <?php if ( $i > 0 ) : ?><span class="wsb-bt__plus">+</span><?php endif; ?>
                    <div class="wsb-bt__card<?php echo $is_current ? ' wsb-bt__card--current' : ''; ?>"
                         <?php if ( $is_current && $p->is_type( 'variable' ) ) echo 'data-wsb-bt-variable="1"'; ?>
                         data-wsb-bt-product-id="<?php echo esc_attr( $p->get_id() ); ?>"
                         data-wsb-bt-price="<?php echo esc_attr( $p->get_price() ); ?>">
                        <label class="wsb-bt__check">
                            <input type="checkbox" data-wsb-bt-check checked <?php if ( $is_current ) echo 'disabled'; ?>>
                        </label>
                        <div class="wsb-bt__img"><?php echo $p->get_image( 'woocommerce_thumbnail' ); // phpcs:ignore ?></div>
                        <p class="wsb-bt__name"><?php echo esc_html( $p->get_name() ); ?>
                            <?php if ( $is_current ) : ?><span class="wsb-bt__tag"><?php echo esc_html( $s['this_item_text'] ); ?></span><?php endif; ?>
                        </p>
                        <span class="wsb-bt__price"><?php echo wp_kses_post( $p->get_price_html() ); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php elseif ( 'temu' === $style ) : // TEMU: compact grid cards, discount badge prominent ?>
            <div class="wsb-bt__grid">
                <?php foreach ( $all_products as $p ) :
                    $is_current = $p->get_id() === $product->get_id();
                ?>
                    <div class="wsb-bt__card<?php echo $is_current ? ' wsb-bt__card--current' : ''; ?>"
                         <?php if ( $is_current && $p->is_type( 'variable' ) ) echo 'data-wsb-bt-variable="1"'; ?>
                         data-wsb-bt-product-id="<?php echo esc_attr( $p->get_id() ); ?>"
                         data-wsb-bt-price="<?php echo esc_attr( $p->get_price() ); ?>">
                        <div class="wsb-bt__img"><?php echo $p->get_image( 'woocommerce_thumbnail' ); // phpcs:ignore ?></div>
                        <span class="wsb-bt__price"><?php echo wp_kses_post( wc_price( $p->get_price() ) ); ?></span>
                        <?php if ( $is_current ) : ?><span class="wsb-bt__tag"><?php echo esc_html( $s['this_item_text'] ); ?></span><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php elseif ( 'aliexpress' === $style ) : // ALIEXPRESS: vertical list, small images, red prices ?>
            <div class="wsb-bt__list">
                <?php foreach ( $all_products as $p ) :
                    $is_current = $p->get_id() === $product->get_id();
                ?>
                    <div class="wsb-bt__item<?php echo $is_current ? ' wsb-bt__item--current' : ''; ?>"
                         <?php if ( $is_current && $p->is_type( 'variable' ) ) echo 'data-wsb-bt-variable="1"'; ?>
                         data-wsb-bt-product-id="<?php echo esc_attr( $p->get_id() ); ?>"
                         data-wsb-bt-price="<?php echo esc_attr( $p->get_price() ); ?>">
                        <label class="wsb-bt__check">
                            <input type="checkbox" data-wsb-bt-check checked <?php if ( $is_current ) echo 'disabled'; ?>>
                        </label>
                        <div class="wsb-bt__img-sm"><?php echo $p->get_image( 'thumbnail' ); // phpcs:ignore ?></div>
                        <div class="wsb-bt__details">
                            <p class="wsb-bt__name"><?php echo esc_html( $p->get_name() ); ?>
                                <?php if ( $is_current ) : ?><span class="wsb-bt__tag"><?php echo esc_html( $s['this_item_text'] ); ?></span><?php endif; ?>
                            </p>
                        </div>
                        <span class="wsb-bt__price"><?php echo wp_kses_post( $p->get_price_html() ); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php else : // MERCADOLIBRE / default: clean horizontal cards, no checkbox ?>
            <div class="wsb-bt__row">
                <?php foreach ( $all_products as $i => $p ) :
                    $is_current = $p->get_id() === $product->get_id();
                ?>
                    <?php if ( $i > 0 ) : ?><span class="wsb-bt__plus">+</span><?php endif; ?>
                    <div class="wsb-bt__card<?php echo $is_current ? ' wsb-bt__card--current' : ''; ?>"
                         <?php if ( $is_current && $p->is_type( 'variable' ) ) echo 'data-wsb-bt-variable="1"'; ?>
                         data-wsb-bt-product-id="<?php echo esc_attr( $p->get_id() ); ?>"
                         data-wsb-bt-price="<?php echo esc_attr( $p->get_price() ); ?>">
                        <div class="wsb-bt__img"><?php echo $p->get_image( 'woocommerce_thumbnail' ); // phpcs:ignore ?></div>
                        <p class="wsb-bt__name"><?php echo esc_html( $p->get_name() ); ?></p>
                        <span class="wsb-bt__price"><?php echo wp_kses_post( $p->get_price_html() ); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div class="wsb-bt__footer">
                <div class="wsb-bt__total">
                    <span class="wsb-bt__total-label"><?php echo esc_html( $s['total_text'] ); ?></span>
                    <span class="wsb-bt__total-amount" data-wsb-bt-total><?php echo wp_kses_post( wc_price( $final_total ) ); ?></span>
                    <?php if ( $discount > 0 ) : ?>
                    <span class="wsb-bt__save"><?php echo esc_html( $save_text ); ?></span>
                    <?php endif; ?>
                </div>
                <p class="wsb-bt__note" data-wsb-bt-note hidden><?php esc_html_e( 'Choose the product options above first.', 'wsb-pro' ); ?></p>
                <button type="button" class="wsb-bt__btn" data-wsb-bt-add
                    data-wsb-bt-nonce="<?php echo esc_attr( wp_create_nonce( 'wsb_bt_add' ) ); ?>"
                    data-wsb-bt-adding="<?php echo esc_attr( $s['adding_text'] ); ?>"
                    data-wsb-bt-added="<?php echo esc_attr( $s['added_text'] ); ?>">
                    <?php echo esc_html( $s['button_text'] ); ?>
                </button>
            </div>
        </div>
        <?php
    }

    public function get_ajax_data( $product ): array { return array(); }
    public function is_critical(): bool { return false; }

    private function get_suggestion_products( $product, array $s ): array {
        $max = absint( $s['max_products'] );
        $pid = $product->get_id();

        // Manual.
        $manual = $s['manual_product_ids'] ?? '';
        if ( ! empty( $manual ) ) {
            $ids = array_diff( array_map( 'absint', array_filter( explode( ',', $manual ) ) ), array( $pid ) );
            $ids = array_slice( $ids, 0, $max );
            self::prime_products( $ids );
            $out = array();
            foreach ( $ids as $id ) {
                $p = wc_get_product( $id );
                if ( self::can_bundle( $p ) ) $out[] = $p;
            }
            if ( ! empty( $out ) ) return $out;
        }

        // Co-purchased.
        $co = $this->get_copurchased( $pid, $max, absint( $s['analysis_period'] ) );
        self::prime_products( $co );
        $out = array();
        foreach ( $co as $id ) {
            $p = wc_get_product( $id );
            if ( self::can_bundle( $p ) ) $out[] = $p;
        }
        if ( ! empty( $out ) ) return $out;

        // Cross-sells.
        $cross = array_slice( $product->get_cross_sell_ids(), 0, $max );
        self::prime_products( $cross );
        $out = array();
        foreach ( $cross as $id ) {
            $p = wc_get_product( $id );
            if ( self::can_bundle( $p ) ) $out[] = $p;
        }
        if ( ! empty( $out ) ) return $out;

        // Related products — only if explicitly enabled (disabled by default).
        if ( ! empty( $s['show_related'] ) ) {
            $related = wc_get_related_products( $pid, $max );
            self::prime_products( $related );
            $out = array();
            foreach ( $related as $id ) {
                $p = wc_get_product( $id );
                if ( self::can_bundle( $p ) ) $out[] = $p;
            }
            return $out;
        }

        return array();
    }

    /**
     * Whether a suggestion can be added with one click: visible, purchasable,
     * in stock and addable through WooCommerce's AJAX endpoint (simple
     * products — a variable one needs options chosen first).
     */
    private static function can_bundle( $p ): bool {
        return $p instanceof WC_Product
            && $p->is_visible()
            && $p->is_purchasable()
            && $p->is_in_stock()
            && $p->supports( 'ajax_add_to_cart' );
    }

    private function get_copurchased( int $pid, int $max, int $days ): array {
        $key = 'wsb_bt_' . $pid . '_' . $days;
        $cached = get_transient( $key );
        if ( false !== $cached ) return array_slice( $cached, 0, $max );

        $after = gmdate( 'Y-m-d', strtotime( "-{$days} days" ) );
        $orders = wc_get_orders( array(
            'status' => array( 'wc-completed', 'wc-processing' ),
            'date_after' => $after, 'limit' => 200, 'return' => 'ids',
        ) );

        $co = array();
        foreach ( $orders as $oid ) {
            $order = wc_get_order( $oid );
            if ( ! $order ) continue;
            $pids = array();
            foreach ( $order->get_items() as $item ) $pids[] = $item->get_product_id();
            if ( ! in_array( $pid, $pids, true ) ) continue;
            foreach ( $pids as $p ) {
                if ( $p !== $pid ) $co[ $p ] = ( $co[ $p ] ?? 0 ) + 1;
            }
        }
        arsort( $co );
        $result = array_keys( $co );
        set_transient( $key, $result, 6 * HOUR_IN_SECONDS );
        return array_slice( $result, 0, $max );
    }

    /**
     * Warm post, meta and term caches for a set of product IDs.
     *
     * wc_get_product() on a cold cache costs several queries per product.
     * Priming the whole candidate list first collapses that into a handful
     * of queries regardless of how many products are suggested.
     *
     * @param array $ids Product IDs.
     */
    private static function prime_products( array $ids ): void {
        $ids = array_values( array_filter( array_map( 'absint', $ids ) ) );
        if ( empty( $ids ) ) {
            return;
        }
        _prime_post_caches( $ids, false, true );
    }
}
