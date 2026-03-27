<?php
/**
 * Bought Together Module
 *
 * Amazon-style "Frequently Bought Together" with checkboxes.
 * Reads from $config['settings'] and $config['design'].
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
            'manual_product_ids' => '',
            'show_checkbox'      => true,
            'show_price'         => true,
            'show_image'         => true,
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
        if ( empty( $suggestions ) ) {
            return;
        }

        $discount     = floatval( $s['discount_percent'] );
        $all_products = array_merge( array( $product ), $suggestions );
        $total        = 0.0;

        foreach ( $all_products as $p ) {
            $total += floatval( $p->get_price() );
        }

        $discount_amount = $discount > 0 ? $total * ( $discount / 100 ) : 0;
        $final_total     = $total - $discount_amount;
        $save_text       = str_replace( '{percent}', $discount, $s['save_text'] );

        $layout_class = 'wsb-bought-together--' . sanitize_html_class( $d['layout'] );
        $style_class  = 'default' !== $d['style'] ? 'wsb-bought-together--style-' . sanitize_html_class( $d['style'] ) : '';
        $size_class   = 'wsb-bought-together--size-' . sanitize_html_class( $s['size'] );
        $width_css    = 'auto' === $s['width'] ? '' : ( 'full' === $s['width'] ? 'width:100%;' : 'max-width:' . esc_attr( $s['width'] ) . ';' );

        $css = sprintf(
            '--wsb-bt-bg:%s;--wsb-bt-border:%s;--wsb-bt-accent:%s;--wsb-bt-text:%s;--wsb-bt-price:%s;--wsb-bt-btn-bg:%s;--wsb-bt-btn-text:%s;border-radius:%spx;padding:%s;margin-top:%dpx;margin-bottom:%dpx;%s',
            esc_attr( $d['bg_color'] ),
            esc_attr( $d['border_color'] ),
            esc_attr( $d['accent_color'] ),
            esc_attr( $d['text_color'] ),
            esc_attr( $d['price_color'] ),
            esc_attr( $d['btn_bg'] ),
            esc_attr( $d['btn_text'] ),
            absint( $d['border_radius'] ),
            esc_attr( $d['padding'] ),
            absint( $s['margin_top'] ),
            absint( $s['margin_bottom'] ),
            $width_css
        );

        ?>
        <div class="wsb-bought-together <?php echo esc_attr( trim( $layout_class . ' ' . $style_class . ' ' . $size_class ) ); ?>"
             data-wsb-module="bought_together"
             data-wsb-bt-discount="<?php echo esc_attr( $discount ); ?>"
             style="<?php echo $css; ?>">

            <h3 class="wsb-bought-together__title"><?php echo esc_html( $s['section_title'] ); ?></h3>

            <div class="wsb-bought-together__products">
                <?php foreach ( $all_products as $index => $p ) :
                    $is_current = ( $p->get_id() === $product->get_id() );
                    $price      = floatval( $p->get_price() );
                ?>

                <?php if ( $index > 0 ) : ?>
                <span class="wsb-bought-together__plus" aria-hidden="true">+</span>
                <?php endif; ?>

                <div class="wsb-bought-together__product<?php echo $is_current ? ' wsb-bought-together__product--current' : ''; ?>"
                     data-wsb-bt-product-id="<?php echo esc_attr( $p->get_id() ); ?>"
                     data-wsb-bt-price="<?php echo esc_attr( $price ); ?>">

                    <?php if ( $s['show_checkbox'] ) : ?>
                    <label class="wsb-bought-together__check-label">
                        <input type="checkbox" class="wsb-bought-together__checkbox" data-wsb-bt-check
                            <?php checked( true ); ?> <?php if ( $is_current ) echo 'disabled'; ?>>
                    </label>
                    <?php endif; ?>

                    <?php if ( $s['show_image'] ) : ?>
                    <div class="wsb-bought-together__thumb">
                        <?php echo $p->get_image( 'woocommerce_thumbnail' ); // phpcs:ignore ?>
                    </div>
                    <?php endif; ?>

                    <div class="wsb-bought-together__info">
                        <p class="wsb-bought-together__name">
                            <?php echo esc_html( $p->get_name() ); ?>
                            <?php if ( $is_current ) : ?>
                                <span class="wsb-bought-together__current-tag"><?php echo esc_html( $s['this_item_text'] ); ?></span>
                            <?php endif; ?>
                        </p>
                        <?php if ( $s['show_price'] ) : ?>
                        <span class="wsb-bought-together__price"><?php echo wp_kses_post( $p->get_price_html() ); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="wsb-bought-together__summary">
                <div class="wsb-bought-together__total">
                    <span class="wsb-bought-together__total-label"><?php echo esc_html( $s['total_text'] ); ?></span>
                    <span class="wsb-bought-together__total-amount" data-wsb-bt-total>
                        <?php echo wp_kses_post( wc_price( $final_total ) ); ?>
                    </span>
                    <?php if ( $discount > 0 ) : ?>
                    <span class="wsb-bought-together__discount-badge"><?php echo esc_html( $save_text ); ?></span>
                    <?php endif; ?>
                </div>
                <button type="button" class="wsb-bought-together__add-btn" data-wsb-bt-add
                    data-wsb-bt-nonce="<?php echo esc_attr( wp_create_nonce( 'wsb_bt_add' ) ); ?>">
                    <?php echo esc_html( $s['button_text'] ); ?>
                </button>
            </div>
        </div>
        <?php
    }

    public function get_ajax_data( $product ): array {
        return array();
    }

    public function is_critical(): bool {
        return false;
    }

    private function get_suggestion_products( $product, array $s ): array {
        $max        = absint( $s['max_products'] );
        $product_id = $product->get_id();

        // Manual products first.
        $manual = $s['manual_product_ids'] ?? '';
        if ( ! empty( $manual ) ) {
            $ids      = array_map( 'absint', array_filter( explode( ',', $manual ) ) );
            $ids      = array_diff( $ids, array( $product_id ) );
            $products = array();
            foreach ( array_slice( $ids, 0, $max ) as $pid ) {
                $p = wc_get_product( $pid );
                if ( $p && $p->is_visible() ) $products[] = $p;
            }
            if ( ! empty( $products ) ) return $products;
        }

        // Co-purchased from orders.
        $co_ids   = $this->get_copurchased( $product_id, $max, absint( $s['analysis_period'] ) );
        $products = array();
        foreach ( $co_ids as $pid ) {
            $p = wc_get_product( $pid );
            if ( $p && $p->is_visible() && $p->is_in_stock() ) $products[] = $p;
        }
        if ( ! empty( $products ) ) return $products;

        // Fallback: cross-sells.
        $cross = $product->get_cross_sell_ids();
        $products = array();
        foreach ( array_slice( $cross, 0, $max ) as $pid ) {
            $p = wc_get_product( $pid );
            if ( $p && $p->is_visible() && $p->is_in_stock() ) $products[] = $p;
        }
        if ( ! empty( $products ) ) return $products;

        // Last fallback: related products.
        $related = wc_get_related_products( $product_id, $max );
        $products = array();
        foreach ( $related as $pid ) {
            $p = wc_get_product( $pid );
            if ( $p && $p->is_visible() ) $products[] = $p;
        }
        return $products;
    }

    private function get_copurchased( int $product_id, int $max, int $days ): array {
        $key    = 'wsb_bt_' . $product_id . '_' . $days;
        $cached = get_transient( $key );
        if ( false !== $cached ) return array_slice( $cached, 0, $max );

        $after  = gmdate( 'Y-m-d', strtotime( "-{$days} days" ) );
        $orders = wc_get_orders( array(
            'status'     => array( 'wc-completed', 'wc-processing' ),
            'date_after' => $after,
            'limit'      => 200,
            'return'     => 'ids',
        ) );

        $co = array();
        foreach ( $orders as $oid ) {
            $order = wc_get_order( $oid );
            if ( ! $order ) continue;
            $pids = array();
            foreach ( $order->get_items() as $item ) $pids[] = $item->get_product_id();
            if ( ! in_array( $product_id, $pids, true ) ) continue;
            foreach ( $pids as $pid ) {
                if ( $pid === $product_id ) continue;
                $co[ $pid ] = ( $co[ $pid ] ?? 0 ) + 1;
            }
        }

        arsort( $co );
        $result = array_keys( $co );
        set_transient( $key, $result, 6 * HOUR_IN_SECONDS );
        return array_slice( $result, 0, $max );
    }
}
