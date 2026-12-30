import React, { useState, useEffect } from 'react';
import ProductSearch from './ProductSearch';
import { apiFetch } from '../utils/api';
import { __, ts } from '../i18n';

const card = { background: '#fff', border: '1px solid #E5E7EB', borderRadius: 12, padding: 24, marginBottom: 20 };
const title = { fontSize: 15, fontWeight: 600, color: '#111827', marginBottom: 8 };
const muted = { fontSize: 13, color: '#596070', margin: '0 0 16px' };
const label = { display: 'block', fontSize: 13, fontWeight: 500, color: '#374151', marginBottom: 4 };

const MODES = [
  { value: '', label: 'Follow the module\'s rules' },
  { value: 'show', label: 'Always show it here' },
  { value: 'hide', label: 'Never show it here' },
];

const EMPTY = { scope: 'product', ids: [], mode: '', settings: {} };

/** Category names indented as a tree. */
function tree(categories) {
  const out = [];
  const walk = (parent, depth) => categories.filter((c) => (c.parent || 0) === parent).forEach((c) => {
    out.push({ ...c, depth });
    if (depth < 6) walk(c.id, depth + 1);
  });
  walk(0, 0);
  return out;
}

/**
 * Products or categories where a module behaves differently: hidden, always
 * shown, or with some of its settings changed.
 */
