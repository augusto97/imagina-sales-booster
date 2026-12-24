import React from 'react';
import { __ } from '../i18n';

/** Image from the media library, or its address. */
export default function ImageField({ id, value, placeholder, onChange }) {
    const pick = () => {
        const frame = window.wp?.media?.({ title: __('Choose an image'), library: { type: 'image' }, multiple: false, button: { text: __('Use this image') } });
        if (!frame) return;
        frame.on('select', () => onChange(frame.state().get('selection').first().toJSON().url));
        frame.open();
    };
    return (
        <div className="wsb-imgfield">
            {/^(https?:)?\//.test(value || '') && <img src={value} alt="" width="40" height="40" />}
            <input id={id} className="wsb-input" type="text" value={value || ''} placeholder={placeholder || 'https://…'} onChange={(e) => onChange(e.target.value)} />
            {window.wp?.media && <button type="button" className="wsb-btn wsb-btn--sm" onClick={pick}>{__('Media library')}</button>}
        </div>
    );
}
