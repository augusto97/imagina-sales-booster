/**
 * Module-specific settings schemas.
 *
 * Each module has its own fields for General, Design, and position options.
 * The ModulePage renders these dynamically based on module ID.
 *
 * Field types: text, number, select, toggle, color, textarea, items, range
 */

// Valid WooCommerce hooks where modules can be placed.
const POSITION_OPTIONS = {
    product_summary_top: {
        label: 'Before Product Title',
        hook: 'woocommerce_single_product_summary',
        priority: 4,
    },
    after_title: {
        label: 'After Product Title',
        hook: 'woocommerce_single_product_summary',
        priority: 6,
    },
    after_rating: {
        label: 'After Rating',
        hook: 'woocommerce_single_product_summary',
        priority: 8,
    },
    after_price: {
        label: 'After Price',
        hook: 'woocommerce_single_product_summary',
        priority: 12,
    },
    before_add_to_cart: {
        label: 'Before Add to Cart',
        hook: 'woocommerce_before_add_to_cart_button',
        priority: 15,
    },
    after_add_to_cart: {
        label: 'After Add to Cart',
        hook: 'woocommerce_after_add_to_cart_form',
        priority: 10,
    },
    after_product_summary: {
        label: 'After Product Summary',
        hook: 'woocommerce_after_single_product_summary',
        priority: 15,
    },
    in_product_tabs: {
        label: 'In Product Tabs',
        hook: 'woocommerce_product_tabs',
        priority: 10,
    },
    footer: {
        label: 'Page Footer (floating)',
        hook: 'wp_footer',
        priority: 10,
    },
    product_image: {
        label: 'On Product Image',
        hook: 'woocommerce_product_thumbnails',
        priority: 10,
    },
};

// ─── Urgency & Scarcity ─────────────────────────────

const countdown_timer = {
    positions: ['after_price', 'before_add_to_cart', 'after_rating', 'after_add_to_cart', 'after_product_summary'],
    general: [
        // ── Timer Type & Source ──
        {
            key: 'timer_type',
            label: 'Timer Type',
            type: 'select',
            options: [
                { value: 'fixed', label: 'Fixed Date — syncs with WooCommerce sale schedule' },
                { value: 'evergreen', label: 'Evergreen — unique countdown per visitor (cookie-based)' },
            ],
            default: 'fixed',
            hint: 'Fixed uses the product sale end date. Evergreen starts a fresh countdown for each visitor.',
        },
        {
            key: 'evergreen_hours',
            label: 'Evergreen Duration (hours)',
            type: 'number',
            default: 24,
            min: 1,
            max: 720,
            hint: 'How many hours the evergreen countdown lasts per visitor.',
            showWhen: { key: 'timer_type', value: 'evergreen' },
        },
        {
            key: 'custom_end_date',
            label: 'Custom End Date',
            type: 'datetime',
            default: '',
            hint: 'Override the WooCommerce sale end date. Leave empty to use the product sale schedule.',
            showWhen: { key: 'timer_type', value: 'fixed' },
        },
        // ── Expiry Behavior ──
        {
            key: 'expired_action',
            label: 'When Timer Expires',
            type: 'select',
            options: [
                { value: 'hide', label: 'Hide the timer completely' },
                { value: 'message', label: 'Show a custom message' },
            ],
            default: 'hide',
        },
        {
            key: 'expired_message',
            label: 'Expired Message',
            type: 'text',
            default: 'This offer has ended.',
            showWhen: { key: 'expired_action', value: 'message' },
        },
        // ── Display Units ──
        {
            key: 'show_days',
            label: 'Show Days Digit',
            type: 'toggle',
            default: true,
            hint: 'When disabled, days are converted to extra hours.',
        },
        // ── Texts & Labels ──
        {
            key: 'label_text',
            label: 'Header Text',
            type: 'text',
            default: 'Offer ends in:',
            hint: 'Text shown above the countdown. Leave empty to hide.',
        },
        {
            key: 'label_days',
            label: 'Label: Days',
            type: 'text',
            default: 'Days',
        },
        {
            key: 'label_hours',
            label: 'Label: Hours',
            type: 'text',
            default: 'Hours',
        },
        {
            key: 'label_minutes',
            label: 'Label: Minutes',
            type: 'text',
            default: 'Min',
        },
        {
            key: 'label_seconds',
            label: 'Label: Seconds',
            type: 'text',
            default: 'Sec',
        },
        // ── Icon ──
        {
            key: 'show_icon',
            label: 'Show Icon',
            type: 'toggle',
            default: true,
        },
        {
            key: 'icon_type',
            label: 'Icon',
            type: 'select',
            options: [
                { value: 'clock', label: '⏰ Clock' },
                { value: 'fire', label: '🔥 Fire' },
                { value: 'bell', label: '🔔 Bell' },
                { value: 'bolt', label: '⚡ Lightning' },
            ],
            default: 'clock',
            showWhen: { key: 'show_icon', value: true },
        },
        // ── Layout & Sizing ──
        {
            key: 'size',
            label: 'Timer Size',
            type: 'select',
            options: [
                { value: 'small', label: 'Small — compact, less prominent' },
                { value: 'medium', label: 'Medium — default balanced size' },
                { value: 'large', label: 'Large — prominent, hero-style' },
            ],
            default: 'medium',
        },
        {
            key: 'width',
            label: 'Width',
            type: 'select',
            options: [
                { value: 'auto', label: 'Auto (fit content)' },
                { value: '100%', label: 'Full Width' },
                { value: '400px', label: '400px' },
                { value: '500px', label: '500px' },
                { value: '600px', label: '600px' },
            ],
            default: 'auto',
        },
        {
            key: 'alignment',
            label: 'Alignment',
            type: 'select',
            options: [
                { value: 'left', label: 'Left' },
                { value: 'center', label: 'Center' },
                { value: 'right', label: 'Right' },
            ],
            default: 'left',
        },
        {
            key: 'padding',
            label: 'Inner Padding',
            type: 'select',
            options: [
                { value: 'compact', label: 'Compact' },
                { value: 'normal', label: 'Normal' },
                { value: 'spacious', label: 'Spacious' },
            ],
            default: 'normal',
        },
        {
            key: 'margin_top',
            label: 'Top Margin (px)',
            type: 'number',
            default: 16,
            min: 0,
            max: 100,
        },
        {
            key: 'margin_bottom',
            label: 'Bottom Margin (px)',
            type: 'number',
            default: 16,
            min: 0,
            max: 100,
        },
        {
            key: 'border_style',
            label: 'Border',
            type: 'select',
            options: [
                { value: 'none', label: 'No border' },
                { value: 'solid', label: 'Solid' },
                { value: 'dashed', label: 'Dashed' },
            ],
            default: 'none',
        },
    ],
    design: [
        // ── Visual Style ──
        {
            key: 'design_style',
            label: 'Timer Style',
            type: 'select',
            options: [
                { value: 'flip-clock', label: 'Flip Clock — boxes with digits, classic look' },
                { value: 'progress-bar', label: 'Progress Bar — countdown with progress indicator' },
                { value: 'minimal', label: 'Minimal — inline text, light footprint' },
                { value: 'circular', label: 'Circular — round dials per unit' },
            ],
            default: 'flip-clock',
        },
        // ── Colors ──
        { key: 'bg_color', label: 'Background Color', type: 'color', default: '#1a1a2e' },
        { key: 'text_color', label: 'Digits Color', type: 'color', default: '#FFFFFF' },
        { key: 'accent_color', label: 'Accent / Header Color', type: 'color', default: '#e94560' },
        { key: 'label_color', label: 'Labels Color (Days, Hours, etc.)', type: 'color', default: '#a0a0b0' },
        { key: 'border_color', label: 'Border Color', type: 'color', default: '#e94560' },
        {
            key: 'border_radius',
            label: 'Corner Roundness (px)',
            type: 'number',
            default: 8,
            min: 0,
            max: 50,
        },
    ],
};

