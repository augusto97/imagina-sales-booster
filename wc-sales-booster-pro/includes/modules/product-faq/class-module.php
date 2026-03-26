<?php
/**
 * Product FAQ Module
 *
 * Accordion FAQ section with 3-level merge: Product-specific + Category + Global.
 * Deduplicates by question text and outputs FAQPage JSON-LD schema for SEO.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Product_Faq {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'product_faq';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'max_visible'     => 5,
        'show_more_text'  => 'View all questions',
        'show_less_text'  => 'Show fewer questions',
        'accordion_style' => 'simple',    // simple | bordered | card
        'multi_open'      => false,
        'generate_schema' => true,
        'display_mode'    => 'section',   // section | tab
        'colors'          => array(
            'background'    => '#ffffff',
            'text'          => '#1e293b',
            'question'      => '#111827',
            'border'        => '#E5E7EB',
            'icon'          => '#6B7280',
            'hover'         => '#F9FAFB',
            'accent'        => '#4F46E5',
        ),
    );

    /**
     * Render the FAQ accordion on the frontend.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration merged with defaults.
     */
    public function render( $product, $config ) {
        $config = wp_parse_args( $config, $this->defaults );

        $colors = wp_parse_args(
            isset( $config['colors'] ) ? $config['colors'] : array(),
            $this->defaults['colors']
        );

        $faqs = $this->collect_faqs( $product );

        if ( empty( $faqs ) ) {
            return;
        }

        $max_visible    = absint( $config['max_visible'] );
        $accordion_style = in_array( $config['accordion_style'], array( 'simple', 'bordered', 'card' ), true )
            ? $config['accordion_style']
            : 'simple';
        $multi_open     = (bool) $config['multi_open'];
        $total          = count( $faqs );
        $has_more       = $max_visible > 0 && $total > $max_visible;

        $inline_style = sprintf(
            '--wsb-faq-bg:%s;--wsb-faq-text:%s;--wsb-faq-question:%s;--wsb-faq-border:%s;--wsb-faq-icon:%s;--wsb-faq-hover:%s;--wsb-faq-accent:%s;',
            esc_attr( $colors['background'] ),
            esc_attr( $colors['text'] ),
            esc_attr( $colors['question'] ),
            esc_attr( $colors['border'] ),
            esc_attr( $colors['icon'] ),
            esc_attr( $colors['hover'] ),
            esc_attr( $colors['accent'] )
        );

        ?>
        <div class="wsb-product-faq wsb-product-faq--<?php echo esc_attr( $accordion_style ); ?>"
             data-wsb-module="product_faq"
             data-wsb-product-faq
             data-wsb-faq-multi="<?php echo $multi_open ? '1' : '0'; ?>"
             data-wsb-faq-max="<?php echo esc_attr( $max_visible ); ?>"
             data-product-id="<?php echo esc_attr( $product->get_id() ); ?>"
             style="<?php echo $inline_style; ?>"
             role="region"
             aria-label="<?php esc_attr_e( 'Frequently asked questions', 'wsb-pro' ); ?>">

            <h3 class="wsb-product-faq__title">
                <?php esc_html_e( 'Frequently Asked Questions', 'wsb-pro' ); ?>
            </h3>

            <div class="wsb-product-faq__list" role="list">
                <?php foreach ( $faqs as $index => $faq ) :
                    $hidden_class = ( $has_more && $index >= $max_visible )
                        ? ' wsb-product-faq__item--hidden'
                        : '';
                    $item_id = 'wsb-faq-' . esc_attr( $product->get_id() ) . '-' . $index;
                    ?>
                    <div class="wsb-product-faq__item<?php echo esc_attr( $hidden_class ); ?>"
                         role="listitem"
                         data-wsb-faq-item>

                        <button class="wsb-product-faq__question"
                                type="button"
                                data-wsb-faq-toggle
                                aria-expanded="false"
                                aria-controls="<?php echo esc_attr( $item_id ); ?>">
                            <span class="wsb-product-faq__question-text">
                                <?php echo esc_html( $faq['question'] ); ?>
                            </span>
                            <span class="wsb-product-faq__icon" aria-hidden="true">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="12" y1="5" x2="12" y2="19"/>
                                    <line x1="5" y1="12" x2="19" y2="12"/>
                                </svg>
                            </span>
                        </button>

                        <div class="wsb-product-faq__answer"
                             id="<?php echo esc_attr( $item_id ); ?>"
                             data-wsb-faq-answer
                             role="region"
                             aria-hidden="true">
                            <div class="wsb-product-faq__answer-inner">
                                <?php echo wp_kses_post( $faq['answer'] ); ?>
                            </div>
                        </div>

                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ( $has_more ) : ?>
                <button class="wsb-product-faq__show-more"
                        type="button"
                        data-wsb-faq-show-more
                        data-show-text="<?php echo esc_attr( $config['show_more_text'] ); ?>"
                        data-hide-text="<?php echo esc_attr( $config['show_less_text'] ); ?>">
                    <?php echo esc_html( $config['show_more_text'] ); ?>
                    <span class="wsb-product-faq__show-more-count">
                        <?php
                        /* translators: %d: number of additional questions */
                        printf( esc_html__( '(%d more)', 'wsb-pro' ), $total - $max_visible );
                        ?>
                    </span>
                </button>
            <?php endif; ?>

        </div>
        <?php

        // Output JSON-LD schema.
        if ( $config['generate_schema'] ) {
            $this->render_schema( $faqs );
        }
    }

    /**
     * Get dynamic AJAX data for this module.
     *
     * @param WC_Product $product The current product.
     * @return array
     */
    public function get_ajax_data( $product ) {
        $faqs = $this->collect_faqs( $product );

        return array(
            'count' => count( $faqs ),
        );
    }

    /**
     * Whether this module's CSS is critical (above the fold).
     *
     * @return bool
     */
    public function is_critical() {
        return false;
    }

    /**
     * Collect and merge FAQs from 3 levels, deduplicating by question text.
     *
     * Priority order: Product-specific first, then Category, then Global.
     * Later duplicates (by normalised question text) are discarded.
     *
     * @param WC_Product $product The current product.
     * @return array Array of [ 'question' => string, 'answer' => string ].
     */
    private function collect_faqs( $product ) {
        $all_faqs   = array();
        $seen_keys  = array();

        // Level 1: Product-specific FAQ sets.
        $product_faq_ids = get_post_meta( $product->get_id(), '_wsb_faq_sets', true );
        if ( ! empty( $product_faq_ids ) && is_array( $product_faq_ids ) ) {
            foreach ( $product_faq_ids as $faq_id ) {
                $this->merge_faq_set( absint( $faq_id ), $all_faqs, $seen_keys );
            }
        }

        // Level 2: Category FAQ sets.
        $category_ids = $product->get_category_ids();
        if ( ! empty( $category_ids ) ) {
            foreach ( $category_ids as $cat_id ) {
                $cat_faq_ids = get_term_meta( $cat_id, '_wsb_faq_sets', true );
                if ( ! empty( $cat_faq_ids ) && is_array( $cat_faq_ids ) ) {
                    foreach ( $cat_faq_ids as $faq_id ) {
                        $this->merge_faq_set( absint( $faq_id ), $all_faqs, $seen_keys );
                    }
                }
            }
        }

        // Level 3: Global FAQ sets (assigned to no specific product or category).
        $global_faq_ids = get_option( 'wsb_global_faq_sets', array() );
        if ( ! empty( $global_faq_ids ) && is_array( $global_faq_ids ) ) {
            foreach ( $global_faq_ids as $faq_id ) {
                $this->merge_faq_set( absint( $faq_id ), $all_faqs, $seen_keys );
            }
        }

        return $all_faqs;
    }

    /**
     * Merge a single FAQ set (wsb_faq_set CPT) into the collected array.
     *
     * @param int   $faq_set_id FAQ set post ID.
     * @param array &$all_faqs  Collected FAQs (modified by reference).
     * @param array &$seen_keys Normalised question keys already seen.
     */
    private function merge_faq_set( $faq_set_id, &$all_faqs, &$seen_keys ) {
        $faq_set = get_post( $faq_set_id );
        if ( ! $faq_set || 'wsb_faq_set' !== $faq_set->post_type || 'publish' !== $faq_set->post_status ) {
            return;
        }

        $items = get_post_meta( $faq_set_id, '_wsb_faq_items', true );
        if ( empty( $items ) || ! is_array( $items ) ) {
            return;
        }

        foreach ( $items as $item ) {
            if ( empty( $item['question'] ) || empty( $item['answer'] ) ) {
                continue;
            }

            $key = $this->normalise_question( $item['question'] );
            if ( isset( $seen_keys[ $key ] ) ) {
                continue;
            }

            $seen_keys[ $key ] = true;
            $all_faqs[] = array(
                'question' => sanitize_text_field( $item['question'] ),
                'answer'   => wp_kses_post( $item['answer'] ),
            );
        }
    }

    /**
     * Normalise a question string for deduplication.
     *
     * @param string $question The question text.
     * @return string Normalised key.
     */
    private function normalise_question( $question ) {
        $question = strtolower( trim( $question ) );
        $question = preg_replace( '/[^a-z0-9\s]/', '', $question );
        $question = preg_replace( '/\s+/', ' ', $question );
        return $question;
    }

    /**
     * Output FAQPage JSON-LD schema markup.
     *
     * @param array $faqs Array of FAQ items.
     */
    private function render_schema( $faqs ) {
        if ( empty( $faqs ) ) {
            return;
        }

        $entities = array();
        foreach ( $faqs as $faq ) {
            $entities[] = array(
                '@type'          => 'Question',
                'name'           => $faq['question'],
                'acceptedAnswer' => array(
                    '@type' => 'Answer',
                    'text'  => wp_strip_all_tags( $faq['answer'] ),
                ),
            );
        }

        $schema = array(
            '@context'   => 'https://schema.org',
            '@type'      => 'FAQPage',
            'mainEntity' => $entities,
        );

        ?>
        <script type="application/ld+json"><?php echo wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
        <?php
    }
}
