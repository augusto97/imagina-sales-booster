import React, { useState, useEffect } from 'react';
import { Link } from 'react-router-dom';
import PageHeader from '../components/Layout/PageHeader';
import ContentArea from '../components/Layout/ContentArea';
import { useToast } from '../hooks/useToast';
import { apiFetch } from '../utils/api';
import { MODULES } from '../utils/constants';
import { moduleNeeds } from '../utils/needs';
import { __, ts } from '../i18n';

const card = { background: '#fff', border: '1px solid #E5E7EB', borderRadius: 12, padding: 24, marginBottom: 20 };
const h2 = { fontSize: 16, fontWeight: 600, color: '#111827', margin: '0 0 4px' };
const muted = { fontSize: 13, color: '#596070', margin: '0 0 16px' };
const label = { display: 'block', fontSize: 13, fontWeight: 500, color: '#374151', marginBottom: 4 };

const ICONS = { fashion: '👗', beauty: '💄', electronics: '💻', food: '🥑', home: '🛋️', general: '🛍️' };

// Which module uses each answer.
const QUESTIONS = [
  { key: 'free_shipping', module: 'free_shipping_bar', label: 'Free shipping from (amount)', hint: 'Empty: the minimum of your WooCommerce "Free shipping" method.' },
  { key: 'return_days', module: 'return_policy', label: 'Days to return a product' },
  { key: 'delivery_days', module: 'delivery_estimator', label: 'Delivery days, fastest' },
  { key: 'delivery_max', module: 'delivery_estimator', label: 'Delivery days, slowest' },
  { key: 'whatsapp', module: 'chat_button', label: 'WhatsApp number', hint: 'With country code. Empty: no chat button.' },
];

