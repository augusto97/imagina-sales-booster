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
            'guide_id'       => 0,
            'display'        => 'modal',
            'link_text'      => __( 'Size Guide', 'wsb-pro' ),
            'title'          => __( 'Size Guide', 'wsb-pro' ),
            'show_icon'      => true,
            'show_units'     => true,
            'highlight_size' => true,
            'unit_cm_label'  => __( 'cm', 'wsb-pro' ),
            'unit_in_label'  => __( 'inches', 'wsb-pro' ),
            'measure_title'  => __( 'How to measure', 'wsb-pro' ),
            'intl_title'     => __( 'International Sizes', 'wsb-pro' ),
            'fit_title'      => __( 'Fit Notes', 'wsb-pro' ),
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'         => 'default',
            'rows'          => 'lines',
            'link_color'    => WSB_UI::accent(),
            'bg_color'      => '#FFFFFF',
            'border_color'  => '#E5E7EB',
            'text_color'    => '#111827',
            'header_bg'     => '#F6F7F8',
            'border_radius' => WSB_UI::radius(),
        ) );

        /**
         * The guide shown for a product, resolved with inheritance.
         *
         * @param array|null $guide   title, table, image, fit_notes, conversion.
         * @param WC_Product $product Product.
         */
        $guide = apply_filters( 'wsb/size_guide/guide', $this->resolve_guide( $product, $s ), $product );
        if ( ! $guide || empty( $guide['table'] ) ) return;

        $display  = in_array( $s['display'], array( 'modal', 'drawer', 'expandable' ), true ) ? $s['display'] : 'modal';
        $window   = 'expandable' !== $display;
        $modal_id = 'wsb-sg-' . $product->get_id();
        $title_id = $modal_id . '-title';

        // The cm / inches switch only when some column is a measurement.
        $base_unit = self::table_unit( $guide['table'] );
        $show_units = ! empty( $s['show_units'] ) && $base_unit;

        $link = sanitize_hex_color( $d['link_color'] ) ?: WSB_UI::accent();
        $css  = WSB_UI::vars( 'wsb-sg', array(
            'link' => $link, 'on-link' => WSB_UI::on( $link ), 'bg' => $d['bg_color'], 'border' => $d['border_color'], 'text' => $d['text_color'], 'header' => $d['header_bg'],
        ) ) . '--wsb-sg-radius:' . absint( $d['border_radius'] ) . 'px;';

        // The ruler is drawn: earlier texts carried it as an emoji.
        $link_text = trim( str_replace( '📏', '', (string) $s['link_text'] ) );

        $classes = 'wsb-sg wsb-sg--' . $display . ( 'striped' === $d['rows'] ? ' wsb-sg--striped' : '' ) . ( 'default' !== $d['style'] ? ' wsb-sg--' . sanitize_html_class( $d['style'] ) : '' );
        $tag     = $window ? 'dialog' : 'div';
        ?>
        <div class="<?php echo esc_attr( $classes ); ?>"
             data-wsb-module="size_guide"
             data-wsb-sg-display="<?php echo esc_attr( $display ); ?>"
             data-wsb-sg-in-label="<?php echo esc_attr( $s['unit_in_label'] ); ?>"
             data-wsb-sg-cm-label="<?php echo esc_attr( $s['unit_cm_label'] ); ?>"
             <?php if ( $s['highlight_size'] ) echo 'data-wsb-sg-mark="' . esc_attr__( 'Your size', 'wsb-pro' ) . '"'; ?>
             style="<?php echo esc_attr( $css ); ?>">

            <button type="button" class="wsb-sg__link" data-wsb-sg-trigger aria-expanded="false" aria-controls="<?php echo esc_attr( $modal_id ); ?>"<?php echo $window ? ' aria-haspopup="dialog"' : ''; ?>>
                <?php if ( $s['show_icon'] ) echo WSB_UI::icon( 'ruler', 'wsb-sg__link-icon', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?>
                <span class="wsb-sg__link-text"><?php echo esc_html( $link_text ); ?></span>
                <?php if ( ! $window ) echo WSB_UI::icon( 'chevron', 'wsb-sg__chevron', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
            </button>

            <<?php echo $tag; // phpcs:ignore ?> class="wsb-sg__content" id="<?php echo esc_attr( $modal_id ); ?>" data-wsb-sg-content <?php echo $window ? 'aria-labelledby="' . esc_attr( $title_id ) . '"' : 'hidden'; ?>>
                <div class="wsb-sg__panel">
                    <div class="wsb-sg__header">
                        <h3 class="wsb-sg__title" id="<?php echo esc_attr( $title_id ); ?>"><?php echo esc_html( $guide['title'] ?: $s['title'] ); ?></h3>

                        <?php if ( $show_units ) : ?>
                            <div class="wsb-sg__units" data-wsb-sg-units role="group" aria-label="<?php esc_attr_e( 'Units', 'wsb-pro' ); ?>">
                                <button type="button" class="wsb-sg__unit<?php echo 'cm' === $base_unit ? ' wsb-sg__unit--active' : ''; ?>" data-wsb-sg-unit="cm" aria-pressed="<?php echo 'cm' === $base_unit ? 'true' : 'false'; ?>"><?php echo esc_html( $s['unit_cm_label'] ); ?></button>
                                <button type="button" class="wsb-sg__unit<?php echo 'in' === $base_unit ? ' wsb-sg__unit--active' : ''; ?>" data-wsb-sg-unit="in" aria-pressed="<?php echo 'in' === $base_unit ? 'true' : 'false'; ?>"><?php echo esc_html( $s['unit_in_label'] ); ?></button>
                            </div>
                        <?php endif; ?>

                        <?php if ( $window ) : ?>
                            <button type="button" class="wsb-sg__close" data-wsb-sg-close aria-label="<?php esc_attr_e( 'Close', 'wsb-pro' ); ?>"><?php echo WSB_UI::icon( 'close', '', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
                        <?php endif; ?>
                    </div>

                    <div class="wsb-sg__body">
                        <?php $this->render_table( $guide['table'] ); ?>

                        <?php if ( ! empty( $guide['image'] ) || ! empty( $guide['fit_notes'] ) ) : ?>
                        <div class="wsb-sg__help">
                            <?php if ( ! empty( $guide['image'] ) ) : ?>
                            <div class="wsb-sg__measure">
                                <?php if ( '' !== $s['measure_title'] ) : ?><h4 class="wsb-sg__subtitle"><?php echo esc_html( $s['measure_title'] ); ?></h4><?php endif; ?>
                                <img class="wsb-sg__image" src="<?php echo esc_url( $guide['image'] ); ?>" alt="<?php echo esc_attr( $s['measure_title'] ?: __( 'How to measure', 'wsb-pro' ) ); ?>" loading="lazy">
                            </div>
                            <?php endif; ?>
                            <?php if ( ! empty( $guide['fit_notes'] ) ) : ?>
                            <div class="wsb-sg__notes">
                                <?php if ( '' !== $s['fit_title'] ) : ?><h4 class="wsb-sg__subtitle"><?php echo esc_html( $s['fit_title'] ); ?></h4><?php endif; ?>
                                <?php echo wp_kses_post( wpautop( esc_html( $guide['fit_notes'] ) ) ); ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>

                        <?php if ( ! empty( $guide['conversion']['headers'] ) ) : ?>
                            <div class="wsb-sg__intl">
                                <h4 class="wsb-sg__subtitle"><?php echo esc_html( $s['intl_title'] ); ?></h4>
                                <?php $this->render_table( $guide['conversion'] ); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </<?php echo $tag; // phpcs:ignore ?>>
        </div>
        <?php
    }

    public function has_content( $product, array $config ): bool {
        $guide = apply_filters( 'wsb/size_guide/guide', $this->resolve_guide( $product, wp_parse_args( $config['settings'] ?? array(), array( 'guide_id' => 0 ) ) ), $product );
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
                        <tr data-wsb-sg-size="<?php echo esc_attr( (string) ( array_values( (array) $row )[0] ?? '' ) ); ?>">
                            <?php foreach ( array_values( (array) $row ) as $i => $cell ) : ?>
                                <?php if ( 0 === $i ) : ?>
                                    <th class="wsb-sg__td wsb-sg__td--first" scope="row"><span><?php echo esc_html( $cell ); ?></span></th>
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
