import React, { useState, useEffect, useRef } from 'react';
import { __ } from '../i18n';

const icons = window.wsbAdmin?.icons || {};
const aliases = window.wsbAdmin?.iconAliases || {};

/** One of the plugin's line icons (the same drawings the store shows). */
export function LineIcon({ name, size = 20 }) {
    const body = icons[name] || icons[aliases[name]];
    if (!body) return null;
    return (
        <svg width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.75" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true" dangerouslySetInnerHTML={{ __html: body }} />
    );
}

/** Drop-down that shows the icons instead of naming them. */
export default function IconPicker({ id, value, options = [], label, onChange }) {
    const [open, setOpen] = useState(false);
    const box = useRef(null);
    // Values saved by earlier versions have other names for the same icon.
    const current = options.find((o) => o.value === value) || options.find((o) => o.value === aliases[value]);

    useEffect(() => {
        if (!open) return undefined;
        const off = (e) => { if (!box.current?.contains(e.target)) setOpen(false); };
        const esc = (e) => { if (e.key === 'Escape') { setOpen(false); box.current?.querySelector('button')?.focus(); } };
        document.addEventListener('mousedown', off);
        document.addEventListener('keydown', esc);
        return () => { document.removeEventListener('mousedown', off); document.removeEventListener('keydown', esc); };
    }, [open]);

    return (
        <div className="wsb-iconpick" ref={box}>
            <button id={id} type="button" className="wsb-iconpick__btn" aria-expanded={open} aria-haspopup="true" onClick={() => setOpen(!open)}>
                {current?.value && <LineIcon name={current.value} />}
                <span>{__(current?.label || 'Choose')}</span>
                <LineIcon name="chevron" size={16} />
            </button>
            {open && (
                <div className="wsb-iconpick__grid" role="group" aria-label={__(label || 'Icon')}>
                    {options.map((o) => (
                        <button
                            key={o.value || 'none'} type="button" title={__(o.label)} aria-label={__(o.label)}
                            aria-pressed={o === current} className={o === current ? 'is-on' : ''}
                            onClick={() => { onChange(o.value); setOpen(false); }}
                        >
                            {o.value && icons[o.value] ? <LineIcon name={o.value} size={22} /> : <span style={{ fontSize: 11 }}>{__(o.label)}</span>}
                        </button>
                    ))}
                </div>
            )}
        </div>
    );
}
