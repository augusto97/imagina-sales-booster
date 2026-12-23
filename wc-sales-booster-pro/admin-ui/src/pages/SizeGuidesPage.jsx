import React, { useState, useEffect } from 'react';
import PageHeader from '../components/Layout/PageHeader';
import ContentArea from '../components/Layout/ContentArea';
import Modal from '../components/Modal';
import EmptyState from '../components/EmptyState';
import { useToast } from '../hooks/useToast';
import { apiFetch } from '../utils/api';
import { __, ts, tx } from '../i18n';

const emptyGuide = {
  name: '',
  columns: ['Size', 'Chest (cm)', 'Waist (cm)', 'Hips (cm)'],
  rows: [
    ['S', '86-91', '71-76', '91-96'],
    ['M', '91-96', '76-81', '96-101'],
    ['L', '96-101', '81-86', '101-106'],
  ],
  image_url: '',
  fit_notes: '',
  assign_categories: '',
};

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
    };
  };

  useEffect(() => { fetchGuides(); fetchCategories(); }, []);

  const openCreate = () => {
    setEditGuide({ ...emptyGuide, rows: emptyGuide.rows.map(r => [...r]) });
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

  const updateCell = (ri, ci, value) => {
    setEditGuide((prev) => {
      const rows = prev.rows.map((r) => [...r]);
      rows[ri][ci] = value;
      return { ...prev, rows };
    });
  };

  const updateColumn = (ci, value) => {
    setEditGuide((prev) => {
      const columns = [...prev.columns];
      columns[ci] = value;
      return { ...prev, columns };
    });
  };

  const removeRow = (ri) => {
    setEditGuide((prev) => ({
      ...prev,
      rows: prev.rows.filter((_, i) => i !== ri),
    }));
  };

  const removeColumn = (ci) => {
    setEditGuide((prev) => ({
      ...prev,
      columns: prev.columns.filter((_, i) => i !== ci),
      rows: prev.rows.map((r) => r.filter((_, i) => i !== ci)),
    }));
  };

  const addRow = () => {
    setEditGuide((prev) => ({
      ...prev,
      rows: [...prev.rows, Array(prev.columns.length).fill('')],
    }));
  };

  const addColumn = () => {
    setEditGuide((prev) => ({
      ...prev,
      columns: [...prev.columns, 'New'],
      rows: prev.rows.map((r) => [...r, '']),
    }));
  };

  const s = {
    card: { background: '#fff', border: '1px solid #E5E7EB', borderRadius: 12, overflow: 'hidden' },
    cellInput: { fontSize: 12, padding: '5px 6px', width: '100%', border: '1px solid #E5E7EB', borderRadius: 4, outline: 'none' },
    headerInput: { fontSize: 12, padding: '5px 6px', width: '100%', fontWeight: 700, border: '1px solid #D1D5DB', borderRadius: 4, background: '#F9FAFB' },
    removeBtn: { background: 'none', border: 'none', color: '#EF4444', cursor: 'pointer', fontSize: 14, padding: '2px 4px', lineHeight: 1 },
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
                <div style={{ overflowX: 'auto', border: '1px solid #E5E7EB', borderRadius: 8, padding: 8, background: '#FAFAFA' }}>
                  <table style={{ borderCollapse: 'collapse', width: '100%' }}>
                    <thead>
                      <tr>
                        {editGuide.columns.map((col, ci) => (
                          <th key={ci} style={{ padding: 2, minWidth: 80 }}>
                            <input
                              style={s.headerInput}
                              value={col}
                              onChange={(e) => updateColumn(ci, e.target.value)}
                            />
                          </th>
                        ))}
                        <th style={{ width: 30 }}></th>
                      </tr>
                    </thead>
                    <tbody>
                      {editGuide.rows.map((row, ri) => (
                        <tr key={ri}>
                          {row.map((cell, ci) => (
                            <td key={ci} style={{ padding: 2 }}>
                              <input
                                style={s.cellInput}
                                value={cell}
                                onChange={(e) => updateCell(ri, ci, e.target.value)}
                              />
                            </td>
                          ))}
                          <td style={{ padding: 2 }}>
                            <button style={s.removeBtn} onClick={() => removeRow(ri)} title="Remove row">✕</button>
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
                <div style={{ display: 'flex', gap: 8, marginTop: 8 }}>
                  <button className="wsb-btn wsb-btn--sm" onClick={addRow}>+ Row</button>
                  <button className="wsb-btn wsb-btn--sm" onClick={addColumn}>+ Column</button>
                  {editGuide.columns.length > 1 && (
                    <button className="wsb-btn wsb-btn--sm" style={{ color: '#EF4444' }} onClick={() => removeColumn(editGuide.columns.length - 1)}>- Last Column</button>
                  )}
                </div>
              </div>

              <div style={s.section}>
                <label style={s.label}>How to Measure Image URL (optional)</label>
                <input
                  className="wsb-input"
                  value={editGuide.image_url || ''}
                  onChange={(e) => setEditGuide((prev) => ({ ...prev, image_url: e.target.value }))}
                  placeholder="https://your-store.com/wp-content/uploads/size-guide.jpg"
                />
                <div style={s.hint}>Paste an image URL showing how to measure. Upload the image in Media Library first.</div>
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
