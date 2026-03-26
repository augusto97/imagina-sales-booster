import React, { useState, useEffect, useCallback } from 'react';
import { useParams, useNavigate } from 'react-router-dom';
import PageHeader from '../components/Layout/PageHeader';
import ContentArea from '../components/Layout/ContentArea';
import Tabs from '../components/Tabs';
import Toggle from '../components/Toggle';
import { useToast } from '../hooks/useToast';
import { apiFetch } from '../utils/api';
import { MODULES } from '../utils/constants';

const MODULE_TABS = [
  { id: 'general', label: 'General' },
  { id: 'design', label: 'Design' },
  { id: 'rules', label: 'Rules' },
];

const styles = {
  form: {
    maxWidth: 680,
  },
  section: {
    background: '#fff',
    border: '1px solid #E5E7EB',
    borderRadius: 12,
    padding: 24,
    marginBottom: 20,
  },
  sectionTitle: {
    fontSize: 15,
    fontWeight: 600,
    color: '#111827',
    marginBottom: 16,
  },
  row: {
    display: 'flex',
    alignItems: 'center',
    justifyContent: 'space-between',
    padding: '12px 0',
    borderBottom: '1px solid #F3F4F6',
  },
  rowLabel: {
    fontSize: 13,
    fontWeight: 500,
    color: '#374151',
  },
  rowHint: {
    fontSize: 12,
    color: '#6B7280',
    marginTop: 2,
  },
  placeholder: {
    padding: '40px 0',
    textAlign: 'center',
    color: '#6B7280',
    fontSize: 13,
  },
  ruleGroup: {
    background: '#F9FAFB',
    border: '1px solid #E5E7EB',
    borderRadius: 8,
    padding: 16,
    marginBottom: 12,
  },
  ruleRow: {
    display: 'flex',
    alignItems: 'center',
    gap: 8,
    marginBottom: 8,
    flexWrap: 'wrap',
  },
};

