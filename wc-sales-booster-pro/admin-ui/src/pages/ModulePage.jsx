import React, { useState, useEffect, useCallback } from 'react';
import { useParams, useNavigate } from 'react-router-dom';
import PageHeader from '../components/Layout/PageHeader';
import ContentArea from '../components/Layout/ContentArea';
import Tabs from '../components/Tabs';
import Toggle from '../components/Toggle';
import { useToast } from '../hooks/useToast';
import { apiFetch } from '../utils/api';
import { MODULES } from '../utils/constants';
import { MODULE_SCHEMAS, POSITION_OPTIONS_MAP } from '../utils/moduleSchemas';
import ProductSearch from '../components/ProductSearch';

const MODULE_TABS = [
    { id: 'general', label: 'General' },
    { id: 'design', label: 'Design' },
    { id: 'rules', label: 'Rules' },
];

const s = {
    form: { maxWidth: 720 },
    card: { background: '#fff', border: '1px solid #E5E7EB', borderRadius: 12, padding: 24, marginBottom: 20 },
    cardTitle: { fontSize: 15, fontWeight: 600, color: '#111827', marginBottom: 16 },
    field: { marginBottom: 16 },
    label: { display: 'block', fontSize: 13, fontWeight: 500, color: '#374151', marginBottom: 4 },
    hint: { fontSize: 12, color: '#9CA3AF', marginTop: 3 },
    row: { display: 'flex', alignItems: 'center', justifyContent: 'space-between', padding: '12px 0', borderBottom: '1px solid #F3F4F6' },
    rowLabel: { fontSize: 13, fontWeight: 500, color: '#374151' },
    rowHint: { fontSize: 12, color: '#6B7280', marginTop: 2 },
    info: { background: '#EEF2FF', border: '1px solid #C7D2FE', borderRadius: 8, padding: '12px 16px', fontSize: 13, color: '#4338CA', lineHeight: 1.5 },
    placeholder: { padding: '40px 0', textAlign: 'center', color: '#6B7280', fontSize: 13 },
    noSchema: { background: '#FFFBEB', border: '1px solid #FDE68A', borderRadius: 8, padding: '12px 16px', fontSize: 13, color: '#92400E' },
    ruleGroup: { background: '#F9FAFB', border: '1px solid #E5E7EB', borderRadius: 8, padding: 16, marginBottom: 12 },
    ruleRow: { display: 'flex', alignItems: 'center', gap: 8, marginBottom: 8, flexWrap: 'wrap' },
    colorRow: { display: 'flex', gap: 8, alignItems: 'center' },
};

// ─── Flash Sales Manager (inline component) ─────

const emptyForm = { title: '', product_ids: [], category_ids: [], tag_ids: [], discount_percent: '', sale_price: '', start: '', end: '', price_mode: 'discount', scope: 'products' };

