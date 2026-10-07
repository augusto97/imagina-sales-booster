import React, { createContext, useContext, useState, useCallback } from 'react';
import { __ } from '../i18n';

const ToastContext = createContext(null);

let toastId = 0;

const toastStyles = {
    container: {
        position: 'fixed',
        bottom: 20,
        right: 20,
        zIndex: 100000,
        display: 'flex',
        flexDirection: 'column',
        gap: 8,
    },
    toast: {
        padding: '12px 20px',
        borderRadius: 8,
        fontSize: 13,
        fontWeight: 500,
        color: '#fff',
        boxShadow: '0 4px 12px rgba(0,0,0,0.15)',
        display: 'flex',
        alignItems: 'center',
        gap: 8,
        minWidth: 250,
        animation: 'wsb-toast-in 0.3s ease',
        cursor: 'pointer',
        fontFamily: '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif',
    },
    success: { background: '#059669' },
    error: { background: '#DC2626' },
    warning: { background: '#D97706' },
    info: { background: '#2563EB' },
};

export function ToastProvider({ children }) {
    const [toasts, setToasts] = useState([]);

    const addToast = useCallback((message, type = 'success') => {
        const id = ++toastId;
        setToasts((prev) => [...prev, { id, message: __(message), type }]);
        setTimeout(() => {
            setToasts((prev) => prev.filter((t) => t.id !== id));
        }, 4000);
        return id;
    }, []);

    const removeToast = useCallback((id) => {
        setToasts((prev) => prev.filter((t) => t.id !== id));
    }, []);

    return React.createElement(
        ToastContext.Provider,
        { value: { toasts, addToast, removeToast } },
        children,
        toasts.length > 0 &&
            React.createElement(
                'div',
                { style: toastStyles.container },
                toasts.map((t) =>
                    React.createElement(
                        'div',
                        {
                            key: t.id,
                            style: { ...toastStyles.toast, ...(toastStyles[t.type] || toastStyles.info) },
                            onClick: () => removeToast(t.id),
                        },
                        t.type === 'success' ? '\u2713' : t.type === 'error' ? '\u2717' : '\u26A0',
                        ' ',
                        t.message
                    )
                )
            )
    );
}

export function useToast() {
    const context = useContext(ToastContext);
    if (!context) {
        throw new Error('useToast must be used within a ToastProvider');
    }
    return context;
}

export default useToast;