const stock_indicator = {
    positions: ['before_add_to_cart', 'after_price', 'after_add_to_cart', 'after_rating'],
    general: [
        {
            key: 'threshold',
            label: 'Show When Stock Below',
            type: 'number',
            default: 15,
            min: 1,
            max: 500,
            hint: 'The indicator only appears when stock quantity is below this number.',
        },
        {
            key: 'message_template',
            label: 'Message Template',
            type: 'text',
            default: 'Hurry! Only {stock} left in stock.',
            hint: 'Use {stock} as placeholder for the remaining quantity.',
        },
        {
            key: 'show_sold_percent',
            label: 'Show "X% Sold" Instead',
            type: 'toggle',
            default: false,
            hint: 'Display as percentage sold (e.g., "87% sold — 4 left").',
        },
        {
            key: 'sold_message',
            label: 'Sold Message Template',
            type: 'text',
            default: '{percent}% sold — only {stock} left',
            hint: 'Use {percent} and {stock} as placeholders.',
            showWhen: { key: 'show_sold_percent', value: true },
        },
        {
            key: 'color_green_above',
            label: 'Green Level (stock above)',
            type: 'number',
            default: 10,
            hint: 'Stock above this number shows green bar.',
        },
        {
            key: 'color_yellow_above',
            label: 'Yellow Level (stock above)',
            type: 'number',
            default: 5,
            hint: 'Stock above this (but below green) shows yellow bar. Below this = red.',
        },
        {
            key: 'show_icon',
            label: 'Show Icon',
            type: 'toggle',
            default: true,
        },
        {
            key: 'icon',
            label: 'Icon',
            type: 'select',
            options: [
                { value: 'fire', label: '🔥 Fire' },
                { value: 'warning', label: '⚠️ Warning' },
                { value: 'bolt', label: '⚡ Lightning' },
                { value: 'clock', label: '⏰ Clock' },
            ],
            default: 'fire',
            showWhen: { key: 'show_icon', value: true },
        },
        {
            key: 'size',
            label: 'Size',
            type: 'select',
            options: [
                { value: 'small', label: 'Small — compact text and thin bar' },
                { value: 'medium', label: 'Medium — balanced default' },
                { value: 'large', label: 'Large — prominent bar and text' },
            ],
            default: 'medium',
        },
        {
            key: 'width',
            label: 'Width',
            type: 'select',
            options: [
                { value: 'auto', label: 'Auto' },
                { value: '100%', label: 'Full Width' },
                { value: '300px', label: '300px' },
                { value: '400px', label: '400px' },
            ],
            default: 'auto',
        },
        {
            key: 'margin_top',
            label: 'Top Margin (px)',
            type: 'number',
            default: 12,
            min: 0,
            max: 60,
        },
        {
            key: 'margin_bottom',
            label: 'Bottom Margin (px)',
            type: 'number',
            default: 12,
            min: 0,
            max: 60,
        },
    ],
    design: [
        { key: 'bar_height', label: 'Bar Height (px)', type: 'select', options: [{ value: '4', label: 'Thin (4px)' }, { value: '6', label: 'Slim (6px)' }, { value: '8', label: 'Normal (8px)' }, { value: '12', label: 'Thick (12px)' }, { value: '16', label: 'Extra Thick (16px)' }], default: '8' },
        { key: 'border_radius', label: 'Bar Roundness (px)', type: 'number', default: 4, min: 0, max: 20 },
        { key: 'bg_color', label: 'Bar Track Color', type: 'color', default: '#E5E7EB' },
        { key: 'color_green', label: 'Green Color (high stock)', type: 'color', default: '#10B981' },
        { key: 'color_yellow', label: 'Yellow Color (medium stock)', type: 'color', default: '#F59E0B' },
        { key: 'color_red', label: 'Red Color (low stock)', type: 'color', default: '#EF4444' },
        { key: 'text_color', label: 'Message Text Color', type: 'color', default: '#374151' },
    ],
};

