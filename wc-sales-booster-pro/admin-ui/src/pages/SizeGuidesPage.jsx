import React, { useState, useEffect } from 'react';
import PageHeader from '../components/Layout/PageHeader';
import ContentArea from '../components/Layout/ContentArea';
import Modal from '../components/Modal';
import EmptyState from '../components/EmptyState';
import ImageField from '../components/ImageField';
import { useToast } from '../hooks/useToast';
import { apiFetch } from '../utils/api';
import { __, ts, tx, LANG } from '../i18n';

const SIZE = LANG === 'es' ? 'Talla' : 'Size';

const emptyGuide = {
  name: '',
  columns: [SIZE, 'Chest (cm)', 'Waist (cm)', 'Hips (cm)'],
  rows: [
    ['S', '86-91', '71-76', '91-96'],
    ['M', '91-96', '76-81', '96-101'],
    ['L', '96-101', '81-86', '101-106'],
  ],
  image_url: '',
  fit_notes: '',
  assign_categories: '',
  intl: null,
};

// Usual women's clothing equivalences, to start from and correct.
const intlExample = () => ({
  columns: [SIZE, 'EU', 'US', 'UK'],
  rows: [['S', '36', '4', '8'], ['M', '38', '6', '10'], ['L', '40', '8', '12'], ['XL', '42', '10', '14']],
});

const cell = { fontSize: 13, padding: '7px 8px', width: '100%', border: '1px solid #E5E7EB', borderRadius: 6 };

