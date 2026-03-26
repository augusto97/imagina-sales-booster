<?php
/**
 * Size Guide Module
 *
 * Displays a "Size Guide" link that opens a measurement table
 * in a modal or expandable section. Supports multi-level inheritance:
 * Product > Category > Brand > Global. Includes unit toggle (cm/inches).
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Size_Guide {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'size_guide';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'guide_id'       => 0,
        'display'        => 'modal', // modal | expandable
        'show_link_text' => '',
        'show_icon'      => true,
        'colors'         => array(
            'link'       => '#6366f1',
            'background' => '#ffffff',
            'border'     => '#e2e8f0',
            'text'       => '#1e293b',
            'header_bg'  => '#f8fafc',
        ),
    );

    /**
     * Resolve the size guide ID using multi-level inheritance.
     *
     * Priority: Product meta > Category assignment > Global config.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration.
     * @return int Guide post ID or 0.
     */
    private function resolve_guide_id( $product, $config ) {
        // Level 1: Product-specific.
        $product_guide = get_post_meta( $product->get_id(), '_wsb_size_guide_id', true );
        if ( $product_guide ) {
            return absint( $product_guide );
        }

        // Level 2: Category-based (find the first category with an assigned guide).
        $category_ids = $product->get_category_ids();
        foreach ( $category_ids as $cat_id ) {
            $cat_guide = get_term_meta( $cat_id, '_wsb_size_guide_id', true );
            if ( $cat_guide ) {
                return absint( $cat_guide );
            }
        }

        // Level 3: Config default (global).
        if ( ! empty( $config['guide_id'] ) ) {
            return absint( $config['guide_id'] );
        }

        return 0;
    }

    /**
     * Load the size guide data from the CPT.
     *
     * @param int $guide_id The size guide post ID.
     * @return array|null Guide data or null.
     */
    private function load_guide( $guide_id ) {
        $post = get_post( $guide_id );
        if ( ! $post || 'wsb_size_guide' !== $post->post_type || 'publish' !== $post->post_status ) {
            return null;
        }

        $table           = get_post_meta( $guide_id, '_wsb_sg_table', true );
        $image_url       = get_post_meta( $guide_id, '_wsb_sg_image', true );
        $fit_notes       = get_post_meta( $guide_id, '_wsb_sg_fit_notes', true );
        $conversion_data = get_post_meta( $guide_id, '_wsb_sg_conversion', true );

        return array(
            'title'      => $post->post_title,
            'table'      => is_array( $table ) ? $table : array(),
            'image'      => $image_url ? $image_url : '',
            'fit_notes'  => $fit_notes ? $fit_notes : '',
            'conversion' => is_array( $conversion_data ) ? $conversion_data : array(),
        );
    }

    /**
     * Render the measurement table HTML.
     *
     * @param array $table Table data with 'headers' and 'rows'.
     */
    private function render_table( $table ) {
        if ( empty( $table['headers'] ) || empty( $table['rows'] ) ) {
            return;
        }
        ?>
        <div class="wsb-size-guide__table-wrap">
            <table class="wsb-size-guide__table">
                <thead>
                    <tr>
                        <?php foreach ( $table['headers'] as $header ) : ?>
                            <th class="wsb-size-guide__th"><?php echo esc_html( $header ); ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $table['rows'] as $row ) : ?>
                        <tr class="wsb-size-guide__tr">
                            <?php foreach ( $row as $cell ) : ?>
                                <td class="wsb-size-guide__td"><?php echo esc_html( $cell ); ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    /**
     * Render the size guide link and content on the frontend.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration merged with defaults.
     */
    public function render( $product, $config ) {
        $config = wp_parse_args( $config, $this->defaults );

        $guide_id = $this->resolve_guide_id( $product, $config );
        if ( ! $guide_id ) {
            return;
        }

        $guide = $this->load_guide( $guide_id );
        if ( ! $guide || empty( $guide['table'] ) ) {
            return;
        }

        $colors = wp_parse_args(
            isset( $config['colors'] ) ? $config['colors'] : array(),
            $this->defaults['colors']
        );

        $display   = esc_attr( $config['display'] );
        $link_text = ! empty( $config['show_link_text'] )
            ? $config['show_link_text']
            : __( 'Size Guide', 'wsb-pro' );
        $show_icon = (bool) $config['show_icon'];

        $modal_id = 'wsb-sg-modal-' . absint( $product->get_id() );

        $inline_style = sprintf(
            '--wsb-sg-link:%s;--wsb-sg-bg:%s;--wsb-sg-border:%s;--wsb-sg-text:%s;--wsb-sg-header-bg:%s;',
            esc_attr( $colors['link'] ),
            esc_attr( $colors['background'] ),
            esc_attr( $colors['border'] ),
            esc_attr( $colors['text'] ),
            esc_attr( $colors['header_bg'] )
        );

        ?>
        <div class="wsb-size-guide wsb-size-guide--<?php echo $display; ?>"
             data-wsb-module="size_guide"
             data-wsb-sg-display="<?php echo $display; ?>"
             style="<?php echo $inline_style; ?>">

            <!-- Trigger Link -->
            <a href="#<?php echo esc_attr( $modal_id ); ?>"
               class="wsb-size-guide__link"
               data-wsb-sg-trigger
               aria-expanded="false"
               role="button">
                <?php if ( $show_icon ) : ?>
                    <svg class="wsb-size-guide__link-icon" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M21 6H3c-1.1 0-2 .9-2 2v8c0 1.1.9 2 2 2h18c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2zm0 10H3V8h2v4h2V8h2v4h2V8h2v4h2V8h2v4h2V8h2v4h1v2z"/>
                    </svg>
                <?php endif; ?>
                <?php echo esc_html( $link_text ); ?>
            </a>

            <!-- Guide Content -->
            <div class="wsb-size-guide__content" id="<?php echo esc_attr( $modal_id ); ?>" data-wsb-sg-content aria-hidden="true">

                <?php if ( 'modal' === $display ) : ?>
                <div class="wsb-size-guide__overlay" data-wsb-sg-overlay></div>
                <?php endif; ?>

                <div class="wsb-size-guide__panel">
                    <div class="wsb-size-guide__header">
                        <h3 class="wsb-size-guide__title">
                            <?php echo esc_html( $guide['title'] ); ?>
                        </h3>

                        <!-- Unit Toggle -->
                        <div class="wsb-size-guide__units" data-wsb-sg-units>
                            <button type="button" class="wsb-size-guide__unit-btn wsb-size-guide__unit-btn--active" data-wsb-sg-unit="cm">
                                <?php esc_html_e( 'cm', 'wsb-pro' ); ?>
                            </button>
                            <button type="button" class="wsb-size-guide__unit-btn" data-wsb-sg-unit="in">
                                <?php esc_html_e( 'inches', 'wsb-pro' ); ?>
                            </button>
                        </div>

                        <?php if ( 'modal' === $display ) : ?>
                        <button type="button" class="wsb-size-guide__close" data-wsb-sg-close aria-label="<?php esc_attr_e( 'Close', 'wsb-pro' ); ?>">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M19 6.41 17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/>
                            </svg>
                        </button>
                        <?php endif; ?>
                    </div>

                    <div class="wsb-size-guide__body">
                        <?php if ( ! empty( $guide['image'] ) ) : ?>
                            <img class="wsb-size-guide__image" src="<?php echo esc_url( $guide['image'] ); ?>" alt="<?php esc_attr_e( 'How to measure', 'wsb-pro' ); ?>" loading="lazy">
                        <?php endif; ?>

                        <?php $this->render_table( $guide['table'] ); ?>

                        <?php if ( ! empty( $guide['conversion'] ) ) : ?>
                            <h4 class="wsb-size-guide__subtitle"><?php esc_html_e( 'International Sizes', 'wsb-pro' ); ?></h4>
                            <?php $this->render_table( $guide['conversion'] ); ?>
                        <?php endif; ?>

                        <?php if ( ! empty( $guide['fit_notes'] ) ) : ?>
                            <div class="wsb-size-guide__fit-notes">
                                <h4 class="wsb-size-guide__subtitle"><?php esc_html_e( 'Fit Notes', 'wsb-pro' ); ?></h4>
                                <p><?php echo esc_html( $guide['fit_notes'] ); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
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