const offer_bar = {
    positions: [], // Position is handled by its own bar_position field (top/bottom viewport), not WooCommerce hooks
    general: [
        {
            key: 'bar_position',
            label: 'Bar Position',
            type: 'select',
            options: [
                { value: 'top', label: 'Top of Page' },
                { value: 'bottom', label: 'Bottom of Page' },
            ],
            default: 'top',
        },
        {
            key: 'text',
            label: 'Offer Text',
            type: 'text',
            default: 'Free shipping on orders over $50!',
        },
        {
            key: 'show_icon',
            label: 'Show Icon',
            type: 'toggle',
            default: true,
        },
        {
            key: 'icon_type',
            label: 'Icon',
            type: 'select',
            options: [
                { value: 'tag', label: '🏷️ Tag' },
                { value: 'truck', label: '🚚 Truck' },
                { value: 'gift', label: '🎁 Gift' },
                { value: 'star', label: '⭐ Star' },
                { value: 'fire', label: '🔥 Fire' },
                { value: 'percent', label: '💰 Money' },
            ],
            default: 'tag',
            showWhen: { key: 'show_icon', value: true },
        },
        {
            key: 'cta_text',
            label: 'Button Text',
            type: 'text',
            default: 'Shop Now',
            hint: 'Leave empty to hide the button.',
        },
        {
            key: 'cta_url',
            label: 'Button Link URL',
            type: 'text',
            default: '',
            hint: 'Full URL. Leave empty to link to the current product.',
        },
        {
            key: 'cta_style',
            label: 'Button Style',
            type: 'select',
            options: [
                { value: 'outlined', label: 'Outlined (transparent bg, border)' },
                { value: 'filled', label: 'Filled (solid background)' },
            ],
            default: 'outlined',
        },
        {
            key: 'dismissible',
            label: 'Allow Dismiss (X Button)',
            type: 'toggle',
            default: true,
        },
        {
            key: 'dismiss_hours',
            label: 'Don\'t Show Again For (hours)',
            type: 'number',
            default: 24,
            min: 1,
            max: 720,
            showWhen: { key: 'dismissible', value: true },
        },
        {
            key: 'animation',
            label: 'Entrance Animation',
            type: 'select',
            options: [
                { value: 'slide', label: 'Slide In' },
                { value: 'shake', label: 'Shake (draws attention)' },
                { value: 'pulse', label: 'Pulse (subtle glow)' },
                { value: 'none', label: 'None' },
            ],
            default: 'slide',
        },
        {
            key: 'font_size',
            label: 'Text Size (px)',
            type: 'select',
            options: [
                { value: '12', label: 'Small (12px)' },
                { value: '14', label: 'Normal (14px)' },
                { value: '16', label: 'Large (16px)' },
                { value: '18', label: 'Extra Large (18px)' },
            ],
            default: '14',
        },
        {
            key: 'bar_height',
            label: 'Bar Height',
            type: 'select',
            options: [
                { value: 'compact', label: 'Compact' },
                { value: 'normal', label: 'Normal' },
                { value: 'tall', label: 'Tall' },
            ],
            default: 'normal',
        },
    ],
    design: [
        { key: 'bg_color', label: 'Bar Background Color', type: 'color', default: '#4F46E5' },
        { key: 'text_color', label: 'Text Color', type: 'color', default: '#FFFFFF' },
        // Filled button colors
        { key: 'btn_bg_color', label: 'Button Background (Filled style)', type: 'color', default: '#FFFFFF', showWhen: { key: 'cta_style', value: 'filled' } },
        { key: 'btn_text_color', label: 'Button Text Color (Filled style)', type: 'color', default: '#4F46E5', showWhen: { key: 'cta_style', value: 'filled' } },
        // Outlined button colors
        { key: 'btn_outline_color', label: 'Button Border Color (Outlined style)', type: 'color', default: '#FFFFFF', hint: 'Border and text color for the outlined button.', showWhen: { key: 'cta_style', value: 'outlined' } },
        { key: 'border_radius', label: 'Corner Roundness (px)', type: 'number', default: 0, min: 0, max: 20, hint: '0 for sharp edges (full-width bar).' },
    ],
};

const flash_sale_scheduler = {
    positions: ['after_price', 'before_add_to_cart'],
    customUI: 'flash_sales',
    general: [
        {
            key: '_info',
            label: '',
            type: 'info',
            text: 'Create flash sales with deal banners on product pages. Configure the visual banner below, then create sales in the Flash Sales section.',
        },
        // ── Banner Texts ──
        {
            key: 'badge_text',
            label: 'Badge Text',
            type: 'text',
            default: '⚡ Flash Sale',
        },
        {
            key: 'countdown_label',
            label: 'Countdown Label',
            type: 'text',
            default: 'Ends in:',
        },
        {
            key: 'savings_text',
            label: 'Savings Text',
            type: 'text',
            default: 'You save {percent}% on this deal!',
            hint: 'Use {percent} for the savings percentage.',
        },
        {
            key: 'progress_text',
            label: 'Progress Bar Text',
            type: 'text',
            default: '{claimed}% claimed',
            hint: 'Use {claimed} for the claimed percentage.',
        },
        {
            key: 'ended_text',
            label: 'Ended Message',
            type: 'text',
            default: 'This deal has ended!',
        },
        // ── Toggle Elements ──
        {
            key: 'show_countdown',
            label: 'Show Countdown Timer',
            type: 'toggle',
            default: true,
        },
        {
            key: 'show_savings',
            label: 'Show Savings Percentage',
            type: 'toggle',
            default: true,
        },
        {
            key: 'show_progress',
            label: 'Show Progress Bar',
            type: 'toggle',
            default: true,
        },
        // ── Claimed/Progress Configuration ──
        {
            key: 'claimed_mode',
            label: 'Progress Bar Source',
            type: 'select',
            options: [
                { value: 'stock', label: 'Based on stock — (initial stock - current stock) / initial stock' },
                { value: 'sales', label: 'Based on total sales — total_sales / target amount' },
                { value: 'manual', label: 'Manual — you set total available and sold count' },
            ],
            default: 'stock',
            hint: 'How the "X% claimed" percentage is calculated.',
            showWhen: { key: 'show_progress', value: true },
        },
        {
            key: 'claimed_total',
            label: 'Total Available / Target',
            type: 'number',
            default: 100,
            min: 1,
            hint: 'For stock mode: the initial stock quantity when the sale started. For sales mode: the target number of sales. For manual: the total units available.',
            showWhen: { key: 'show_progress', value: true },
        },
        {
            key: 'claimed_sold',
            label: 'Units Already Sold (manual mode)',
            type: 'number',
            default: 0,
            min: 0,
            hint: 'Only used in manual mode. How many units have been claimed.',
            showWhen: { key: 'claimed_mode', value: 'manual' },
        },
    ],
    design: [
        { key: 'bg_color', label: 'Banner Background', type: 'color', default: '#FEF2F2' },
        { key: 'border_color', label: 'Border Color', type: 'color', default: '#EF4444' },
        { key: 'badge_bg', label: 'Badge Background', type: 'color', default: '#EF4444' },
        { key: 'badge_text', label: 'Badge Text Color', type: 'color', default: '#FFFFFF' },
        { key: 'text_color', label: 'Text Color', type: 'color', default: '#991B1B' },
        { key: 'bar_color', label: 'Progress Bar Color', type: 'color', default: '#EF4444' },
    ],
};

