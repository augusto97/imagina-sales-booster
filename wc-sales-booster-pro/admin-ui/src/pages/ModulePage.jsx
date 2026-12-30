import React, { useState, useEffect, useCallback } from 'react';
import { useParams, useNavigate } from 'react-router-dom';
import PageHeader from '../components/Layout/PageHeader';
import ContentArea from '../components/Layout/ContentArea';
import Tabs from '../components/Tabs';
import Toggle from '../components/Toggle';
import IconPicker from '../components/IconPicker';
import ImageField from '../components/ImageField';
import ColorField from '../components/ColorField';
import { moduleNeeds } from '../utils/needs';
import { date as formatDate } from '../utils/format';
import { useToast } from '../hooks/useToast';
import { apiFetch } from '../utils/api';
import { MODULES, CONDITION_TYPES, CONDITION_CATEGORIES } from '../utils/constants';
import { MODULE_SCHEMAS, POSITION_OPTIONS_MAP } from '../utils/moduleSchemas';
import ProductSearch from '../components/ProductSearch';
import ModuleExceptions from '../components/ModuleExceptions';
import RowsField from '../components/RowsField';
import ModulePreview from '../components/ModulePreview';
import { __, ts } from '../i18n';

const MODULE_TABS = [
    { id: 'general', label: 'General' },
    { id: 'design', label: 'Design' },
    { id: 'rules', label: 'Rules' },
    { id: 'exceptions', label: 'Exceptions' },
];

