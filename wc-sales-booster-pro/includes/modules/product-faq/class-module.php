<?php
/**
 * Product FAQ Module
 *
 * Accordion FAQ with 3-level merge + inline FAQs from admin.
 * Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Product_Faq {

    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'section_title'    => __( 'Frequently Asked Questions', 'wsb-pro' ),
            'max_visible'      => 5,
            'show_more_text'   => __( 'View all questions', 'wsb-pro' ),
            'show_less_text'   => __( 'Show fewer questions', 'wsb-pro' ),
            'more_count_text'  => __( '({count} more)', 'wsb-pro' ),
            'multi_open'       => false,
            'generate_schema'  => true,
            // Inline FAQs (up to 6, for stores without CPTs).
            'faq1_q' => '', 'faq1_a' => '',
            'faq2_q' => '', 'faq2_a' => '',
            'faq3_q' => '', 'faq3_a' => '',
            'faq4_q' => '', 'faq4_a' => '',
            'faq5_q' => '', 'faq5_a' => '',
            'faq6_q' => '', 'faq6_a' => '',
            'size'             => 'medium',
            'width'            => 'auto',
            'margin_top'       => 16,
            'margin_bottom'    => 16,
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'           => 'simple',
            'bg_color'        => '#FFFFFF',
            'question_color'  => '#111827',
            'answer_color'    => '#4B5563',
            'border_color'    => '#E5E7EB',
            'hover_color'     => '#F9FAFB',
            'icon_color'      => '#6B7280',
            'border_radius'   => '8',
            'padding'         => '16px',
            'font_size'       => '14',
        ) );

        // Collect FAQs: inline first, then CPT-based.
        $faqs = $this->collect_inline_faqs( $s );
        $faqs = array_merge( $faqs, $this->collect_cpt_faqs( $product ) );

        if ( empty( $faqs ) ) return;

        $max_visible = absint( $s['max_visible'] );
        $total       = count( $faqs );
        $has_more    = $max_visible > 0 && $total > $max_visible;
        $more_text   = str_replace( '{count}', $total - $max_visible, $s['more_count_text'] );

        $style_class = 'wsb-faq--' . sanitize_html_class( $d['style'] );
        $size_class  = 'wsb-faq--size-' . sanitize_html_class( $s['size'] );
        $width_css   = 'auto' === $s['width'] ? '' : ( 'full' === $s['width'] ? 'width:100%;' : 'max-width:' . esc_attr( $s['width'] ) . ';' );

        $css = sprintf(
            '--wsb-faq-bg:%s;--wsb-faq-q:%s;--wsb-faq-a:%s;--wsb-faq-border:%s;--wsb-faq-hover:%s;--wsb-faq-icon:%s;border-radius:%spx;padding:%s;font-size:%spx;margin-top:%dpx;margin-bottom:%dpx;%s',
            esc_attr( $d['bg_color'] ), esc_attr( $d['question_color'] ),
            esc_attr( $d['answer_color'] ), esc_attr( $d['border_color'] ),
            esc_attr( $d['hover_color'] ), esc_attr( $d['icon_color'] ),
            absint( $d['border_radius'] ), esc_attr( $d['padding'] ),
            absint( $d['font_size'] ), absint( $s['margin_top'] ),
            absint( $s['margin_bottom'] ), $width_css
        );

        ?>
        <div class="wsb-faq <?php echo esc_attr( trim( "$style_class $size_class" ) ); ?>"
             data-wsb-module="product_faq"
             data-wsb-faq-multi="<?php echo $s['multi_open'] ? '1' : '0'; ?>"
             style="<?php echo $css; ?>">

            <?php if ( ! empty( $s['section_title'] ) ) : ?>
            <h3 class="wsb-faq__title"><?php echo esc_html( $s['section_title'] ); ?></h3>
            <?php endif; ?>

            <div class="wsb-faq__list">
                <?php foreach ( $faqs as $i => $faq ) :
                    $hidden = ( $has_more && $i >= $max_visible ) ? ' wsb-faq__item--hidden' : '';
                    $iid    = 'wsb-faq-' . $product->get_id() . '-' . $i;
                ?>
                <div class="wsb-faq__item<?php echo $hidden; ?>" data-wsb-faq-item>
                    <button class="wsb-faq__question" type="button" data-wsb-faq-toggle
                            aria-expanded="false" aria-controls="<?php echo esc_attr( $iid ); ?>">
                        <span><?php echo esc_html( $faq['question'] ); ?></span>
                        <span class="wsb-faq__icon" aria-hidden="true">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        </span>
                    </button>
                    <div class="wsb-faq__answer" id="<?php echo esc_attr( $iid ); ?>" data-wsb-faq-answer aria-hidden="true">
                        <div class="wsb-faq__answer-inner"><?php echo wp_kses_post( $faq['answer'] ); ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <?php if ( $has_more ) : ?>
            <button class="wsb-faq__show-more" type="button" data-wsb-faq-show-more
                    data-show-text="<?php echo esc_attr( $s['show_more_text'] ); ?>"
                    data-hide-text="<?php echo esc_attr( $s['show_less_text'] ); ?>">
                <?php echo esc_html( $s['show_more_text'] ); ?>
                <span class="wsb-faq__more-count"><?php echo esc_html( $more_text ); ?></span>
            </button>
            <?php endif; ?>
        </div>
        <?php

        if ( $s['generate_schema'] ) $this->render_schema( $faqs );
    }

    public function get_ajax_data( $product ): array { return array(); }
    public function is_critical(): bool { return false; }

    /**
     * Collect inline FAQs from admin settings (up to 6).
     */
    private function collect_inline_faqs( array $s ): array {
        $faqs = array();
        for ( $i = 1; $i <= 6; $i++ ) {
            $q = trim( $s[ "faq{$i}_q" ] ?? '' );
            $a = trim( $s[ "faq{$i}_a" ] ?? '' );
            if ( ! empty( $q ) && ! empty( $a ) ) {
                $faqs[] = array( 'question' => $q, 'answer' => $a );
            }
        }
        return $faqs;
    }

    /**
     * Collect FAQs from CPTs (3-level merge: product → category → global).
     */
    private function collect_cpt_faqs( $product ): array {
        $all  = array();
        $seen = array();

        // Product-specific.
        $pids = get_post_meta( $product->get_id(), '_wsb_faq_sets', true );
        if ( is_array( $pids ) ) {
            foreach ( $pids as $fid ) $this->merge_set( absint( $fid ), $all, $seen );
        }

        // Category.
        foreach ( $product->get_category_ids() as $cid ) {
            $cids = get_term_meta( $cid, '_wsb_faq_sets', true );
            if ( is_array( $cids ) ) {
                foreach ( $cids as $fid ) $this->merge_set( absint( $fid ), $all, $seen );
            }
        }

        // Global.
        $gids = get_option( 'wsb_global_faq_sets', array() );
        if ( is_array( $gids ) ) {
            foreach ( $gids as $fid ) $this->merge_set( absint( $fid ), $all, $seen );
        }

        return $all;
    }

    private function merge_set( int $fid, array &$all, array &$seen ): void {
        $post = get_post( $fid );
        if ( ! $post || 'wsb_faq_set' !== $post->post_type || 'publish' !== $post->post_status ) return;
        $items = get_post_meta( $fid, '_wsb_faq_items', true );
        if ( ! is_array( $items ) ) return;
        foreach ( $items as $item ) {
            if ( empty( $item['question'] ) || empty( $item['answer'] ) ) continue;
            $key = strtolower( preg_replace( '/[^a-z0-9\s]/', '', trim( $item['question'] ) ) );
            if ( isset( $seen[ $key ] ) ) continue;
            $seen[ $key ] = true;
            $all[] = array( 'question' => sanitize_text_field( $item['question'] ), 'answer' => wp_kses_post( $item['answer'] ) );
        }
    }

    private function render_schema( array $faqs ): void {
        $entities = array();
        foreach ( $faqs as $faq ) {
            $entities[] = array(
                '@type' => 'Question', 'name' => $faq['question'],
                'acceptedAnswer' => array( '@type' => 'Answer', 'text' => wp_strip_all_tags( $faq['answer'] ) ),
            );
        }
        echo '<script type="application/ld+json">' . wp_json_encode( array(
            '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $entities,
        ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>';
    }
}
