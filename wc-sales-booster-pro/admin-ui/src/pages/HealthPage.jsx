import React, { useState, useEffect } from 'react';
import PageHeader from '../components/Layout/PageHeader';
import ContentArea from '../components/Layout/ContentArea';
import { apiFetch } from '../utils/api';

const s = {
  grid: { display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(200px, 1fr))', gap: 16, marginBottom: 28 },
  card: { background: '#fff', border: '1px solid #E5E7EB', borderRadius: 12, padding: '16px 20px' },
  cardLabel: { fontSize: 11, fontWeight: 500, color: '#6B7280', textTransform: 'uppercase', letterSpacing: '0.05em', marginBottom: 6 },
  cardVal: { fontSize: 20, fontWeight: 700, color: '#111827' },
  cardHint: { fontSize: 11, color: '#9CA3AF', marginTop: 4 },
  section: { background: '#fff', border: '1px solid #E5E7EB', borderRadius: 12, overflow: 'hidden', marginBottom: 20 },
  row: { display: 'flex', alignItems: 'center', justifyContent: 'space-between', padding: '12px 20px', borderBottom: '1px solid #F3F4F6' },
  rowLabel: { fontSize: 13, fontWeight: 500, color: '#374151' },
  rowVal: { fontSize: 13, color: '#111827', fontWeight: 500 },
  header: { padding: '12px 20px', background: '#F9FAFB', borderBottom: '1px solid #E5E7EB', fontSize: 13, fontWeight: 600, color: '#374151' },
  ok: { color: '#10B981', fontWeight: 600 },
  warn: { color: '#F59E0B', fontWeight: 600 },
  bad: { color: '#EF4444', fontWeight: 600 },
};

function versionCheck(current, min) {
  if (!current || current === 'N/A') return 'bad';
  const c = current.split('.').map(Number);
  const m = min.split('.').map(Number);
  for (let i = 0; i < m.length; i++) {
    if ((c[i] || 0) > (m[i] || 0)) return 'ok';
    if ((c[i] || 0) < (m[i] || 0)) return 'bad';
  }
  return 'ok';
}

export default function HealthPage() {
  const [h, setH] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    (async () => {
      try {
        const data = await apiFetch('health');
        setH(data);
      } catch { setH(null); }
      finally { setLoading(false); }
    })();
  }, []);

  if (loading) {
    return (
      <>
        <PageHeader title="System Health" description="Environment and status check" />
        <ContentArea><div style={{ textAlign: 'center', padding: 60, color: '#6B7280' }}>Loading...</div></ContentArea>
      </>
    );
  }

  if (!h) {
    return (
      <>
        <PageHeader title="System Health" description="Environment and status check" />
        <ContentArea><div style={{ textAlign: 'center', padding: 60, color: '#6B7280' }}>Could not load health data.</div></ContentArea>
      </>
    );
  }

  const phpStatus = versionCheck(h.php_version, '7.4');
  const wpStatus = versionCheck(h.wp_version, '6.0');
  const wcStatus = versionCheck(h.wc_version, '8.0');

  return (
    <>
      <PageHeader title="System Health" description="Environment and status check" />
      <ContentArea>
        {/* Version Cards */}
        <div style={s.grid}>
          <div style={s.card}>
            <div style={s.cardLabel}>PHP Version</div>
            <div style={{ ...s.cardVal, ...s[phpStatus] }}>{h.php_version}</div>
            <div style={s.cardHint}>Min: 7.4</div>
          </div>
          <div style={s.card}>
            <div style={s.cardLabel}>WordPress</div>
            <div style={{ ...s.cardVal, ...s[wpStatus] }}>{h.wp_version}</div>
            <div style={s.cardHint}>Min: 6.0</div>
          </div>
          <div style={s.card}>
            <div style={s.cardLabel}>WooCommerce</div>
            <div style={{ ...s.cardVal, ...s[wcStatus] }}>{h.wc_version}</div>
            <div style={s.cardHint}>Min: 8.0</div>
          </div>
          <div style={s.card}>
            <div style={s.cardLabel}>Plugin Version</div>
            <div style={s.cardVal}>{h.plugin_version}</div>
          </div>
          <div style={s.card}>
            <div style={s.cardLabel}>Active Modules</div>
            <div style={s.cardVal}>{h.active_modules} <span style={{ fontSize: 13, fontWeight: 400, color: '#6B7280' }}>/ {h.total_modules}</span></div>
          </div>
          <div style={s.card}>
            <div style={s.cardLabel}>Object Cache</div>
            <div style={{ ...s.cardVal, fontSize: 16, ...(h.object_cache ? s.ok : { color: '#6B7280' }) }}>
              {h.object_cache ? 'Enabled' : 'Not active'}
            </div>
            <div style={s.cardHint}>{h.object_cache ? 'Redis/Memcached detected' : 'Using default WP transients'}</div>
          </div>
        </div>

        {/* Checks */}
        {Array.isArray(h.checks) && h.checks.length > 0 && (
          <div style={s.section} data-wsb-health-checks>
            <div style={s.header}>Checks</div>
            {h.checks.map((c, i) => (
              <div key={c.label} style={{ ...s.row, alignItems: 'flex-start', gap: 12, ...(i === h.checks.length - 1 ? { borderBottom: 'none' } : {}) }}>
                <span style={{ ...s.rowLabel, minWidth: 150, fontWeight: 600 }}>{c.label}</span>
                <span style={{ flex: 1, fontSize: 13, color: '#4B5563' }}>{c.detail}</span>
                <span style={{ ...s.rowVal, whiteSpace: 'nowrap', color: c.status === 'ok' ? '#10B981' : c.status === 'warn' ? '#D97706' : '#6B7280' }}>
                  {c.status === 'ok' ? '✓ OK' : c.status === 'warn' ? '⚠ Check' : 'ℹ Info'}
                </span>
              </div>
            ))}
          </div>
        )}

        {/* Database Tables */}
        <div style={s.section}>
          <div style={s.header}>Database Tables</div>
          <div style={s.row}>
            <span style={s.rowLabel}>wsb_analytics</span>
            <span style={s.rowVal}>{h.analytics_rows || 0} rows</span>
          </div>
          <div style={s.row}>
            <span style={s.rowLabel}>wsb_waitlist</span>
            <span style={s.rowVal}>{h.waitlist_rows || 0} rows</span>
          </div>
          <div style={{ ...s.row, borderBottom: 'none' }}>
            <span style={s.rowLabel}>wsb_coupon_clips</span>
            <span style={s.rowVal}>{h.coupon_clip_rows || 0} rows</span>
          </div>
        </div>

        {/* Requirements Check */}
        <div style={s.section}>
          <div style={s.header}>Requirements Check</div>
          <div style={s.row}>
            <span style={s.rowLabel}>PHP ≥ 7.4</span>
            <span style={{ ...s.rowVal, ...s[phpStatus] }}>{phpStatus === 'ok' ? '✓ Pass' : '✕ Fail'}</span>
          </div>
          <div style={s.row}>
            <span style={s.rowLabel}>WordPress ≥ 6.0</span>
            <span style={{ ...s.rowVal, ...s[wpStatus] }}>{wpStatus === 'ok' ? '✓ Pass' : '✕ Fail'}</span>
          </div>
          <div style={{ ...s.row, borderBottom: 'none' }}>
            <span style={s.rowLabel}>WooCommerce ≥ 8.0</span>
            <span style={{ ...s.rowVal, ...s[wcStatus] }}>{wcStatus === 'ok' ? '✓ Pass' : '✕ Fail'}</span>
          </div>
        </div>
      </ContentArea>
    </>
  );
}