const urgency_escalator = {
    positions: ['after_price', 'before_add_to_cart', 'after_rating', 'after_add_to_cart'],
    general: [
        {
            key: 'source',
            label: 'Deadline Source',
            type: 'select',
            options: [
                { value: 'sale_end', label: 'Product Sale End Date' },
                { value: 'custom', label: 'Custom End Date' },
            ],
            default: 'sale_end',
            hint: 'Uses the WooCommerce sale schedule or a custom date you set.',
        },
        {
            key: 'custom_end_date',
            label: 'Custom End Date',
            type: 'datetime',
            default: '',
            showWhen: { key: 'source', value: 'custom' },
        },
        // ── Escalation Messages ──
        {
            key: '_levels_info',
            label: '',
            type: 'info',
            text: 'Configure the message for each urgency level. The module automatically picks the matching level based on remaining time. Use {days} and {hours} as dynamic placeholders.',
        },
        {
            key: 'level_1_message',
            label: 'Level 1: Calm (more than 3 days left)',
            type: 'text',
            default: 'Sale ending soon',
            hint: 'Shown when >72 hours remain. Subtle, informational.',
        },
        {
            key: 'level_2_message',
            label: 'Level 2: Attention (1–3 days left)',
            type: 'text',
            default: 'Sale ends in {days} days!',
            hint: 'Use {days} for the number of remaining days.',
        },
        {
            key: 'level_3_message',
            label: 'Level 3: Urgent (last day, >6 hours)',
            type: 'text',
            default: 'Last day! Sale ends today!',
        },
        {
            key: 'level_4_message',
            label: 'Level 4: Critical (last 6 hours)',
            type: 'text',
            default: 'Only {hours} hours left!',
            hint: 'Use {hours} for remaining hours. Adds pulse animation.',
        },
        {
            key: 'level_5_message',
            label: 'Level 5: Final (last hour)',
            type: 'text',
            default: 'Last minutes! Act NOW!',
            hint: 'Most intense level. Adds shake animation.',
        },
        // ── Expiry ──
        {
            key: 'expired_action',
            label: 'When Deadline Passes',
            type: 'select',
            options: [
                { value: 'hide', label: 'Hide the message' },
                { value: 'message', label: 'Show expired message' },
            ],
            default: 'hide',
        },
        {
            key: 'expired_message',
            label: 'Expired Message',
            type: 'text',
            default: 'This offer has ended.',
            showWhen: { key: 'expired_action', value: 'message' },
        },
        // ── Display ──
        {
            key: 'show_icon',
            label: 'Show Icon',
            type: 'toggle',
            default: true,
            hint: 'Icon changes automatically per level (ℹ → ⚠ → 🔥).',
        },
        {
            key: 'size',
            label: 'Size',
            type: 'select',
            options: [
                { value: 'small', label: 'Small — subtle inline notice' },
                { value: 'medium', label: 'Medium — default' },
                { value: 'large', label: 'Large — prominent banner' },
            ],
            default: 'medium',
        },
        {
            key: 'width',
            label: 'Width',
            type: 'select',
            options: [
                { value: 'auto', label: 'Auto (fit content)' },
                { value: 'full', label: 'Full Width (100%)' },
                { value: '300px', label: '300px' },
                { value: '400px', label: '400px' },
                { value: '500px', label: '500px' },
            ],
            default: 'auto',
        },
        {
            key: 'alignment',
            label: 'Alignment',
            type: 'select',
            options: [
                { value: 'left', label: 'Left' },
                { value: 'center', label: 'Center' },
                { value: 'right', label: 'Right' },
            ],
            default: 'left',
        },
        {
            key: 'margin_top',
            label: 'Top Margin (px)',
            type: 'number',
            default: 8,
            min: 0,
            max: 60,
        },
        {
            key: 'margin_bottom',
            label: 'Bottom Margin (px)',
            type: 'number',
            default: 8,
            min: 0,
            max: 60,
        },
    ],
    design: [
        // ── Normal level (calm) ──
        { key: 'color_normal', label: 'Normal — Text Color', type: 'color', default: '#6B7280' },
        { key: 'bg_normal', label: 'Normal — Background', type: 'color', default: '#F3F4F6' },
        { key: 'border_normal', label: 'Normal — Border', type: 'color', default: '#D1D5DB' },
        // ── Warning level ──
        { key: 'color_warning', label: 'Warning — Text Color', type: 'color', default: '#92400E' },
        { key: 'bg_warning', label: 'Warning — Background', type: 'color', default: '#FFFBEB' },
        { key: 'border_warning', label: 'Warning — Border', type: 'color', default: '#FDE68A' },
        // ── Urgent level ──
        { key: 'color_urgent', label: 'Urgent — Text Color', type: 'color', default: '#991B1B' },
        { key: 'bg_urgent', label: 'Urgent — Background', type: 'color', default: '#FEF2F2' },
        { key: 'border_urgent', label: 'Urgent — Border', type: 'color', default: '#FECACA' },
        // ── Shape ──
        { key: 'border_radius', label: 'Corner Roundness (px)', type: 'number', default: 6, min: 0, max: 30 },
        { key: 'font_weight', label: 'Font Weight', type: 'select', options: [
            { value: '400', label: 'Normal (400)' },
            { value: '500', label: 'Medium (500)' },
            { value: '600', label: 'Semi-Bold (600)' },
            { value: '700', label: 'Bold (700)' },
        ], default: '600' },
    ],
};

// ─── Social Proof ────────────────────────────────────

