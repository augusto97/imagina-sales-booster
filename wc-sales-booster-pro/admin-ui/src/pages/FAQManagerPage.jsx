import React, { useState, useEffect, useCallback } from 'react';
import PageHeader from '../components/Layout/PageHeader';
import ContentArea from '../components/Layout/ContentArea';
import Modal from '../components/Modal';
import EmptyState from '../components/EmptyState';
import { useToast } from '../hooks/useToast';
import { apiFetch } from '../utils/api';

const emptyFaqSet = {
  name: '',
  scope: 'global',
  items: [{ question: '', answer: '' }],
};

export default function FAQManagerPage() {
  const { addToast } = useToast();
  const [sets, setSets] = useState([]);
  const [loading, setLoading] = useState(true);
  const [editModal, setEditModal] = useState(false);
  const [editSet, setEditSet] = useState(null);
  const [saving, setSaving] = useState(false);

  const fetchSets = useCallback(async () => {
    setLoading(true);
    try {
      const data = await apiFetch('faq-sets');
      setSets(Array.isArray(data) ? data : []);
    } catch {
      setSets([]);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    fetchSets();
  }, [fetchSets]);

  const openCreate = () => {
    setEditSet({ ...emptyFaqSet, items: [{ question: '', answer: '' }] });
    setEditModal(true);
  };

  const openEdit = (set) => {
    setEditSet({ ...set, items: (set.items || []).map((i) => ({ ...i })) });
    setEditModal(true);
  };

  const handleSave = async () => {
    if (!editSet.name.trim()) {
      addToast('Name is required', 'warning');
      return;
    }
    const validItems = editSet.items.filter((i) => i.question.trim());
    if (validItems.length === 0) {
      addToast('Add at least one question', 'warning');
      return;
    }
    setSaving(true);
    try {
      const payload = { ...editSet, items: validItems };
      if (editSet.id) {
        await apiFetch(`faq-sets/${editSet.id}`, { method: 'PUT', body: payload });
        addToast('FAQ set updated', 'success');
      } else {
        await apiFetch('faq-sets', { method: 'POST', body: payload });
        addToast('FAQ set created', 'success');
      }
      setEditModal(false);
      fetchSets();
    } catch {
      addToast('Failed to save FAQ set', 'error');
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = async (id) => {
    if (!confirm('Delete this FAQ set?')) return;
    try {
      await apiFetch(`faq-sets/${id}`, { method: 'DELETE' });
      addToast('FAQ set deleted', 'success');
      fetchSets();
    } catch {
      addToast('Failed to delete', 'error');
    }
  };

  const updateItem = (index, field, value) => {
    setEditSet((prev) => {
      const items = prev.items.map((item, i) =>
        i === index ? { ...item, [field]: value } : item
      );
      return { ...prev, items };
    });
  };

  const addItem = () => {
    setEditSet((prev) => ({
      ...prev,
      items: [...prev.items, { question: '', answer: '' }],
    }));
  };

  const removeItem = (index) => {
    setEditSet((prev) => ({
      ...prev,
      items: prev.items.filter((_, i) => i !== index),
    }));
  };

  const moveItem = (from, to) => {
    if (to < 0 || to >= editSet.items.length) return;
    setEditSet((prev) => {
      const items = [...prev.items];
      const [item] = items.splice(from, 1);
      items.splice(to, 0, item);
      return { ...prev, items };
    });
  };

  return (
    <>
      <PageHeader title="FAQ Manager" description="Create and manage FAQ sets for products">
        <button className="wsb-btn wsb-btn--primary" onClick={openCreate}>
          + New FAQ Set
        </button>
      </PageHeader>

      <ContentArea>
        {loading ? (
          <div style={{ textAlign: 'center', padding: 60, color: '#6B7280' }}>Loading...</div>
        ) : sets.length === 0 ? (
          <EmptyState
            icon={
              <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <circle cx="12" cy="12" r="10" />
                <path d="M9.09 9a3 3 0 015.83 1c0 2-3 3-3 3" />
                <line x1="12" y1="17" x2="12.01" y2="17" />
              </svg>
            }
            title="No FAQ Sets Yet"
            description="Create FAQ sets and assign them to products, categories, or use them globally."
            action={<button className="wsb-btn wsb-btn--primary" onClick={openCreate}>Create First FAQ Set</button>}
          />
        ) : (
          <div style={{ background: '#fff', border: '1px solid #E5E7EB', borderRadius: 12, overflow: 'hidden' }}>
            <table className="wsb-table">
              <thead>
                <tr>
                  <th>Name</th>
                  <th>Scope</th>
                  <th>Questions</th>
                  <th style={{ width: 120 }}>Actions</th>
                </tr>
              </thead>
              <tbody>
                {sets.map((s) => (
                  <tr key={s.id}>
                    <td style={{ fontWeight: 500 }}>{s.name}</td>
                    <td>
                      <span style={{
                        display: 'inline-block',
                        padding: '2px 8px',
                        fontSize: 11,
                        borderRadius: 9999,
                        background: s.scope === 'global' ? '#DBEAFE' : '#D1FAE5',
                        color: s.scope === 'global' ? '#1E40AF' : '#065F46',
                      }}>
                        {s.scope || 'global'}
                      </span>
                    </td>
                    <td>{(s.items || []).length}</td>
                    <td>
                      <div style={{ display: 'flex', gap: 4 }}>
                        <button className="wsb-btn wsb-btn--ghost wsb-btn--sm" onClick={() => openEdit(s)}>Edit</button>
                        <button className="wsb-btn wsb-btn--ghost wsb-btn--sm" style={{ color: '#EF4444' }} onClick={() => handleDelete(s.id)}>Delete</button>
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
          title={editSet?.id ? 'Edit FAQ Set' : 'New FAQ Set'}
          footer={
            <>
              <button className="wsb-btn" onClick={() => setEditModal(false)}>Cancel</button>
              <button className="wsb-btn wsb-btn--primary" onClick={handleSave} disabled={saving}>
                {saving ? 'Saving...' : 'Save'}
              </button>
            </>
          }
        >
          {editSet && (
            <>
              <div className="wsb-form-group">
                <label className="wsb-label">Set Name</label>
                <input
                  className="wsb-input"
                  value={editSet.name}
                  onChange={(e) => setEditSet((prev) => ({ ...prev, name: e.target.value }))}
                  placeholder="e.g. General Product FAQ"
                />
              </div>

              <div className="wsb-form-group">
                <label className="wsb-label">Scope</label>
                <select
                  className="wsb-select"
                  value={editSet.scope || 'global'}
                  onChange={(e) => setEditSet((prev) => ({ ...prev, scope: e.target.value }))}
                >
                  <option value="global">Global (all products)</option>
                  <option value="category">Category-specific</option>
                  <option value="product">Product-specific</option>
                </select>
              </div>

              <div className="wsb-form-group">
                <label className="wsb-label">Questions & Answers</label>
                {editSet.items.map((item, index) => (
                  <div
                    key={index}
                    style={{
                      background: '#F9FAFB',
                      border: '1px solid #E5E7EB',
                      borderRadius: 8,
                      padding: 12,
                      marginBottom: 8,
                    }}
                  >
                    <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: 8 }}>
                      <span style={{ fontSize: 11, fontWeight: 600, color: '#6B7280' }}>Q{index + 1}</span>
                      <div style={{ display: 'flex', gap: 4 }}>
                        <button
                          className="wsb-btn wsb-btn--ghost wsb-btn--sm"
                          onClick={() => moveItem(index, index - 1)}
                          disabled={index === 0}
                          title="Move up"
                        >
                          &#8593;
                        </button>
                        <button
                          className="wsb-btn wsb-btn--ghost wsb-btn--sm"
                          onClick={() => moveItem(index, index + 1)}
                          disabled={index === editSet.items.length - 1}
                          title="Move down"
                        >
                          &#8595;
                        </button>
                        <button
                          className="wsb-btn wsb-btn--ghost wsb-btn--sm"
                          style={{ color: '#EF4444' }}
                          onClick={() => removeItem(index)}
                          disabled={editSet.items.length <= 1}
                          title="Remove"
                        >
                          &times;
                        </button>
                      </div>
                    </div>
                    <input
                      className="wsb-input"
                      placeholder="Question"
                      value={item.question}
                      onChange={(e) => updateItem(index, 'question', e.target.value)}
                      style={{ marginBottom: 6 }}
                    />
                    <textarea
                      className="wsb-textarea"
                      placeholder="Answer"
                      value={item.answer}
                      onChange={(e) => updateItem(index, 'answer', e.target.value)}
                      rows={2}
                    />
                  </div>
                ))}
                <button className="wsb-btn wsb-btn--sm" onClick={addItem} style={{ marginTop: 4 }}>
                  + Add Question
                </button>
              </div>
            </>
          )}
        </Modal>
      </ContentArea>
    </>
  );
}
