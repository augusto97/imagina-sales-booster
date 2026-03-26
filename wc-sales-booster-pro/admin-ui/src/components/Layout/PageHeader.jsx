import React from 'react';

const styles = {
  header: {
    padding: '24px 32px 0',
    display: 'flex',
    alignItems: 'flex-start',
    justifyContent: 'space-between',
    gap: 16,
    flexWrap: 'wrap',
  },
  textBlock: {
    flex: 1,
    minWidth: 200,
  },
  title: {
    fontSize: 'var(--wsb-text-2xl, 24px)',
    fontWeight: 700,
    color: 'var(--wsb-gray-900, #111827)',
    margin: 0,
    lineHeight: 1.2,
  },
  description: {
    fontSize: 'var(--wsb-text-sm, 13px)',
    color: 'var(--wsb-gray-500, #6B7280)',
    marginTop: 4,
  },
  actions: {
    display: 'flex',
    alignItems: 'center',
    gap: 8,
    flexShrink: 0,
  },
};

export default function PageHeader({ title, description, children }) {
  return (
    <div style={styles.header}>
      <div style={styles.textBlock}>
        <h1 style={styles.title}>{title}</h1>
        {description && <p style={styles.description}>{description}</p>}
      </div>
      {children && <div style={styles.actions}>{children}</div>}
    </div>
  );
}
