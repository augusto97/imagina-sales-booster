import React, { useEffect } from 'react';

const styles = {
  overlay: {
    position: 'fixed',
    inset: 0,
    background: 'rgba(0, 0, 0, 0.5)',
    display: 'flex',
    alignItems: 'center',
    justifyContent: 'center',
    zIndex: 99998,
    padding: 'var(--wsb-space-6, 24px)',
    animation: 'wsb-modal-fade 0.2s ease',
  },
  dialog: {
    background: '#fff',
    borderRadius: 'var(--wsb-radius-lg, 12px)',
    boxShadow: 'var(--wsb-shadow-lg, 0 10px 15px rgba(0,0,0,0.1))',
    width: '100%',
    maxWidth: 560,
    maxHeight: '85vh',
    display: 'flex',
    flexDirection: 'column',
    animation: 'wsb-modal-slide 0.25s ease',
  },
  header: {
    display: 'flex',
    alignItems: 'center',
    justifyContent: 'space-between',
    padding: '16px 24px',
    borderBottom: '1px solid var(--wsb-gray-200, #E5E7EB)',
  },
  title: {
    fontSize: 'var(--wsb-text-lg, 16px)',
    fontWeight: 600,
    margin: 0,
  },
  closeBtn: {
    background: 'none',
    border: 'none',
    fontSize: 20,
    color: 'var(--wsb-gray-500, #6B7280)',
    cursor: 'pointer',
    padding: 4,
    lineHeight: 1,
  },
  body: {
    padding: '20px 24px',
    overflow: 'auto',
    flex: 1,
  },
  footer: {
    display: 'flex',
    alignItems: 'center',
    justifyContent: 'flex-end',
    gap: 8,
    padding: '16px 24px',
    borderTop: '1px solid var(--wsb-gray-200, #E5E7EB)',
  },
};

export default function Modal({ open, onClose, title, children, footer }) {
  useEffect(() => {
    if (!open) return;
    const handleEsc = (e) => { if (e.key === 'Escape') onClose(); };
    document.addEventListener('keydown', handleEsc);
    return () => document.removeEventListener('keydown', handleEsc);
  }, [open, onClose]);

  if (!open) return null;

  return (
    <div style={styles.overlay} onClick={onClose}>
      <div style={styles.dialog} onClick={(e) => e.stopPropagation()}>
        <div style={styles.header}>
          <h3 style={styles.title}>{title}</h3>
          <button style={styles.closeBtn} onClick={onClose}>&times;</button>
        </div>
        <div style={styles.body}>{children}</div>
        {footer && <div style={styles.footer}>{footer}</div>}
      </div>
      <style>{`
        @keyframes wsb-modal-fade { from { opacity: 0; } to { opacity: 1; } }
        @keyframes wsb-modal-slide { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
      `}</style>
    </div>
  );
}
