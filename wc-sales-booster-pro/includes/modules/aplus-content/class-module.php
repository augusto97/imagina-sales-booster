<?php
/**
 * A+ Content Module
 *
 * Rich content sections below product description, similar to Amazon A+ Content.
 * Loads section templates from the wsb_aplus_template CPT and renders them.
 * Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Aplus_Content {

    const MODULE_ID = 'aplus_content';

    private static $section_types = array(
        'hero_text', 'image_text', 'icon_grid_3col',
        'full_banner', 'spec_table', 'brand_story',
    );

    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'template_id'  => 0,
            'show_dividers' => true,
            'margin_top'    => 32,
            'margin_bottom' => 32,
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'bg_color'     => '#FFFFFF',
            'text_color'   => '#1E293B',
            'accent_color' => '#6366F1',
            'border_color' => '#E2E8F0',
        ) );

        $template_id = $this->get_template_id( $product, $s );
        if ( ! $template_id ) return;

        $sections = $this->load_template_sections( $template_id );
        if ( empty( $sections ) ) return;

        $css = sprintf(
            '--wsb-ap-bg:%s;--wsb-ap-text:%s;--wsb-ap-accent:%s;--wsb-ap-border:%s;margin-top:%dpx;margin-bottom:%dpx;',
            esc_attr( $d['bg_color'] ), esc_attr( $d['text_color'] ),
            esc_attr( $d['accent_color'] ), esc_attr( $d['border_color'] ),
            (int) $s['margin_top'], (int) $s['margin_bottom']
        );

        $divider_class = $s['show_dividers'] ? '' : ' wsb-aplus--no-dividers';

        ?>
        <div class="wsb-aplus<?php echo esc_attr( $divider_class ); ?>"
             data-wsb-module="aplus_content"
             style="<?php echo $css; ?>">
            <?php foreach ( $sections as $section ) :
                $this->render_section( $section );
            endforeach; ?>
        </div>
        <?php
    }

    public function get_ajax_data( $product ) {
        return array();
    }

    public function is_critical() {
        return false;
    }

    private function get_template_id( $product, $s ) {
        // Level 1: product meta override.
        $meta = get_post_meta( $product->get_id(), '_wsb_aplus_id', true );
        if ( $meta ) return absint( $meta );
        // Level 2: config.
        if ( ! empty( $s['template_id'] ) ) return absint( $s['template_id'] );
        return 0;
    }

    private function load_template_sections( $template_id ) {
        $post = get_post( $template_id );
        if ( ! $post || 'wsb_aplus_template' !== $post->post_type || 'publish' !== $post->post_status ) return array();
        $sections = get_post_meta( $template_id, '_wsb_aplus_sections', true );
        return is_array( $sections ) ? $sections : array();
    }

    private function render_section( $section ) {
        $type = $section['type'] ?? '';
        if ( ! in_array( $type, self::$section_types, true ) ) return;
        $method = 'render_section_' . $type;
        if ( method_exists( $this, $method ) ) $this->$method( $section );
    }

    private function render_section_hero_text( $s ) {
        $align = esc_attr( $s['align'] ?? 'center' );
        ?>
        <div class="wsb-aplus__section wsb-aplus__section--hero-text" style="text-align:<?php echo $align; ?>;">
            <?php if ( ! empty( $s['heading'] ) ) : ?><h2 class="wsb-aplus__hero-heading"><?php echo esc_html( $s['heading'] ); ?></h2><?php endif; ?>
            <?php if ( ! empty( $s['body'] ) ) : ?><div class="wsb-aplus__hero-body"><?php echo wp_kses_post( $s['body'] ); ?></div><?php endif; ?>
        </div>
        <?php
    }

    private function render_section_image_text( $s ) {
        $side = esc_attr( $s['image_side'] ?? 'left' );
        ?>
        <div class="wsb-aplus__section wsb-aplus__section--image-text wsb-aplus__section--image-<?php echo $side; ?>">
            <?php if ( ! empty( $s['image_url'] ) ) : ?>
                <div class="wsb-aplus__image-col">
                    <img class="wsb-aplus__image" src="<?php echo esc_url( $s['image_url'] ); ?>" alt="<?php echo esc_attr( $s['image_alt'] ?? '' ); ?>" loading="lazy">
                </div>
            <?php endif; ?>
            <div class="wsb-aplus__text-col">
                <?php if ( ! empty( $s['heading'] ) ) : ?><h3 class="wsb-aplus__text-heading"><?php echo esc_html( $s['heading'] ); ?></h3><?php endif; ?>
                <?php if ( ! empty( $s['body'] ) ) : ?><div class="wsb-aplus__text-body"><?php echo wp_kses_post( $s['body'] ); ?></div><?php endif; ?>
            </div>
        </div>
        <?php
    }

    private function render_section_icon_grid_3col( $s ) {
        $items = is_array( $s['items'] ?? null ) ? $s['items'] : array();
        ?>
        <div class="wsb-aplus__section wsb-aplus__section--icon-grid">
            <?php if ( ! empty( $s['heading'] ) ) : ?><h3 class="wsb-aplus__grid-heading"><?php echo esc_html( $s['heading'] ); ?></h3><?php endif; ?>
            <div class="wsb-aplus__grid wsb-aplus__grid--3col">
                <?php foreach ( $items as $item ) : ?>
                    <div class="wsb-aplus__grid-item">
                        <?php if ( ! empty( $item['icon_url'] ) ) : ?><img class="wsb-aplus__grid-icon" src="<?php echo esc_url( $item['icon_url'] ); ?>" alt="" loading="lazy"><?php endif; ?>
                        <?php if ( ! empty( $item['title'] ) ) : ?><h4 class="wsb-aplus__grid-title"><?php echo esc_html( $item['title'] ); ?></h4><?php endif; ?>
                        <?php if ( ! empty( $item['text'] ) ) : ?><p class="wsb-aplus__grid-text"><?php echo esc_html( $item['text'] ); ?></p><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }

    private function render_section_full_banner( $s ) {
        ?>
        <div class="wsb-aplus__section wsb-aplus__section--full-banner"
             <?php if ( ! empty( $s['image_url'] ) ) : ?>style="background-image:url(<?php echo esc_url( $s['image_url'] ); ?>);"<?php endif; ?>>
            <div class="wsb-aplus__banner-content">
                <?php if ( ! empty( $s['heading'] ) ) : ?><h2 class="wsb-aplus__banner-heading"><?php echo esc_html( $s['heading'] ); ?></h2><?php endif; ?>
                <?php if ( ! empty( $s['body'] ) ) : ?><p class="wsb-aplus__banner-body"><?php echo esc_html( $s['body'] ); ?></p><?php endif; ?>
                <?php if ( ! empty( $s['cta_text'] ) && ! empty( $s['cta_url'] ) ) : ?>
                    <a class="wsb-aplus__banner-cta" href="<?php echo esc_url( $s['cta_url'] ); ?>"><?php echo esc_html( $s['cta_text'] ); ?></a>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    private function render_section_spec_table( $s ) {
        $rows = is_array( $s['rows'] ?? null ) ? $s['rows'] : array();
        ?>
        <div class="wsb-aplus__section wsb-aplus__section--spec-table">
            <?php if ( ! empty( $s['heading'] ) ) : ?><h3 class="wsb-aplus__spec-heading"><?php echo esc_html( $s['heading'] ); ?></h3><?php endif; ?>
            <?php if ( ! empty( $rows ) ) : ?>
                <table class="wsb-aplus__spec-table"><tbody>
                    <?php foreach ( $rows as $row ) : ?>
                        <tr class="wsb-aplus__spec-row">
                            <th class="wsb-aplus__spec-label"><?php echo esc_html( $row['label'] ?? '' ); ?></th>
                            <td class="wsb-aplus__spec-value"><?php echo esc_html( $row['value'] ?? '' ); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody></table>
            <?php endif; ?>
        </div>
        <?php
    }

    private function render_section_brand_story( $s ) {
        $bg = esc_attr( $s['bg_color'] ?? '#F8FAFC' );
        ?>
        <div class="wsb-aplus__section wsb-aplus__section--brand-story" style="background-color:<?php echo $bg; ?>;">
            <?php if ( ! empty( $s['logo_url'] ) ) : ?><img class="wsb-aplus__brand-logo" src="<?php echo esc_url( $s['logo_url'] ); ?>" alt="" loading="lazy"><?php endif; ?>
            <?php if ( ! empty( $s['heading'] ) ) : ?><h3 class="wsb-aplus__brand-heading"><?php echo esc_html( $s['heading'] ); ?></h3><?php endif; ?>
            <?php if ( ! empty( $s['body'] ) ) : ?><div class="wsb-aplus__brand-body"><?php echo wp_kses_post( $s['body'] ); ?></div><?php endif; ?>
        </div>
        <?php
    }
}
