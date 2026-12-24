import React from 'react';
import { __, ts } from '../i18n';

const brand = window.wsbAdmin?.brand || {};
const isHex = (v) => /^#[0-9a-f]{6}$/i.test(v || '');

/** Colour with its code, quick store colours and "none" where it makes sense. */
export default function ColorField({ id, label, value, fallback, onChange }) {
    const quick = [...new Set([brand.accent, ...(window.wsbAdmin?.themeColors || []).map((c) => c.color || c)])].filter(isHex).slice(0, 7);
    const clear = fallback === 'transparent';
    return (
        <div className="wsb-color">
            <span className="wsb-color__box" style={{ background: value === 'transparent' || !value ? undefined : value }}>
                <input id={id} type="color" value={isHex(value) ? value : '#ffffff'} onChange={(e) => onChange(e.target.value)} />
            </span>
            <input className="wsb-input" type="text" aria-label={ts('{label} (hex code)', { label: __(label) })} value={value || ''} onChange={(e) => onChange(e.target.value)} style={{ width: 130 }} />
            <span className="wsb-color__quick">
                {clear && (
                    <button type="button" className="wsb-color__none" title={__('No colour')} aria-label={__('No colour')} onClick={() => onChange('transparent')} />
                )}
                {quick.map((c) => (
                    <button key={c} type="button" title={c} aria-label={c} style={{ background: c }} onClick={() => onChange(c)} />
                ))}
            </span>
        </div>
    );
}