function FlashSalesManager({ addToast }) {
    const [sales, setSales] = useState([]);
    const [loadingSales, setLoadingSales] = useState(true);
    const [showForm, setShowForm] = useState(false);
    const [editingSaleId, setEditingSaleId] = useState(null);
    const [form, setForm] = useState({ ...emptyForm });
    const [categories, setCategories] = useState([]);
    const [tags, setTags] = useState([]);
    const [saving, setSaving] = useState(false);

    const fetchSales = useCallback(async () => {
        setLoadingSales(true);
        try { setSales(await apiFetch('flash-sales') || []); } catch { setSales([]); }
        finally { setLoadingSales(false); }
    }, []);

    useEffect(() => { fetchSales(); }, [fetchSales]);
    useEffect(() => { apiFetch('categories').then(d => setCategories(d || [])).catch(() => {}); }, []);
    useEffect(() => { apiFetch('tags').then(d => setTags(d || [])).catch(() => {}); }, []);

    const openNew = () => { setEditingSaleId(null); setForm({ ...emptyForm }); setShowForm(true); };

    const openEdit = (sale) => {
        setEditingSaleId(sale.id);
        setForm({
            title: sale.title || '',
            product_ids: sale.product_ids || [],
            category_ids: [],
            tag_ids: [],
            discount_percent: typeof sale.sale_price === 'string' && sale.sale_price.startsWith('percent:') ? sale.sale_price.replace('percent:', '') : '',
            sale_price: typeof sale.sale_price === 'string' && !sale.sale_price.startsWith('percent:') ? sale.sale_price : '',
            start: sale.start || '',
            end: sale.end || '',
            price_mode: typeof sale.sale_price === 'string' && sale.sale_price.startsWith('percent:') ? 'discount' : 'fixed',
            scope: 'products',
        });
        setShowForm(true);
    };

    const handleSave = async () => {
        const hasItems = form.scope === 'products' ? form.product_ids.length > 0 : form.scope === 'categories' ? form.category_ids.length > 0 : form.tag_ids.length > 0;
        if (!hasItems || !form.start || !form.end) { addToast('Select items and set dates.', 'error'); return; }
        setSaving(true);
        try {
            const body = { title: form.title, start: form.start, end: form.end, scope: form.scope };
            if (form.scope === 'products') body.product_ids = form.product_ids;
            else if (form.scope === 'categories') body.category_ids = form.category_ids;
            else body.tag_ids = form.tag_ids;
            if (form.price_mode === 'discount') body.discount_percent = parseFloat(form.discount_percent) || 0;
            else body.sale_price = parseFloat(form.sale_price) || 0;

            if (editingSaleId) {
                await apiFetch(`flash-sales/${editingSaleId}`, { method: 'PUT', body });
            } else {
                await apiFetch('flash-sales', { method: 'POST', body });
            }
            addToast(editingSaleId ? 'Flash sale updated!' : 'Flash sale created!', 'success');
            setShowForm(false); setEditingSaleId(null); setForm({ ...emptyForm }); fetchSales();
        } catch (err) { addToast('Failed: ' + (err.message || 'Error'), 'error'); }
        finally { setSaving(false); }
    };

    const handleCancel = async (id) => {
        try { await apiFetch(`flash-sales/${id}/cancel`, { method: 'POST' }); addToast('Cancelled. Prices restored.', 'success'); fetchSales(); }
        catch (err) { addToast('Failed: ' + (err.message || 'Error'), 'error'); }
    };

    const handleDelete = async (id) => {
        try { await apiFetch(`flash-sales/${id}`, { method: 'DELETE' }); addToast('Deleted.', 'success'); fetchSales(); }
        catch (err) { addToast('Failed: ' + (err.message || 'Error'), 'error'); }
    };

    const stColor = { scheduled: '#3B82F6', active: '#10B981', expired: '#6B7280', cancelled: '#9CA3AF' };

    const CheckboxList = ({ items, selected, onChange, labelKey = 'name' }) => (
        <div style={{ maxHeight: 180, overflowY: 'auto', border: '1px solid #E5E7EB', borderRadius: 6, padding: 8 }}>
            {items.length === 0 ? <div style={{ color: '#9CA3AF', fontSize: 12, padding: 8 }}>Loading...</div> :
                items.map(item => (
                    <label key={item.id} style={{ display: 'flex', alignItems: 'center', gap: 8, padding: '4px 0', fontSize: 13, cursor: 'pointer' }}>
                        <input type="checkbox" checked={selected.includes(item.id)}
                            onChange={e => onChange(e.target.checked ? [...selected, item.id] : selected.filter(x => x !== item.id))} />
                        {item[labelKey]} <span style={{ color: '#9CA3AF', fontSize: 11 }}>({item.count})</span>
                    </label>
                ))}
        </div>
    );

    return (
        <>
            <div style={s.card}>
                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 16 }}>
                    <div style={s.cardTitle}>Flash Sales</div>
                    <button className="wsb-btn wsb-btn--primary wsb-btn--sm" onClick={() => showForm ? (setShowForm(false), setEditingSaleId(null)) : openNew()}>
                        {showForm ? 'Cancel' : '+ New Flash Sale'}
                    </button>
                </div>
                {loadingSales ? <div style={s.placeholder}>Loading...</div> :
                sales.length === 0 ? <div style={s.placeholder}>No flash sales yet.</div> :
                <div style={{ display: 'flex', flexDirection: 'column', gap: 8 }}>
                    {sales.map(sale => (
                        <div key={sale.id} style={{ display: 'flex', alignItems: 'center', gap: 10, padding: '10px 12px', background: '#F9FAFB', borderRadius: 8, border: '1px solid #E5E7EB', fontSize: 13, flexWrap: 'wrap' }}>
                            <span style={{ background: stColor[sale.status] || '#6B7280', color: '#fff', padding: '2px 8px', borderRadius: 10, fontSize: 11, fontWeight: 600, textTransform: 'uppercase' }}>{sale.status}</span>
                            <span style={{ flex: 1, fontWeight: 500, minWidth: 120 }}>{sale.title || `Sale #${sale.id}`}</span>
                            <span style={{ color: '#6B7280', fontSize: 12 }}>{sale.product_ids?.length || 0} products</span>
                            <span style={{ color: '#6B7280', fontSize: 12 }}>{sale.start ? new Date(sale.start).toLocaleDateString() : '—'} → {sale.end ? new Date(sale.end).toLocaleDateString() : '—'}</span>
                            {(sale.status === 'scheduled' || sale.status === 'active') && (
                                <button className="wsb-btn wsb-btn--ghost wsb-btn--sm" onClick={() => openEdit(sale)}>Edit</button>
                            )}
                            {(sale.status === 'active' || sale.status === 'scheduled') && (
                                <button className="wsb-btn wsb-btn--ghost wsb-btn--sm" style={{ color: '#EF4444' }} onClick={() => handleCancel(sale.id)}>Cancel</button>
                            )}
                            {(sale.status === 'expired' || sale.status === 'cancelled') && (
                                <button className="wsb-btn wsb-btn--ghost wsb-btn--sm" style={{ color: '#6B7280' }} onClick={() => handleDelete(sale.id)}>Delete</button>
                            )}
                        </div>
                    ))}
                </div>}
            </div>

            {showForm && (
                <div style={s.card}>
                    <div style={s.cardTitle}>{editingSaleId ? 'Edit Flash Sale' : 'Create Flash Sale'}</div>
                    <div style={s.field}>
                        <label style={s.label}>Sale Name</label>
                        <input className="wsb-input" type="text" placeholder="e.g. Weekend Flash Sale" value={form.title} onChange={e => setForm(f => ({ ...f, title: e.target.value }))} />
                    </div>
                    <div style={s.field}>
                        <label style={s.label}>Apply To</label>
                        <select className="wsb-select" value={form.scope} onChange={e => setForm(f => ({ ...f, scope: e.target.value }))}>
                            <option value="products">Specific Products</option>
                            <option value="categories">Products in Categories</option>
                            <option value="tags">Products with Tags</option>
                        </select>
                    </div>
                    {form.scope === 'products' && (
                        <div style={s.field}>
                            <ProductSearch label="Select Products" value={form.product_ids} onChange={ids => setForm(f => ({ ...f, product_ids: ids }))} />
                        </div>
                    )}
                    {form.scope === 'categories' && (
                        <div style={s.field}>
                            <label style={s.label}>Select Categories</label>
                            <CheckboxList items={categories.filter(c => c.parent === 0)} selected={form.category_ids} onChange={ids => setForm(f => ({ ...f, category_ids: ids }))} />
                        </div>
                    )}
                    {form.scope === 'tags' && (
                        <div style={s.field}>
                            <label style={s.label}>Select Tags</label>
                            <CheckboxList items={tags} selected={form.tag_ids} onChange={ids => setForm(f => ({ ...f, tag_ids: ids }))} />
                        </div>
                    )}
                    <div style={s.field}>
                        <label style={s.label}>Price Mode</label>
                        <select className="wsb-select" value={form.price_mode} onChange={e => setForm(f => ({ ...f, price_mode: e.target.value }))}>
                            <option value="discount">Discount Percentage (%)</option>
                            <option value="fixed">Fixed Sale Price</option>
                        </select>
                    </div>
                    {form.price_mode === 'discount' ? (
                        <div style={s.field}>
                            <label style={s.label}>Discount (%)</label>
                            <input className="wsb-input" type="number" min="1" max="99" placeholder="e.g. 30" value={form.discount_percent} onChange={e => setForm(f => ({ ...f, discount_percent: e.target.value }))} style={{ width: 120 }} />
                            <div style={s.hint}>Each product gets this % off its regular price.</div>
                        </div>
                    ) : (
                        <div style={s.field}>
                            <label style={s.label}>Sale Price</label>
                            <input className="wsb-input" type="number" min="0.01" step="0.01" placeholder="e.g. 19.99" value={form.sale_price} onChange={e => setForm(f => ({ ...f, sale_price: e.target.value }))} style={{ width: 150 }} />
                            <div style={s.hint}>All products will be set to this exact price.</div>
                        </div>
                    )}
                    <div style={{ display: 'flex', gap: 16 }}>
                        <div style={{ ...s.field, flex: 1 }}>
                            <label style={s.label}>Start Date & Time</label>
                            <input className="wsb-input" type="datetime-local" value={form.start} onChange={e => setForm(f => ({ ...f, start: e.target.value }))} />
                        </div>
                        <div style={{ ...s.field, flex: 1 }}>
                            <label style={s.label}>End Date & Time</label>
                            <input className="wsb-input" type="datetime-local" value={form.end} onChange={e => setForm(f => ({ ...f, end: e.target.value }))} />
                        </div>
                    </div>
                    <div style={{ marginTop: 12 }}>
                        <button className="wsb-btn wsb-btn--primary" onClick={handleSave} disabled={saving}>
                            {saving ? 'Saving...' : editingSaleId ? 'Update Flash Sale' : 'Create Flash Sale'}
                        </button>
                    </div>
                </div>
            )}
        </>
    );
}

