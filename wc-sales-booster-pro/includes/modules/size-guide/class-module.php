<?php
/**
 * Size Guide Module
 *
 * Two modes:
 * - Simple: table data from product/category meta textarea (CSV format)
 * - Advanced: full guide from wsb_size_guide CPT (image, conversion, fit notes)
 *
 * Inheritance: Product meta → Category meta → Global config.
 * Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Size_Guide {

    const MODULE_ID = 'size_guide';

    /**
     * Register WooCommerce product metabox for simple size guide.
     */
    public static function register_product_fields(): void {
        // Product edit: simple size table textarea.
        add_action( 'woocommerce_product_options_general_product_data', function () {
            echo '<div class="options_group">';
            woocommerce_wp_textarea_input( array(
                'id'          => '_wsb_size_table',
                'label'       => __( '📏 Size Guide Table', 'wsb-pro' ),
                'desc_tip'    => true,
                'description' => __( 'Simple CSV format. First line = headers. Example:
Size, Chest (cm), Waist (cm)
S, 86-91, 71-76
M, 91-97, 76-81
L, 97-102, 81-86', 'wsb-pro' ),
                'placeholder' => "Size, Chest (cm), Waist (cm)\nS, 86-91, 71-76\nM, 91-97, 76-81\nL, 97-102, 81-86",
                'rows'        => 6,
            ) );
            woocommerce_wp_text_input( array(
                'id'          => '_wsb_size_guide_id',
                'label'       => __( '📏 Or Size Guide ID (advanced)', 'wsb-pro' ),
                'desc_tip'    => true,
                'description' => __( 'ID of a Size Guide from the Size Guides manager. Leave empty to use the table above.', 'wsb-pro' ),
                'type'        => 'number',
            ) );
            echo '</div>';
        } );

        add_action( 'woocommerce_process_product_meta', function ( $post_id ) {
            // Empty fields remove the meta (no empty rows on every product save).
            if ( isset( $_POST['_wsb_size_table'] ) ) {
                $csv = trim( sanitize_textarea_field( wp_unslash( $_POST['_wsb_size_table'] ) ) );
                $csv ? update_post_meta( $post_id, '_wsb_size_table', $csv ) : delete_post_meta( $post_id, '_wsb_size_table' );
            }
            if ( isset( $_POST['_wsb_size_guide_id'] ) ) {
                $gid = absint( $_POST['_wsb_size_guide_id'] );
                $gid ? update_post_meta( $post_id, '_wsb_size_guide_id', $gid ) : delete_post_meta( $post_id, '_wsb_size_guide_id' );
            }
        } );
    }

    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'guide_id'      => 0,
            'display'       => 'modal',
            'link_text'     => __( '📏 Size Guide', 'wsb-pro' ),
            'title'         => __( 'Size Guide', 'wsb-pro' ),
            'show_icon'     => true,
            'show_units'    => true,
            'unit_cm_label' => __( 'cm', 'wsb-pro' ),
            'unit_in_label' => __( 'inches', 'wsb-pro' ),
            'intl_title'    => __( 'International Sizes', 'wsb-pro' ),
            'fit_title'     => __( 'Fit Notes', 'wsb-pro' ),
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'         => 'default',
            'link_color'    => '#4F46E5',
            'bg_color'      => '#FFFFFF',
            'border_color'  => '#E2E8F0',
            'text_color'    => '#1E293B',
            'header_bg'     => '#F8FAFC',
        ) );

        // Resolve guide data with inheritance.
        $guide = $this->resolve_guide( $product, $s );
        if ( ! $guide || empty( $guide['table'] ) ) return;

        $display  = in_array( $s['display'], array( 'modal', 'expandable' ), true ) ? $s['display'] : 'modal';
        $modal_id = 'wsb-sg-' . $product->get_id();
        $title_id = $modal_id . '-title';

        // The cm / inches switch only when some column is a measurement.
        $base_unit = self::table_unit( $guide['table'] );
        $show_units = ! empty( $s['show_units'] ) && $base_unit;

        $css = sprintf(
            '--wsb-sg-link:%s;--wsb-sg-bg:%s;--wsb-sg-border:%s;--wsb-sg-text:%s;--wsb-sg-header:%s;',
            esc_attr( $d['link_color'] ), esc_attr( $d['bg_color'] ),
            esc_attr( $d['border_color'] ), esc_attr( $d['text_color'] ),
            esc_attr( $d['header_bg'] )
        );

        ?>
        <?php $style_class = 'default' !== $d['style'] ? ' wsb-sg--' . sanitize_html_class( $d['style'] ) : ''; ?>
        <div class="wsb-sg wsb-sg--<?php echo esc_attr( $display ); ?><?php echo esc_attr( $style_class ); ?>"
             data-wsb-module="size_guide"
             data-wsb-sg-display="<?php echo esc_attr( $display ); ?>"
             data-wsb-sg-in-label="<?php echo esc_attr( $s['unit_in_label'] ); ?>"
             data-wsb-sg-cm-label="<?php echo esc_attr( $s['unit_cm_label'] ); ?>"
             style="<?php echo esc_attr( $css ); ?>">

            <button type="button" class="wsb-sg__link" data-wsb-sg-trigger aria-expanded="false" aria-controls="<?php echo esc_attr( $modal_id ); ?>"<?php echo 'modal' === $display ? ' aria-haspopup="dialog"' : ''; ?>>
                <?php if ( $s['show_icon'] && false === strpos( $s['link_text'], '📏' ) ) : ?>
                    <span class="wsb-sg__link-icon" aria-hidden="true">📏</span>
                <?php endif; ?>
                <?php echo esc_html( $s['link_text'] ); ?>
            </button>

            <div class="wsb-sg__content" id="<?php echo esc_attr( $modal_id ); ?>" data-wsb-sg-content hidden<?php echo 'modal' === $display ? ' role="dialog" aria-modal="true" aria-labelledby="' . esc_attr( $title_id ) . '"' : ''; ?>>
                <?php if ( 'modal' === $display ) : ?>
                    <div class="wsb-sg__overlay" data-wsb-sg-overlay></div>
                <?php endif; ?>

                <div class="wsb-sg__panel">
                    <div class="wsb-sg__header">
                        <h3 class="wsb-sg__title" id="<?php echo esc_attr( $title_id ); ?>"><?php echo esc_html( $guide['title'] ?: $s['title'] ); ?></h3>

                        <?php if ( $show_units ) : ?>
                            <div class="wsb-sg__units" data-wsb-sg-units role="group" aria-label="<?php esc_attr_e( 'Units', 'wsb-pro' ); ?>">
                                <button type="button" class="wsb-sg__unit<?php echo 'cm' === $base_unit ? ' wsb-sg__unit--active' : ''; ?>" data-wsb-sg-unit="cm" aria-pressed="<?php echo 'cm' === $base_unit ? 'true' : 'false'; ?>"><?php echo esc_html( $s['unit_cm_label'] ); ?></button>
                                <button type="button" class="wsb-sg__unit<?php echo 'in' === $base_unit ? ' wsb-sg__unit--active' : ''; ?>" data-wsb-sg-unit="in" aria-pressed="<?php echo 'in' === $base_unit ? 'true' : 'false'; ?>"><?php echo esc_html( $s['unit_in_label'] ); ?></button>
                            </div>
                        <?php endif; ?>

                        <?php if ( 'modal' === $display ) : ?>
                            <button type="button" class="wsb-sg__close" data-wsb-sg-close aria-label="<?php esc_attr_e( 'Close', 'wsb-pro' ); ?>">✕</button>
                        <?php endif; ?>
                    </div>

                    <div class="wsb-sg__body">
                        <?php if ( ! empty( $guide['image'] ) ) : ?>
                            <img class="wsb-sg__image" src="<?php echo esc_url( $guide['image'] ); ?>" alt="<?php esc_attr_e( 'How to measure', 'wsb-pro' ); ?>" loading="lazy">
                        <?php endif; ?>

                        <?php $this->render_table( $guide['table'] ); ?>

                        <?php if ( ! empty( $guide['conversion']['headers'] ) ) : ?>
                            <h4 class="wsb-sg__subtitle"><?php echo esc_html( $s['intl_title'] ); ?></h4>
                            <?php $this->render_table( $guide['conversion'] ); ?>
                        <?php endif; ?>

                        <?php if ( ! empty( $guide['fit_notes'] ) ) : ?>
                            <div class="wsb-sg__notes">
                                <h4 class="wsb-sg__subtitle"><?php echo esc_html( $s['fit_title'] ); ?></h4>
                                <?php echo wp_kses_post( wpautop( esc_html( $guide['fit_notes'] ) ) ); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    public function has_content( $product, array $config ): bool {
        $guide = $this->resolve_guide( $product, wp_parse_args( $config['settings'] ?? array(), array( 'guide_id' => 0 ) ) );
        return $guide && ! empty( $guide['table'] );
    }

    public function get_ajax_data( $product ) { return array(); }
    public function is_critical() { return false; }

    /**
     * Resolve guide data: product meta (simple CSV or CPT ID) → category → global.
     */
    private function resolve_guide( $product, $s ) {
        // Level 1: Product — simple CSV table.
        $csv = get_post_meta( $product->get_id(), '_wsb_size_table', true );
        if ( ! empty( $csv ) ) {
            return array(
                'title'      => '',
                'table'      => $this->parse_csv_table( $csv ),
                'image'      => '',
                'conversion' => array(),
                'fit_notes'  => '',
            );
        }

        // Level 1b: Product — CPT guide ID.
        $guide_id = get_post_meta( $product->get_id(), '_wsb_size_guide_id', true );
        if ( $guide_id ) {
            $guide = $this->load_cpt_guide( absint( $guide_id ) );
            if ( $guide ) return $guide;
        }

        // Level 2: Category — the product's categories, then their parents
        // (a guide on "Clothing" also covers "Clothing › Shirts").
        $pid   = $product->get_parent_id() ?: $product->get_id();
        $cats  = wc_get_product_term_ids( $pid, 'product_cat' );
        $chain = $cats;
        foreach ( $cats as $cat_id ) {
            $chain = array_merge( $chain, get_ancestors( $cat_id, 'product_cat', 'taxonomy' ) );
        }
        foreach ( array_unique( array_map( 'intval', $chain ) ) as $cat_id ) {
            $cat_csv = get_term_meta( $cat_id, '_wsb_size_table', true );
            if ( ! empty( $cat_csv ) ) {
                return array(
                    'title' => '', 'table' => $this->parse_csv_table( $cat_csv ),
                    'image' => '', 'conversion' => array(), 'fit_notes' => '',
                );
            }
            $cat_guide_id = get_term_meta( $cat_id, '_wsb_size_guide_id', true );
            if ( $cat_guide_id ) {
                $guide = $this->load_cpt_guide( absint( $cat_guide_id ) );
                if ( $guide ) return $guide;
            }
        }

        // Level 3: Global config — CPT guide ID.
        if ( ! empty( $s['guide_id'] ) ) {
            return $this->load_cpt_guide( absint( $s['guide_id'] ) );
        }

        return null;
    }

    /**
     * Parse CSV text into table array with headers and rows.
     */
    private function parse_csv_table( $csv ) {
        $lines = array_filter( array_map( 'trim', explode( "\n", str_replace( "\r", "", $csv ) ) ) );
        if ( count( $lines ) < 2 ) return array();

        $headers = array_map( 'trim', explode( ',', array_shift( $lines ) ) );
        $rows = array();
        foreach ( $lines as $line ) {
            $rows[] = array_map( 'trim', explode( ',', $line ) );
        }

        return array( 'headers' => $headers, 'rows' => $rows );
    }

    /**
     * Load a full guide from the wsb_size_guide CPT.
     */
    private function load_cpt_guide( $guide_id ) {
        $post = get_post( $guide_id );
        if ( ! $post || 'wsb_size_guide' !== $post->post_type || 'publish' !== $post->post_status ) return null;

        $table      = get_post_meta( $guide_id, '_wsb_sg_table', true );
        $image      = get_post_meta( $guide_id, '_wsb_sg_image', true );
        $fit_notes  = get_post_meta( $guide_id, '_wsb_sg_fit_notes', true );
        $conversion = get_post_meta( $guide_id, '_wsb_sg_conversion', true );

        if ( ! is_array( $table ) || empty( $table ) ) return null;

        return array(
            'title'      => $post->post_title,
            'table'      => $table,
            'image'      => $image ?: '',
            'fit_notes'  => $fit_notes ?: '',
            'conversion' => is_array( $conversion ) ? $conversion : array(),
        );
    }

    /** Unit of a column from its header: "Chest (cm)" → cm, "Waist (in)" / "inches" → in. */
    public static function column_unit( string $header ): string {
        if ( preg_match( '/\b(cm|centimet(er|re)s?|centímetros?)\b/iu', $header ) ) return 'cm';
        if ( preg_match( '/(\bin\b|\binch(es)?\b|pulgadas?|")/iu', $header ) ) return 'in';
        return '';
    }

    /** The table's measurement unit ('' = no measurement columns). */
    public static function table_unit( array $table ): string {
        foreach ( (array) ( $table['headers'] ?? array() ) as $h ) {
            $u = self::column_unit( (string) $h );
            if ( $u ) return $u;
        }
        return '';
    }

    private function render_table( $table ) {
        if ( empty( $table['headers'] ) || empty( $table['rows'] ) ) return;
        $units = array_map( array( __CLASS__, 'column_unit' ), array_map( 'strval', $table['headers'] ) );
        ?>
        <div class="wsb-sg__table-wrap" tabindex="0">
            <table class="wsb-sg__table">
                <thead><tr>
                    <?php foreach ( $table['headers'] as $i => $h ) : ?>
                        <th class="wsb-sg__th" scope="col"<?php echo $units[ $i ] ? ' data-wsb-sg-col="' . esc_attr( $units[ $i ] ) . '"' : ''; ?>><?php echo esc_html( $h ); ?></th>
                    <?php endforeach; ?>
                </tr></thead>
                <tbody>
                    <?php foreach ( $table['rows'] as $row ) : ?>
                        <tr>
                            <?php foreach ( array_values( (array) $row ) as $i => $cell ) : ?>
                                <?php if ( 0 === $i ) : ?>
                                    <th class="wsb-sg__td wsb-sg__td--first" scope="row"><?php echo esc_html( $cell ); ?></th>
                                <?php else : ?>
                                    <td class="wsb-sg__td"<?php echo ! empty( $units[ $i ] ) ? ' data-wsb-sg-col="' . esc_attr( $units[ $i ] ) . '"' : ''; ?>><?php echo esc_html( $cell ); ?></td>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
    }
}