/** Editable table of a guide: { columns, rows }. */
function TableEditor({ columns, rows, onChange }) {
  const set = (c, r) => onChange({ columns: c, rows: r });
  return (
    <>
      <div style={{ overflowX: 'auto', border: '1px solid #E5E7EB', borderRadius: 8, padding: 8, background: '#FAFAFA' }}>
        <table style={{ borderCollapse: 'collapse', width: '100%' }}>
          <thead>
            <tr>
              {columns.map((col, ci) => (
                <th key={ci} style={{ padding: 2, minWidth: 80 }}>
                  <input style={{ ...cell, fontWeight: 700, borderColor: '#D1D5DB', background: '#F3F4F6' }} value={col} aria-label={ts('Column {n}', { n: ci + 1 })}
                    onChange={(e) => set(columns.map((c, i) => (i === ci ? e.target.value : c)), rows)} />
                </th>
              ))}
              <th style={{ width: 34 }}></th>
            </tr>
          </thead>
          <tbody>
            {rows.map((row, ri) => (
              <tr key={ri}>
                {columns.map((col, ci) => (
                  <td key={ci} style={{ padding: 2 }}>
                    <input style={cell} value={row[ci] || ''} aria-label={`${col} ${ri + 1}`}
                      onChange={(e) => set(columns, rows.map((r, i) => (i === ri ? columns.map((_, c) => (c === ci ? e.target.value : r[c] || '')) : r)))} />
                  </td>
                ))}
                <td style={{ padding: 2 }}>
                  <button type="button" style={{ background: 'none', border: 'none', color: '#B42318', cursor: 'pointer', fontSize: 14, width: 30, height: 30 }} onClick={() => set(columns, rows.filter((_, i) => i !== ri))} title="Remove row" aria-label="Remove row">✕</button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      <div style={{ display: 'flex', gap: 8, marginTop: 8 }}>
        <button type="button" className="wsb-btn wsb-btn--sm" onClick={() => set(columns, [...rows, columns.map(() => '')])}>+ Row</button>
        <button type="button" className="wsb-btn wsb-btn--sm" onClick={() => set([...columns, __('New')], rows.map((r) => [...r, '']))}>+ Column</button>
        {columns.length > 1 && (
          <button type="button" className="wsb-btn wsb-btn--sm" style={{ color: '#B42318' }} onClick={() => set(columns.slice(0, -1), rows.map((r) => r.slice(0, columns.length - 1)))}>- Last Column</button>
        )}
      </div>
    </>
  );
}

export default function SizeGuidesPage() {
  const { addToast } = useToast();
  const [guides, setGuides] = useState([]);
  const [loading, setLoading] = useState(true);
  const [editModal, setEditModal] = useState(false);
  const [editGuide, setEditGuide] = useState(null);
  const [saving, setSaving] = useState(false);
  const [categories, setCategories] = useState([]);

  const fetchCategories = async () => {
    try {
      const data = await apiFetch('categories');
      setCategories(Array.isArray(data) ? data : []);
    } catch { setCategories([]); }
  };

  const fetchGuides = async () => {
    setLoading(true);
    try {
      const data = await apiFetch('size-guides');
      // Normalize data from API.
      const normalized = (Array.isArray(data) ? data : []).map(normalizeGuide);
      setGuides(normalized);
    } catch {
      setGuides([]);
    } finally {
      setLoading(false);
    }
  };

  const normalizeGuide = (g) => {
    const meta = g.meta || {};
    // Meta values are now clean (not wrapped in arrays) thanks to format_cpt_post fix.
    const table = meta._wsb_sg_table || {};
    return {
      id: g.id,
      name: g.title || '',
      columns: table.headers || ['Size'],
      rows: table.rows || [],
      image_url: meta._wsb_sg_image || '',
      fit_notes: meta._wsb_sg_fit_notes || '',
      assign_categories: meta._wsb_sg_categories || '',
      intl: meta._wsb_sg_conversion?.headers ? { columns: meta._wsb_sg_conversion.headers, rows: meta._wsb_sg_conversion.rows || [] } : null,
    };
  };

  useEffect(() => { fetchGuides(); fetchCategories(); }, []);

  const openCreate = () => {
    setEditGuide({ ...emptyGuide, columns: emptyGuide.columns.map((c) => __(c)), rows: emptyGuide.rows.map(r => [...r]) });
    setEditModal(true);
  };

  const openEdit = (guide) => {
    setEditGuide({
      ...guide,
      columns: [...(guide.columns || [])],
      rows: (guide.rows || []).map(r => [...r]),
    });
    setEditModal(true);
  };

  const handleSave = async () => {
    if (!editGuide.name.trim()) {
      addToast('Name is required', 'warning');
      return;
    }
    setSaving(true);
    try {
      const payload = {
        title: editGuide.name,
        meta: {
          _wsb_sg_table: JSON.stringify({ headers: editGuide.columns, rows: editGuide.rows }),
          _wsb_sg_conversion: editGuide.intl ? JSON.stringify({ headers: editGuide.intl.columns, rows: editGuide.intl.rows }) : '',
          _wsb_sg_image: editGuide.image_url || '',
          _wsb_sg_fit_notes: editGuide.fit_notes || '',
          _wsb_sg_categories: editGuide.assign_categories || '',
        },
      };

      if (editGuide.id) {
        await apiFetch(`size-guides/${editGuide.id}`, { method: 'PUT', body: payload });
        addToast('Size guide updated', 'success');
      } else {
        await apiFetch('size-guides', { method: 'POST', body: payload });
        addToast('Size guide created', 'success');
      }
      setEditModal(false);
      fetchGuides();
    } catch (err) {
      addToast('Failed to save: ' + (err.message || 'Unknown error'), 'error');
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = async (id) => {
    if (!confirm(__('Delete this size guide?'))) return;
    try {
      await apiFetch(`size-guides/${id}`, { method: 'DELETE' });
      addToast('Size guide deleted', 'success');
      fetchGuides();
    } catch {
      addToast('Failed to delete', 'error');
    }
  };

  const s = {
    card: { background: '#fff', border: '1px solid #E5E7EB', borderRadius: 12, overflow: 'hidden' },
    section: { marginBottom: 16 },
    label: { display: 'block', fontSize: 13, fontWeight: 600, marginBottom: 6, color: '#374151' },
    hint: { fontSize: 11, color: '#596070', marginTop: 4 },
  };

  return (
    <>
      <PageHeader title="Size Guides" description="Create and manage size guide tables for products and categories">
        <button className="wsb-btn wsb-btn--primary" onClick={openCreate}>+ New Size Guide</button>
      </PageHeader>

      <ContentArea>
        {loading ? (
          <div style={{ textAlign: 'center', padding: 60, color: '#596070' }}>Loading...</div>
        ) : guides.length === 0 ? (
          <EmptyState
            icon={<span style={{ fontSize: 28 }}>📏</span>}
            title="No Size Guides Yet"
            description="Create size guides and assign them to products or categories by ID."
            action={<button className="wsb-btn wsb-btn--primary" onClick={openCreate}>Create First Guide</button>}
          />
        ) : (
          <div style={s.card}>
            <table className="wsb-table">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Name</th>
                  <th>Columns</th>
                  <th>Rows</th>
                  <th style={{ width: 140 }}>Actions</th>
                </tr>
              </thead>
              <tbody>
                {guides.map((g) => (
                  <tr key={g.id}>
                    <td style={{ color: '#596070', fontFamily: 'monospace' }}>{g.id}</td>
                    <td style={{ fontWeight: 600 }}>{g.name}</td>
                    <td>{(g.columns || []).length}</td>
                    <td>{(g.rows || []).length}</td>
                    <td>
                      <div style={{ display: 'flex', gap: 4 }}>
                        <button className="wsb-btn wsb-btn--ghost wsb-btn--sm" onClick={() => openEdit(g)}>Edit</button>
                        <button className="wsb-btn wsb-btn--ghost wsb-btn--sm" style={{ color: '#EF4444' }} onClick={() => handleDelete(g.id)}>Delete</button>
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}

        <Modal
          open={editModal}
          onClose={() => setEditModal(false)}
          title={editGuide?.id ? ts('Edit: {name}', { name: editGuide.name }) : 'New Size Guide'}
          footer={
            <>
              <button className="wsb-btn" onClick={() => setEditModal(false)}>Cancel</button>
              <button className="wsb-btn wsb-btn--primary" onClick={handleSave} disabled={saving}>
                {saving ? 'Saving...' : 'Save Guide'}
              </button>
            </>
          }
        >
          {editGuide && (
            <>
              <div style={s.section}>
                <label style={s.label}>Guide Name *</label>
                <input
                  className="wsb-input"
                  value={editGuide.name}
                  onChange={(e) => setEditGuide((prev) => ({ ...prev, name: e.target.value }))}
                  placeholder="e.g. Men's Tops, Women's Shoes, Children's Clothing"
                />
              </div>

              <div style={s.section}>
                <label style={s.label}>Size Table</label>
                <TableEditor columns={editGuide.columns} rows={editGuide.rows} onChange={(v) => setEditGuide((prev) => ({ ...prev, ...v }))} />
              </div>

              <div style={s.section}>
                <label style={s.label}>International Sizes (optional)</label>
                {editGuide.intl ? (
                  <>
                    <TableEditor columns={editGuide.intl.columns} rows={editGuide.intl.rows} onChange={(intl) => setEditGuide((prev) => ({ ...prev, intl }))} />
                    <button type="button" className="wsb-btn wsb-btn--ghost wsb-btn--sm" style={{ color: '#B42318', marginTop: 8 }} onClick={() => setEditGuide((prev) => ({ ...prev, intl: null }))}>Remove This Table</button>
                  </>
                ) : (
                  <button type="button" className="wsb-btn wsb-btn--sm" onClick={() => setEditGuide((prev) => ({ ...prev, intl: intlExample() }))}>+ Add Equivalences Table</button>
                )}
                <div style={s.hint}>Equivalences between EU, US and UK sizes, shown under the measurements. Check the example values against your supplier's.</div>
              </div>

              <div style={s.section}>
                <label style={s.label} htmlFor="wsb-sg-image">How to Measure Image (optional)</label>
                <ImageField id="wsb-sg-image" value={editGuide.image_url || ''} onChange={(v) => setEditGuide((prev) => ({ ...prev, image_url: v }))} />
              </div>

              <div style={s.section}>
                <label style={s.label}>Fit Notes (optional)</label>
                <textarea
                  className="wsb-input"
                  value={editGuide.fit_notes || ''}
                  onChange={(e) => setEditGuide((prev) => ({ ...prev, fit_notes: e.target.value }))}
                  placeholder="e.g. This model runs large, we recommend sizing down."
                  rows={3}
                  style={{ resize: 'vertical' }}
                />
              </div>

              <div style={s.section}>
                <label style={s.label}>Assign to Categories (optional)</label>
                {categories.length > 0 ? (
                  <div style={{ maxHeight: 180, overflowY: 'auto', border: '1px solid #E5E7EB', borderRadius: 8, padding: 8, background: '#FAFAFA' }}>
                    {categories.map((cat) => {
                      const selectedIds = (editGuide.assign_categories || '').split(',').map(s => s.trim()).filter(Boolean);
                      const isChecked = selectedIds.includes(String(cat.id));
                      return (
                        <label key={cat.id} style={{ display: 'flex', alignItems: 'center', gap: 8, padding: '4px 6px', fontSize: 13, cursor: 'pointer', borderRadius: 4 }}>
                          <input type="checkbox" checked={isChecked} onChange={() => {
                            const updated = isChecked
                              ? selectedIds.filter(id => id !== String(cat.id))
                              : [...selectedIds, String(cat.id)];
                            setEditGuide(prev => ({ ...prev, assign_categories: updated.join(', ') }));
                          }} />
                          <span>{cat.name}</span>
                          <span style={{ color: '#596070', fontSize: 11 }}>{ts('({n} products)', { n: cat.count || 0 })}</span>
                        </label>
                      );
                    })}
                  </div>
                ) : (
                  <div style={{ fontSize: 13, color: '#596070' }}>No categories found. Create product categories first.</div>
                )}
                <div style={s.hint}>All products in the selected categories will use this size guide.</div>
              </div>

              {editGuide.id && (
                <div style={{ background: '#F0F9FF', border: '1px solid #BAE6FD', borderRadius: 8, padding: '10px 14px', fontSize: 13, color: '#0369A1' }}>
                  💡 {tx('To assign this guide to a product, go to Products → Edit Product → General tab and enter this guide\'s {id} in the "Size Guide ID" field.', { id: <strong>ID: {editGuide.id}</strong> })}
                </div>
              )}
            </>
          )}
        </Modal>
      </ContentArea>
    </>
  );
}
