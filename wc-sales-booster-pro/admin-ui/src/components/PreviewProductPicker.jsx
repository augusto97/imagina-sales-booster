import React, { useEffect, useRef, useState } from 'react';
import { apiFetch } from '../utils/api';
import { __, ts } from '../i18n';

/**
 * Product (and variation) chooser for the live preview.
 *
 * Always visible above the preview. Opening it lists the latest products
 * straight away — no typing needed — and the box filters by name, SKU (of
 * the product or any of its variations) or ID. A variable product gets a
 * second chooser with its variations (size / colour…), price and stock, so
 * stores that only sell variable products can preview every state.
 */

const STOCK = { instock: 'In stock', outofstock: 'Out of stock', onbackorder: 'On backorder' };

const st = {
  wrap: { display: 'flex', flexWrap: 'wrap', gap: 8, alignItems: 'flex-end', padding: '14px 16px' },
  col: { display: 'flex', flexDirection: 'column', gap: 4, minWidth: 0 },
  label: { fontSize: 12, fontWeight: 600, color: '#374151' },
  button: { display: 'flex', alignItems: 'center', gap: 8, minWidth: 240, maxWidth: 360, padding: '6px 10px', border: '1px solid #D1D5DB', borderRadius: 8, background: '#fff', cursor: 'pointer', textAlign: 'left', fontSize: 13 },
  thumb: { width: 28, height: 28, borderRadius: 4, objectFit: 'cover', background: '#F3F4F6', flexShrink: 0 },
  name: { flex: 1, minWidth: 0, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap', fontWeight: 600, color: '#111827' },
  badge: { fontSize: 11, padding: '1px 6px', borderRadius: 10, background: '#EEF2FF', color: '#4338CA', flexShrink: 0 },
  panel: { position: 'absolute', zIndex: 50, top: '100%', left: 0, marginTop: 4, width: 380, maxWidth: '90vw', background: '#fff', border: '1px solid #E5E7EB', borderRadius: 10, boxShadow: '0 10px 25px rgba(0,0,0,.12)', padding: 8 },
  search: { width: '100%', boxSizing: 'border-box', padding: '8px 10px', border: '1px solid #D1D5DB', borderRadius: 6, fontSize: 13, marginBottom: 6 },
  list: { maxHeight: 300, overflowY: 'auto', margin: 0, padding: 0, listStyle: 'none' },
  row: { display: 'flex', alignItems: 'center', gap: 8, padding: '6px 8px', borderRadius: 6, cursor: 'pointer', fontSize: 13 },
  meta: { fontSize: 11, color: '#596070' },
  select: { minWidth: 220, maxWidth: 360, padding: '7px 10px', border: '1px solid #D1D5DB', borderRadius: 8, fontSize: 13, background: '#fff' },
  hint: { fontSize: 12, color: '#596070', margin: '2px 0 0' },
};

export default function PreviewProductPicker({ product, variation, selectedVariation = 0, onChange }) {
  const [open, setOpen] = useState(false);
  const [query, setQuery] = useState('');
  const [items, setItems] = useState([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');
  const [variations, setVariations] = useState([]);
  const boxRef = useRef(null);
  const inputRef = useRef(null);

  // List (no text) or search, debounced.
  useEffect(() => {
    if (!open) return undefined;
    const t = setTimeout(async () => {
      setLoading(true);
      setError('');
      try {
        const q = query.trim();
        const data = await apiFetch(`products/search?limit=30${q ? `&q=${encodeURIComponent(q)}` : ''}`);
        setItems(Array.isArray(data) ? data : []);
      } catch (e) {
        setItems([]);
        setError(e?.message || 'Could not load products.');
      } finally {
        setLoading(false);
      }
    }, query ? 250 : 0);
    return () => clearTimeout(t);
  }, [open, query]);

  useEffect(() => { if (open && inputRef.current) inputRef.current.focus(); }, [open]);

  // Close on outside click / Escape.
  useEffect(() => {
    if (!open) return undefined;
    const onDoc = (e) => { if (boxRef.current && !boxRef.current.contains(e.target)) setOpen(false); };
    const onKey = (e) => { if (e.key === 'Escape') setOpen(false); };
    document.addEventListener('mousedown', onDoc);
    document.addEventListener('keydown', onKey);
    return () => { document.removeEventListener('mousedown', onDoc); document.removeEventListener('keydown', onKey); };
  }, [open]);

  // Variations of the current variable product.
  useEffect(() => {
    if (!product || product.type !== 'variable') { setVariations([]); return; }
    apiFetch(`products/search?variations_of=${product.id}`).then((d) => setVariations(Array.isArray(d) ? d : [])).catch(() => setVariations([]));
  }, [product && product.id, product && product.type]);

  const pick = (p) => {
    setOpen(false);
    setQuery('');
    onChange({ productId: p.id, variationId: 0 });
  };

  return (
    <div style={st.wrap} data-wsb-preview-picker>
      <div style={{ ...st.col, position: 'relative' }} ref={boxRef}>
        <span style={st.label}>Preview with product</span>
        <button type="button" style={st.button} onClick={() => setOpen((o) => !o)} aria-haspopup="listbox" aria-expanded={open} data-wsb-picker-button>
          {product && product.image ? <img src={product.image} alt="" style={st.thumb} /> : <span style={st.thumb} />}
          <span style={st.name}>{product ? product.name : 'Choose a product…'}</span>
          {product && product.type === 'variable' && <span style={st.badge}>Variable</span>}
          <span aria-hidden="true" style={{ color: '#596070' }}>▾</span>
        </button>
        {open && (
          <div style={st.panel}>
            <input
              ref={inputRef}
              type="search"
              style={st.search}
              placeholder="Search by name, SKU or ID…"
              value={query}
              onChange={(e) => setQuery(e.target.value)}
              aria-label="Search products"
            />
            {error && <p style={{ ...st.hint, color: '#B91C1C' }}>{error}</p>}
            {loading && !items.length && <p style={st.hint}>Loading…</p>}
            {!loading && !error && !items.length && <p style={st.hint}>{query ? 'No product matches.' : 'This store has no published products yet.'}</p>}
            <ul style={st.list} role="listbox" aria-label="Products">
              {items.map((p) => (
                <li
                  key={p.id}
                  role="option"
                  aria-selected={product && product.id === p.id}
                  tabIndex={0}
                  style={{ ...st.row, background: product && product.id === p.id ? '#EEF2FF' : 'transparent' }}
                  onClick={() => pick(p)}
                  onKeyDown={(e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); pick(p); } }}
                  data-wsb-picker-item={p.id}
                >
                  {p.image ? <img src={p.image} alt="" style={st.thumb} /> : <span style={st.thumb} />}
                  <span style={{ flex: 1, minWidth: 0 }}>
                    <span style={{ display: 'block', fontWeight: 600, color: '#111827', overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}>{p.name}</span>
                    <span style={st.meta}>
                      {[p.price_text, __(STOCK[p.stock_status] || p.stock_status), p.sku ? `SKU ${p.sku}` : '', `#${p.id}`].filter(Boolean).join(' · ')}
                    </span>
                  </span>
                  {p.type === 'variable' && <span style={st.badge}>{ts('{n} variations', { n: p.variations })}</span>}
                </li>
              ))}
            </ul>
          </div>
        )}
      </div>

      {product && product.type === 'variable' && (
        <div style={st.col}>
          <label style={st.label} htmlFor="wsb-preview-variation">Variation</label>
          <select
            id="wsb-preview-variation"
            style={st.select}
            title="Automatic: the one that best shows this block"
            value={String(selectedVariation || 0)}
            onChange={(e) => onChange({ productId: product.id, variationId: parseInt(e.target.value, 10) })}
            data-wsb-picker-variation
          >
            <option value="0">{ts('Automatic{label}', { label: variation ? ` (${variation.label})` : '' })}</option>
            <option value="-1">None selected (as the page first loads)</option>
            {variations.map((v) => (
              <option key={v.id} value={v.id}>
                {[v.label, v.price_text, v.stock_status === 'outofstock' ? __('Out of stock') : (v.stock !== null ? ts('{n} in stock', { n: v.stock }) : __(STOCK[v.stock_status]))].filter(Boolean).join(' · ')}
              </option>
            ))}
          </select>
        </div>
      )}
    </div>
  );
}
