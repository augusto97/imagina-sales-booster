import React, { useState, useEffect } from 'react';
import { apiFetch } from '../utils/api';
import { useToast } from '../hooks/useToast';
import { money } from '../utils/money';
import { LOCALE, number, percent } from '../utils/format';
import { __, ts } from '../i18n';

const box = { background: '#fff', border: '1px solid #E5E7EB', borderRadius: 12, padding: 20, marginBottom: 12 };
const muted = { fontSize: 13, color: '#596070', margin: 0 };
const rate = (h) => (h.visitors ? (h.orders / h.visitors) * 100 : 0);

function verdict(t) {
  const diff = rate(t.a) - rate(t.b);
  if (t.confidence === null) return { color: '#596070', text: __('Not enough data yet: it needs at least 100 visitors on each side and 20 orders in total.') };
  if (t.confidence < 95) return { color: '#92400E', text: ts('No clear difference yet ({c}% sure). Leave it running.', { c: number(t.confidence, { maximumFractionDigits: 1 }) }) };
  return diff > 0
    ? { color: '#047857', text: ts('It sells more with the module ({c}% sure). Keep it.', { c: number(t.confidence, { maximumFractionDigits: 1 }) }) }
    : { color: '#B91C1C', text: ts('It sells less with the module ({c}% sure). Better switch it off.', { c: number(t.confidence, { maximumFractionDigits: 1 }) }) };
}

/** Half of the visitors see a module and the other half do not. */
export default function AbTests({ modules, tracking }) {
  const { addToast } = useToast();
  const [data, setData] = useState(null);
  const [choice, setChoice] = useState('');
  const [busy, setBusy] = useState(false);

  useEffect(() => { apiFetch('ab-tests').then(setData).catch(() => setData({ tests: [], excluded: [] })); }, []);
  if (!data) return null;

  const act = async (module, action) => {
    setBusy(true);
    try {
      setData(await apiFetch('ab-tests', { method: 'POST', body: { module, action } }));
      setChoice('');
    } catch (e) { addToast(e.message || 'Could not save.', 'error'); } finally { setBusy(false); }
  };
  const nameOf = (id) => __(modules.find((m) => m.id === id)?.name || id);
  const day = (ts10) => new Date(ts10 * 1000).toLocaleDateString(LOCALE);
  const running = data.tests.filter((t) => !t.end).map((t) => t.module);
  const options = modules.filter((m) => m.enabled && !data.excluded.includes(m.id) && !running.includes(m.id));

  return (
    <div style={{ marginBottom: 32 }} data-wsb-ab-tests>
      <div style={{ fontSize: 16, fontWeight: 600, color: '#111827', marginBottom: 12 }}>A/B tests</div>
      <div style={box}>
        <p style={{ ...muted, marginBottom: 12 }}>
          Find out if a module really sells more: half of the visitors see it, the other half do not, and their orders are compared. Test one or two modules at a time.
        </p>
        <div style={{ display: 'flex', gap: 8, flexWrap: 'wrap' }}>
          <select className="wsb-select wsb-select--auto" aria-label="Module to test" value={choice} onChange={(e) => setChoice(e.target.value)} style={{ minWidth: 220 }}>
            <option value="">Choose an active module…</option>
            {options.map((m) => <option key={m.id} value={m.id}>{m.name}</option>)}
          </select>
          <button type="button" className="wsb-btn wsb-btn--primary" disabled={!choice || busy || tracking === false} onClick={() => act(choice, 'start')}>Start test</button>
        </div>
      </div>
      {data.tests.map((t) => {
        const v = verdict(t);
        return (
          <div key={t.module} style={box} data-wsb-ab-test={t.module}>
            <div style={{ display: 'flex', justifyContent: 'space-between', gap: 12, flexWrap: 'wrap', alignItems: 'center' }}>
              <div>
                <strong style={{ fontSize: 14 }}>{nameOf(t.module)}</strong>{' '}
                <span style={{ fontSize: 12, color: '#596070' }}>{t.end ? ts('{a} to {b}', { a: day(t.start), b: day(t.end) }) : ts('Running since {a}', { a: day(t.start) })}</span>
              </div>
              <div style={{ display: 'flex', gap: 8 }}>
                {!t.end && <button type="button" className="wsb-btn wsb-btn--sm" disabled={busy} onClick={() => act(t.module, 'stop')}>Stop test</button>}
                {!!t.end && <button type="button" className="wsb-btn wsb-btn--sm" disabled={busy} onClick={() => act(t.module, 'delete')}>Delete</button>}
              </div>
            </div>
            <div style={{ overflowX: 'auto', margin: '12px 0' }} tabIndex={0} role="region" aria-label="A/B tests">
              <table className="wsb-table">
                <thead><tr><th>Group</th><th style={{ textAlign: 'right' }}>Visitors</th><th style={{ textAlign: 'right' }}>Orders</th><th style={{ textAlign: 'right' }}>Buyers</th><th style={{ textAlign: 'right' }}>Sales</th><th style={{ textAlign: 'right' }}>Sales per visitor</th></tr></thead>
                <tbody>
                  {[['With the module', t.a], ['Without it', t.b]].map(([label, h]) => (
                    <tr key={label}>
                      <td>{label}</td>
                      <td style={{ textAlign: 'right' }}>{number(h.visitors)}</td>
                      <td style={{ textAlign: 'right' }}>{number(h.orders)}</td>
                      <td style={{ textAlign: 'right' }}>{percent(rate(h), 2)}</td>
                      <td style={{ textAlign: 'right' }}>{money(h.revenue)}</td>
                      <td style={{ textAlign: 'right' }}>{money(h.visitors ? h.revenue / h.visitors : 0)}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
            <p style={{ ...muted, color: v.color, fontWeight: 500 }}>{v.text}</p>
          </div>
        );
      })}
    </div>
  );
}