const recent_purchases = {
    positions: [], // Floating popup — position handled by popup_position field
    general: [
        {
            key: 'data_source',
            label: 'Data Source',
            type: 'select',
            options: [
                { value: 'auto', label: 'Auto — real orders first, demo data if no orders' },
                { value: 'real_only', label: 'Real orders only — hide if no orders' },
                { value: 'demo', label: 'Demo/simulated — always use generated data' },
            ],
            default: 'auto',
            hint: 'Auto is recommended: shows real orders when available, falls back to simulated data for new stores.',
        },
        {
            key: 'demo_names',
            label: 'Demo Names (comma-separated)',
            type: 'text',
            default: 'Maria, Carlos, Ana, Pedro, Sofia, Juan, Laura, Diego, Valentina, Luis',
            hint: 'First names used when showing simulated data. Comma-separated.',
        },
        {
            key: 'demo_cities',
            label: 'Demo Cities (comma-separated)',
            type: 'text',
            default: 'Madrid, Barcelona, Buenos Aires, Mexico City, Bogota, Lima, Santiago, Miami',
            hint: 'City names used when showing simulated data. Comma-separated.',
        },
        {
            key: 'time_window',
            label: 'Show Orders From Last',
            type: 'select',
            options: [
                { value: '3600', label: '1 hour' },
                { value: '86400', label: '24 hours' },
                { value: '604800', label: '7 days' },
                { value: '2592000', label: '30 days' },
            ],
            default: '86400',
        },
        {
            key: 'product_filter',
            label: 'Show Purchases Of',
            type: 'select',
            options: [
                { value: 'current_product', label: 'This exact product only' },
                { value: 'current_category', label: 'Products in same category' },
                { value: 'all', label: 'Any product in the store' },
            ],
            default: 'current_category',
        },
        {
            key: 'message_template',
            label: 'Message Template',
            type: 'text',
            default: '{name} from {city} bought {product}',
            hint: 'Use {name}, {city}, {product} as placeholders. They render as bold text.',
        },
        {
            key: 'anonymize',
            label: 'Anonymize Customer Names',
            type: 'toggle',
            default: true,
            hint: 'Shows "A***" instead of full first name.',
        },
        // ── Timing ──
        {
            key: 'initial_delay',
            label: 'Initial Delay (seconds)',
            type: 'number',
            default: 3,
            min: 0,
            max: 30,
            hint: 'Wait this many seconds after page load before showing first popup.',
        },
        {
            key: 'display_duration',
            label: 'Show Each Popup For (seconds)',
            type: 'number',
            default: 5,
            min: 2,
            max: 15,
        },
        {
            key: 'rotation_interval',
            label: 'Pause Between Popups (seconds)',
            type: 'number',
            default: 8,
            min: 3,
            max: 60,
        },
        {
            key: 'max_per_session',
            label: 'Max Notifications Per Visit',
            type: 'number',
            default: 5,
            min: 1,
            max: 20,
        },
        // ── Display Options ──
        {
            key: 'popup_position',
            label: 'Popup Position',
            type: 'select',
            options: [
                { value: 'bottom-left', label: 'Bottom Left' },
                { value: 'bottom-right', label: 'Bottom Right' },
                { value: 'top-left', label: 'Top Left' },
                { value: 'top-right', label: 'Top Right' },
            ],
            default: 'bottom-left',
        },
        {
            key: 'show_image',
            label: 'Show Product Image',
            type: 'toggle',
            default: true,
        },
        {
            key: 'show_time',
            label: 'Show Time Ago',
            type: 'toggle',
            default: true,
            hint: 'Shows "2 minutes ago" with a green dot.',
        },
        {
            key: 'show_close',
            label: 'Show Close Button',
            type: 'toggle',
            default: true,
        },
        // ── Time Format Texts ──
        {
            key: 'time_just_now',
            label: 'Time Text: Just Now',
            type: 'text',
            default: 'just now',
        },
        {
            key: 'time_seconds',
            label: 'Time Text: Seconds',
            type: 'text',
            default: '{n} seconds ago',
            hint: 'Use {n} for the number.',
        },
        {
            key: 'time_minutes',
            label: 'Time Text: Minutes',
            type: 'text',
            default: '{n} minutes ago',
            hint: 'Use {n} for the number. Example: "hace {n} minutos"',
        },
        {
            key: 'time_hours',
            label: 'Time Text: Hours',
            type: 'text',
            default: '{n} hours ago',
            hint: 'Use {n} for the number.',
        },
        {
            key: 'time_days',
            label: 'Time Text: Days',
            type: 'text',
            default: '{n} days ago',
            hint: 'Use {n} for the number.',
        },
    ],
    design: [
        { key: 'bg_color', label: 'Card Background', type: 'color', default: '#FFFFFF' },
        { key: 'text_color', label: 'Text Color', type: 'color', default: '#374151' },
        { key: 'accent_color', label: 'Verified Dot Color', type: 'color', default: '#10B981' },
        { key: 'border_color', label: 'Border Color', type: 'color', default: '#E5E7EB' },
        { key: 'shadow', label: 'Shadow', type: 'select', options: [
            { value: 'none', label: 'None' },
            { value: 'small', label: 'Small' },
            { value: 'medium', label: 'Medium (default)' },
            { value: 'large', label: 'Large' },
        ], default: 'medium' },
        { key: 'border_radius', label: 'Corner Roundness (px)', type: 'number', default: 10, min: 0, max: 24 },
        { key: 'font_size', label: 'Font Size (px)', type: 'number', default: 13, min: 11, max: 18 },
        { key: 'max_width', label: 'Card Max Width (px)', type: 'number', default: 340, min: 260, max: 500 },
    ],
};

