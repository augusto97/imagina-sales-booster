<?php
/**
 * A+ Content Module
 *
 * Rich content sections below product description, similar to
 * Amazon A+ Content. Loads section templates from the
 * wsb_aplus_template CPT and renders them in order.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Aplus_Content {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'aplus_content';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'template_id' => 0,
        'colors'      => array(
            'background' => '#ffffff',
            'text'       => '#1e293b',
            'accent'     => '#6366f1',
            'border'     => '#e2e8f0',
        ),
    );

    /**
     * Supported section types and their render methods.
     *
     * @var array
     */
    private static $section_types = array(
        'hero_text',
        'image_text',
        'icon_grid_3col',
        'full_banner',
        'spec_table',
        'brand_story',
    );

    /**
     * Get the template ID for the current product.
     *
     * Checks product meta first, then falls back to config.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration.
     * @return int Template post ID or 0.
     */
    private function get_template_id( $product, $config ) {
        // Level 1: Product-specific override.
        $product_template = get_post_meta( $product->get_id(), '_wsb_aplus_id', true );
        if ( $product_template ) {
            return absint( $product_template );
        }

        // Level 2: Config-defined template.
        if ( ! empty( $config['template_id'] ) ) {
            return absint( $config['template_id'] );
        }

        return 0;
    }

    /**
     * Load template sections from the CPT.
     *
     * @param int $template_id The template post ID.
     * @return array Array of section data.
     */
    private function load_template_sections( $template_id ) {
        $post = get_post( $template_id );
        if ( ! $post || 'wsb_aplus_template' !== $post->post_type || 'publish' !== $post->post_status ) {
            return array();
        }

        $sections = get_post_meta( $template_id, '_wsb_aplus_sections', true );

        if ( ! is_array( $sections ) ) {
            return array();
        }

        return $sections;
    }

    /**
     * Render a single section by type.
     *
     * @param array $section Section data with 'type' and type-specific keys.
     */
    private function render_section( $section ) {
        $type = isset( $section['type'] ) ? $section['type'] : '';

        if ( ! in_array( $type, self::$section_types, true ) ) {
            return;
        }

        $method = 'render_section_' . $type;
        if ( method_exists( $this, $method ) ) {
            $this->$method( $section );
        }
    }

    /**
     * Hero text section: large heading with body text.
     *
     * @param array $section Section data.
     */
    private function render_section_hero_text( $section ) {
        $heading = isset( $section['heading'] ) ? $section['heading'] : '';
        $body    = isset( $section['body'] ) ? $section['body'] : '';
        $align   = isset( $section['align'] ) ? $section['align'] : 'center';
        ?>
        <div class="wsb-aplus__section wsb-aplus__section--hero-text" style="text-align:<?php echo esc_attr( $align ); ?>;">
            <?php if ( $heading ) : ?>
                <h2 class="wsb-aplus__hero-heading"><?php echo esc_html( $heading ); ?></h2>
            <?php endif; ?>
            <?php if ( $body ) : ?>
                <div class="wsb-aplus__hero-body"><?php echo wp_kses_post( $body ); ?></div>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Image + text section: image on one side, text on the other.
     *
     * @param array $section Section data.
     */
    private function render_section_image_text( $section ) {
        $image_url  = isset( $section['image_url'] ) ? $section['image_url'] : '';
        $image_alt  = isset( $section['image_alt'] ) ? $section['image_alt'] : '';
        $heading    = isset( $section['heading'] ) ? $section['heading'] : '';
        $body       = isset( $section['body'] ) ? $section['body'] : '';
        $image_side = isset( $section['image_side'] ) ? $section['image_side'] : 'left';
        ?>
        <div class="wsb-aplus__section wsb-aplus__section--image-text wsb-aplus__section--image-<?php echo esc_attr( $image_side ); ?>">
            <?php if ( $image_url ) : ?>
                <div class="wsb-aplus__image-col">
                    <img class="wsb-aplus__image" src="<?php echo esc_url( $image_url ); ?>" alt="<?php echo esc_attr( $image_alt ); ?>" loading="lazy">
                </div>
            <?php endif; ?>
            <div class="wsb-aplus__text-col">
                <?php if ( $heading ) : ?>
                    <h3 class="wsb-aplus__text-heading"><?php echo esc_html( $heading ); ?></h3>
                <?php endif; ?>
                <?php if ( $body ) : ?>
                    <div class="wsb-aplus__text-body"><?php echo wp_kses_post( $body ); ?></div>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    /**
     * 3-column icon grid section.
     *
     * @param array $section Section data.
     */
    private function render_section_icon_grid_3col( $section ) {
        $heading = isset( $section['heading'] ) ? $section['heading'] : '';
        $items   = isset( $section['items'] ) && is_array( $section['items'] ) ? $section['items'] : array();
        ?>
        <div class="wsb-aplus__section wsb-aplus__section--icon-grid">
            <?php if ( $heading ) : ?>
                <h3 class="wsb-aplus__grid-heading"><?php echo esc_html( $heading ); ?></h3>
            <?php endif; ?>
            <div class="wsb-aplus__grid wsb-aplus__grid--3col">
                <?php foreach ( $items as $item ) : ?>
                    <div class="wsb-aplus__grid-item">
                        <?php if ( ! empty( $item['icon_url'] ) ) : ?>
                            <img class="wsb-aplus__grid-icon" src="<?php echo esc_url( $item['icon_url'] ); ?>" alt="" loading="lazy">
                        <?php endif; ?>
                        <?php if ( ! empty( $item['title'] ) ) : ?>
                            <h4 class="wsb-aplus__grid-title"><?php echo esc_html( $item['title'] ); ?></h4>
                        <?php endif; ?>
                        <?php if ( ! empty( $item['text'] ) ) : ?>
                            <p class="wsb-aplus__grid-text"><?php echo esc_html( $item['text'] ); ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }

    /**
     * Full-width banner section with optional CTA.
     *
     * @param array $section Section data.
     */
    private function render_section_full_banner( $section ) {
        $image_url = isset( $section['image_url'] ) ? $section['image_url'] : '';
        $heading   = isset( $section['heading'] ) ? $section['heading'] : '';
        $body      = isset( $section['body'] ) ? $section['body'] : '';
        $cta_text  = isset( $section['cta_text'] ) ? $section['cta_text'] : '';
        $cta_url   = isset( $section['cta_url'] ) ? $section['cta_url'] : '';
        ?>
        <div class="wsb-aplus__section wsb-aplus__section--full-banner"
             <?php if ( $image_url ) : ?>style="background-image:url(<?php echo esc_url( $image_url ); ?>);"<?php endif; ?>>
            <div class="wsb-aplus__banner-content">
                <?php if ( $heading ) : ?>
                    <h2 class="wsb-aplus__banner-heading"><?php echo esc_html( $heading ); ?></h2>
                <?php endif; ?>
                <?php if ( $body ) : ?>
                    <p class="wsb-aplus__banner-body"><?php echo esc_html( $body ); ?></p>
                <?php endif; ?>
                <?php if ( $cta_text && $cta_url ) : ?>
                    <a class="wsb-aplus__banner-cta" href="<?php echo esc_url( $cta_url ); ?>">
                        <?php echo esc_html( $cta_text ); ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    /**
     * Specification table section.
     *
     * @param array $section Section data.
     */
    private function render_section_spec_table( $section ) {
        $heading = isset( $section['heading'] ) ? $section['heading'] : '';
        $rows    = isset( $section['rows'] ) && is_array( $section['rows'] ) ? $section['rows'] : array();
        ?>
        <div class="wsb-aplus__section wsb-aplus__section--spec-table">
            <?php if ( $heading ) : ?>
                <h3 class="wsb-aplus__spec-heading"><?php echo esc_html( $heading ); ?></h3>
            <?php endif; ?>
            <?php if ( ! empty( $rows ) ) : ?>
                <table class="wsb-aplus__spec-table">
                    <tbody>
                        <?php foreach ( $rows as $row ) : ?>
                            <tr class="wsb-aplus__spec-row">
                                <th class="wsb-aplus__spec-label"><?php echo esc_html( isset( $row['label'] ) ? $row['label'] : '' ); ?></th>
                                <td class="wsb-aplus__spec-value"><?php echo esc_html( isset( $row['value'] ) ? $row['value'] : '' ); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Brand story section: logo, story text, background.
     *
     * @param array $section Section data.
     */
    private function render_section_brand_story( $section ) {
        $logo_url = isset( $section['logo_url'] ) ? $section['logo_url'] : '';
        $heading  = isset( $section['heading'] ) ? $section['heading'] : '';
        $body     = isset( $section['body'] ) ? $section['body'] : '';
        $bg_color = isset( $section['bg_color'] ) ? $section['bg_color'] : '#f8fafc';
        ?>
        <div class="wsb-aplus__section wsb-aplus__section--brand-story" style="background-color:<?php echo esc_attr( $bg_color ); ?>;">
            <?php if ( $logo_url ) : ?>
                <img class="wsb-aplus__brand-logo" src="<?php echo esc_url( $logo_url ); ?>" alt="" loading="lazy">
            <?php endif; ?>
            <?php if ( $heading ) : ?>
                <h3 class="wsb-aplus__brand-heading"><?php echo esc_html( $heading ); ?></h3>
            <?php endif; ?>
            <?php if ( $body ) : ?>
                <div class="wsb-aplus__brand-body"><?php echo wp_kses_post( $body ); ?></div>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Render the A+ content on the frontend.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration merged with defaults.
     */
    public function render( $product, $config ) {
        $config = wp_parse_args( $config, $this->defaults );

        $template_id = $this->get_template_id( $product, $config );
        if ( ! $template_id ) {
            return;
        }

        $sections = $this->load_template_sections( $template_id );
        if ( empty( $sections ) ) {
            return;
        }

        $colors = wp_parse_args(
            isset( $config['colors'] ) ? $config['colors'] : array(),
            $this->defaults['colors']
        );

        $inline_style = sprintf(
            '--wsb-ap-bg:%s;--wsb-ap-text:%s;--wsb-ap-accent:%s;--wsb-ap-border:%s;',
            esc_attr( $colors['background'] ),
            esc_attr( $colors['text'] ),
            esc_attr( $colors['accent'] ),
            esc_attr( $colors['border'] )
        );

        ?>
        <div class="wsb-aplus"
             data-wsb-module="aplus_content"
             style="<?php echo $inline_style; ?>">
            <?php foreach ( $sections as $section ) :
                $this->render_section( $section );
            endforeach; ?>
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
