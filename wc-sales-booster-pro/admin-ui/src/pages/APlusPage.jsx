import React, { useState, useEffect, useCallback } from 'react';
import PageHeader from '../components/Layout/PageHeader';
import ContentArea from '../components/Layout/ContentArea';
import DataTable from '../components/DataTable';
import Modal from '../components/Modal';
import EmptyState from '../components/EmptyState';
import { useToast } from '../hooks/useToast';
import { apiFetch } from '../utils/api';

const SECTION_TYPES = [
  { value: 'hero_text', label: 'Hero + Text' },
  { value: 'image_text', label: 'Image + Text' },
  { value: 'icon_grid', label: 'Icon Grid (3-column)' },
  { value: 'full_banner', label: 'Full-Width Banner + CTA' },
  { value: 'spec_table', label: 'Visual Spec Table' },
  { value: 'brand_story', label: 'Brand Story' },
];

const styles = {
  loading: {
    padding: '60px 0',
    textAlign: 'center',
    fontSize: 'var(--wsb-text-sm, 13px)',
    color: 'var(--wsb-gray-500, #6B7280)',
  },
  form: {
    display: 'flex',
    flexDirection: 'column',
    gap: 16,
  },
  field: {
    display: 'flex',
    flexDirection: 'column',
    gap: 4,
  },
  label: {
    fontSize: 'var(--wsb-text-sm, 13px)',
    fontWeight: 500,
    color: 'var(--wsb-gray-700, #374151)',
  },
  input: {
    padding: '8px 12px',
    fontSize: 'var(--wsb-text-sm, 13px)',
    border: '1px solid var(--wsb-gray-200, #E5E7EB)',
    borderRadius: 'var(--wsb-radius-sm, 6px)',
    color: 'var(--wsb-gray-900, #111827)',
    outline: 'none',
    fontFamily: 'var(--wsb-font, sans-serif)',
    boxSizing: 'border-box',
  },
  textarea: {
    padding: '8px 12px',
    fontSize: 'var(--wsb-text-sm, 13px)',
    border: '1px solid var(--wsb-gray-200, #E5E7EB)',
    borderRadius: 'var(--wsb-radius-sm, 6px)',
    color: 'var(--wsb-gray-900, #111827)',
    outline: 'none',
    fontFamily: 'var(--wsb-font, sans-serif)',
    resize: 'vertical',
    minHeight: 60,
    boxSizing: 'border-box',
  },
  select: {
    padding: '8px 12px',
    fontSize: 'var(--wsb-text-sm, 13px)',
    border: '1px solid var(--wsb-gray-200, #E5E7EB)',
    borderRadius: 'var(--wsb-radius-sm, 6px)',
    color: 'var(--wsb-gray-900, #111827)',
    outline: 'none',
    background: '#fff',
    fontFamily: 'var(--wsb-font, sans-serif)',
    boxSizing: 'border-box',
  },
  sectionsTitle: {
    fontSize: 'var(--wsb-text-sm, 13px)',
    fontWeight: 600,
    color: 'var(--wsb-gray-900, #111827)',
    marginTop: 8,
  },
  sectionsList: {
    display: 'flex',
    flexDirection: 'column',
    gap: 8,
  },
  sectionItem: {
    display: 'flex',
    alignItems: 'center',
    gap: 8,
    padding: '8px 12px',
    background: 'var(--wsb-gray-50, #F9FAFB)',
    border: '1px solid var(--wsb-gray-200, #E5E7EB)',
    borderRadius: 'var(--wsb-radius-sm, 6px)',
  },
  sectionNumber: {
    fontSize: 'var(--wsb-text-xs, 12px)',
    fontWeight: 600,
    color: 'var(--wsb-gray-500, #6B7280)',
    width: 20,
    textAlign: 'center',
    flexShrink: 0,
  },
  sectionSelect: {
    flex: 1,
    padding: '6px 10px',
    fontSize: 'var(--wsb-text-xs, 12px)',
    border: '1px solid var(--wsb-gray-200, #E5E7EB)',
    borderRadius: 4,
    outline: 'none',
    background: '#fff',
    fontFamily: 'var(--wsb-font, sans-serif)',
  },
  sectionContent: {
    flex: 2,
    padding: '6px 10px',
    fontSize: 'var(--wsb-text-xs, 12px)',
    border: '1px solid var(--wsb-gray-200, #E5E7EB)',
    borderRadius: 4,
    outline: 'none',
    fontFamily: 'var(--wsb-font, sans-serif)',
  },
  removeBtn: {
    background: 'none',
    border: 'none',
    color: 'var(--wsb-danger, #EF4444)',
    cursor: 'pointer',
    fontSize: 16,
    lineHeight: 1,
    padding: '2px 4px',
    flexShrink: 0,
  },
  addBtn: {
    alignSelf: 'flex-start',
    padding: '6px 14px',
    fontSize: 'var(--wsb-text-xs, 12px)',
    background: 'var(--wsb-gray-100, #F3F4F6)',
    border: '1px solid var(--wsb-gray-200, #E5E7EB)',
    borderRadius: 'var(--wsb-radius-sm, 6px)',
    cursor: 'pointer',
    color: 'var(--wsb-gray-700, #374151)',
    fontFamily: 'var(--wsb-font, sans-serif)',
  },
  hint: {
    fontSize: 'var(--wsb-text-xs, 12px)',
    color: 'var(--wsb-gray-500, #6B7280)',
  },
  assignmentChips: {
    fontSize: 'var(--wsb-text-xs, 12px)',
    color: 'var(--wsb-gray-500, #6B7280)',
  },
  deleteLink: {
    color: 'var(--wsb-danger, #EF4444)',
    fontSize: 'var(--wsb-text-sm, 13px)',
    background: 'none',
    border: 'none',
    cursor: 'pointer',
    fontFamily: 'var(--wsb-font, sans-serif)',
    padding: 0,
  },
};