const visitors_counter = {
    positions: ['after_title', 'after_rating', 'before_add_to_cart', 'after_price'],
    general: [
        {
            key: 'message',
            label: 'Message Template',
            type: 'text',
            default: '{count} people are viewing this right now',
            hint: 'Use {count} for the viewer number.',
        },
        {
            key: 'min_count',
            label: 'Minimum Count to Display',
            type: 'number',
            default: 5,
            min: 1,
            max: 100,
            hint: 'If real visitors are fewer, this minimum is shown instead. Also acts as the base number for new products.',
        },
        {
            key: 'display_format',
            label: 'Number Format',
            type: 'select',
            options: [
                { value: 'exact', label: 'Exact number (47)' },
                { value: 'range', label: 'Range (45-50)' },
                { value: 'rounded', label: 'Rounded (45+)' },
            ],
            default: 'exact',
        },
        {
            key: 'show_icon',
            label: 'Show Icon',
            type: 'toggle',
            default: true,
        },
        {
            key: 'icon',
            label: 'Icon',
            type: 'select',
            options: [
                { value: 'fire', label: '🔥 Fire' },
                { value: 'eye', label: '👁 Eye' },
                { value: 'people', label: '👥 People' },
                { value: 'bolt', label: '⚡ Lightning' },
            ],
            default: 'fire',
            showWhen: { key: 'show_icon', value: true },
        },
        {
            key: 'show_dot',
            label: 'Show Live Pulse Dot',
            type: 'toggle',
            default: true,
            hint: 'Animated green dot indicating live/real-time data.',
        },
        {
            key: 'update_interval',
            label: 'AJAX Update Interval (seconds)',
            type: 'number',
            default: 60,
            min: 15,
            max: 300,
            hint: 'How often the count refreshes via AJAX. Higher = less server load.',
        },
        {
            key: 'size',
            label: 'Size',
            type: 'select',
            options: [
                { value: 'small', label: 'Small' },
                { value: 'medium', label: 'Medium' },
                { value: 'large', label: 'Large' },
            ],
            default: 'medium',
        },
        {
            key: 'width',
            label: 'Width',
            type: 'select',
            options: [
                { value: 'auto', label: 'Auto (fit content)' },
                { value: 'full', label: 'Full Width' },
                { value: '300px', label: '300px' },
            ],
            default: 'auto',
        },
        {
            key: 'margin_top',
            label: 'Top Margin (px)',
            type: 'number',
            default: 8,
            min: 0,
            max: 40,
        },
        {
            key: 'margin_bottom',
            label: 'Bottom Margin (px)',
            type: 'number',
            default: 8,
            min: 0,
            max: 40,
        },
    ],
    design: [
        { key: 'text_color', label: 'Text Color', type: 'color', default: '#DC2626' },
        { key: 'icon_color', label: 'Icon Color', type: 'color', default: '#DC2626' },
        { key: 'dot_color', label: 'Pulse Dot Color', type: 'color', default: '#10B981' },
        { key: 'bg_color', label: 'Background Color', type: 'color', default: 'transparent', hint: 'Set transparent for no background.' },
        { key: 'border', label: 'Border', type: 'select', options: [
            { value: 'none', label: 'None' },
            { value: 'solid', label: 'Solid' },
            { value: 'dashed', label: 'Dashed' },
        ], default: 'none' },
        { key: 'border_color', label: 'Border Color', type: 'color', default: '#E5E7EB', showWhen: { key: 'border', value: 'solid' } },
        { key: 'border_radius', label: 'Corner Roundness (px)', type: 'number', default: 6, min: 0, max: 20 },
        { key: 'font_size', label: 'Font Size (px)', type: 'number', default: 13, min: 10, max: 20 },
        { key: 'font_weight', label: 'Font Weight', type: 'select', options: [
            { value: '400', label: 'Normal' },
            { value: '500', label: 'Medium' },
            { value: '600', label: 'Semi-Bold' },
            { value: '700', label: 'Bold' },
        ], default: '600' },
        { key: 'padding', label: 'Padding', type: 'select', options: [
            { value: '0', label: 'None' },
            { value: '4px 8px', label: 'Compact' },
            { value: '6px 10px', label: 'Normal' },
            { value: '10px 16px', label: 'Spacious' },
        ], default: '6px 10px' },
    ],
};

const sales_counter = {
    positions: ['after_title', 'after_rating', 'after_price', 'before_add_to_cart'],
    general: [
        {
            key: 'message',
            label: 'Message Template',
            type: 'text',
            default: '{count} customers bought this product',
            hint: 'Use {count} for the number. Example: "{count} personas ya compraron esto"',
        },
        {
            key: 'format',
            label: 'Number Format',
            type: 'select',
            options: [
                { value: 'exact', label: 'Exact (1247)' },
                { value: 'friendly', label: 'Friendly (1,247)' },
                { value: 'rounded', label: 'Rounded (1.2K)' },
            ],
            default: 'friendly',
        },
        {
            key: 'base_offset',
            label: 'Base Offset',
            type: 'number',
            default: 0,
            min: 0,
            hint: 'Adds this number to real WooCommerce sales. Useful for new stores.',
        },
        {
            key: 'min_to_show',
            label: 'Minimum Sales to Display',
            type: 'number',
            default: 1,
            min: 0,
            hint: 'Hide the counter if total sales (including offset) are below this.',
        },
        {
            key: 'show_icon',
            label: 'Show Icon',
            type: 'toggle',
            default: true,
        },
        {
            key: 'icon',
            label: 'Icon',
            type: 'select',
            options: [
                { value: 'check', label: '✅ Checkmark' },
                { value: 'bag', label: '🛍️ Shopping Bag' },
                { value: 'people', label: '👥 People' },
                { value: 'star', label: '⭐ Star' },
                { value: 'fire', label: '🔥 Fire' },
            ],
            default: 'check',
            showWhen: { key: 'show_icon', value: true },
        },
        {
            key: 'size',
            label: 'Size',
            type: 'select',
            options: [
                { value: 'small', label: 'Small' },
                { value: 'medium', label: 'Medium' },
                { value: 'large', label: 'Large' },
            ],
            default: 'medium',
        },
        {
            key: 'width',
            label: 'Width',
            type: 'select',
            options: [
                { value: 'auto', label: 'Auto (fit content)' },
                { value: 'full', label: 'Full Width' },
                { value: '300px', label: '300px' },
            ],
            default: 'auto',
        },
        {
            key: 'margin_top',
            label: 'Top Margin (px)',
            type: 'number',
            default: 6,
            min: 0,
            max: 40,
        },
        {
            key: 'margin_bottom',
            label: 'Bottom Margin (px)',
            type: 'number',
            default: 6,
            min: 0,
            max: 40,
        },
    ],
    design: [
        { key: 'text_color', label: 'Text Color', type: 'color', default: '#166534' },
        { key: 'icon_color', label: 'Icon Color', type: 'color', default: '#22C55E' },
        { key: 'bg_color', label: 'Background', type: 'color', default: '#F0FDF4' },
        { key: 'border', label: 'Border', type: 'select', options: [
            { value: 'none', label: 'None' },
            { value: 'solid', label: 'Solid' },
            { value: 'dashed', label: 'Dashed' },
        ], default: 'none' },
        { key: 'border_color', label: 'Border Color', type: 'color', default: '#BBF7D0', showWhen: { key: 'border', value: 'solid' } },
        { key: 'border_radius', label: 'Corner Roundness (px)', type: 'number', default: 6, min: 0, max: 20 },
        { key: 'font_size', label: 'Font Size (px)', type: 'number', default: 13, min: 10, max: 20 },
        { key: 'font_weight', label: 'Font Weight', type: 'select', options: [
            { value: '400', label: 'Normal' },
            { value: '500', label: 'Medium' },
            { value: '600', label: 'Semi-Bold' },
            { value: '700', label: 'Bold' },
        ], default: '600' },
        { key: 'padding', label: 'Padding', type: 'select', options: [
            { value: '0', label: 'None' },
            { value: '4px 8px', label: 'Compact' },
            { value: '6px 10px', label: 'Normal' },
            { value: '10px 16px', label: 'Spacious' },
        ], default: '6px 10px' },
    ],
};

