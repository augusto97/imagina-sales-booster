import React from 'react';
import { useNavigate } from 'react-router-dom';
import Toggle from './Toggle';
import Badge from './Badge';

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
    fontWeight: 700,
    fontSize: 14,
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
    whiteSpace: 'nowrap',
    overflow: 'hidden',
    textOverflow: 'ellipsis',
  },
  description: {
    fontSize: 'var(--wsb-text-xs, 12px)',
    color: 'var(--wsb-gray-500, #6B7280)',
    lineHeight: 1.4,
    display: '-webkit-box',
    WebkitLineClamp: 2,
    WebkitBoxOrient: 'vertical',
    overflow: 'hidden',
  },
  footer: {
    display: 'flex',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingTop: 8,
    borderTop: '1px solid var(--wsb-gray-100, #F3F4F6)',
  },
};

export default function ModuleCard({ module, onToggle }) {
  const navigate = useNavigate();
  const initials = module.name
    .split(' ')
    .map((w) => w[0])
    .slice(0, 2)
    .join('')
    .toUpperCase();

  const handleClick = (e) => {
    // Don't navigate if clicking the toggle
    if (e.target.closest('.wsb-toggle')) return;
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
        <div style={styles.icon}>{initials}</div>
        <div style={styles.info}>
          <div style={styles.name}>{module.name}</div>
          <div style={styles.description}>{module.description}</div>
        </div>
      </div>
      <div style={styles.footer}>
        <Badge status={module.enabled ? 'active' : 'inactive'} />
        <Toggle checked={module.enabled} onChange={handleToggle} />
      </div>
    </div>
  );
}
