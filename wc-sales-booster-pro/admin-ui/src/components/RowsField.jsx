import React from 'react';

/** A list of small rows ({ qty, value }, { name, color }…) edited in place. */
export default function RowsField({ field, value, onChange }) {
  const update = (i, key, v) => onChange(value.map((r, j) => (j === i ? { ...r, [key]: v } : r)));
  const blank = () => {
    const last = value[value.length - 1] || {};
    return field.columns.reduce((row, c) => ({
      ...row,
      // Numbers go on from the previous row.
      [c.key]: ['number', 'decimal'].includes(c.type) && last[c.key] ? Number(last[c.key]) + (c.type === 'decimal' ? 5 : 1) : c.default,
    }), {});
  };

  return (
    <div style={{ display: 'flex', flexDirection: 'column', gap: 8 }} data-wsb-rows={field.key}>
      {value.length > 0 && (
        <div style={{ display: 'flex', gap: 8, fontSize: 12, color: '#596070' }} aria-hidden="true">
          {field.columns.map((c) => <span key={c.key} style={{ flex: '1 1 0' }}>{c.label}</span>)}
          <span style={{ width: 32 }} />
        </div>
      )}
      {value.map((row, i) => (
        <div key={i} style={{ display: 'flex', gap: 8, alignItems: 'center' }}>
          {field.columns.map((c) => (
            <input
              key={c.key}
              className={c.type === 'color' ? undefined : 'wsb-input'}
              type={c.type === 'decimal' ? 'number' : c.type}
              step={c.type === 'decimal' ? 'any' : undefined}
              min={c.min}
              aria-label={c.label}
              value={row[c.key] ?? ''}
              onChange={(e) => update(i, c.key, ['number', 'decimal'].includes(c.type) && e.target.value !== '' ? Number(e.target.value) : e.target.value)}
              style={{ flex: '1 1 0', minWidth: 0, ...(c.type === 'color' ? { height: 34, border: '1px solid #E5E7EB', borderRadius: 6, padding: 2, background: '#fff' } : {}) }}
            />
          ))}
          <button type="button" className="wsb-btn wsb-btn--sm" style={{ width: 32 }} onClick={() => onChange(value.filter((_, j) => j !== i))} aria-label="Remove">×</button>
        </div>
      ))}
      {value.length < (field.max || 20) && (
        <div><button type="button" className="wsb-btn wsb-btn--sm" onClick={() => onChange([...value, blank()])}>{field.addLabel || '+ Add'}</button></div>
      )}
    </div>
  );
}