const best_seller_badge = {
    positions: ['after_title', 'after_price', 'after_rating', 'before_add_to_cart', 'product_image'],
    general: [
        {
            key: 'top_n',
            label: 'Top N Products',
            type: 'number',
            default: 10,
            min: 1,
            max: 50,
            hint: 'How many top-selling products per category get the badge.',
        },
        {
            key: 'period',
            label: 'Calculation Period',
            type: 'select',
            options: [
                { value: 'week', label: 'Last 7 days' },
                { value: 'month', label: 'Last 30 days' },
                { value: 'quarter', label: 'Last 90 days' },
                { value: 'year', label: 'Last 365 days' },
            ],
            default: 'month',
        },
        // ── Badge Content ──
        {
            key: 'show_rank',
            label: 'Show Rank Number (#1, #2...)',
            type: 'toggle',
            default: true,
            hint: 'Like Amazon: "#1 Best Seller in Television".',
        },
        {
            key: 'show_category',
            label: 'Show Category Name',
            type: 'toggle',
            default: true,
            hint: 'Shows the product category in the badge text.',
            showWhen: { key: 'show_rank', value: true },
        },
        {
            key: 'rank_category_text',
            label: 'Text: Rank + Category',
            type: 'text',
            default: '#{rank} in {category}',
            hint: 'Shown when both rank and category are enabled. Use {rank} and {category}. Example: "#{rank} Más vendido en {category}"',
            showWhen: { key: 'show_category', value: true },
        },
        {
            key: 'rank_only_text',
            label: 'Text: Rank Only (no category)',
            type: 'text',
            default: '#{rank} Best Seller',
            hint: 'Shown when rank is enabled but category is disabled. Use {rank}. Example: "#{rank} Más vendido"',
            showWhen: { key: 'show_rank', value: true },
        },
        {
            key: 'badge_text',
            label: 'Text: No Rank (generic)',
            type: 'text',
            default: 'Best Seller',
            hint: 'Shown when rank is disabled. Example: "Más vendido", "Top Seller"',
        },
        {
            key: 'fallback_category',
            label: 'Fallback Category Name',
            type: 'text',
            default: 'All Products',
            hint: 'Replaces {category} when the product has no category. Example: "Todos los productos"',
            showWhen: { key: 'show_category', value: true },
        },
        {
            key: 'show_icon',
            label: 'Show Star Icon',
            type: 'toggle',
            default: true,
        },
        // ── Display Scope ──
        {
            key: 'show_on_single',
            label: 'Show on Product Page',
            type: 'toggle',
            default: true,
        },
        {
            key: 'show_on_catalog',
            label: 'Show on Shop / Category Pages',
            type: 'toggle',
            default: true,
            hint: 'Badge appears on product cards in shop/category/search listings.',
        },
        {
            key: 'manual_ids',
            label: 'Manual Override: Product IDs',
            type: 'text',
            default: '',
            hint: 'Comma-separated IDs that always show as #1 Best Seller.',
        },
        {
            key: 'min_sales',
            label: 'Minimum Sales to Qualify',
            type: 'number',
            default: 1,
            min: 1,
            max: 100,
            hint: 'Products with fewer sales than this are excluded from ranking. Prevents showing badges on products with 0 sales.',
        },
        {
            key: 'size',
            label: 'Badge Size',
            type: 'select',
            options: [
                { value: 'small', label: 'Small (compact)' },
                { value: 'medium', label: 'Medium' },
                { value: 'large', label: 'Large (prominent)' },
            ],
            default: 'medium',
        },
        {
            key: 'width',
            label: 'Width',
            type: 'select',
            options: [
                { value: 'auto', label: 'Auto (fit content)' },
                { value: 'full', label: 'Full Width' },
                { value: '200px', label: '200px' },
                { value: '300px', label: '300px' },
            ],
            default: 'auto',
        },
    ],
    design: [
        {
            key: 'style',
            label: 'Badge Style',
            type: 'select',
            options: [
                { value: 'amazon', label: 'Amazon — orange badge (#E47911)' },
                { value: 'temu', label: 'Temu — red-orange compact (#FB5533)' },
                { value: 'aliexpress', label: 'AliExpress — red badge (#E52F20)' },
                { value: 'mercadolibre', label: 'MercadoLibre — yellow pill (#FFE600)' },
                { value: 'minimal', label: 'Minimal — outlined, transparent' },
                { value: 'banner', label: 'Banner — full width strip' },
            ],
            default: 'amazon',
        },
        { key: 'bg_color', label: 'Main Color', type: 'color', default: '#E67E22', hint: 'Background for Amazon/Ribbon. Accent for Minimal. Ignored for MercadoLibre.' },
        { key: 'text_color', label: 'Text Color', type: 'color', default: '#FFFFFF' },
        { key: 'rank_bg', label: 'Rank Number Background', type: 'color', default: '#CC6A10' },
        { key: 'font_size', label: 'Font Size (px)', type: 'number', default: 12, min: 9, max: 18 },
        { key: 'border_radius', label: 'Corner Roundness (px)', type: 'number', default: 4, min: 0, max: 30 },
        { key: 'padding', label: 'Padding', type: 'select', options: [
            { value: '3px 6px', label: 'Compact' },
            { value: '5px 10px', label: 'Normal' },
            { value: '6px 14px', label: 'Spacious' },
        ], default: '5px 10px' },
    ],
};

