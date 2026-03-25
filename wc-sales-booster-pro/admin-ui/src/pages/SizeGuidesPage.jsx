import React, { useState, useEffect } from 'react';
import PageHeader from '../components/Layout/PageHeader';
import ContentArea from '../components/Layout/ContentArea';
import Modal from '../components/Modal';
import EmptyState from '../components/EmptyState';
import { useToast } from '../hooks/useToast';
import { apiFetch } from '../utils/api';

const styles = {
  tableWrap: {
    background: '#fff',
    border: '1px solid #E5E7EB',
    borderRadius: 12,
    overflow: 'hidden',
  },
};

const emptyGuide = {
  name: '',
  categories: [],
  columns: ['Size', 'Chest (cm)', 'Waist (cm)', 'Hips (cm)'],
  rows: [
    ['S', '86-91', '71-76', '91-96'],
    ['M', '91-96', '76-81', '96-101'],
    ['L', '96-101', '81-86', '101-106'],
  ],
  notes: '',
};

export default function SizeGuidesPage() {
  const { addToast } = useToast();
  const [guides, setGuides] = useState([]);
  const [loading, setLoading] = useState(true);
  const [editModal, setEditModal] = useState(false);
  const [editGuide, setEditGuide] = useState(null);
  const [saving, setSaving] = useState(false);

  const fetchGuides = async () => {
    setLoading(true);
    try {
      const data = await apiFetch('size-guides');
      setGuides(Array.isArray(data) ? data : []);
    } catch {
      setGuides([]);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchGuides();
  }, []);

  const openCreate = () => {
    setEditGuide({ ...emptyGuide });
    setEditModal(true);
  };

  const openEdit = (guide) => {
    setEditGuide({ ...guide });
    setEditModal(true);
  };

  const handleSave = async () => {
    if (!editGuide.name.trim()) {
      addToast('Name is required', 'warning');
      return;
    }
    setSaving(true);
    try {
      if (editGuide.id) {
        await apiFetch(`size-guides/${editGuide.id}`, { method: 'PUT', body: editGuide });
        addToast('Size guide updated', 'success');
      } else {
        await apiFetch('size-guides', { method: 'POST', body: editGuide });
        addToast('Size guide created', 'success');
      }
      setEditModal(false);
      fetchGuides();
    } catch {
      addToast('Failed to save size guide', 'error');
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = async (id) => {
    if (!confirm('Delete this size guide?')) return;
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

  const addRow = () => {
    setEditGuide((prev) => ({
      ...prev,
      rows: [...prev.rows, Array(prev.columns.length).fill('')],
    }));
  };

  const addColumn = () => {
    setEditGuide((prev) => ({
      ...prev,
      columns: [...prev.columns, 'New Column'],
      rows: prev.rows.map((r) => [...r, '']),
    }));
  };

  return (
    <>
      <PageHeader title="Size Guides" description="Create and manage size guide tables">
        <button className="wsb-btn wsb-btn--primary" onClick={openCreate}>
          + New Size Guide
        </button>
      </PageHeader>

      <ContentArea>
        {loading ? (
          <div style={{ textAlign: 'center', padding: 60, color: '#6B7280' }}>Loading...</div>
        ) : guides.length === 0 ? (
          <EmptyState
            icon={
              <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z" />
                <polyline points="14 2 14 8 20 8" />
              </svg>
            }
            title="No Size Guides Yet"
            description="Create size guides and assign them to products or categories."
            action={<button className="wsb-btn wsb-btn--primary" onClick={openCreate}>Create First Guide</button>}
          />
        ) : (
          <div style={styles.tableWrap}>
            <table className="wsb-table">
              <thead>
                <tr>
                  <th>Name</th>
                  <th>Columns</th>
                  <th>Rows</th>
                  <th style={{ width: 120 }}>Actions</th>
                </tr>
              </thead>
              <tbody>
                {guides.map((g) => (
                  <tr key={g.id}>
                    <td style={{ fontWeight: 500 }}>{g.name}</td>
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
          title={editGuide?.id ? 'Edit Size Guide' : 'New Size Guide'}
          footer={
            <>
              <button className="wsb-btn" onClick={() => setEditModal(false)}>Cancel</button>
              <button className="wsb-btn wsb-btn--primary" onClick={handleSave} disabled={saving}>
                {saving ? 'Saving...' : 'Save'}
              </button>
            </>
          }
        >
          {editGuide && (
            <>
              <div className="wsb-form-group">
                <label className="wsb-label">Guide Name</label>
                <input
                  className="wsb-input"
                  value={editGuide.name}
                  onChange={(e) => setEditGuide((prev) => ({ ...prev, name: e.target.value }))}
                  placeholder="e.g. Men's Tops"
                />
              </div>

              <div className="wsb-form-group">
                <label className="wsb-label">Size Table</label>
                <div style={{ overflowX: 'auto' }}>
                  <table style={{ borderCollapse: 'collapse', width: '100%', fontSize: 12 }}>
                    <thead>
                      <tr>
                        {editGuide.columns.map((col, ci) => (
                          <th key={ci} style={{ padding: '4px 2px' }}>
                            <input
                              className="wsb-input"
                              value={col}
                              onChange={(e) => updateColumn(ci, e.target.value)}
                              style={{ fontSize: 12, padding: '4px 6px', fontWeight: 600 }}
                            />
                          </th>
                        ))}
                      </tr>
                    </thead>
                    <tbody>
                      {editGuide.rows.map((row, ri) => (
                        <tr key={ri}>
                          {row.map((cell, ci) => (
                            <td key={ci} style={{ padding: '2px' }}>
                              <input
                                className="wsb-input"
                                value={cell}
                                onChange={(e) => updateCell(ri, ci, e.target.value)}
                                style={{ fontSize: 12, padding: '4px 6px' }}
                              />
                            </td>
                          ))}
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
                <div style={{ display: 'flex', gap: 8, marginTop: 8 }}>
                  <button className="wsb-btn wsb-btn--sm" onClick={addRow}>+ Row</button>
                  <button className="wsb-btn wsb-btn--sm" onClick={addColumn}>+ Column</button>
                </div>
              </div>

              <div className="wsb-form-group">
                <label className="wsb-label">Notes</label>
                <textarea
                  className="wsb-textarea"
                  value={editGuide.notes || ''}
                  onChange={(e) => setEditGuide((prev) => ({ ...prev, notes: e.target.value }))}
                  placeholder="e.g. This model runs large, we recommend sizing down."
                  rows={3}
                />
              </div>
            </>
          )}
        </Modal>
      </ContentArea>
    </>
  );
}
