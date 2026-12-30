import React, { useState, useEffect, useMemo } from 'react';
import { Link } from 'react-router-dom';
import PageHeader from '../components/Layout/PageHeader';
import ContentArea from '../components/Layout/ContentArea';
import { useModules } from '../hooks/useModules';
import AbTests from '../components/AbTests';
import { money } from '../utils/money';
import { number, percent, date } from '../utils/format';
import { apiFetch } from '../utils/api';
import { __, ts, tx } from '../i18n';

const RANGES = [
  { id: '7', label: 'Last 7 days' },
  { id: '30', label: 'Last 30 days' },
  { id: '90', label: 'Last 90 days' },
  { id: 'custom', label: 'Choose dates' },
];

function daysAgo(n) {
  const d = new Date();
  d.setDate(d.getDate() - n);
  return d.toISOString().slice(0, 10);
}

const s = {
  grid: { display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(260px, 1fr))', gap: 16, marginBottom: 28 },
  card: { background: '#fff', border: '1px solid #E5E7EB', borderRadius: 12, padding: '16px 20px' },
  val: { fontSize: 26, fontWeight: 700, color: '#111827', lineHeight: 1.2 },
  label: { fontSize: 12, color: '#596070', marginTop: 4 },
  section: { marginBottom: 32 },
  sectionTitle: { fontSize: 16, fontWeight: 600, color: '#111827', marginBottom: 12 },
  tableWrap: { background: '#fff', border: '1px solid #E5E7EB', borderRadius: 12, overflow: 'auto' },
  empty: { textAlign: 'center', padding: 48, color: '#596070', fontSize: 14 },
  hint: { fontSize: 12, color: '#596070', marginTop: 4 },
  notice: { background: '#FFFBEB', border: '1px solid #FDE68A', color: '#92400E', borderRadius: 12, padding: '12px 16px', fontSize: 13, marginBottom: 20 },
  th: { cursor: 'pointer', userSelect: 'none', whiteSpace: 'nowrap' },
};

const COLUMNS = [
  { key: 'name', label: 'Module', align: 'left' },
  { key: 'impressions', label: 'Impressions' },
  { key: 'clicks', label: 'Clicks' },
  { key: 'ctr', label: 'Click rate' },
  { key: 'conversions', label: 'Conversions' },
  { key: 'cr', label: 'Conversion rate' },
  { key: 'sales', label: 'Sales influenced' },
  { key: 'direct', label: 'Direct sales' },
];

const pct = (a, b) => (b > 0 ? (a / b) * 100 : 0);