const satisfaction_rate = {
    positions: ['after_rating', 'after_title', 'after_price', 'before_add_to_cart'],
    general: [
        {
            key: 'formula',
            label: 'Calculation Formula',
            type: 'select',
            options: [
                { value: 'percentage_4plus', label: '% of reviews with 4+ stars' },
                { value: 'average_converted', label: 'Average rating converted to %' },
            ],
            default: 'percentage_4plus',
            hint: '4+ stars: counts reviews with 4 or 5 stars. Average: converts average rating to percentage (4.5/5 = 90%).',
        },
        {
            key: 'message',
            label: 'Message Template',
            type: 'text',
            default: '{rate}% buyer satisfaction',
            hint: 'Use {rate} for the percentage. Examples: "{rate}% satisfacción", "{rate}% recommended"',
        },
        {
            key: 'min_reviews',
            label: 'Minimum Reviews to Display',
            type: 'number',
            default: 3,
            min: 1,
            hint: 'Module is hidden if the product has fewer reviews than this.',
        },
        {
            key: 'show_bar',
            label: 'Show Progress Bar',
            type: 'toggle',
            default: true,
        },
        {
            key: 'show_review_count',
            label: 'Show Review Count',
            type: 'toggle',
            default: true,
        },
        {
            key: 'count_text',
            label: 'Review Count Text',
            type: 'text',
            default: 'Based on {count} reviews',
            hint: 'Use {count} for the number of reviews. Example: "Basado en {count} opiniones"',
            showWhen: { key: 'show_review_count', value: true },
        },
        {
            key: 'show_icon',
            label: 'Show Icon',
            type: 'toggle',
            default: true,
        },
        {
            key: 'icon',
            label: 'Icon',
            type: 'select',
            options: [
                { value: 'thumbsup', label: '👍 Thumbs Up' },
                { value: 'check', label: '✅ Check' },
                { value: 'star', label: '⭐ Star' },
                { value: 'heart', label: '❤️ Heart' },
            ],
            default: 'thumbsup',
            showWhen: { key: 'show_icon', value: true },
        },
        {
            key: 'size',
            label: 'Size',
            type: 'select',
            options: [
                { value: 'small', label: 'Small' },
                { value: 'medium', label: 'Medium' },
                { value: 'large', label: 'Large' },
            ],
            default: 'medium',
        },
        {
            key: 'width',
            label: 'Width',
            type: 'select',
            options: [
                { value: 'auto', label: 'Auto' },
                { value: 'full', label: 'Full Width' },
                { value: '300px', label: '300px' },
            ],
            default: 'auto',
        },
        {
            key: 'margin_top',
            label: 'Top Margin (px)',
            type: 'number',
            default: 8,
            min: 0,
            max: 40,
        },
        {
            key: 'margin_bottom',
            label: 'Bottom Margin (px)',
            type: 'number',
            default: 8,
            min: 0,
            max: 40,
        },
        // ── Preview Mode ──
        {
            key: 'preview_mode',
            label: 'Preview / Demo Mode',
            type: 'toggle',
            default: false,
            hint: 'Shows a simulated satisfaction rate when the product has no reviews yet. Useful for previewing the design or new stores.',
        },
        {
            key: 'preview_rate',
            label: 'Preview: Satisfaction %',
            type: 'number',
            default: 95,
            min: 1,
            max: 100,
            showWhen: { key: 'preview_mode', value: true },
        },
        {
            key: 'preview_count',
            label: 'Preview: Review Count',
            type: 'number',
            default: 48,
            min: 1,
            hint: 'Simulated number of reviews.',
            showWhen: { key: 'preview_mode', value: true },
        },
    ],
    design: [
        {
            key: 'style',
            label: 'Display Style',
            type: 'select',
            options: [
                { value: 'card', label: 'Card — colored background with bar (current)' },
                { value: 'clean', label: 'Clean — no background, just text and bar (Amazon-like)' },
                { value: 'inline', label: 'Inline — single line with mini bar (compact)' },
                { value: 'bordered', label: 'Bordered — white bg with subtle border (MercadoLibre-like)' },
                { value: 'pill', label: 'Pill — compact badge, no bar (Temu-like)' },
            ],
            default: 'card',
        },
        { key: 'text_color', label: 'Text Color', type: 'color', default: '#065F46' },
        { key: 'bg_color', label: 'Background Color', type: 'color', default: '#ECFDF5' },
        { key: 'bar_color', label: 'Progress Bar Fill', type: 'color', default: '#10B981' },
        { key: 'bar_bg_color', label: 'Progress Bar Track', type: 'color', default: '#D1FAE5' },
        { key: 'count_color', label: 'Review Count Text Color', type: 'color', default: '#6B7280' },
        { key: 'bar_height', label: 'Bar Height (px)', type: 'number', default: 6, min: 2, max: 16 },
        { key: 'border', label: 'Border', type: 'select', options: [
            { value: 'none', label: 'None' },
            { value: 'solid', label: 'Solid' },
        ], default: 'none' },
        { key: 'border_color', label: 'Border Color', type: 'color', default: '#A7F3D0', showWhen: { key: 'border', value: 'solid' } },
        { key: 'border_radius', label: 'Corner Roundness (px)', type: 'number', default: 8, min: 0, max: 20 },
        { key: 'font_size', label: 'Font Size (px)', type: 'number', default: 14, min: 11, max: 20 },
        { key: 'font_weight', label: 'Font Weight', type: 'select', options: [
            { value: '400', label: 'Normal' },
            { value: '600', label: 'Semi-Bold' },
            { value: '700', label: 'Bold' },
        ], default: '600' },
        { key: 'padding', label: 'Padding', type: 'select', options: [
            { value: '0', label: 'None' },
            { value: '6px 10px', label: 'Compact' },
            { value: '10px 14px', label: 'Normal' },
            { value: '14px 18px', label: 'Spacious' },
        ], default: '10px 14px' },
    ],
};

const bought_together = {
    positions: ['after_add_to_cart', 'after_product_summary'],
    general: [
        {
            key: 'max_products',
            label: 'Number of Suggested Products',
            type: 'number',
            default: 3,
            min: 2,
            max: 5,
        },
        {
            key: 'analysis_period',
            label: 'Analyze Orders From',
            type: 'select',
            options: [
                { value: '30', label: 'Last 30 days' },
                { value: '90', label: 'Last 90 days' },
                { value: '365', label: 'Last year' },
            ],
            default: '90',
        },
        {
            key: 'discount_percent',
            label: 'Bundle Discount (%)',
            type: 'number',
            default: 0,
            min: 0,
            max: 50,
            hint: 'Discount applied when customer buys all suggested products together. 0 = no discount.',
        },
        {
            key: 'section_title',
            label: 'Section Title',
            type: 'text',
            default: 'Frequently Bought Together',
        },
        {
            key: 'manual_product_ids',
            label: 'Manual Product IDs (fallback)',
            type: 'text',
            default: '',
            hint: 'Comma-separated product IDs to suggest when no order data is available.',
        },
    ],
    design: [
        {
            key: 'layout',
            label: 'Layout',
            type: 'select',
            options: [
                { value: 'horizontal', label: 'Horizontal (side by side)' },
                { value: 'vertical', label: 'Vertical (stacked)' },
            ],
            default: 'horizontal',
        },
        { key: 'accent_color', label: 'Accent / CTA Color', type: 'color', default: '#4F46E5' },
    ],
};

// ─── Export all schemas ──────────────────────────────

export const MODULE_SCHEMAS = {
    countdown_timer,
    stock_indicator,
    offer_bar,
    flash_sale_scheduler,
    urgency_escalator,
    recent_purchases,
    visitors_counter,
    sales_counter,
    best_seller_badge,
    satisfaction_rate,
    bought_together,
};

export const POSITION_OPTIONS_MAP = POSITION_OPTIONS;

export default MODULE_SCHEMAS;
