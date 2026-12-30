import React from 'react';
import { Link, useNavigate } from 'react-router-dom';
import Toggle from './Toggle';
import { money } from '../utils/money';
import Badge from './Badge';
import { ts } from '../i18n';
import { moduleNeeds } from '../utils/needs';
import { number } from '../utils/format';

const fmt = (n) => number(n, { notation: 'compact' });

const styles = {
  card: {
    background: '#fff',
    border: '1px solid var(--wsb-gray-200, #E5E7EB)',
    borderRadius: 'var(--wsb-radius-lg, 12px)',
    padding: '20px',
    cursor: 'pointer',
    transition: 'box-shadow 0.2s, border-color 0.2s',
    display: 'flex',
    flexDirection: 'column',
    gap: 12,
  },
  topRow: {
    display: 'flex',
    alignItems: 'flex-start',
    justifyContent: 'space-between',
    gap: 12,
  },
  icon: {
    width: 40,
    height: 40,
    borderRadius: 'var(--wsb-radius-md, 8px)',
    background: 'var(--wsb-primary-50, #EEF2FF)',
    color: 'var(--wsb-primary-600, #4F46E5)',
    display: 'flex',
    alignItems: 'center',
    justifyContent: 'center',
    fontSize: 20,
    flexShrink: 0,
  },
  info: {
    flex: 1,
    minWidth: 0,
  },
  name: {
    fontSize: 'var(--wsb-text-base, 14px)',
    fontWeight: 600,
    color: 'var(--wsb-gray-900, #111827)',
    marginBottom: 2,
    display: 'block',
    textDecoration: 'none',
    whiteSpace: 'nowrap',
    overflow: 'hidden',
    textOverflow: 'ellipsis',
  },
  description: {
    fontSize: 'var(--wsb-text-xs, 12px)',
    color: 'var(--wsb-gray-500, #596070)',
    lineHeight: 1.4,
    display: '-webkit-box',
    WebkitLineClamp: 2,
    WebkitBoxOrient: 'vertical',
    overflow: 'hidden',
  },
  stats: {
    flex: 1,
    fontSize: 12,
    color: 'var(--wsb-gray-500, #596070)',
    textAlign: 'right',
  },
  footer: {
    gap: 10,
    display: 'flex',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingTop: 8,
    borderTop: '1px solid var(--wsb-gray-100, #F3F4F6)',
  },
};

const ICONS = {
  countdown_timer: '⏳', stock_indicator: '📦', offer_bar: '📣', flash_sale_scheduler: '⚡', urgency_escalator: '🔥',
  recent_purchases: '🔔', visitors_counter: '👀', sales_counter: '🛍️', best_seller_badge: '🏆', satisfaction_rate: '👍',
  bought_together: '🧺', guarantee_box: '🛡️', trust_badges: '🔒', savings_calculator: '💰', free_shipping_bar: '🚚',
  sticky_add_to_cart: '📌', added_to_cart_popup: '✅', back_in_stock: '📩', usp_bar: '⭐', personalized_recommendations: '✨',
  delivery_estimator: '📅', comparison_table: '📊', product_video: '🎬', size_guide: '📏', clip_coupon: '🎟️',
  quantity_discounts: '🧮', cart_addons: '🛒', variation_swatches: '🎨', review_filters: '🔍', return_policy: '↩️', chat_button: '💬',
};

export default function ModuleCard({ module, stats, onToggle }) {
  const navigate = useNavigate();
  const pending = module.enabled && !!moduleNeeds(module.id, module.config?.settings);

  const handleClick = (e) => {
    // Don't navigate if clicking the toggle
    if (e.target.closest('.wsb-toggle, a')) return;
    navigate(`/module/${module.id}`);
  };

  const handleToggle = (enabled) => {
    if (onToggle) onToggle(module.id, enabled);
  };

  return (
    <div
      style={styles.card}
      onClick={handleClick}
      onMouseEnter={(e) => {
        e.currentTarget.style.boxShadow = '0 4px 6px -1px rgba(0,0,0,0.1)';
        e.currentTarget.style.borderColor = '#D1D5DB';
      }}
      onMouseLeave={(e) => {
        e.currentTarget.style.boxShadow = 'none';
        e.currentTarget.style.borderColor = '#E5E7EB';
      }}
    >
      <div style={styles.topRow}>
        <div style={styles.icon} aria-hidden="true">{ICONS[module.id] || '🧩'}</div>
        <div style={styles.info}>
          <Link to={`/module/${module.id}`} style={styles.name} className="wsb-module-link">{module.name}</Link>
          <div style={styles.description}>{module.description}</div>
        </div>
      </div>
      <div style={styles.footer}>
        {pending
          ? <Badge status="pending" label="Needs a detail from you" />
          : <Badge status={module.enabled ? 'active' : 'inactive'} label={module.enabled ? 'Switched on' : 'Switched off'} />}
        {stats && module.enabled && !pending && (
          <span style={styles.stats} title="Last 30 days">{ts('{seen} views · {clicks} clicks', { seen: fmt(stats.impression), clicks: fmt(stats.click) })}{stats.revenue > 0 ? ` · ${money(stats.revenue)}` : ''}</span>
        )}
        <Toggle aria-label={module.name} checked={module.enabled} onChange={handleToggle} />
      </div>
    </div>
  );
}