export default function AnalyticsPage() {
  const { modules, loading } = useModules();
  const [range, setRange] = useState('30');
  const [dates, setDates] = useState({ start: daysAgo(30), end: daysAgo(0) });
  const start = range === 'custom' ? dates.start : daysAgo(Number(range));
  const end = range === 'custom' ? dates.end : daysAgo(0);
  const [events, setEvents] = useState([]);
  const [loadingEvents, setLoadingEvents] = useState(true);
  const [error, setError] = useState('');
  const [tracking, setTracking] = useState(null);
  const [sort, setSort] = useState({ key: 'impressions', dir: -1 });

  useEffect(() => {
    apiFetch('settings').then((d) => setTracking(!!(d && d.analytics_enabled))).catch(() => setTracking(null));
  }, []);

  useEffect(() => {
    let cancelled = false;
    setLoadingEvents(true);
    setError('');
    (async () => {
      try {
        const data = await apiFetch(`analytics?start=${start}&end=${end}`);
        if (!cancelled) setEvents(Array.isArray(data) ? data : []);
      } catch (e) {
        if (!cancelled) { setEvents([]); setError(e?.message || 'Could not load analytics.'); }
      } finally {
        if (!cancelled) setLoadingEvents(false);
      }
    })();
    return () => { cancelled = true; };
  }, [start, end]);

  // Rows (module, event_type, total, event_date) → per module and per day.
  const { byModule, byDay } = useMemo(() => {
    const mods = {};
    const days = {};
    events.forEach((row) => {
      const n = Number(row.total) || 0;
      const t = row.event_type;
      if (!mods[row.module]) mods[row.module] = { impressions: 0, clicks: 0, conversions: 0, sales: 0, direct: 0 };
      if (!days[row.event_date]) days[row.event_date] = { impressions: 0, clicks: 0, conversions: 0, sales: 0, direct: 0 };
      const sum = t === 'conversion' ? 'sales' : t === 'direct' ? 'direct' : null;
      if (sum) {
        mods[row.module][sum] += Number(row.revenue) || 0;
        days[row.event_date][sum] += Number(row.revenue) || 0;
      }
      const key = t === 'impression' ? 'impressions' : t === 'click' ? 'clicks' : t === 'conversion' ? 'conversions' : null;
      if (!key) return;
      mods[row.module][key] += n;
      days[row.event_date][key] += n;
    });
    return { byModule: mods, byDay: days };
  }, [events]);

  const totals = useMemo(() => Object.values(byModule).reduce(
    (t, m) => ({ impressions: t.impressions + m.impressions, clicks: t.clicks + m.clicks, conversions: t.conversions + m.conversions, direct: t.direct + m.direct }),
    { impressions: 0, clicks: 0, conversions: 0, sales: 0, direct: 0 }
  ), [byModule]);

  const rows = useMemo(() => {
    const list = Object.entries(byModule).map(([id, m]) => ({
      id,
      name: modules.find((x) => x.id === id)?.name || id,
      ...m,
      ctr: pct(m.clicks, m.impressions),
      cr: pct(m.conversions, m.impressions),
    }));
    return list.sort((a, b) => {
      const va = a[sort.key]; const vb = b[sort.key];
      return (typeof va === 'string' ? va.localeCompare(vb) : va - vb) * sort.dir;
    });
  }, [byModule, modules, sort]);

  // Every day of the range, also the empty ones.
  const series = useMemo(() => {
    const out = [];
    const last = new Date(`${end}T00:00:00Z`);
    for (const t = new Date(`${start}T00:00:00Z`); t <= last && out.length < 800; t.setUTCDate(t.getUTCDate() + 1)) {
      const d = t.toISOString().slice(0, 10);
      out.push({ date: d, ...(byDay[d] || { impressions: 0, clicks: 0, conversions: 0, sales: 0, direct: 0 }) });
    }
    return out;
  }, [byDay, start, end]);

  const fmt = (n) => number(Math.round(n));
  const fmtPct = (n) => percent(n, n >= 10 || n === 0 ? 0 : 1);
  const hasData = totals.impressions + totals.clicks + totals.conversions > 0;

  const exportCsv = () => {
    const head = ['module', 'impressions', 'clicks', 'click_rate_%', 'conversions', 'conversion_rate_%', 'sales_influenced', 'direct_sales'];
    const lines = rows.map((r) => [r.name, r.impressions, r.clicks, r.ctr.toFixed(2), r.conversions, r.cr.toFixed(2), r.sales.toFixed(2), r.direct.toFixed(2)]);
    lines.push([]);
    lines.push(['date', 'impressions', 'clicks', 'conversions']);
    series.forEach((d) => lines.push([d.date, d.impressions, d.clicks, d.conversions]));
    const csv = [head, ...lines].map((l) => l.map((v) => `"${String(v ?? '').replace(/"/g, '""')}"`).join(',')).join('\n');
    const url = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
    const a = document.createElement('a');
    a.href = url;
    a.download = `sales-booster-analytics-${start}_${end}.csv`;
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
  };

  const maxDay = Math.max(1, ...series.map((d) => d.impressions));
  const toggleSort = (key) => setSort((st) => ({ key, dir: st.key === key ? -st.dir : -1 }));

  return (
    <>
      <PageHeader title="Analytics" description="How shoppers see and use each module">
        <div style={{ display: 'flex', gap: 8, flexWrap: 'wrap' }}>
          <select className="wsb-select wsb-select--auto" value={range} onChange={(e) => setRange(e.target.value)} style={{ minWidth: 150 }} aria-label="Period">
            {RANGES.map((r) => <option key={r.id} value={r.id}>{r.label}</option>)}
          </select>
          {range === 'custom' && (
            <>
              <input type="date" className="wsb-input" style={{ width: 150 }} aria-label="From" value={dates.start} max={dates.end} onChange={(e) => e.target.value && setDates((d) => ({ start: e.target.value, end: e.target.value > d.end ? e.target.value : d.end }))} data-wsb-from />
              <input type="date" className="wsb-input" style={{ width: 150 }} aria-label="To" value={dates.end} min={dates.start} max={daysAgo(0)} onChange={(e) => e.target.value && setDates((d) => ({ start: e.target.value < d.start ? e.target.value : d.start, end: e.target.value }))} data-wsb-to />
            </>
          )}
          <button type="button" className="wsb-btn" onClick={exportCsv} disabled={!hasData} data-wsb-export-csv>Export CSV</button>
        </div>
      </PageHeader>

      <ContentArea>
        {tracking === false && (
          <div style={s.notice} data-wsb-tracking-off>
            {tx('Analytics recording is {off}, so no new data is collected.', { off: <strong>{__('off')}</strong> })}{' '}
            <Link to="/settings">Turn it on in Settings</Link>.
          </div>
        )}
        {error && <div style={{ ...s.notice, background: '#FEF2F2', borderColor: '#FECACA', color: '#991B1B' }}>{error}</div>}

        {loading || loadingEvents ? (
          <div style={s.empty}>Loading…</div>
        ) : (
          <>
            <div style={s.grid} data-wsb-analytics-totals>
              <div style={s.card}><div style={s.val}>{fmt(totals.impressions)}</div><div style={s.label}>Impressions</div></div>
              <div style={s.card}><div style={s.val}>{fmt(totals.clicks)}</div><div style={s.label}>Clicks</div></div>
              <div style={s.card}><div style={{ ...s.val, color: '#4F46E5' }}>{fmtPct(pct(totals.clicks, totals.impressions))}</div><div style={s.label}>Click rate</div></div>
              <div style={s.card}><div style={{ ...s.val, color: '#047857' }}>{fmt(totals.conversions)}</div><div style={s.label}>Conversions</div></div>
              <div style={s.card}><div style={{ ...s.val, color: '#047857' }}>{fmtPct(pct(totals.conversions, totals.impressions))}</div><div style={s.label}>Conversion rate</div></div>
              <div style={s.card}><div style={{ ...s.val, color: '#047857' }}>{money(totals.direct)}</div><div style={s.label}>Direct sales</div></div>
            </div>

            {!hasData ? (
              <div style={{ ...s.tableWrap, ...s.empty }}>
                No data for this period yet.
                <div style={s.hint}>Data appears as shoppers visit product pages where modules are shown.</div>
              </div>
            ) : (
              <>
                <div style={s.section}>
                  <div style={s.sectionTitle}>Daily impressions</div>
                  <div style={{ ...s.tableWrap, padding: '16px 16px 8px' }}>
                    <svg viewBox={`0 0 ${series.length * 10} 100`} preserveAspectRatio="none" style={{ width: '100%', height: 140, display: 'block' }} role="img" aria-label="Impressions per day">
                      {series.map((d, i) => {
                        const h = (d.impressions / maxDay) * 92;
                        return <rect key={d.date} x={i * 10 + 1} y={100 - h} width={8} height={h} fill="#6366F1" rx="1"><title>{ts('{date}: {i} impressions, {c} clicks, {v} conversions', { date: date(d.date), i: fmt(d.impressions), c: fmt(d.clicks), v: fmt(d.conversions) })}</title></rect>;
                      })}
                    </svg>
                    <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: 11, color: '#596070', marginTop: 4 }}>
                      <span>{date(series[0]?.date)}</span><span>{date(series[series.length - 1]?.date)}</span>
                    </div>
                  </div>
                </div>

                <div style={s.section}>
                  <div style={s.sectionTitle}>By module</div>
                  <div style={s.tableWrap}>
                    <table className="wsb-table wsb-table--dense" data-wsb-analytics-table>
                      <thead>
                        <tr>
                          {COLUMNS.map((c) => (
                            <th key={c.key} style={{ ...s.th, textAlign: c.align || 'right' }} onClick={() => toggleSort(c.key)} aria-sort={sort.key === c.key ? (sort.dir > 0 ? 'ascending' : 'descending') : 'none'}>
                              {c.label}{sort.key === c.key ? (sort.dir > 0 ? ' ▲' : ' ▼') : ''}
                            </th>
                          ))}
                        </tr>
                      </thead>
                      <tbody>
                        {rows.map((r) => (
                          <tr key={r.id}>
                            <td style={{ fontWeight: 500 }}><Link to={`/module/${r.id}`}>{r.name}</Link></td>
                            <td style={{ textAlign: 'right' }}>{fmt(r.impressions)}</td>
                            <td style={{ textAlign: 'right' }}>{fmt(r.clicks)}</td>
                            <td style={{ textAlign: 'right' }}>{fmtPct(r.ctr)}</td>
                            <td style={{ textAlign: 'right' }}>{fmt(r.conversions)}</td>
                            <td style={{ textAlign: 'right' }}>{fmtPct(r.cr)}</td>
                            <td style={{ textAlign: 'right' }}>{money(r.sales)}</td>
                            <td style={{ textAlign: 'right' }}>{money(r.direct)}</td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                </div>
              </>
            )}

            <AbTests modules={modules} tracking={tracking} />

            <div style={{ background: '#F9FAFB', border: '1px solid #E5E7EB', borderRadius: 12, padding: '16px 20px', fontSize: 13, color: '#596070' }}>
              <strong style={{ color: '#374151' }}>How it is measured</strong>
              <ul style={{ margin: '6px 0 0', paddingLeft: 18 }}>
                <li><strong>Impression</strong>{': '}{__("a module shown on a product page view (counted by the shopper's browser, so pages served from a page cache count too; modules hidden by their rules are not counted).")}</li>
                <li><strong>Click</strong>{': '}{__("the first interaction with a module's button, link or option on that page.")}</li>
                <li><strong>Conversion</strong>{': '}{__("an order that contains a product whose page showed the module (the last 5 products the shopper viewed).")}</li>
                <li><strong>Sales influenced</strong>{': '}{__("what was paid for those products. The same sale counts for every module the shopper saw, so do not add the modules up.")}</li>
                <li><strong>Direct sales</strong>{': '}{__("what was paid for products added with the module's own button (cart suggestions, bought together, recommendations, comparison table). Each sale counts once.")}</li>
                <li>Recording sends one small request per page after it loads and never slows the page down. Data older than the retention period in Settings is deleted automatically.</li>
              </ul>
            </div>
          </>
        )}
      </ContentArea>
    </>
  );
}
