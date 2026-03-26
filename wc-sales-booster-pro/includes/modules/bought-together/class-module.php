<?php
/**
 * Bought Together Module
 *
 * Amazon-style "Frequently Bought Together" with checkboxes.
 * Queries co-purchased products from WooCommerce orders,
 * falls back to manual products or cross-sells.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Bought_Together {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'bought_together';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'max_products'     => 3,
        'analysis_period'  => '90 days',
        'discount_percent' => 0,
        'layout'           => 'horizontal', // horizontal | vertical
        'manual_products'  => array(),
        'button_text'      => '',
        'colors'           => array(
            'background' => '#ffffff',
            'border'     => '#e2e8f0',
            'accent'     => '#10b981',
            'text'       => '#1e293b',
            'price'      => '#ef4444',
        ),
    );

    /**
     * Get co-purchased product IDs from real WooCommerce orders.
     *
     * @param int    $product_id     The current product ID.
     * @param int    $max            Maximum products to return.
     * @param string $period         Analysis period (e.g., '90 days').
     * @return int[] Array of product IDs ordered by co-purchase frequency.
     */
    private function get_copurchased_products( $product_id, $max, $period ) {
        $transient_key = 'wsb_bt_' . $product_id . '_' . md5( $period );
        $cached        = get_transient( $transient_key );

        if ( false !== $cached ) {
            return array_slice( $cached, 0, $max );
        }

        $date_after = gmdate( 'Y-m-d', strtotime( '-' . $period ) );

        $orders = wc_get_orders( array(
            'status'     => array( 'wc-completed', 'wc-processing' ),
            'date_after' => $date_after,
            'limit'      => 200,
            'return'     => 'ids',
        ) );

        $co_products = array();

        foreach ( $orders as $order_id ) {
            $order = wc_get_order( $order_id );
            if ( ! $order ) {
                continue;
            }

            $order_product_ids = array();
            foreach ( $order->get_items() as $item ) {
                $order_product_ids[] = $item->get_product_id();
            }

            if ( ! in_array( $product_id, $order_product_ids, true ) ) {
                continue;
            }

            foreach ( $order_product_ids as $pid ) {
                if ( $pid === $product_id ) {
                    continue;
                }
                if ( ! isset( $co_products[ $pid ] ) ) {
                    $co_products[ $pid ] = 0;
                }
                $co_products[ $pid ]++;
            }
        }

        arsort( $co_products );
        $result = array_keys( $co_products );

        set_transient( $transient_key, $result, 6 * HOUR_IN_SECONDS );

        return array_slice( $result, 0, $max );
    }

    /**
     * Get the products to display alongside the current product.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration.
     * @return WC_Product[] Array of product objects.
     */
    private function get_suggestion_products( $product, $config ) {
        $max        = absint( $config['max_products'] );
        $product_id = $product->get_id();

        // Try manual products first.
        if ( ! empty( $config['manual_products'] ) ) {
            $ids      = array_map( 'absint', $config['manual_products'] );
            $ids      = array_diff( $ids, array( $product_id ) );
            $products = array();
            foreach ( array_slice( $ids, 0, $max ) as $pid ) {
                $p = wc_get_product( $pid );
                if ( $p && $p->is_visible() ) {
                    $products[] = $p;
                }
            }
            if ( ! empty( $products ) ) {
                return $products;
            }
        }

        // Try co-purchased products from order data.
        $co_ids   = $this->get_copurchased_products( $product_id, $max, $config['analysis_period'] );
        $products = array();
        foreach ( $co_ids as $pid ) {
            $p = wc_get_product( $pid );
            if ( $p && $p->is_visible() && $p->is_in_stock() ) {
                $products[] = $p;
            }
        }
        if ( ! empty( $products ) ) {
            return $products;
        }

        // Fallback to cross-sells.
        $cross_ids = $product->get_cross_sell_ids();
        $products  = array();
        foreach ( array_slice( $cross_ids, 0, $max ) as $pid ) {
            $p = wc_get_product( $pid );
            if ( $p && $p->is_visible() && $p->is_in_stock() ) {
                $products[] = $p;
            }
        }

        return $products;
    }

    /**
     * Render the Bought Together section on the frontend.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration merged with defaults.
     */
    public function render( $product, $config ) {
        $config = wp_parse_args( $config, $this->defaults );

        $suggestions = $this->get_suggestion_products( $product, $config );

        if ( empty( $suggestions ) ) {
            return;
        }

        $colors = wp_parse_args(
            isset( $config['colors'] ) ? $config['colors'] : array(),
            $this->defaults['colors']
        );

        $discount     = floatval( $config['discount_percent'] );
        $layout       = esc_attr( $config['layout'] );
        $button_text  = ! empty( $config['button_text'] )
            ? $config['button_text']
            : __( 'Add all to cart', 'wsb-pro' );

        $all_products   = array_merge( array( $product ), $suggestions );
        $total          = 0.0;

        foreach ( $all_products as $p ) {
            $total += floatval( $p->get_price() );
        }

        $discount_amount = $discount > 0 ? $total * ( $discount / 100 ) : 0;
        $final_total     = $total - $discount_amount;

        $inline_style = sprintf(
            '--wsb-bt-bg:%s;--wsb-bt-border:%s;--wsb-bt-accent:%s;--wsb-bt-text:%s;--wsb-bt-price:%s;',
            esc_attr( $colors['background'] ),
            esc_attr( $colors['border'] ),
            esc_attr( $colors['accent'] ),
            esc_attr( $colors['text'] ),
            esc_attr( $colors['price'] )
        );

        ?>
        <div class="wsb-bought-together wsb-bought-together--<?php echo $layout; ?>"
             data-wsb-module="bought_together"
             data-wsb-bt-discount="<?php echo esc_attr( $discount ); ?>"
             style="<?php echo $inline_style; ?>">

            <h3 class="wsb-bought-together__title">
                <?php esc_html_e( 'Frequently Bought Together', 'wsb-pro' ); ?>
            </h3>

            <div class="wsb-bought-together__products">
                <?php foreach ( $all_products as $index => $p ) :
                    $is_current = ( $p->get_id() === $product->get_id() );
                    $price      = floatval( $p->get_price() );
                    $thumb      = $p->get_image( 'woocommerce_thumbnail', array( 'class' => 'wsb-bought-together__image' ) );
                ?>

                <?php if ( $index > 0 ) : ?>
                <span class="wsb-bought-together__plus" aria-hidden="true">+</span>
                <?php endif; ?>

                <div class="wsb-bought-together__product<?php echo $is_current ? ' wsb-bought-together__product--current' : ''; ?>"
                     data-wsb-bt-product-id="<?php echo esc_attr( $p->get_id() ); ?>"
                     data-wsb-bt-price="<?php echo esc_attr( $price ); ?>">

                    <label class="wsb-bought-together__check-label">
                        <input type="checkbox"
                               class="wsb-bought-together__checkbox"
                               data-wsb-bt-check
                               <?php checked( true ); ?>
                               <?php if ( $is_current ) : ?>disabled<?php endif; ?>>
                        <span class="wsb-bought-together__check-mark"></span>
                    </label>

                    <div class="wsb-bought-together__thumb">
                        <?php echo $thumb; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </div>

                    <p class="wsb-bought-together__name">
                        <?php echo esc_html( $p->get_name() ); ?>
                        <?php if ( $is_current ) : ?>
                            <span class="wsb-bought-together__current-tag">
                                <?php esc_html_e( 'This item', 'wsb-pro' ); ?>
                            </span>
                        <?php endif; ?>
                    </p>

                    <span class="wsb-bought-together__price">
                        <?php echo wp_kses_post( $p->get_price_html() ); ?>
                    </span>
                </div>

                <?php endforeach; ?>
            </div>

            <div class="wsb-bought-together__summary">
                <div class="wsb-bought-together__total">
                    <span class="wsb-bought-together__total-label">
                        <?php esc_html_e( 'Total:', 'wsb-pro' ); ?>
                    </span>
                    <span class="wsb-bought-together__total-amount"
                          data-wsb-bt-total>
                        <?php echo wp_kses_post( wc_price( $final_total ) ); ?>
                    </span>
                    <?php if ( $discount > 0 ) : ?>
                    <span class="wsb-bought-together__discount-badge">
                        <?php
                        /* translators: %s: discount percentage */
                        printf( esc_html__( 'Save %s%%', 'wsb-pro' ), esc_html( $discount ) );
                        ?>
                    </span>
                    <?php endif; ?>
                </div>

                <button type="button"
                        class="wsb-bought-together__add-btn"
                        data-wsb-bt-add
                        data-wsb-bt-nonce="<?php echo esc_attr( wp_create_nonce( 'wsb_bt_add' ) ); ?>">
                    <?php echo esc_html( $button_text ); ?>
                </button>
            </div>
        </div>
        <?php
    }

    /**
     * Get dynamic AJAX data for this module.
     *
     * @param WC_Product $product The current product.
     * @return array
     */
    public function get_ajax_data( $product ) {
        return array();
    }

    /**
     * Whether this module's CSS is critical (above the fold).
     *
     * @return bool
     */
    public function is_critical() {
        return false;
    }
}
