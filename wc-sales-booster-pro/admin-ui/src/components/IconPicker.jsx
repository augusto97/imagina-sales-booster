import React, { useState, useMemo } from 'react';

/**
 * Common Material Icons names for module configuration.
 */
const ICON_LIBRARY = [
  'timer', 'alarm', 'hourglass_empty', 'schedule',
  'inventory', 'inventory_2', 'warehouse', 'storefront',
  'savings', 'attach_money', 'payments', 'account_balance_wallet',
  'star', 'star_half', 'favorite', 'thumb_up',
  'security', 'verified_user', 'shield', 'gpp_good',
  'local_shipping', 'flight', 'delivery_dining', 'airport_shuttle',
  'lock', 'https', 'enhanced_encryption', 'vpn_key',
  'chat', 'forum', 'message', 'contact_support',
  'shopping_cart', 'add_shopping_cart', 'shopping_bag', 'store',
  'people', 'group', 'person', 'person_add',
  'visibility', 'trending_up', 'bar_chart', 'analytics',
  'notifications', 'campaign', 'celebration', 'emoji_events',
  'check_circle', 'task_alt', 'done_all', 'verified',
  'credit_card', 'receipt', 'price_check', 'sell',
  'local_offer', 'discount', 'loyalty', 'redeem',
  'bolt', 'flash_on', 'whatshot', 'local_fire_department',
  'photo_camera', 'videocam', 'image', 'collections',
  'straighten', 'square_foot', 'format_size', 'aspect_ratio',
  'refresh', 'sync', 'autorenew', 'loop',
  'info', 'help', 'question_mark', 'lightbulb',
  'share', 'public', 'language', 'travel_explore',
  'speed', 'rocket_launch', 'electric_bolt', 'auto_awesome',
];

const styles = {
  wrapper: {
    display: 'flex',
    flexDirection: 'column',
    gap: 10,
  },
  label: {
    fontSize: 'var(--wsb-text-sm, 13px)',
    fontWeight: 500,
    color: 'var(--wsb-gray-700, #374151)',
  },
  search: {
    padding: '6px 10px',
    fontSize: 'var(--wsb-text-sm, 13px)',
    border: '1px solid var(--wsb-gray-200, #E5E7EB)',
    borderRadius: 'var(--wsb-radius-sm, 6px)',
    outline: 'none',
    fontFamily: 'var(--wsb-font, sans-serif)',
    boxSizing: 'border-box',
    width: '100%',
  },
  grid: {
    display: 'grid',
    gridTemplateColumns: 'repeat(auto-fill, minmax(48px, 1fr))',
    gap: 6,
    maxHeight: 240,
    overflowY: 'auto',
    border: '1px solid var(--wsb-gray-200, #E5E7EB)',
    borderRadius: 'var(--wsb-radius-sm, 6px)',
    padding: 8,
    background: '#fff',
  },
  iconBtn: {
    display: 'flex',
    alignItems: 'center',
    justifyContent: 'center',
    width: '100%',
    aspectRatio: '1',
    border: '2px solid transparent',
    borderRadius: 'var(--wsb-radius-sm, 6px)',
    background: 'var(--wsb-gray-50, #F9FAFB)',
    cursor: 'pointer',
    fontSize: 22,
    color: 'var(--wsb-gray-700, #374151)',
    transition: 'all 0.15s',
    padding: 0,
    fontFamily: '"Material Icons", "Material Symbols Outlined", sans-serif',
  },
  iconBtnSelected: {
    borderColor: 'var(--wsb-primary-600, #4F46E5)',
    background: 'var(--wsb-primary-50, #EEF2FF)',
    color: 'var(--wsb-primary-600, #4F46E5)',
  },
  iconBtnHover: {
    background: 'var(--wsb-gray-100, #F3F4F6)',
  },
  selected: {
    display: 'flex',
    alignItems: 'center',
    gap: 8,
    padding: '6px 10px',
    background: 'var(--wsb-gray-50, #F9FAFB)',
    borderRadius: 'var(--wsb-radius-sm, 6px)',
    fontSize: 'var(--wsb-text-sm, 13px)',
    color: 'var(--wsb-gray-700, #374151)',
  },
  selectedIcon: {
    fontSize: 20,
    fontFamily: '"Material Icons", "Material Symbols Outlined", sans-serif',
    color: 'var(--wsb-primary-600, #4F46E5)',
  },
  noResults: {
    padding: '16px 0',
    textAlign: 'center',
    fontSize: 'var(--wsb-text-sm, 13px)',
    color: 'var(--wsb-gray-500, #6B7280)',
    gridColumn: '1 / -1',
  },
};

export default function IconPicker({ value, onChange }) {
  const [search, setSearch] = useState('');
  const [hoveredIcon, setHoveredIcon] = useState(null);

  const filteredIcons = useMemo(() => {
    if (!search) return ICON_LIBRARY;
    const q = search.toLowerCase();
    return ICON_LIBRARY.filter((icon) => icon.includes(q));
  }, [search]);

  return (
    <div style={styles.wrapper}>
      <span style={styles.label}>Icon</span>

      {/* Current selection */}
      {value && (
        <div style={styles.selected}>
          <span style={styles.selectedIcon}>{value}</span>
          <span>{value}</span>
        </div>
      )}

      {/* Search */}
      <input
        type="text"
        style={styles.search}
        value={search}
        onChange={(e) => setSearch(e.target.value)}
        placeholder="Search icons..."
      />

      {/* Icon grid */}
      <div style={styles.grid}>
        {filteredIcons.length === 0 && (
          <div style={styles.noResults}>No icons match your search</div>
        )}
        {filteredIcons.map((icon) => {
          const isSelected = value === icon;
          const isHovered = hoveredIcon === icon;
          return (
            <button
              key={icon}
              type="button"
              style={{
                ...styles.iconBtn,
                ...(isSelected ? styles.iconBtnSelected : {}),
                ...(isHovered && !isSelected ? styles.iconBtnHover : {}),
              }}
              onClick={() => onChange(icon)}
              onMouseEnter={() => setHoveredIcon(icon)}
              onMouseLeave={() => setHoveredIcon(null)}
              title={icon}
            >
              {icon}
            </button>
          );
        })}
      </div>
    </div>
  );
}