/** Three questions and the store is set up; everything can be changed later. */
export default function SetupPage() {
  const { addToast } = useToast();
  const [data, setData] = useState(null);
  const [failed, setFailed] = useState(false);
  const [type, setType] = useState('');
  const [picked, setPicked] = useState([]);
  const [answers, setAnswers] = useState({});
  const [saving, setSaving] = useState(false);
  const [done, setDone] = useState(null);
  const [pending, setPending] = useState([]);

  useEffect(() => {
    apiFetch('setup').then((d) => { setData(d); setAnswers({ ...d.answers, free_shipping: d.answers.free_shipping === '0' ? '' : d.answers.free_shipping }); }).catch(() => setFailed(true));
  }, []);

  const current = data?.types.find((t) => t.id === type);
  const choose = (t) => { setType(t.id); setPicked(Object.keys(t.modules)); setDone(null); };
  const modules = current ? { ...current.modules } : {};
  if (current && answers.whatsapp) modules.chat_button = __('Answers questions on WhatsApp before the sale is lost.');
  const chosen = Object.keys(modules).filter((id) => picked.includes(id) || (id === 'chat_button' && !picked.includes('!chat_button')));
  const toggle = (id) => setPicked((p) => {
    if (id === 'chat_button') return p.includes('!chat_button') ? p.filter((x) => x !== '!chat_button') : [...p, '!chat_button'];
    return p.includes(id) ? p.filter((x) => x !== id) : [...p, id];
  });

  const apply = async () => {
    setSaving(true);
    try {
      const res = await apiFetch('setup', { method: 'POST', body: { type, modules: chosen, answers } });
      const saved = await apiFetch('modules');
      setPending(chosen.filter((id) => moduleNeeds(id, saved.find((m) => m.id === id)?.config?.settings)));
      setDone(res.activated || []);
      setData((d) => ({ ...d, enabled: [...new Set([...d.enabled, ...chosen])] }));
      addToast('Your store is set up.', 'success');
      window.scrollTo(0, 0);
    } catch (e) {
      addToast(e.message || 'Could not save.', 'error');
    } finally { setSaving(false); }
  };

  return (
    <>
      <PageHeader title="Guided setup" description="Choose your type of store and start with the modules that suit it" />
      <ContentArea>
        <div style={{ maxWidth: 860 }} data-wsb-setup>
          {failed && <div style={card}>Could not load. Reload the page.</div>}
          {done && (
            <div style={{ ...card, background: '#ECFDF5', borderColor: '#A7F3D0' }} role="status" data-wsb-setup-done>
              <h2 style={h2}>Done</h2>
              <p style={{ ...muted, color: '#065F46', marginBottom: 12 }}>{ts('{n} module(s) switched on.', { n: done.length })}</p>
              {pending.length > 0 && (
                <div style={{ fontSize: 13, color: '#92400E', background: '#FFFBEB', border: '1px solid #FDE68A', borderRadius: 8, padding: '10px 14px', marginBottom: 12 }} data-wsb-setup-pending>
                  Shoppers will see these as soon as you complete them:
                  <ul style={{ margin: '6px 0 0', paddingLeft: 18 }}>
                    {pending.map((id) => <li key={id}><Link to={`/module/${id}`}>{__(MODULES.find((m) => m.id === id)?.name || id)}</Link>{': '}{__(moduleNeeds(id, {}))}</li>)}
                  </ul>
                </div>
              )}
              <Link to="/" className="wsb-btn wsb-btn--primary">See my modules</Link>
            </div>
          )}

          <div style={card}>
            <h2 style={h2}>1. What do you sell?</h2>
            <p style={muted}>Nothing you already configured is lost, and no module is switched off.</p>
            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(220px, 1fr))', gap: 12 }}>
              {(data?.types || []).map((t) => (
                <button key={t.id} type="button" aria-pressed={type === t.id} onClick={() => choose(t)}
                  style={{ display: 'flex', gap: 12, alignItems: 'center', padding: 16, textAlign: 'left', fontFamily: 'inherit', fontSize: 14, fontWeight: 500, color: '#111827', cursor: 'pointer', borderRadius: 10, background: type === t.id ? '#EEF2FF' : '#fff', border: `1px solid ${type === t.id ? '#4F46E5' : '#D1D5DB'}` }}>
                  <span aria-hidden="true" style={{ fontSize: 22 }}>{ICONS[t.id]}</span>
                  <span>{t.label}</span>
                </button>
              ))}
            </div>
          </div>

          {current && (
            <>
              <div style={card}>
                <h2 style={h2}>2. Your store's details</h2>
                <p style={muted}>They are used in the texts shoppers see. Leave empty what you do not know.</p>
                <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(240px, 1fr))', gap: 16 }}>
                  {QUESTIONS.filter((q) => q.key === 'whatsapp' || q.module in modules).map((q) => (
                    <div key={q.key}>
                      <label style={label} htmlFor={`wsb-q-${q.key}`}>{q.label}</label>
                      <input id={`wsb-q-${q.key}`} className="wsb-input" type={q.key === 'whatsapp' ? 'tel' : 'number'} min="0" value={answers[q.key] || ''} onChange={(e) => setAnswers({ ...answers, [q.key]: e.target.value })} />
                      {q.hint && <div style={{ fontSize: 12, color: '#596070', marginTop: 3 }}>{q.hint}</div>}
                    </div>
                  ))}
                </div>
              </div>

              <div style={card}>
                <h2 style={h2}>3. Modules for your store</h2>
                <p style={muted}>Untick the ones you do not want.</p>
                {Object.entries(modules).map(([id, why]) => (
                  <label key={id} style={{ display: 'flex', gap: 12, padding: '10px 0', borderBottom: '1px solid #F3F4F6', cursor: 'pointer' }}>
                    <input type="checkbox" checked={chosen.includes(id)} onChange={() => toggle(id)} style={{ marginTop: 3 }} />
                    <span>
                      <span style={{ fontSize: 14, fontWeight: 500, color: '#111827' }}>{__(MODULES.find((m) => m.id === id)?.name || id)}</span>
                      {data.enabled.includes(id) && <span style={{ fontSize: 12, color: '#047857', marginLeft: 8 }}>Already active</span>}
                      <span style={{ display: 'block', fontSize: 13, color: '#596070' }}>{why}</span>
                    </span>
                  </label>
                ))}
                <button type="button" className="wsb-btn wsb-btn--primary" style={{ marginTop: 20 }} onClick={apply} disabled={saving || !chosen.length}>
                  {saving ? 'Saving...' : 'Set up my store'}
                </button>
              </div>
            </>
          )}
        </div>
      </ContentArea>
    </>
  );
}
