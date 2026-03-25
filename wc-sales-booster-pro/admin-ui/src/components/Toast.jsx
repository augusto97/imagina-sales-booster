import React from 'react';
import { useToast } from '../hooks/useToast';

const ICONS = {
  success: (
    <svg width="20" height="20" viewBox="0 0 20 20" fill="none">
      <path d="M10 18a8 8 0 100-16 8 8 0 000 16z" fill="#10B981" />
      <path d="M7 10l2 2 4-4" stroke="#fff" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" />
    </svg>
  ),
  error: (
    <svg width="20" height="20" viewBox="0 0 20 20" fill="none">
      <path d="M10 18a8 8 0 100-16 8 8 0 000 16z" fill="#EF4444" />
      <path d="M13 7l-6 6M7 7l6 6" stroke="#fff" strokeWidth="2" strokeLinecap="round" />
    </svg>
  ),
  warning: (
    <svg width="20" height="20" viewBox="0 0 20 20" fill="none">
      <path d="M10 18a8 8 0 100-16 8 8 0 000 16z" fill="#F59E0B" />
      <path d="M10 7v3M10 13h.01" stroke="#fff" strokeWidth="2" strokeLinecap="round" />
    </svg>
  ),
};

export default function ToastContainer() {
  const { toasts, removeToast } = useToast();

  if (toasts.length === 0) return null;

  return (
    <div style={{
      position: 'fixed',
      bottom: 24,
      right: 24,
      zIndex: 99999,
      display: 'flex',
      flexDirection: 'column',
      gap: 8,
    }}>
      {toasts.map((toast) => (
        <div
          key={toast.id}
          style={{
            display: 'flex',
            alignItems: 'center',
            gap: 10,
            padding: '12px 16px',
            background: '#fff',
            borderRadius: 'var(--wsb-radius-md, 8px)',
            boxShadow: '0 10px 25px rgba(0,0,0,0.12), 0 4px 10px rgba(0,0,0,0.08)',
            minWidth: 280,
            maxWidth: 400,
            fontSize: 14,
            fontFamily: 'var(--wsb-font, sans-serif)',
            color: '#374151',
            animation: 'wsb-toast-in 0.25s ease-out',
          }}
        >
          <span style={{ flexShrink: 0 }}>{ICONS[toast.type] || ICONS.success}</span>
          <span style={{ flex: 1 }}>{toast.message}</span>
          <button
            onClick={() => removeToast(toast.id)}
            style={{
              background: 'none',
              border: 'none',
              cursor: 'pointer',
              padding: 4,
              color: '#9CA3AF',
              fontSize: 16,
              lineHeight: 1,
            }}
          >
            &times;
          </button>
        </div>
      ))}
      <style>{`
        @keyframes wsb-toast-in {
          from { opacity: 0; transform: translateY(12px); }
          to { opacity: 1; transform: translateY(0); }
        }
      `}</style>
    </div>
  );
}