const s = {
    form: { maxWidth: 860 },
    card: { background: '#fff', border: '1px solid #E5E7EB', borderRadius: 12, padding: 24, marginBottom: 20 },
    cardTitle: { fontSize: 15, fontWeight: 600, color: '#111827', marginBottom: 16 },
    field: { marginBottom: 16 },
    label: { display: 'block', fontSize: 13, fontWeight: 500, color: '#374151', marginBottom: 4 },
    hint: { fontSize: 12, color: '#596070', marginTop: 3 },
    row: { display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: 20, padding: '12px 0', borderBottom: '1px solid #F3F4F6' },
    rowLabel: { fontSize: 13, fontWeight: 500, color: '#374151' },
    rowHint: { fontSize: 12, color: '#596070', marginTop: 2 },
    info: { background: '#EEF2FF', border: '1px solid #C7D2FE', borderRadius: 8, padding: '12px 16px', fontSize: 13, color: '#4338CA', lineHeight: 1.5 },
    placeholder: { padding: '40px 0', textAlign: 'center', color: '#596070', fontSize: 13 },
    noSchema: { background: '#FFFBEB', border: '1px solid #FDE68A', borderRadius: 8, padding: '12px 16px', fontSize: 13, color: '#92400E' },
    ruleGroup: { background: '#F9FAFB', border: '1px solid #E5E7EB', borderRadius: 8, padding: 16, marginBottom: 12 },
    ruleRow: { display: 'flex', alignItems: 'center', gap: 8, marginBottom: 8, flexWrap: 'wrap' },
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
        const hasItems = editingSaleId || (form.scope === 'products' ? form.product_ids.length > 0 : form.scope === 'categories' ? form.category_ids.length > 0 : form.tag_ids.length > 0);
        if (!hasItems || !form.start || !form.end) { addToast('Select items and set dates.', 'error'); return; }
        setSaving(true);
        try {
            const body = { title: form.title, start: form.start, end: form.end, scope: form.scope };
            if (form.scope === 'products') body.product_ids = form.product_ids;
            else if (form.scope === 'categories') body.category_ids = form.category_ids;
            else body.tag_ids = form.tag_ids;
            if (form.price_mode === 'discount') body.discount_percent = parseFloat(form.discount_percent) || 0;
            else body.sale_price = parseFloat(form.sale_price) || 0;

            let res;
            if (editingSaleId) {
                res = await apiFetch(`flash-sales/${editingSaleId}`, { method: 'PUT', body });
            } else {
                res = await apiFetch('flash-sales', { method: 'POST', body });
            }
            const skipped = (res && res.skipped && res.skipped.length) || 0;
            addToast(
                __(editingSaleId ? 'Flash sale updated!' : 'Flash sale created!')
                + (skipped ? ' ' + ts('{n} product(s) skipped (unsupported type or already in another flash sale at that time).', { n: skipped }) : ''),
                skipped ? 'warning' : 'success'
            );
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

    const stColor = { scheduled: '#3B82F6', applying: '#F59E0B', active: '#10B981', restoring: '#F59E0B', expired: '#6B7280', cancelled: '#9CA3AF' };
    const live = (st) => ['scheduled', 'applying', 'active'].includes(st);
    // Stored dates are store-local "YYYY-MM-DDTHH:MM": show them as typed.
    const fmt = formatDate;

    const CheckboxList = ({ items, selected, onChange, labelKey = 'name' }) => (
        <div style={{ maxHeight: 180, overflowY: 'auto', border: '1px solid #E5E7EB', borderRadius: 6, padding: 8 }}>
            {items.length === 0 ? <div style={{ color: '#596070', fontSize: 12, padding: 8 }}>Loading...</div> :
                items.map(item => (
                    <label key={item.id} style={{ display: 'flex', alignItems: 'center', gap: 8, padding: '4px 0', fontSize: 13, cursor: 'pointer' }}>
                        <input type="checkbox" checked={selected.includes(item.id)}
                            onChange={e => onChange(e.target.checked ? [...selected, item.id] : selected.filter(x => x !== item.id))} />
                        {item[labelKey]} <span style={{ color: '#596070', fontSize: 11 }}>({item.count})</span>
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
                            <span style={{ color: '#596070', fontSize: 12 }}>{ts((sale.product_ids?.length || 0) === 1 ? '{n} product' : '{n} products', { n: sale.product_ids?.length || 0 })}</span>
                            <span style={{ color: '#596070', fontSize: 12 }}>{fmt(sale.start)} → {fmt(sale.end)}</span>
                            {live(sale.status) && (
                                <button className="wsb-btn wsb-btn--ghost wsb-btn--sm" onClick={() => openEdit(sale)}>Edit</button>
                            )}
                            {live(sale.status) && (
                                <button className="wsb-btn wsb-btn--ghost wsb-btn--sm" style={{ color: '#EF4444' }} onClick={() => handleCancel(sale.id)}>Cancel</button>
                            )}
                            {(sale.status === 'expired' || sale.status === 'cancelled') && (
                                <button className="wsb-btn wsb-btn--ghost wsb-btn--sm" style={{ color: '#596070' }} onClick={() => handleDelete(sale.id)}>Delete</button>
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
                    {editingSaleId ? (
                        <div style={s.hint}>Products can't be changed on an existing flash sale. Edit the name, price or dates; a running sale is updated right away.</div>
                    ) : (<>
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
                    </>)}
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
                            <div style={s.hint}>Each product (and each variation of variable products) gets this % off its regular price.</div>
                        </div>
                    ) : (
                        <div style={s.field}>
                            <label style={s.label}>Sale Price</label>
                            <input className="wsb-input" type="number" min="0.01" step="0.01" placeholder="e.g. 19.99" value={form.sale_price} onChange={e => setForm(f => ({ ...f, sale_price: e.target.value }))} style={{ width: 150 }} />
                            <div style={s.hint}>All products will be set to this exact price. Products already cheaper than it are left unchanged.</div>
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

// "12,34" → [12, 34], the same array while the text does not change.
const idLists = {};
const idList = (text) => (idLists[text] = idLists[text] || String(text || '').split(',').map((x) => parseInt(x, 10)).filter(Boolean));

export default function ModulePage() {
    const { id } = useParams();
    const navigate = useNavigate();
    const { addToast } = useToast();
    const [activeTab, setActiveTab] = useState('general');
    const [config, setConfig] = useState(null);
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [ruleCategories, setRuleCategories] = useState([]);
    const [ruleTags, setRuleTags] = useState([]);
    // Preview subject, kept across modules while the admin is open.
    const [previewSel, setPreviewSel] = useState(() => {
        try { return JSON.parse(sessionStorage.getItem('wsb_preview_sel')) || { productId: 0, variationId: 0 }; } catch { return { productId: 0, variationId: 0 }; }
    });
    const choosePreview = (sel) => {
        setPreviewSel(sel);
        try { sessionStorage.setItem('wsb_preview_sel', JSON.stringify(sel)); } catch { /* ignore */ }
    };

    const moduleInfo = MODULES.find((m) => m.id === id);
    const schema = MODULE_SCHEMAS[id] || null;

    // Load categories and tags for rule builder.
    useEffect(() => {
        apiFetch('categories').then(data => setRuleCategories(Array.isArray(data) ? data : [])).catch(() => {});
        apiFetch('tags').then(data => setRuleTags(Array.isArray(data) ? data : [])).catch(() => {});
    }, []);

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
        const fid = `wsb-f-${field.key}`;

        if (field.type === 'info') {
            return <div key={field.key} style={{ ...s.info, marginBottom: 16 }}>{field.text}</div>;
        }

        return (
            <div key={field.key} style={s.field}>
                {field.type === 'toggle' ? (
                    <div style={s.row}>
                        <div>
                            <div style={s.rowLabel}>{field.label}</div>
                            {field.hint && <div style={s.rowHint}>{field.hint}</div>}
                        </div>
                        <Toggle checked={!!value} aria-label={field.label} onChange={(val) => setValue(field.key, val)} />
                    </div>
                ) : (
                    <>
                        <label style={s.label} htmlFor={fid}>{field.label}</label>
                        {field.media && <ImageField id={fid} value={value || ''} onChange={(v) => setValue(field.key, v)} />}
                        {field.type === 'text' && !field.media && (
                            <input id={fid} className="wsb-input" type="text" value={value || ''} onChange={(e) => setValue(field.key, e.target.value)} />
                        )}
                        {field.type === 'number' && (
                            <input id={fid} className="wsb-input" type="number" value={value ?? ''} min={field.min} max={field.max} onChange={(e) => setValue(field.key, e.target.value === '' && field.default === '' ? '' : parseInt(e.target.value, 10) || 0)} style={{ width: 120 }} />
                        )}
                        {field.type === 'textarea' && (
                            <textarea id={fid} className="wsb-input" rows={3} value={value || ''} onChange={(e) => setValue(field.key, e.target.value)} style={{ resize: 'vertical' }} />
                        )}
                        {field.type === 'datetime' && (
                            <input id={fid} className="wsb-input" type="datetime-local" value={value || ''} onChange={(e) => setValue(field.key, e.target.value)} />
                        )}
                        {field.type === 'select' && (
                            <select id={fid} className="wsb-select" value={value || ''} onChange={(e) => setValue(field.key, e.target.value)}>
                                {(field.options || []).map((opt) => (
                                    <option key={opt.value} value={opt.value}>{opt.label}</option>
                                ))}
                            </select>
                        )}
                        {field.type === 'icon' && (
                            <IconPicker id={fid} label={field.label} value={value || ''} options={field.options || []} onChange={(v) => setValue(field.key, v)} />
                        )}
                        {field.type === 'color' && (
                            <ColorField id={fid} label={field.label} value={value} fallback={field.default} onChange={(v) => setValue(field.key, v)} />
                        )}
                        {field.type === 'range' && (
                            <input id={fid} type="range" min={field.min || 0} max={field.max || 100} value={value || field.default || 50} onChange={(e) => setValue(field.key, parseInt(e.target.value, 10))} />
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
                                                    {formatDate(d)}
                                                    <button type="button" onClick={() => removeDate(i)} style={{ background: 'none', border: 'none', cursor: 'pointer', color: '#596070', fontSize: 14, padding: 0, lineHeight: 1 }} title="Remove" aria-label="Remove">×</button>
                                                </span>
                                            ))}
                                        </div>
                                    )}
                                    <div style={{ display: 'flex', gap: 6, alignItems: 'center' }}>
                                        <input type="date" className="wsb-input" id={fid} style={{ flex: 1 }} />
                                        <button type="button" style={{ padding: '6px 14px', fontSize: 13, whiteSpace: 'nowrap', background: '#4F46E5', color: '#fff', border: 'none', borderRadius: 6, cursor: 'pointer' }} onClick={() => {
                                            const input = document.getElementById(fid);
                                            if (input && input.value) { addDate(input.value); input.value = ''; }
                                        }}>+ Add</button>
                                    </div>
                                </div>
                            );
                        })()}
                        {field.type === 'rows' && (
                            <RowsField field={field} value={Array.isArray(value) ? value : []} onChange={(v) => setValue(field.key, v)} />
                        )}
                        {field.type === 'products' && (
                            <ProductSearch value={idList(value)} onChange={(ids) => setValue(field.key, ids.join(','))} />
                        )}
                        {field.type === 'category_rules' && (
                            <CategoryRulesField value={value} onChange={(v) => setValue(field.key, v)} />
                        )}
                        {field.hint && <div style={s.hint}>{field.hint}</div>}
                    </>
                )}
            </div>
        );
    };

    // ─── Render ──────────────────────────────────────

    const needs = config ? moduleNeeds(id, config.settings) : '';
    const wide = activeTab === 'rules' || activeTab === 'exceptions';

    if (!moduleInfo) {
        return (
            <>
                <PageHeader title="Module Not Found" />
                <ContentArea>
                    <div style={s.placeholder}>
                        {ts('Module "{id}" not found.', { id })}{' '}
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
                <Tabs tabs={id === 'flash_sale_scheduler' ? MODULE_TABS.filter((t) => t.id !== 'exceptions') : MODULE_TABS} activeTab={activeTab} onChange={setActiveTab} />

                {loading ? (
                    <div style={s.placeholder}>Loading configuration...</div>
                ) : (
                    <div className={wide ? undefined : 'wsb-config-split'}>
                      <div style={wide ? s.form : undefined}>
                        {needs && (
                            <div role="status" data-wsb-needs style={{ background: '#FFFBEB', border: '1px solid #FDE68A', color: '#92400E', borderRadius: 12, padding: '12px 16px', fontSize: 13, marginBottom: 20 }}>
                                <strong>Shoppers do not see this module yet.</strong>{' '}{__(needs)}
                            </div>
                        )}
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
                                            aria-label="Enable Module"
                                            onChange={(val) => setConfig((prev) => ({ ...prev, enabled: val }))}
                                        />
                                    </div>
                                </div>

                                {/* Position selector (only for modules with valid positions) */}
                                {schema && schema.positions && schema.positions.length > 0 && (
                                    <div style={s.card}>
                                        <div style={s.cardTitle}>Display Position</div>
                                        <div style={s.field}>
                                            <label style={s.label} htmlFor="wsb-f-position">Where to show this module</label>
                                            <select
                                                id="wsb-f-position"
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
                                {schema?.customUI === 'waitlist' && <WaitlistManager addToast={addToast} />}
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

                        {activeTab === 'exceptions' && (
                            <ModuleExceptions key={id} moduleId={id} schema={schema} categories={ruleCategories} addToast={addToast}
                                renderField={(field, get, set) => renderField({ ...field, showWhen: undefined }, get, set)} moduleValue={getSetting} />
                        )}

                        {/* ── RULES TAB ───────────────────────── */}
                        {activeTab === 'rules' && (() => {
                            const OPERATOR_LABELS = { is: 'is', is_not: 'is not', gt: '>', lt: '<', between: 'between', eq: '=', contains: 'contains', starts_with: 'starts with' };
                            const DAY_OPTIONS = [
                                { value: 1, label: 'Monday' }, { value: 2, label: 'Tuesday' }, { value: 3, label: 'Wednesday' },
                                { value: 4, label: 'Thursday' }, { value: 5, label: 'Friday' }, { value: 6, label: 'Saturday' }, { value: 7, label: 'Sunday' },
                            ];
                            const ROLE_OPTIONS = ['administrator', 'editor', 'shop_manager', 'customer', 'subscriber'];

                            const updateRule = (gi, ri, updates) => {
                                const groups = JSON.parse(JSON.stringify(config.rules?.conditions?.groups || []));
                                groups[gi].rules[ri] = { ...groups[gi].rules[ri], ...updates };
                                setConfig(prev => ({ ...prev, rules: { ...prev.rules, status: 'active', logic: 'show_when', conditions: { relation: 'OR', groups } } }));
                            };
                            const removeRule = (gi, ri) => {
                                const groups = JSON.parse(JSON.stringify(config.rules?.conditions?.groups || []));
                                groups[gi].rules = groups[gi].rules.filter((_, i) => i !== ri);
                                if (groups[gi].rules.length === 0) groups.splice(gi, 1);
                                setConfig(prev => ({ ...prev, rules: { ...prev.rules, conditions: { relation: 'OR', groups } } }));
                            };
                            const addRule = (gi) => {
                                const groups = JSON.parse(JSON.stringify(config.rules?.conditions?.groups || []));
                                groups[gi].rules.push({ type: '', operator: 'is', value: '' });
                                setConfig(prev => ({ ...prev, rules: { ...prev.rules, conditions: { relation: 'OR', groups } } }));
                            };
                            const addGroup = () => {
                                const groups = JSON.parse(JSON.stringify(config.rules?.conditions?.groups || []));
                                groups.push({ relation: 'AND', rules: [{ type: '', operator: 'is', value: '' }] });
                                setConfig(prev => ({ ...prev, rules: { ...prev.rules, status: 'active', logic: 'show_when', conditions: { relation: 'OR', groups } } }));
                            };
                            const removeGroup = (gi) => {
                                const groups = JSON.parse(JSON.stringify(config.rules?.conditions?.groups || []));
                                groups.splice(gi, 1);
                                setConfig(prev => ({ ...prev, rules: { ...prev.rules, conditions: { relation: 'OR', groups } } }));
                            };

                            const renderValueInput = (rule, gi, ri) => {
                                const ct = CONDITION_TYPES.find(c => c.id === rule.type);
                                if (!ct) return <input className="wsb-input" value={rule.value ?? ''} placeholder="Value..." style={{ flex: '1 1 130px' }} onChange={e => updateRule(gi, ri, { value: e.target.value })} />;

                                const vt = ct.valueType;
                                if (vt === 'boolean') {
                                    return (
                                        <select className="wsb-select" value={rule.value === false || rule.value === 'false' ? 'false' : 'true'} style={{ flex: '1 1 130px' }} onChange={e => updateRule(gi, ri, { value: e.target.value === 'true' })}>
                                            <option value="true">Yes</option>
                                            <option value="false">No</option>
                                        </select>
                                    );
                                }
                                if (vt === 'select') {
                                    return (
                                        <select className="wsb-select" value={rule.value ?? ''} style={{ flex: '1 1 130px' }} onChange={e => updateRule(gi, ri, { value: e.target.value })}>
                                            <option value="">Select...</option>
                                            {(ct.options || []).map(opt => <option key={opt} value={opt}>{opt}</option>)}
                                        </select>
                                    );
                                }
                                if (vt === 'number' && rule.operator === 'between') {
                                    const val = rule.value && typeof rule.value === 'object' ? rule.value : { min: rule.value ?? '', max: '' };
                                    return ['min', 'max'].map((k) => (
                                        <input key={k} className="wsb-input" type="number" value={val[k] ?? ''} aria-label={k === 'min' ? 'From' : 'To'} placeholder={k === 'min' ? 'From' : 'To'} style={{ flex: '1 1 80px', maxWidth: 110 }} onChange={e => updateRule(gi, ri, { value: { min: val.min ?? '', max: val.max ?? '', [k]: e.target.value } })} />
                                    ));
                                }
                                if (vt === 'number') {
                                    return <input className="wsb-input" type="number" value={rule.value ?? ''} placeholder="0" style={{ flex: '1 1 110px', maxWidth: 140 }} onChange={e => updateRule(gi, ri, { value: e.target.value })} />;
                                }
                                if (vt === 'category_picker') {
                                    return (
                                        <select className="wsb-select" value={rule.value ?? ''} style={{ flex: '1 1 130px' }} onChange={e => updateRule(gi, ri, { value: e.target.value })}>
                                            <option value="">Select category...</option>
                                            {ruleCategories.map(cat => <option key={cat.id} value={cat.id}>{cat.name}</option>)}
                                        </select>
                                    );
                                }
                                if (vt === 'role_select') {
                                    return (
                                        <select className="wsb-select" value={rule.value ?? ''} style={{ flex: '1 1 130px' }} onChange={e => updateRule(gi, ri, { value: e.target.value })}>
                                            <option value="">Select role...</option>
                                            {ROLE_OPTIONS.map(r => <option key={r} value={r}>{r}</option>)}
                                        </select>
                                    );
                                }
                                if (vt === 'tag_select') {
                                    return (
                                        <select className="wsb-select" value={rule.value ?? ''} style={{ flex: '1 1 130px' }} onChange={e => updateRule(gi, ri, { value: e.target.value })}>
                                            <option value="">Select tag...</option>
                                            {ruleTags.map(t => <option key={t.id} value={t.id}>{t.name}</option>)}
                                        </select>
                                    );
                                }
                                if (vt === 'country_select') {
                                    const COUNTRIES = [
                                        {c:'US',n:'United States'},{c:'GB',n:'United Kingdom'},{c:'CA',n:'Canada'},{c:'MX',n:'Mexico'},
                                        {c:'AR',n:'Argentina'},{c:'BR',n:'Brazil'},{c:'CL',n:'Chile'},{c:'CO',n:'Colombia'},{c:'VE',n:'Venezuela'},
                                        {c:'PE',n:'Peru'},{c:'EC',n:'Ecuador'},{c:'UY',n:'Uruguay'},{c:'PY',n:'Paraguay'},{c:'BO',n:'Bolivia'},
                                        {c:'CR',n:'Costa Rica'},{c:'PA',n:'Panama'},{c:'DO',n:'Dominican Republic'},{c:'GT',n:'Guatemala'},
                                        {c:'HN',n:'Honduras'},{c:'SV',n:'El Salvador'},{c:'NI',n:'Nicaragua'},{c:'CU',n:'Cuba'},{c:'PR',n:'Puerto Rico'},
                                        {c:'ES',n:'Spain'},{c:'FR',n:'France'},{c:'DE',n:'Germany'},{c:'IT',n:'Italy'},{c:'PT',n:'Portugal'},
                                        {c:'NL',n:'Netherlands'},{c:'BE',n:'Belgium'},{c:'AT',n:'Austria'},{c:'CH',n:'Switzerland'},
                                        {c:'SE',n:'Sweden'},{c:'NO',n:'Norway'},{c:'DK',n:'Denmark'},{c:'FI',n:'Finland'},
                                        {c:'PL',n:'Poland'},{c:'CZ',n:'Czech Republic'},{c:'RO',n:'Romania'},{c:'HU',n:'Hungary'},
                                        {c:'GR',n:'Greece'},{c:'IE',n:'Ireland'},{c:'RU',n:'Russia'},{c:'UA',n:'Ukraine'},{c:'TR',n:'Turkey'},
                                        {c:'CN',n:'China'},{c:'JP',n:'Japan'},{c:'KR',n:'South Korea'},{c:'IN',n:'India'},
                                        {c:'AU',n:'Australia'},{c:'NZ',n:'New Zealand'},{c:'SG',n:'Singapore'},{c:'TH',n:'Thailand'},
                                        {c:'PH',n:'Philippines'},{c:'ID',n:'Indonesia'},{c:'MY',n:'Malaysia'},{c:'VN',n:'Vietnam'},
                                        {c:'AE',n:'UAE'},{c:'SA',n:'Saudi Arabia'},{c:'IL',n:'Israel'},{c:'EG',n:'Egypt'},
                                        {c:'ZA',n:'South Africa'},{c:'NG',n:'Nigeria'},{c:'KE',n:'Kenya'},{c:'MA',n:'Morocco'},
                                    ];
                                    return (
                                        <select className="wsb-select" value={rule.value ?? ''} style={{ flex: '1 1 130px' }} onChange={e => updateRule(gi, ri, { value: e.target.value })}>
                                            <option value="">Select country...</option>
                                            {COUNTRIES.map(c => <option key={c.c} value={c.c}>{c.n}</option>)}
                                        </select>
                                    );
                                }
                                if (vt === 'product_search') {
                                    const currentIds = Array.isArray(rule.value) ? rule.value : (rule.value ? [rule.value] : []);
                                    return (
                                        <div style={{ flex: '1 1 130px' }}>
                                            <ProductSearch
                                                value={currentIds}
                                                onChange={(ids) => updateRule(gi, ri, { value: ids })}
                                            />
                                        </div>
                                    );
                                }
                                if (vt === 'day_select') {
                                    return (
                                        <select className="wsb-select" value={rule.value ?? ''} style={{ flex: '1 1 130px' }} onChange={e => updateRule(gi, ri, { value: parseInt(e.target.value, 10) })}>
                                            <option value="">Select day...</option>
                                            {DAY_OPTIONS.map(d => <option key={d.value} value={d.value}>{d.label}</option>)}
                                        </select>
                                    );
                                }
                                if (vt === 'date_range') {
                                    const val = typeof rule.value === 'object' ? rule.value : { start: '', end: '' };
                                    return (
                                        <div style={{ display: 'flex', gap: 4, flex: 1, flexWrap: 'wrap' }}>
                                            <input className="wsb-input" type="datetime-local" value={val.start || ''} style={{ flex: 1, minWidth: 160 }} onChange={e => updateRule(gi, ri, { value: { ...val, start: e.target.value } })} />
                                            <span style={{ alignSelf: 'center', fontSize: 12, color: '#596070' }}>to</span>
                                            <input className="wsb-input" type="datetime-local" value={val.end || ''} style={{ flex: 1, minWidth: 160 }} onChange={e => updateRule(gi, ri, { value: { ...val, end: e.target.value } })} />
                                        </div>
                                    );
                                }
                                if (vt === 'time_range') {
                                    const val = typeof rule.value === 'object' ? rule.value : { from: '', to: '' };
                                    return (
                                        <div style={{ display: 'flex', gap: 4, flex: 1 }}>
                                            <input className="wsb-input" type="time" value={val.from || ''} style={{ flex: '1 1 130px' }} onChange={e => updateRule(gi, ri, { value: { ...val, from: e.target.value } })} />
                                            <span style={{ alignSelf: 'center', fontSize: 12, color: '#596070' }}>to</span>
                                            <input className="wsb-input" type="time" value={val.to || ''} style={{ flex: '1 1 130px' }} onChange={e => updateRule(gi, ri, { value: { ...val, to: e.target.value } })} />
                                        </div>
                                    );
                                }
                                // Default: text input.
                                return <input className="wsb-input" value={typeof rule.value === 'object' ? JSON.stringify(rule.value) : rule.value ?? ''} placeholder="Value..." style={{ flex: '1 1 130px' }} onChange={e => updateRule(gi, ri, { value: e.target.value })} />;
                            };

                            return (
                            <>
                                <div style={s.card}>
                                    <div style={s.cardTitle}>Display Rules</div>
                                    <p style={{ fontSize: 13, color: '#596070', marginBottom: 16 }}>
                                        Configure when this module is shown. Within a group, ALL conditions must match (AND). Between groups, ANY group matching is enough (OR). Without rules, it shows on all products.
                                    </p>

                                    {(config.rules?.conditions?.groups || []).length === 0 ? (
                                        <div style={{ ...s.placeholder, padding: '24px 0' }}>
                                            No rules configured — this module displays on all products when enabled.
                                        </div>
                                    ) : (
                                        config.rules.conditions.groups.map((group, gi) => (
                                            <React.Fragment key={gi}>
                                                {gi > 0 && (
                                                    <div style={{ textAlign: 'center', padding: '8px 0' }}>
                                                        <span style={{ display: 'inline-block', background: '#FEF3C7', color: '#92400E', fontSize: 11, fontWeight: 700, padding: '3px 14px', borderRadius: 10, letterSpacing: '0.05em' }}>OR</span>
                                                    </div>
                                                )}
                                                <div style={s.ruleGroup}>
                                                    <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 8 }}>
                                                        <span style={{ fontSize: 12, fontWeight: 600, color: '#374151' }}>
                                                            Show when ALL of these match:
                                                        </span>
                                                        <button className="wsb-btn wsb-btn--ghost wsb-btn--sm" style={{ color: '#EF4444', fontSize: 11 }} onClick={() => removeGroup(gi)}>Remove</button>
                                                    </div>
                                                    {group.rules.map((rule, ri) => {
                                                        const ct = CONDITION_TYPES.find(c => c.id === rule.type);
                                                        const operators = ct ? ct.operators : ['is', 'is_not'];
                                                        return (
                                                        <React.Fragment key={ri}>
                                                            {ri > 0 && (
                                                                <div style={{ textAlign: 'center', padding: '2px 0' }}>
                                                                    <span style={{ fontSize: 10, fontWeight: 600, color: '#596070', letterSpacing: '0.05em' }}>AND</span>
                                                                </div>
                                                            )}
                                                            <div style={s.ruleRow}>
                                                                <select className="wsb-select" value={rule.type} style={{ flex: '0 1 190px' }}
                                                                    onChange={e => {
                                                                        // Store the value the builder shows by default, so what is
                                                                        // saved matches what the operator sees ("Yes", first option…).
                                                                        const nt = CONDITION_TYPES.find(c => c.id === e.target.value);
                                                                        const dv = !nt ? '' : nt.valueType === 'boolean' ? true : (nt.valueType === 'select' && nt.options && nt.options.length ? (typeof nt.options[0] === 'object' ? nt.options[0].value : nt.options[0]) : '');
                                                                        updateRule(gi, ri, { type: e.target.value, value: dv, operator: (nt && nt.operators && nt.operators[0]) || 'is' });
                                                                    }}>
                                                                    <option value="">Select condition...</option>
                                                                    {Object.entries(CONDITION_CATEGORIES).map(([catId, catLabel]) => (
                                                                        <optgroup key={catId} label={catLabel}>
                                                                            {CONDITION_TYPES.filter(c => c.category === catId).map(c => (
                                                                                <option key={c.id} value={c.id}>{c.label}</option>
                                                                            ))}
                                                                        </optgroup>
                                                                    ))}
                                                                </select>
                                                                <select className="wsb-select" value={rule.operator} style={{ flex: '0 0 110px' }}
                                                                    onChange={e => updateRule(gi, ri, { operator: e.target.value, ...(rule.value && typeof rule.value === 'object' && 'min' in rule.value ? { value: rule.value.min } : {}) })}>
                                                                    {operators.map(op => <option key={op} value={op}>{OPERATOR_LABELS[op] || op}</option>)}
                                                                </select>
                                                                {renderValueInput(rule, gi, ri)}
                                                                <button className="wsb-btn wsb-btn--ghost wsb-btn--sm" title="Remove" onClick={() => removeRule(gi, ri)} style={{ flexShrink: 0 }}>&times;</button>
                                                            </div>
                                                            {ct?.hint && <div style={{ ...s.hint, margin: '2px 0 6px' }}>{ct.hint}</div>}
                                                        </React.Fragment>
                                                        );
                                                    })}
                                                    <button className="wsb-btn wsb-btn--sm" style={{ marginTop: 6, fontSize: 12 }} onClick={() => addRule(gi)}>+ AND condition</button>
                                                </div>
                                            </React.Fragment>
                                        ))
                                    )}

                                    <div style={{ marginTop: 12 }}>
                                        <button className="wsb-btn wsb-btn--sm" onClick={addGroup}>+ Add OR group</button>
                                    </div>
                                </div>

                                <div style={s.card}>
                                    <div style={s.cardTitle}>Schedule (optional)</div>
                                    <p style={{ fontSize: 12, color: '#596070', marginBottom: 12 }}>
                                        Only show this module during a specific date range. Leave empty for no schedule.
                                    </p>
                                    <div style={{ display: 'flex', gap: 12, flexWrap: 'wrap' }}>
                                        <div style={s.field}>
                                            <label style={s.label}>Start</label>
                                            <input className="wsb-input" type="datetime-local"
                                                value={config.rules?.schedule?.start || ''}
                                                onChange={e => setConfig(prev => ({ ...prev, rules: { ...prev.rules, schedule: { ...prev.rules?.schedule, start: e.target.value } } }))}
                                            />
                                        </div>
                                        <div style={s.field}>
                                            <label style={s.label}>End</label>
                                            <input className="wsb-input" type="datetime-local"
                                                value={config.rules?.schedule?.end || ''}
                                                onChange={e => setConfig(prev => ({ ...prev, rules: { ...prev.rules, schedule: { ...prev.rules?.schedule, end: e.target.value } } }))}
                                            />
                                        </div>
                                    </div>
                                </div>
                            </>
                            );
                        })()}
                      </div>

                      {!wide && (
                        <div className="wsb-config-preview">
                          <ModulePreview
                            moduleId={id}
                            config={{ settings: config.settings || {}, design: config.design || {} }}
                            productId={previewSel.productId}
                            variationId={previewSel.variationId}
                            onSelect={choosePreview}
                          />
                        </div>
                      )}
                    </div>
                )}
            </ContentArea>
        </>
    );
}

/**
 * Repeater of { category, days, text } rows (Return Policy per-category rules).
 */
function CategoryRulesField({ value, onChange }) {
    const [categories, setCategories] = useState([]);
    useEffect(() => { apiFetch('categories').then(d => setCategories(d || [])).catch(() => {}); }, []);
    const rows = Array.isArray(value) ? value : [];
    const update = (i, patch) => onChange(rows.map((r, j) => (j === i ? { ...r, ...patch } : r)));
    const remove = (i) => onChange(rows.filter((_, j) => j !== i));
    const add = () => onChange([...rows, { category: '', days: 30, text: '' }]);

    // Indented tree order so subcategories are recognisable.
    const ordered = [];
    const walk = (parent, depth) => categories
        .filter(c => (c.parent || 0) === parent)
        .forEach(c => { ordered.push({ ...c, depth }); walk(c.id, depth + 1); });
    walk(0, 0);

    return (
        <div style={{ display: 'flex', flexDirection: 'column', gap: 8 }}>
            {rows.map((r, i) => (
                <div key={i} style={{ display: 'flex', gap: 6, alignItems: 'center', flexWrap: 'wrap' }}>
                    <select className="wsb-select" aria-label="Category" value={r.category || ''} onChange={(e) => update(i, { category: parseInt(e.target.value, 10) || '' })} style={{ flex: '1 1 160px' }}>
                        <option value="">Choose a category…</option>
                        {ordered.map(c => (
                            <option key={c.id} value={c.id}>{'\u2014 '.repeat(c.depth) + c.name}</option>
                        ))}
                    </select>
                    <input className="wsb-input" type="number" aria-label="Return days" min={0} max={730} value={r.days ?? ''} onChange={(e) => update(i, { days: Math.max(0, parseInt(e.target.value, 10) || 0) })} style={{ width: 90 }} />
                    <span style={{ fontSize: 12, color: '#596070' }}>{Number(r.days) === 0 ? 'final sale' : 'days'}</span>
                    <input className="wsb-input" type="text" aria-label="Custom text (optional)" placeholder="Custom text (optional)" value={r.text || ''} onChange={(e) => update(i, { text: e.target.value })} style={{ flex: '2 1 200px' }} />
                    <button type="button" className="wsb-btn wsb-btn--sm" onClick={() => remove(i)} aria-label="Remove rule">×</button>
                </div>
            ))}
            <div><button type="button" className="wsb-btn wsb-btn--sm" onClick={add}>+ Add category rule</button></div>
        </div>
    );
}

/**
 * Back in Stock: who is waiting for what, and how notifications converted.
 */
function WaitlistManager({ addToast }) {
    const [data, setData] = useState(null);
    const load = useCallback(() => {
        apiFetch('waitlist').then(d => setData(d || { products: [], recent: [] })).catch(() => setData({ products: [], recent: [] }));
    }, []);
    useEffect(() => { load(); }, [load]);

    const remove = async (id) => {
        try { await apiFetch(`waitlist/${id}`, { method: 'DELETE' }); addToast && addToast('Subscriber removed', 'success'); load(); }
        catch { addToast && addToast('Could not remove the subscriber', 'error'); }
    };

    const card = { background: '#fff', border: '1px solid #E5E7EB', borderRadius: 12, padding: 20, marginTop: 16 };
    const th = { textAlign: 'left', fontSize: 12, color: '#596070', fontWeight: 600, padding: '6px 8px', borderBottom: '1px solid #E5E7EB' };
    const td = { fontSize: 13, padding: '6px 8px', borderBottom: '1px solid #F3F4F6' };
    const stockLabel = { instock: 'In stock', outofstock: 'Out of stock', onbackorder: 'On backorder' };

    if (!data) return <div style={card}>Loading waitlist…</div>;
    const totals = data.products.reduce((t, p) => ({ waiting: t.waiting + p.waiting, notified: t.notified + p.notified, purchased: t.purchased + p.purchased }), { waiting: 0, notified: 0, purchased: 0 });
    const sent = totals.notified + totals.purchased;

    return (
        <div style={card} data-wsb-waitlist>
            <h3 style={{ margin: '0 0 4px', fontSize: 16 }}>Waitlist</h3>
            <p style={{ margin: '0 0 12px', fontSize: 13, color: '#596070' }}>
                {ts('{waiting} waiting · {sent} notified · {bought} bought after the email', { waiting: totals.waiting, sent, bought: totals.purchased })}{sent ? ` (${Math.floor(totals.purchased / sent * 100)}%)` : ''}
            </p>
            {data.products.length === 0 ? (
                <p style={{ fontSize: 13, color: '#596070' }}>Nobody has subscribed yet.</p>
            ) : (
                <table style={{ width: '100%', borderCollapse: 'collapse' }}>
                    <thead><tr><th style={th}>Product</th><th style={th}>Stock</th><th style={th}>Waiting</th><th style={th}>Notified</th><th style={th}>Purchased</th></tr></thead>
                    <tbody>
                        {data.products.map(p => (
                            <tr key={p.id}>
                                <td style={td}>{p.edit_url ? <a href={p.edit_url}>{p.name}</a> : p.name}</td>
                                <td style={td}>{stockLabel[p.stock] || p.stock}</td>
                                <td style={td}>{p.waiting}</td><td style={td}>{p.notified}</td><td style={td}>{p.purchased}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            )}
            {data.recent.length > 0 && (
                <details style={{ marginTop: 16 }}>
                    <summary style={{ cursor: 'pointer', fontSize: 13, fontWeight: 600 }}>{ts('Latest subscribers ({n})', { n: data.recent.length })}</summary>
                    <table style={{ width: '100%', borderCollapse: 'collapse', marginTop: 8 }}>
                        <thead><tr><th style={th}>Email</th><th style={th}>Product</th><th style={th}>Status</th><th style={th}>Date</th><th style={th}></th></tr></thead>
                        <tbody>
                            {data.recent.map(r => (
                                <tr key={r.id}>
                                    <td style={td}>{r.email}</td><td style={td}>{r.product}</td><td style={td}>{r.status}</td><td style={td}>{formatDate(r.created_at)}</td>
                                    <td style={td}><button type="button" className="wsb-btn wsb-btn--sm" onClick={() => remove(r.id)} aria-label={`Remove ${r.email}`}>×</button></td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </details>
            )}
        </div>
    );
}