const EMPTY_TEMPLATE = {
  title: '',
  description: '',
  sections: [{ type: 'hero_text', content: '' }],
  assigned_products: '',
  assigned_categories: '',
};

export default function APlusPage() {
  const { addToast } = useToast();
  const [templates, setTemplates] = useState([]);
  const [loading, setLoading] = useState(true);
  const [modalOpen, setModalOpen] = useState(false);
  const [editing, setEditing] = useState(null);
  const [form, setForm] = useState({ ...EMPTY_TEMPLATE });
  const [saving, setSaving] = useState(false);

  const fetchTemplates = useCallback(async () => {
    setLoading(true);
    try {
      const data = await apiFetch('aplus-templates');
      setTemplates(Array.isArray(data) ? data : []);
    } catch {
      setTemplates([]);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    fetchTemplates();
  }, [fetchTemplates]);

  const openCreate = () => {
    setEditing(null);
    setForm({ ...EMPTY_TEMPLATE, sections: [{ type: 'hero_text', content: '' }] });
    setModalOpen(true);
  };

  const openEdit = (template) => {
    setEditing(template);
    setForm({
      title: template.title || '',
      description: template.description || '',
      sections: template.sections && template.sections.length > 0
        ? template.sections
        : [{ type: 'hero_text', content: '' }],
      assigned_products: template.assigned_products || '',
      assigned_categories: template.assigned_categories || '',
    });
    setModalOpen(true);
  };

  const closeModal = () => {
    setModalOpen(false);
    setEditing(null);
    setForm({ ...EMPTY_TEMPLATE });
  };

  const handleSave = async () => {
    if (!form.title.trim()) {
      addToast('Template title is required', 'error');
      return;
    }

    setSaving(true);
    try {
      if (editing) {
        await apiFetch(`aplus-templates/${editing.id}`, {
          method: 'PUT',
          body: form,
        });
        addToast('Template updated', 'success');
      } else {
        await apiFetch('aplus-templates', {
          method: 'POST',
          body: form,
        });
        addToast('Template created', 'success');
      }
      closeModal();
      fetchTemplates();
    } catch {
      addToast('Failed to save template', 'error');
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = async (template) => {
    if (!window.confirm(`Delete "${template.title}"? This cannot be undone.`)) {
      return;
    }

    try {
      await apiFetch(`aplus-templates/${template.id}`, { method: 'DELETE' });
      addToast('Template deleted', 'success');
      fetchTemplates();
    } catch {
      addToast('Failed to delete template', 'error');
    }
  };

  // Section management
  const addSection = () => {
    setForm((prev) => ({
      ...prev,
      sections: [...prev.sections, { type: 'hero_text', content: '' }],
    }));
  };

  const removeSection = (index) => {
    setForm((prev) => ({
      ...prev,
      sections: prev.sections.filter((_, i) => i !== index),
    }));
  };

  const updateSection = (index, key, value) => {
    setForm((prev) => ({
      ...prev,
      sections: prev.sections.map((sec, i) =>
        i === index ? { ...sec, [key]: value } : sec
      ),
    }));
  };

  const columns = [
    {
      key: 'title',
      label: 'Template Name',
      sortable: true,
    },
    {
      key: 'sections',
      label: 'Sections',
      sortable: false,
      render: (val) => (
        <span>{Array.isArray(val) ? val.length : 0} section{(Array.isArray(val) ? val.length : 0) !== 1 ? 's' : ''}</span>
      ),
    },
    {
      key: 'assigned_products',
      label: 'Assigned To',
      sortable: false,
      render: (val, row) => (
        <span style={styles.assignmentChips}>
          {val || row.assigned_categories
            ? [val && 'Products', row.assigned_categories && 'Categories'].filter(Boolean).join(', ')
            : 'Not assigned'}
        </span>
      ),
    },
    {
      key: 'modified',
      label: 'Last Modified',
      sortable: true,
      render: (val) => val ? new Date(val).toLocaleDateString() : '--',
    },
    {
      key: 'actions',
      label: '',
      sortable: false,
      render: (_, row) => (
        <div style={{ display: 'flex', gap: 12 }}>
          <button
            type="button"
            style={{ ...styles.deleteLink, color: 'var(--wsb-primary-600, #4F46E5)' }}
            onClick={(e) => { e.stopPropagation(); openEdit(row); }}
          >
            Edit
          </button>
          <button
            type="button"
            style={styles.deleteLink}
            onClick={(e) => { e.stopPropagation(); handleDelete(row); }}
          >
            Delete
          </button>
        </div>
      ),
    },
  ];

  const modalFooter = (
    <>
      <button className="wsb-btn" onClick={closeModal} disabled={saving}>
        Cancel
      </button>
      <button className="wsb-btn wsb-btn--primary" onClick={handleSave} disabled={saving}>
        {saving ? 'Saving...' : editing ? 'Update Template' : 'Create Template'}
      </button>
    </>
  );

  return (
    <>
      <PageHeader
        title="A+ Content Templates"
        description="Create rich content templates for enhanced product pages"
      >
        <button className="wsb-btn wsb-btn--primary" onClick={openCreate}>
          + New Template
        </button>
      </PageHeader>

      <ContentArea>
        {loading ? (
          <div style={styles.loading}>Loading templates...</div>
        ) : templates.length === 0 ? (
          <EmptyState
            title="No A+ Templates"
            description="Create your first A+ content template to add rich, conversion-optimized content to your product pages."
            action={
              <button className="wsb-btn wsb-btn--primary" onClick={openCreate}>
                + Create Template
              </button>
            }
          />
        ) : (
          <DataTable
            columns={columns}
            data={templates}
            onRowClick={(row) => openEdit(row)}
          />
        )}
      </ContentArea>

      {/* Create/Edit Modal */}
      <Modal
        open={modalOpen}
        onClose={closeModal}
        title={editing ? 'Edit Template' : 'Create Template'}
        footer={modalFooter}
      >
        <div style={styles.form}>
          {/* Title */}
          <div style={styles.field}>
            <label style={styles.label}>Template Name</label>
            <input
              type="text"
              style={styles.input}
              value={form.title}
              onChange={(e) => setForm((prev) => ({ ...prev, title: e.target.value }))}
              placeholder="e.g. Premium Product Layout"
            />
          </div>

          {/* Description */}
          <div style={styles.field}>
            <label style={styles.label}>Description</label>
            <textarea
              style={styles.textarea}
              value={form.description}
              onChange={(e) => setForm((prev) => ({ ...prev, description: e.target.value }))}
              placeholder="Brief description of this template..."
              rows={2}
            />
          </div>

          {/* Sections */}
          <div style={styles.field}>
            <span style={styles.sectionsTitle}>Content Sections</span>
            <span style={styles.hint}>
              Add sections to build your A+ content layout. Each section uses a pre-designed template.
            </span>
          </div>

          <div style={styles.sectionsList}>
            {form.sections.map((section, index) => (
              <div key={index} style={styles.sectionItem}>
                <span style={styles.sectionNumber}>{index + 1}</span>
                <select
                  style={styles.sectionSelect}
                  value={section.type}
                  onChange={(e) => updateSection(index, 'type', e.target.value)}
                >
                  {SECTION_TYPES.map((st) => (
                    <option key={st.value} value={st.value}>{st.label}</option>
                  ))}
                </select>
                <input
                  type="text"
                  style={styles.sectionContent}
                  value={section.content || ''}
                  onChange={(e) => updateSection(index, 'content', e.target.value)}
                  placeholder="Section content or title..."
                />
                <button
                  type="button"
                  style={styles.removeBtn}
                  onClick={() => removeSection(index)}
                  title="Remove section"
                  disabled={form.sections.length <= 1}
                >
                  &times;
                </button>
              </div>
            ))}
          </div>

          <button type="button" style={styles.addBtn} onClick={addSection}>
            + Add Section
          </button>

          {/* Assignment */}
          <div style={styles.field}>
            <label style={styles.label}>Assigned Products</label>
            <input
              type="text"
              style={styles.input}
              value={form.assigned_products}
              onChange={(e) => setForm((prev) => ({ ...prev, assigned_products: e.target.value }))}
              placeholder="Product IDs (comma-separated) or leave empty for all"
            />
            <span style={styles.hint}>
              Enter product IDs to restrict this template, or leave empty to use with assignment rules.
            </span>
          </div>

          <div style={styles.field}>
            <label style={styles.label}>Assigned Categories</label>
            <input
              type="text"
              style={styles.input}
              value={form.assigned_categories}
              onChange={(e) => setForm((prev) => ({ ...prev, assigned_categories: e.target.value }))}
              placeholder="Category IDs (comma-separated) or leave empty"
            />
          </div>
        </div>
      </Modal>
    </>
  );
}
