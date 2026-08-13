import React, { useState, useEffect, useMemo } from 'react';
import PageHeader from '../components/Layout/PageHeader';
import ContentArea from '../components/Layout/ContentArea';
import { useModules } from '../hooks/useModules';
import { MODULES, MODULE_CATEGORIES } from '../utils/constants';
import { apiFetch } from '../utils/api';

const RANGES = [
  { id: '7', label: 'Last 7 days' },
  { id: '30', label: 'Last 30 days' },
  { id: '90', label: 'Last 90 days' },
];

function daysAgo(n) {
  const d = new Date();
  d.setDate(d.getDate() - n);
  return d.toISOString().slice(0, 10);
}

const s = {
  grid: { display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(200px, 1fr))', gap: 16, marginBottom: 28 },
  card: { background: '#fff', border: '1px solid #E5E7EB', borderRadius: 12, padding: '16px 20px' },
  val: { fontSize: 26, fontWeight: 700, color: '#111827', lineHeight: 1.2 },
  label: { fontSize: 12, color: '#6B7280', marginTop: 4 },
  section: { marginBottom: 32 },
  sectionTitle: { fontSize: 16, fontWeight: 600, color: '#111827', marginBottom: 12 },
  tableWrap: { background: '#fff', border: '1px solid #E5E7EB', borderRadius: 12, overflow: 'hidden' },
  statusDot: (active) => ({
    display: 'inline-block',
    width: 8,
    height: 8,
    borderRadius: '50%',
    background: active ? '#10B981' : '#D1D5DB',
    marginRight: 8,
  }),
  badge: (active) => ({
    display: 'inline-block',
    padding: '2px 8px',
    borderRadius: 10,
    fontSize: 11,
    fontWeight: 600,
    background: active ? '#D1FAE5' : '#F3F4F6',
    color: active ? '#065F46' : '#6B7280',
  }),
  empty: { textAlign: 'center', padding: 48, color: '#9CA3AF', fontSize: 14 },
  hint: { fontSize: 12, color: '#9CA3AF', marginTop: 4 },
};