export default function ModulePage() {
    const { id } = useParams();
    const navigate = useNavigate();
    const { addToast } = useToast();
    const [activeTab, setActiveTab] = useState('general');
    const [config, setConfig] = useState(null);
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);

    const moduleInfo = MODULES.find((m) => m.id === id);
    const schema = MODULE_SCHEMAS[id] || null;

    const fetchConfig = useCallback(async () => {
        setLoading(true);
        try {
            const data = await apiFetch(`modules/${id}`);
            const apiConfig = data?.config || {};
            setConfig({
                enabled: data?.enabled ?? false,
                settings: apiConfig.settings || {},
                design: apiConfig.design || {},
                rules: apiConfig.rules || {},
                hook: apiConfig.hook || '',
                priority: apiConfig.priority || 10,
            });
        } catch (err) {
            setConfig({ enabled: false, settings: {}, design: {}, rules: {} });
            addToast('Failed to load module: ' + (err.message || 'Unknown error'), 'error');
        } finally {
            setLoading(false);
        }
    }, [id, addToast]);

    useEffect(() => { fetchConfig(); }, [fetchConfig]);

    const handleSave = async () => {
        setSaving(true);
        try {
            // Build the payload matching what PHP sanitize_module_config expects.
            const payload = {
                enabled: config.enabled || false,
                settings: config.settings || {},
                design: config.design || {},
            };

            // Map position selection to hook/priority.
            const selectedPos = config.settings?._position;
            if (selectedPos && POSITION_OPTIONS_MAP[selectedPos]) {
                payload.hook = POSITION_OPTIONS_MAP[selectedPos].hook;
                payload.priority = POSITION_OPTIONS_MAP[selectedPos].priority;
            }

            await apiFetch(`modules/${id}`, { method: 'PUT', body: payload });

            if (config.rules && Object.keys(config.rules).length > 0) {
                await apiFetch(`modules/${id}/rules`, { method: 'PUT', body: config.rules });
            }

            addToast('Settings saved successfully!', 'success');
        } catch (err) {
            addToast('Failed to save: ' + (err.message || 'Unknown error'), 'error');
        } finally {
            setSaving(false);
        }
    };

    const updateSetting = (key, value) => {
        setConfig((prev) => ({ ...prev, settings: { ...prev.settings, [key]: value } }));
    };

    const updateDesign = (key, value) => {
        setConfig((prev) => ({ ...prev, design: { ...prev.design, [key]: value } }));
    };

    const getSetting = (key, defaultVal) => config?.settings?.[key] ?? defaultVal;
    const getDesign = (key, defaultVal) => config?.design?.[key] ?? defaultVal;

    // ─── Field Renderer ──────────────────────────────

    const renderField = (field, getValue, setValue) => {
        // Conditional visibility — check both settings and design for the dependency key.
        if (field.showWhen) {
            const depKey = field.showWhen.key;
            // Find the default value for the dependency field from the schema.
            const allFields = [...(schema?.general || []), ...(schema?.design || [])];
            const depField = allFields.find(f => f.key === depKey);
            const depDefault = depField?.default;
            const depValue = getValue(depKey, depDefault) ?? getSetting(depKey, depDefault) ?? getDesign(depKey, depDefault);
            const expected = field.showWhen.value;
            if (Array.isArray(expected)) {
                if (!expected.includes(depValue)) return null;
            } else {
                if (depValue !== expected) return null;
            }
        }

        const value = getValue(field.key, field.default);

        if (field.type === 'info') {
            return <div key={field.key} style={s.info}>{field.text}</div>;
        }

        return (
            <div key={field.key} style={s.field}>
                {field.type === 'toggle' ? (
                    <div style={s.row}>
                        <div>
                            <div style={s.rowLabel}>{field.label}</div>
                            {field.hint && <div style={s.rowHint}>{field.hint}</div>}
                        </div>
                        <Toggle checked={!!value} onChange={(val) => setValue(field.key, val)} />
                    </div>
                ) : (
                    <>
                        <label style={s.label}>{field.label}</label>
                        {field.type === 'text' && (
                            <input className="wsb-input" type="text" value={value || ''} placeholder={field.hint || ''} onChange={(e) => setValue(field.key, e.target.value)} />
                        )}
                        {field.type === 'number' && (
                            <input className="wsb-input" type="number" value={value ?? ''} min={field.min} max={field.max} onChange={(e) => setValue(field.key, parseInt(e.target.value, 10) || 0)} style={{ width: 120 }} />
                        )}
                        {field.type === 'textarea' && (
                            <textarea className="wsb-input" rows={3} value={value || ''} onChange={(e) => setValue(field.key, e.target.value)} style={{ resize: 'vertical' }} />
                        )}
                        {field.type === 'datetime' && (
                            <input className="wsb-input" type="datetime-local" value={value || ''} onChange={(e) => setValue(field.key, e.target.value)} />
                        )}
                        {field.type === 'select' && (
                            <select className="wsb-select" value={value || ''} onChange={(e) => setValue(field.key, e.target.value)}>
                                {(field.options || []).map((opt) => (
                                    <option key={opt.value} value={opt.value}>{opt.label}</option>
                                ))}
                            </select>
                        )}
                        {field.type === 'color' && (
                            <div style={s.colorRow}>
                                <input type="color" value={value || '#000000'} onChange={(e) => setValue(field.key, e.target.value)} style={{ width: 40, height: 32, border: '1px solid #E5E7EB', borderRadius: 6, padding: 2, cursor: 'pointer' }} />
                                <input className="wsb-input" type="text" value={value || ''} onChange={(e) => setValue(field.key, e.target.value)} style={{ width: 120 }} />
                            </div>
                        )}
                        {field.type === 'range' && (
                            <input type="range" min={field.min || 0} max={field.max || 100} value={value || field.default || 50} onChange={(e) => setValue(field.key, parseInt(e.target.value, 10))} />
                        )}
                        {field.type === 'datelist' && (() => {
                            const dates = (value || '').split('\n').map(d => d.trim()).filter(Boolean);
                            const addDate = (dateStr) => {
                                if (!dateStr || dates.includes(dateStr)) return;
                                setValue(field.key, [...dates, dateStr].join('\n'));
                            };
                            const removeDate = (idx) => {
                                const updated = dates.filter((_, i) => i !== idx);
                                setValue(field.key, updated.join('\n'));
                            };
                            return (
                                <div>
                                    {dates.length > 0 && (
                                        <div style={{ display: 'flex', flexWrap: 'wrap', gap: 6, marginBottom: 8 }}>
                                            {dates.map((d, i) => (
                                                <span key={i} style={{ display: 'inline-flex', alignItems: 'center', gap: 4, background: '#F3F4F6', border: '1px solid #E5E7EB', borderRadius: 6, padding: '4px 8px', fontSize: 13 }}>
                                                    {d}
                                                    <button type="button" onClick={() => removeDate(i)} style={{ background: 'none', border: 'none', cursor: 'pointer', color: '#9CA3AF', fontSize: 14, padding: 0, lineHeight: 1 }} title="Remove">×</button>
                                                </span>
                                            ))}
                                        </div>
                                    )}
                                    <div style={{ display: 'flex', gap: 6, alignItems: 'center' }}>
                                        <input type="date" className="wsb-input" id={`wsb-datelist-${field.key}`} style={{ flex: 1 }} />
                                        <button type="button" style={{ padding: '6px 14px', fontSize: 13, whiteSpace: 'nowrap', background: '#4F46E5', color: '#fff', border: 'none', borderRadius: 6, cursor: 'pointer' }} onClick={() => {
                                            const input = document.getElementById(`wsb-datelist-${field.key}`);
                                            if (input && input.value) { addDate(input.value); input.value = ''; }
                                        }}>+ Add</button>
                                    </div>
                                </div>
                            );
                        })()}
                        {field.hint && field.type !== 'text' && <div style={s.hint}>{field.hint}</div>}
                    </>
                )}
            </div>
        );
    };

    // ─── Render ──────────────────────────────────────

    if (!moduleInfo) {
        return (
            <>
                <PageHeader title="Module Not Found" />
                <ContentArea>
                    <div style={s.placeholder}>
                        Module "{id}" not found.{' '}
                        <button className="wsb-btn wsb-btn--primary wsb-btn--sm" onClick={() => navigate('/')}>Back to Dashboard</button>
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
                    <div style={s.placeholder}>Loading configuration...</div>
                ) : (
                    <div style={s.form}>
                        {/* ── GENERAL TAB ──────────────────────── */}
                        {activeTab === 'general' && (
                            <>
                                {/* Enable/Disable */}
                                <div style={s.card}>
                                    <div style={s.cardTitle}>Module Status</div>
                                    <div style={s.row}>
                                        <div>
                                            <div style={s.rowLabel}>Enable Module</div>
                                            <div style={s.rowHint}>Activate this module on your store</div>
                                        </div>
                                        <Toggle
                                            checked={config.enabled || false}
                                            onChange={(val) => setConfig((prev) => ({ ...prev, enabled: val }))}
                                        />
                                    </div>
                                </div>

                                {/* Position selector (only for modules with valid positions) */}
                                {schema && schema.positions && schema.positions.length > 0 && (
                                    <div style={s.card}>
                                        <div style={s.cardTitle}>Display Position</div>
                                        <div style={s.field}>
                                            <label style={s.label}>Where to show this module</label>
                                            <select
                                                className="wsb-select"
                                                value={getSetting('_position', schema.positions[0])}
                                                onChange={(e) => updateSetting('_position', e.target.value)}
                                            >
                                                {schema.positions.map((posKey) => {
                                                    const pos = POSITION_OPTIONS_MAP[posKey];
                                                    return pos ? <option key={posKey} value={posKey}>{pos.label}</option> : null;
                                                })}
                                            </select>
                                            <div style={s.hint}>Each module has specific positions where it makes sense. Choose the best one for your layout.</div>
                                        </div>
                                    </div>
                                )}

                                {/* Module-specific settings */}
                                {schema && schema.general && schema.general.length > 0 ? (
                                    <div style={s.card}>
                                        <div style={s.cardTitle}>Settings</div>
                                        {schema.general.map((field) => renderField(field, getSetting, updateSetting))}
                                    </div>
                                ) : !schema ? (
                                    <div style={s.card}>
                                        <div style={s.noSchema}>
                                            Configuration fields for this module are coming soon. The module will work with its default settings when enabled.
                                        </div>
                                    </div>
                                ) : null}

                                {/* Flash Sales Manager */}
                                {schema?.customUI === 'flash_sales' && <FlashSalesManager addToast={addToast} />}
                            </>
                        )}

                        {/* ── DESIGN TAB ──────────────────────── */}
                        {activeTab === 'design' && (
                            <>
                                {schema && schema.design && schema.design.length > 0 ? (
                                    <div style={s.card}>
                                        <div style={s.cardTitle}>Visual Customization</div>
                                        {schema.design.map((field) => renderField(field, getDesign, updateDesign))}
                                    </div>
                                ) : (
                                    <div style={s.card}>
                                        <div style={s.noSchema}>
                                            {schema ? 'This module uses default styling and has no design options.' : 'Design customization for this module is coming soon.'}
                                        </div>
                                    </div>
                                )}
                            </>
                        )}

                        {/* ── RULES TAB ───────────────────────── */}
                        {activeTab === 'rules' && (
                            <>
                                <div style={s.card}>
                                    <div style={s.cardTitle}>Display Rules</div>
                                    <p style={{ fontSize: 13, color: '#6B7280', marginBottom: 16 }}>
                                        Configure when this module is shown. Without rules, it shows on all products.
                                    </p>

                                    {(config.rules?.conditions?.groups || []).length === 0 ? (
                                        <div style={{ ...s.placeholder, padding: '24px 0' }}>
                                            No rules configured — this module displays on all products when enabled.
                                        </div>
                                    ) : (
                                        config.rules.conditions.groups.map((group, gi) => (
                                            <div key={gi} style={s.ruleGroup}>
                                                <div style={{ fontSize: 11, fontWeight: 600, color: '#6B7280', marginBottom: 8, textTransform: 'uppercase', letterSpacing: '0.05em' }}>
                                                    {gi > 0 ? 'OR ' : ''}Group {gi + 1} (AND)
                                                </div>
                                                {group.rules.map((rule, ri) => (
                                                    <div key={ri} style={s.ruleRow}>
                                                        <select className="wsb-select" value={rule.type} style={{ flex: '0 0 160px' }}
                                                            onChange={(e) => {
                                                                const groups = [...config.rules.conditions.groups];
                                                                groups[gi].rules[ri] = { ...rule, type: e.target.value };
                                                                setConfig((prev) => ({ ...prev, rules: { ...prev.rules, conditions: { ...prev.rules.conditions, groups } } }));
                                                            }}>
                                                            <option value="">Select...</option>
                                                            <optgroup label="Product">
                                                                <option value="on_sale">On Sale</option>
                                                                <option value="category">Category</option>
                                                                <option value="product_specific">Specific Product</option>
                                                                <option value="product_type">Product Type</option>
                                                                <option value="price">Price</option>
                                                                <option value="stock_status">Stock Status</option>
                                                                <option value="stock_quantity">Stock Quantity</option>
                                                                <option value="is_featured">Is Featured</option>
                                                            </optgroup>
                                                            <optgroup label="User">
                                                                <option value="user_logged_in">User Logged In</option>
                                                                <option value="user_role">User Role</option>
                                                                <option value="device_type">Device Type</option>
                                                            </optgroup>
                                                            <optgroup label="Cart">
                                                                <option value="cart_total">Cart Total</option>
                                                                <option value="cart_item_count">Cart Items</option>
                                                            </optgroup>
                                                        </select>
                                                        <select className="wsb-select" value={rule.operator} style={{ flex: '0 0 100px' }}
                                                            onChange={(e) => {
                                                                const groups = [...config.rules.conditions.groups];
                                                                groups[gi].rules[ri] = { ...rule, operator: e.target.value };
                                                                setConfig((prev) => ({ ...prev, rules: { ...prev.rules, conditions: { ...prev.rules.conditions, groups } } }));
                                                            }}>
                                                            <option value="is">is</option>
                                                            <option value="is_not">is not</option>
                                                            <option value="gt">greater than</option>
                                                            <option value="lt">less than</option>
                                                            <option value="contains">contains</option>
                                                        </select>
                                                        <input className="wsb-input" value={typeof rule.value === 'object' ? JSON.stringify(rule.value) : rule.value ?? ''} style={{ flex: 1 }}
                                                            onChange={(e) => {
                                                                const groups = [...config.rules.conditions.groups];
                                                                let val = e.target.value;
                                                                if (val === 'true') val = true;
                                                                else if (val === 'false') val = false;
                                                                groups[gi].rules[ri] = { ...rule, value: val };
                                                                setConfig((prev) => ({ ...prev, rules: { ...prev.rules, conditions: { ...prev.rules.conditions, groups } } }));
                                                            }}
                                                        />
                                                        <button className="wsb-btn wsb-btn--ghost wsb-btn--sm" title="Remove rule"
                                                            onClick={() => {
                                                                const groups = [...config.rules.conditions.groups];
                                                                groups[gi].rules = groups[gi].rules.filter((_, i) => i !== ri);
                                                                if (groups[gi].rules.length === 0) groups.splice(gi, 1);
                                                                setConfig((prev) => ({ ...prev, rules: { ...prev.rules, conditions: { ...prev.rules.conditions, groups } } }));
                                                            }}>
                                                            &times;
                                                        </button>
                                                    </div>
                                                ))}
                                                <button className="wsb-btn wsb-btn--text wsb-btn--sm"
                                                    onClick={() => {
                                                        const groups = [...config.rules.conditions.groups];
                                                        groups[gi].rules.push({ type: '', operator: 'is', value: '' });
                                                        setConfig((prev) => ({ ...prev, rules: { ...prev.rules, conditions: { ...prev.rules.conditions, groups } } }));
                                                    }}>
                                                    + Add condition to this group
                                                </button>
                                            </div>
                                        ))
                                    )}

                                    <div style={{ marginTop: 12, display: 'flex', gap: 8 }}>
                                        <button className="wsb-btn wsb-btn--sm"
                                            onClick={() => {
                                                const groups = [...(config.rules?.conditions?.groups || [])];
                                                groups.push({ relation: 'AND', rules: [{ type: '', operator: 'is', value: '' }] });
                                                setConfig((prev) => ({
                                                    ...prev,
                                                    rules: {
                                                        ...prev.rules,
                                                        status: 'active',
                                                        logic: 'show_when',
                                                        conditions: { relation: 'OR', groups },
                                                    },
                                                }));
                                            }}>
                                            + Add Rule Group
                                        </button>
                                    </div>
                                </div>

                                <div style={s.card}>
                                    <div style={s.cardTitle}>Schedule</div>
                                    <div style={s.field}>
                                        <label style={s.label}>Start Date</label>
                                        <input className="wsb-input" type="datetime-local"
                                            value={config.rules?.schedule?.start || ''}
                                            onChange={(e) => setConfig((prev) => ({ ...prev, rules: { ...prev.rules, schedule: { ...prev.rules?.schedule, start: e.target.value } } }))}
                                        />
                                    </div>
                                    <div style={s.field}>
                                        <label style={s.label}>End Date</label>
                                        <input className="wsb-input" type="datetime-local"
                                            value={config.rules?.schedule?.end || ''}
                                            onChange={(e) => setConfig((prev) => ({ ...prev, rules: { ...prev.rules, schedule: { ...prev.rules?.schedule, end: e.target.value } } }))}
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
