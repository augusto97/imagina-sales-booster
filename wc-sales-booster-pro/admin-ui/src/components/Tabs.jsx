import React from 'react';

const styles = {
  tabs: {
    display: 'flex',
    gap: 0,
    borderBottom: '1px solid var(--wsb-gray-200, #E5E7EB)',
    marginBottom: 'var(--wsb-space-6, 24px)',
  },
  tab: {
    padding: '10px 20px',
    fontSize: 'var(--wsb-text-sm, 13px)',
    fontWeight: 500,
    color: 'var(--wsb-gray-500, #596070)',
    background: 'none',
    border: 'none',
    borderBottom: '2px solid transparent',
    cursor: 'pointer',
    fontFamily: 'var(--wsb-font, sans-serif)',
    transition: 'color 0.15s, border-color 0.15s',
    marginBottom: -1,
  },
  tabActive: {
    color: 'var(--wsb-primary-600, #4F46E5)',
    borderBottom: '2px solid var(--wsb-primary-600, #4F46E5)',
  },
};

export default function Tabs({ tabs = [], activeTab, onChange }) {
  return (
    <div style={styles.tabs}>
      {tabs.map((tab) => (
        <button
          key={tab.id}
          type="button"
          data-tab={tab.id}
          aria-pressed={activeTab === tab.id}
          style={{
            ...styles.tab,
            ...(activeTab === tab.id ? styles.tabActive : {}),
          }}
          onClick={() => onChange(tab.id)}
        >
          {tab.label}
        </button>
      ))}
    </div>
  );
}