export default function AnalyticsPage() {
  const { modules, loading } = useModules();
  const [range, setRange] = useState('30');
  const [events, setEvents] = useState([]);
  const [loadingEvents, setLoadingEvents] = useState(true);

  useEffect(() => {
    let cancelled = false;
    setLoadingEvents(true);
    (async () => {
      try {
        const data = await apiFetch(`analytics?start=${daysAgo(Number(range))}&end=${daysAgo(0)}`);
        if (!cancelled) setEvents(Array.isArray(data) ? data : []);
      } catch {
        if (!cancelled) setEvents([]);
      } finally {
        if (!cancelled) setLoadingEvents(false);
      }
    })();
    return () => { cancelled = true; };
  }, [range]);

  // Aggregate raw rows (module, event_type, total, event_date) per module.
  const byModule = useMemo(() => {
    const acc = {};
    events.forEach((row) => {
      const id = row.module;
      if (!acc[id]) acc[id] = { impressions: 0, clicks: 0, conversions: 0 };
      const n = Number(row.total) || 0;
      if (row.event_type === 'impression') acc[id].impressions += n;
      else if (row.event_type === 'click') acc[id].clicks += n;
      else if (row.event_type === 'conversion') acc[id].conversions += n;
    });
    return acc;
  }, [events]);

  const totals = useMemo(() => {
    return Object.values(byModule).reduce(
      (t, m) => ({
        impressions: t.impressions + m.impressions,
        clicks: t.clicks + m.clicks,
        conversions: t.conversions + m.conversions,
      }),
      { impressions: 0, clicks: 0, conversions: 0 }
    );
  }, [byModule]);

  const hasData = totals.impressions > 0;
  const fmt = (n) => new Intl.NumberFormat().format(n);

  const activeModules = modules.filter((m) => m.enabled);
  const inactiveModules = modules.filter((m) => !m.enabled);

  const activeByCategory = {};
  activeModules.forEach((m) => {
    const cat = m.category || 'other';
    if (!activeByCategory[cat]) activeByCategory[cat] = [];
    activeByCategory[cat].push(m);
  });

  return (
    <>
      <PageHeader title="Analytics & Overview" description="Module impressions and plugin overview">
        <select
          className="wsb-select wsb-select--auto"
          value={range}
          onChange={(e) => setRange(e.target.value)}
          style={{ minWidth: 150 }}
        >
          {RANGES.map((r) => (
            <option key={r.id} value={r.id}>{r.label}</option>
          ))}
        </select>
      </PageHeader>

      <ContentArea>
        {loading ? (
          <div style={s.empty}>Loading...</div>
        ) : (
          <>
            {/* Summary Cards */}
            <div style={s.grid}>
              <div style={s.card}>
                <div style={s.val}>{loadingEvents ? '—' : fmt(totals.impressions)}</div>
                <div style={s.label}>Impressions</div>
              </div>
              <div style={s.card}>
                <div style={{ ...s.val, color: '#10B981' }}>{activeModules.length}</div>
                <div style={s.label}>Active Modules</div>
              </div>
              <div style={s.card}>
                <div style={{ ...s.val, color: '#9CA3AF' }}>{inactiveModules.length}</div>
                <div style={s.label}>Inactive Modules</div>
              </div>
              <div style={s.card}>
                <div style={{ ...s.val, color: '#4F46E5' }}>
                  {modules.length > 0 ? Math.round((activeModules.length / modules.length) * 100) : 0}%
                </div>
                <div style={s.label}>Activation Rate</div>
              </div>
            </div>

            {/* Impressions per module */}
            <div style={s.section}>
              <div style={s.sectionTitle}>Impressions per Module</div>
              {loadingEvents ? (
                <div style={s.empty}>Loading data...</div>
              ) : !hasData ? (
                <div style={s.empty}>
                  No data recorded yet for this period.
                  <div style={s.hint}>
                    Impressions are recorded when a module actually renders on a product page.
                    Make sure “Analytics” is enabled in Settings.
                  </div>
                </div>
              ) : (
                <div style={s.tableWrap}>
                  <table className="wsb-table">
                    <thead>
                      <tr>
                        <th>Module</th>
                        <th style={{ textAlign: 'right' }}>Impressions</th>
                        <th style={{ width: '40%' }}>Share</th>
                      </tr>
                    </thead>
                    <tbody>
                      {Object.entries(byModule)
                        .sort((a, b) => b[1].impressions - a[1].impressions)
                        .map(([id, m]) => {
                          const mod = modules.find((x) => x.id === id);
                          const pct = totals.impressions
                            ? Math.round((m.impressions / totals.impressions) * 100)
                            : 0;
                          return (
                            <tr key={id}>
                              <td style={{ fontWeight: 500 }}>{mod?.name || id}</td>
                              <td style={{ textAlign: 'right' }}>{fmt(m.impressions)}</td>
                              <td>
                                <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
                                  <div style={{ flex: 1, height: 6, background: '#F3F4F6', borderRadius: 3, overflow: 'hidden' }}>
                                    <div style={{ width: `${pct}%`, height: '100%', background: '#6366F1' }} />
                                  </div>
                                  <span style={{ fontSize: 12, color: '#6B7280', minWidth: 32 }}>{pct}%</span>
                                </div>
                              </td>
                            </tr>
                          );
                        })}
                    </tbody>
                  </table>
                </div>
              )}
            </div>

            {/* Active Modules by Category */}
            <div style={s.section}>
              <div style={s.sectionTitle}>Active Modules by Category</div>
              {Object.keys(activeByCategory).length === 0 ? (
                <div style={s.empty}>No modules are active. Enable modules from the Dashboard.</div>
              ) : (
                <div style={s.tableWrap}>
                  <table className="wsb-table">
                    <thead>
                      <tr>
                        <th>Category</th>
                        <th>Active Modules</th>
                        <th>Count</th>
                      </tr>
                    </thead>
                    <tbody>
                      {Object.entries(activeByCategory).map(([catId, mods]) => {
                        const cat = MODULE_CATEGORIES[catId];
                        return (
                          <tr key={catId}>
                            <td style={{ fontWeight: 600 }}>{cat?.label || catId}</td>
                            <td>
                              {mods.map((m) => (
                                <span key={m.id} style={{ ...s.badge(true), marginRight: 4, marginBottom: 2 }}>
                                  {m.name}
                                </span>
                              ))}
                            </td>
                            <td>{mods.length}</td>
                          </tr>
                        );
                      })}
                    </tbody>
                  </table>
                </div>
              )}
            </div>

            {/* All Modules Status */}
            <div style={s.section}>
              <div style={s.sectionTitle}>All Modules Status</div>
              <div style={s.tableWrap}>
                <table className="wsb-table">
                  <thead>
                    <tr>
                      <th>Module</th>
                      <th>Category</th>
                      <th>Status</th>
                    </tr>
                  </thead>
                  <tbody>
                    {modules.map((m) => {
                      const catInfo = MODULE_CATEGORIES[m.category];
                      return (
                        <tr key={m.id}>
                          <td>
                            <span style={s.statusDot(m.enabled)} />
                            <span style={{ fontWeight: 500 }}>{m.name}</span>
                          </td>
                          <td style={{ color: '#6B7280', fontSize: 13 }}>{catInfo?.label || m.category}</td>
                          <td>
                            <span style={s.badge(m.enabled)}>
                              {m.enabled ? 'Active' : 'Inactive'}
                            </span>
                          </td>
                        </tr>
                      );
                    })}
                  </tbody>
                </table>
              </div>
            </div>

            {/* Info about tracking */}
            <div style={{ background: '#F9FAFB', border: '1px solid #E5E7EB', borderRadius: 12, padding: '16px 20px', fontSize: 13, color: '#6B7280' }}>
              <strong style={{ color: '#374151' }}>How impressions are recorded</strong>
              <p style={{ margin: '6px 0 0' }}>
                An impression is counted once per module per product on each page view where the
                module actually renders — modules hidden by their display rules are not counted.
                Events are buffered in memory and written in a single query after the response is
                sent, so tracking adds nothing to page load time. Data older than the retention
                period set in Settings is purged weekly.
              </p>
            </div>
          </>
        )}
      </ContentArea>
    </>
  );
}