export default function ModulePage() {
  const { id } = useParams();
  const navigate = useNavigate();
  const { addToast } = useToast();
  const [activeTab, setActiveTab] = useState('general');
  const [config, setConfig] = useState(null);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);

  const moduleInfo = MODULES.find((m) => m.id === id);

  const fetchConfig = useCallback(async () => {
    setLoading(true);
    try {
      const data = await apiFetch(`modules/${id}`);
      // The API returns { id, name, enabled, config: { enabled, settings, design, rules, ... } }
      // Normalize into a flat structure for the form.
      const apiConfig = data?.config || {};
      setConfig({
        enabled: data?.enabled ?? false,
        config: apiConfig.settings || {},
        design: apiConfig.design || {},
        rules: apiConfig.rules || {},
        hook: apiConfig.hook || '',
        priority: apiConfig.priority || 10,
      });
    } catch (err) {
      setConfig({ enabled: false, config: {}, design: {}, rules: {} });
      addToast('Failed to load module: ' + (err.message || 'Unknown error'), 'error');
    } finally {
      setLoading(false);
    }
  }, [id, addToast]);

  useEffect(() => {
    fetchConfig();
  }, [fetchConfig]);

  const handleSave = async () => {
    setSaving(true);
    try {
      // Send only the fields the REST API expects at top level.
      const payload = {
        enabled: config.enabled || false,
        settings: config.config || {},
        design: config.design || {},
      };
      if (config.hook) payload.hook = config.hook;
      if (config.priority) payload.priority = config.priority;

      await apiFetch(`modules/${id}`, {
        method: 'PUT',
        body: payload,
      });

      // Save rules separately if they exist.
      if (config.rules && Object.keys(config.rules).length > 0) {
        await apiFetch(`modules/${id}/rules`, {
          method: 'PUT',
          body: config.rules,
        });
      }

      addToast('Module settings saved', 'success');
    } catch (err) {
      addToast('Failed to save: ' + (err.message || 'Unknown error'), 'error');
    } finally {
      setSaving(false);
    }
  };

  const updateConfig = (key, value) => {
    setConfig((prev) => ({
      ...prev,
      config: { ...prev.config, [key]: value },
    }));
  };

  if (!moduleInfo) {
    return (
      <>
        <PageHeader title="Module Not Found" />
        <ContentArea>
          <div style={styles.placeholder}>
            Module "{id}" not found.{' '}
            <button className="wsb-btn wsb-btn--primary wsb-btn--sm" onClick={() => navigate('/')}>
              Back to Dashboard
            </button>
          </div>
        </ContentArea>
      </>
    );
  }

  return (
    <>
      <PageHeader title={moduleInfo.name} description={moduleInfo.description}>
        <button className="wsb-btn" onClick={() => navigate('/')}>Cancel</button>
        <button className="wsb-btn wsb-btn--primary" onClick={handleSave} disabled={saving}>
          {saving ? 'Saving...' : 'Save Changes'}
        </button>
      </PageHeader>

      <ContentArea>
        <Tabs tabs={MODULE_TABS} activeTab={activeTab} onChange={setActiveTab} />

        {loading ? (
          <div style={styles.placeholder}>Loading configuration...</div>
        ) : (
          <div style={styles.form}>
            {activeTab === 'general' && (
              <>
                <div style={styles.section}>
                  <div style={styles.sectionTitle}>Module Status</div>
                  <div style={styles.row}>
                    <div>
                      <div style={styles.rowLabel}>Enable Module</div>
                      <div style={styles.rowHint}>Toggle to activate this module on your store</div>
                    </div>
                    <Toggle
                      checked={config.enabled || false}
                      onChange={(val) => setConfig((prev) => ({ ...prev, enabled: val }))}
                    />
                  </div>
                </div>

                <div style={styles.section}>
                  <div style={styles.sectionTitle}>General Settings</div>

                  <div className="wsb-form-group">
                    <label className="wsb-label">Display Position</label>
                    <select
                      className="wsb-select"
                      value={config.config?.position || 'default'}
                      onChange={(e) => updateConfig('position', e.target.value)}
                    >
                      <option value="default">Default Position</option>
                      <option value="above_price">Above Price</option>
                      <option value="below_price">Below Price</option>
                      <option value="above_add_to_cart">Above Add to Cart</option>
                      <option value="below_add_to_cart">Below Add to Cart</option>
                      <option value="after_product_summary">After Product Summary</option>
                    </select>
                    <div className="wsb-form-hint">Choose where this module appears on the product page</div>
                  </div>

                  <div className="wsb-form-group">
                    <label className="wsb-label">Display Priority</label>
                    <input
                      className="wsb-input"
                      type="number"
                      min="1"
                      max="100"
                      value={config.config?.priority || 10}
                      onChange={(e) => updateConfig('priority', parseInt(e.target.value, 10))}
                    />
                    <div className="wsb-form-hint">Lower numbers display first (1-100)</div>
                  </div>

                  <div className="wsb-form-group">
                    <label className="wsb-label">Custom CSS Class</label>
                    <input
                      className="wsb-input"
                      type="text"
                      placeholder="e.g. my-custom-class"
                      value={config.config?.custom_class || ''}
                      onChange={(e) => updateConfig('custom_class', e.target.value)}
                    />
                  </div>

                  <div style={styles.row}>
                    <div>
                      <div style={styles.rowLabel}>Show on Mobile</div>
                      <div style={styles.rowHint}>Display this module on mobile devices</div>
                    </div>
                    <Toggle
                      checked={config.config?.show_mobile !== false}
                      onChange={(val) => updateConfig('show_mobile', val)}
                    />
                  </div>

                  <div style={styles.row}>
                    <div>
                      <div style={styles.rowLabel}>Show on Desktop</div>
                      <div style={styles.rowHint}>Display this module on desktop screens</div>
                    </div>
                    <Toggle
                      checked={config.config?.show_desktop !== false}
                      onChange={(val) => updateConfig('show_desktop', val)}
                    />
                  </div>
                </div>
              </>
            )}

            {activeTab === 'design' && (
              <div style={styles.section}>
                <div style={styles.sectionTitle}>Design Customization</div>

                <div className="wsb-form-group">
                  <label className="wsb-label">Background Color</label>
                  <div style={{ display: 'flex', gap: 8, alignItems: 'center' }}>
                    <input
                      type="color"
                      value={config.config?.bg_color || '#ffffff'}
                      onChange={(e) => updateConfig('bg_color', e.target.value)}
                      style={{ width: 40, height: 32, border: '1px solid #E5E7EB', borderRadius: 6, padding: 2, cursor: 'pointer' }}
                    />
                    <input
                      className="wsb-input"
                      type="text"
                      value={config.config?.bg_color || '#ffffff'}
                      onChange={(e) => updateConfig('bg_color', e.target.value)}
                      style={{ flex: 1 }}
                    />
                  </div>
                </div>

                <div className="wsb-form-group">
                  <label className="wsb-label">Text Color</label>
                  <div style={{ display: 'flex', gap: 8, alignItems: 'center' }}>
                    <input
                      type="color"
                      value={config.config?.text_color || '#111827'}
                      onChange={(e) => updateConfig('text_color', e.target.value)}
                      style={{ width: 40, height: 32, border: '1px solid #E5E7EB', borderRadius: 6, padding: 2, cursor: 'pointer' }}
                    />
                    <input
                      className="wsb-input"
                      type="text"
                      value={config.config?.text_color || '#111827'}
                      onChange={(e) => updateConfig('text_color', e.target.value)}
                      style={{ flex: 1 }}
                    />
                  </div>
                </div>

                <div className="wsb-form-group">
                  <label className="wsb-label">Accent Color</label>
                  <div style={{ display: 'flex', gap: 8, alignItems: 'center' }}>
                    <input
                      type="color"
                      value={config.config?.accent_color || '#4F46E5'}
                      onChange={(e) => updateConfig('accent_color', e.target.value)}
                      style={{ width: 40, height: 32, border: '1px solid #E5E7EB', borderRadius: 6, padding: 2, cursor: 'pointer' }}
                    />
                    <input
                      className="wsb-input"
                      type="text"
                      value={config.config?.accent_color || '#4F46E5'}
                      onChange={(e) => updateConfig('accent_color', e.target.value)}
                      style={{ flex: 1 }}
                    />
                  </div>
                </div>

                <div className="wsb-form-group">
                  <label className="wsb-label">Border Radius</label>
                  <select
                    className="wsb-select"
                    value={config.config?.border_radius || 'md'}
                    onChange={(e) => updateConfig('border_radius', e.target.value)}
                  >
                    <option value="none">None</option>
                    <option value="sm">Small (6px)</option>
                    <option value="md">Medium (8px)</option>
                    <option value="lg">Large (12px)</option>
                    <option value="xl">Extra Large (16px)</option>
                  </select>
                </div>

                <div className="wsb-form-group">
                  <label className="wsb-label">Font Size</label>
                  <select
                    className="wsb-select"
                    value={config.config?.font_size || 'base'}
                    onChange={(e) => updateConfig('font_size', e.target.value)}
                  >
                    <option value="xs">Extra Small (12px)</option>
                    <option value="sm">Small (13px)</option>
                    <option value="base">Default (14px)</option>
                    <option value="lg">Large (16px)</option>
                    <option value="xl">Extra Large (18px)</option>
                  </select>
                </div>
              </div>
            )}

            {activeTab === 'rules' && (
              <>
                <div style={styles.section}>
                  <div style={styles.sectionTitle}>Display Rules</div>
                  <p style={{ fontSize: 13, color: '#6B7280', marginBottom: 16 }}>
                    Configure conditions that determine when this module is shown. Groups are combined with OR logic, conditions within a group with AND.
                  </p>

                  {(config.rules?.conditions?.groups || []).length === 0 ? (
                    <div style={{ ...styles.placeholder, padding: '24px 0' }}>
                      No rules configured. This module will display on all products.
                    </div>
                  ) : (
                    config.rules.conditions.groups.map((group, gi) => (
                      <div key={gi} style={styles.ruleGroup}>
                        <div style={{ fontSize: 11, fontWeight: 600, color: '#6B7280', marginBottom: 8, textTransform: 'uppercase', letterSpacing: '0.05em' }}>
                          {gi > 0 ? 'OR' : ''} Group {gi + 1} (AND)
                        </div>
                        {group.rules.map((rule, ri) => (
                          <div key={ri} style={styles.ruleRow}>
                            <select className="wsb-select" value={rule.type} readOnly style={{ flex: '0 0 160px' }}>
                              <option value={rule.type}>{rule.type}</option>
                            </select>
                            <select className="wsb-select" value={rule.operator} readOnly style={{ flex: '0 0 100px' }}>
                              <option value={rule.operator}>{rule.operator}</option>
                            </select>
                            <input className="wsb-input" value={JSON.stringify(rule.value)} readOnly style={{ flex: 1 }} />
                            <button className="wsb-btn wsb-btn--ghost wsb-btn--sm" title="Remove">
                              &times;
                            </button>
                          </div>
                        ))}
                      </div>
                    ))
                  )}

                  <div style={{ marginTop: 12 }}>
                    <button
                      className="wsb-btn wsb-btn--sm"
                      onClick={() => {
                        setConfig((prev) => ({
                          ...prev,
                          rules: {
                            ...prev.rules,
                            conditions: {
                              relation: 'OR',
                              groups: [
                                ...(prev.rules?.conditions?.groups || []),
                                { relation: 'AND', rules: [{ type: 'on_sale', operator: 'is', value: true }] },
                              ],
                            },
                          },
                        }));
                      }}
                    >
                      + Add Rule Group
                    </button>
                  </div>
                </div>

                <div style={styles.section}>
                  <div style={styles.sectionTitle}>Schedule</div>
                  <div className="wsb-form-group">
                    <label className="wsb-label">Start Date</label>
                    <input
                      className="wsb-input"
                      type="datetime-local"
                      value={config.rules?.schedule?.start || ''}
                      onChange={(e) =>
                        setConfig((prev) => ({
                          ...prev,
                          rules: {
                            ...prev.rules,
                            schedule: { ...prev.rules?.schedule, start: e.target.value },
                          },
                        }))
                      }
                    />
                  </div>
                  <div className="wsb-form-group">
                    <label className="wsb-label">End Date</label>
                    <input
                      className="wsb-input"
                      type="datetime-local"
                      value={config.rules?.schedule?.end || ''}
                      onChange={(e) =>
                        setConfig((prev) => ({
                          ...prev,
                          rules: {
                            ...prev.rules,
                            schedule: { ...prev.rules?.schedule, end: e.target.value },
                          },
                        }))
                      }
                    />
                  </div>
                </div>
              </>
            )}
          </div>
        )}
      </ContentArea>
    </>
  );
}