export default function ModuleExceptions({ moduleId, schema, categories, renderField, moduleValue, addToast }) {
  const [rows, setRows] = useState(null);
  const [form, setForm] = useState(null);
  const [saving, setSaving] = useState(false);

  useEffect(() => {
    apiFetch(`modules/${moduleId}/exceptions`).then((d) => setRows(Array.isArray(d) ? d : [])).catch(() => setRows([]));
  }, [moduleId]);

  const fields = (schema?.general || []).filter((f) => !['info', 'divider'].includes(f.type));
  const changed = form ? fields.filter((f) => f.key in form.settings) : [];
  const setSetting = (key, value) => setForm((f) => ({ ...f, settings: { ...f.settings, [key]: value } }));

  const send = async (body, message) => {
    setSaving(true);
    try {
      setRows(await apiFetch(`modules/${moduleId}/exceptions`, { method: 'PUT', body }));
      setForm(null);
      addToast(message, 'success');
    } catch (e) {
      addToast(e.message || 'Could not save.', 'error');
    } finally {
      setSaving(false);
    }
  };

  const save = () => {
    if (!form.ids.length) return addToast('Choose at least one product or category.', 'error');
    if (!form.mode && !Object.keys(form.settings).length) return addToast('Choose what is different here.', 'error');
    return send(form, 'Exception saved');
  };

  const describe = (r) => {
    const parts = [];
    if (r.mode) parts.push(__(MODES.find((m) => m.value === r.mode)?.label || ''));
    Object.keys(r.settings || {}).forEach((k) => {
      const f = fields.find((x) => x.key === k);
      const v = r.settings[k];
      if (!f) return; // an option that no longer exists
      const shown = typeof v === 'boolean' ? __(v ? 'Yes' : 'No') : Array.isArray(v) ? `${v.length}` : f?.options ? __(f.options.find((o) => o.value === v)?.label || String(v)) : String(v);
      parts.push(`${__(f?.label || k)}: ${shown}`);
    });
    return parts.join(' · ');
  };

  return (
    <div data-wsb-exceptions>
      <div style={card}>
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: 12 }}>
          <div style={title}>Exceptions</div>
          {!form && <button type="button" className="wsb-btn wsb-btn--primary wsb-btn--sm" onClick={() => setForm(EMPTY)}>+ Add exception</button>}
        </div>
        <p style={muted}>
          Make this module behave differently for some products or categories: hide it, always show it, or change its texts and options. A product's exception wins over its category's, and a subcategory's over its parent's.
        </p>
        {rows === null ? <p style={muted}>Loading...</p> : rows.length === 0 ? (
          !form && <p style={{ ...muted, textAlign: 'center', padding: '16px 0' }}>No exceptions: the module works the same everywhere.</p>
        ) : (
          <table className="wsb-table">
            <thead><tr><th>Where</th><th>What is different</th><th><span className="screen-reader-text">Actions</span></th></tr></thead>
            <tbody>
              {rows.map((r) => (
                <tr key={`${r.scope}${r.id}`}>
                  <td><strong style={{ fontWeight: 500 }}>{r.name}</strong><div style={{ fontSize: 12, color: '#596070' }}>{r.scope === 'category' ? 'Category' : 'Product'}</div></td>
                  <td>{describe(r)}</td>
                  <td style={{ whiteSpace: 'nowrap', textAlign: 'right' }}>
                    <button type="button" className="wsb-btn wsb-btn--ghost wsb-btn--sm" onClick={() => setForm({ scope: r.scope, ids: [r.id], mode: r.mode, settings: { ...r.settings }, name: r.name })}>Edit</button>
                    <button type="button" className="wsb-btn wsb-btn--ghost wsb-btn--sm" style={{ color: '#B91C1C' }} aria-label={ts('Remove the exception of {name}', { name: r.name })}
                      onClick={() => send({ scope: r.scope, ids: [r.id], mode: '', settings: {} }, 'Exception removed')}>Remove</button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </div>

      {form && (
        <div style={card}>
          <div style={title}>{form.name ? form.name : 'New exception'}</div>
          {!form.name && (
            <>
              <div style={{ marginBottom: 16 }}>
                <label style={label} htmlFor="wsb-ex-scope">Applies to</label>
                <select id="wsb-ex-scope" className="wsb-select" value={form.scope} onChange={(e) => setForm({ ...form, scope: e.target.value, ids: [] })}>
                  <option value="product">Products</option>
                  <option value="category">Categories (and their subcategories)</option>
                </select>
              </div>
              <div style={{ marginBottom: 16 }}>
                {form.scope === 'product' ? (
                  <ProductSearch label="Products" value={form.ids} onChange={(ids) => setForm((f) => ({ ...f, ids }))} />
                ) : (
                  <div style={{ maxHeight: 220, overflowY: 'auto', border: '1px solid #E5E7EB', borderRadius: 6, padding: 8 }} role="group" aria-label="Categories">
                    {tree(categories).map((c) => (
                      <label key={c.id} style={{ display: 'flex', gap: 8, padding: '4px 0', paddingLeft: c.depth * 20, fontSize: 13, cursor: 'pointer' }}>
                        <input type="checkbox" checked={form.ids.includes(c.id)} onChange={(e) => setForm((f) => ({ ...f, ids: e.target.checked ? [...f.ids, c.id] : f.ids.filter((x) => x !== c.id) }))} />
                        {c.name}
                      </label>
                    ))}
                  </div>
                )}
              </div>
            </>
          )}
          <div style={{ marginBottom: 16 }}>
            <label style={label} htmlFor="wsb-ex-mode">Show or hide</label>
            <select id="wsb-ex-mode" className="wsb-select" value={form.mode} onChange={(e) => setForm({ ...form, mode: e.target.value })}>
              {MODES.map((m) => <option key={m.value} value={m.value}>{m.label}</option>)}
            </select>
          </div>

          {form.mode !== 'hide' && fields.length > 0 && (
            <>
              {changed.map((f) => (
                <div key={f.key} style={{ position: 'relative', background: '#F9FAFB', border: '1px solid #E5E7EB', borderRadius: 8, padding: '12px 44px 0 12px', marginBottom: 10 }}>
                  {renderField(f, (k, d) => (k in form.settings ? form.settings[k] : moduleValue(k, d)), setSetting)}
                  <button type="button" className="wsb-btn wsb-btn--ghost wsb-btn--sm" style={{ position: 'absolute', top: 6, right: 6 }} aria-label="Remove"
                    onClick={() => setForm((x) => { const st = { ...x.settings }; delete st[f.key]; return { ...x, settings: st }; })}>×</button>
                </div>
              ))}
              <div style={{ marginBottom: 16 }}>
                <label style={label} htmlFor="wsb-ex-add">Change a setting only here</label>
                <select id="wsb-ex-add" className="wsb-select" value="" onChange={(e) => {
                  const f = fields.find((x) => x.key === e.target.value);
                  if (f) setSetting(f.key, moduleValue(f.key, f.default) ?? '');
                }}>
                  <option value="">Choose a setting…</option>
                  {fields.filter((f) => !(f.key in form.settings)).map((f) => <option key={f.key} value={f.key}>{f.label}</option>)}
                </select>
              </div>
            </>
          )}
          <div style={{ display: 'flex', gap: 8 }}>
            <button type="button" className="wsb-btn wsb-btn--primary" onClick={save} disabled={saving}>{saving ? 'Saving...' : 'Save exception'}</button>
            <button type="button" className="wsb-btn" onClick={() => setForm(null)}>Cancel</button>
          </div>
        </div>
      )}
    </div>
  );
}
