import React from 'react';

export default function EmptyState({ icon, title, description, action }) {
  return (
    <div style={{
      display: 'flex',
      flexDirection: 'column',
      alignItems: 'center',
      justifyContent: 'center',
      padding: '60px 24px',
      textAlign: 'center',
    }}>
      {icon && (
        <div style={{
          width: 64,
          height: 64,
          borderRadius: '50%',
          background: 'var(--wsb-gray-100, #F3F4F6)',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          marginBottom: 16,
          color: 'var(--wsb-gray-500, #596070)',
        }}>
          {icon}
        </div>
      )}
      {title && (
        <h2 style={{
          fontSize: 'var(--wsb-text-lg, 16px)',
          fontWeight: 600,
          color: 'var(--wsb-gray-900, #111827)',
          marginBottom: 8,
        }}>
          {title}
        </h2>
      )}
      {description && (
        <p style={{
          fontSize: 'var(--wsb-text-sm, 13px)',
          color: 'var(--wsb-gray-500, #596070)',
          maxWidth: 360,
          margin: '0 0 20px',
        }}>
          {description}
        </p>
      )}
      {action}
    </div>
  );
}
