import React, { useState, useEffect } from 'react';
import PageHeader from '../components/Layout/PageHeader';
import ContentArea from '../components/Layout/ContentArea';
import Badge from '../components/Badge';
import { apiFetch } from '../utils/api';

const styles = {
  grid: {
    display: 'grid',
    gridTemplateColumns: 'repeat(auto-fill, minmax(280px, 1fr))',
    gap: 16,
    marginBottom: 28,
  },
  card: {
    background: '#fff',
    border: '1px solid #E5E7EB',
    borderRadius: 12,
    padding: 20,
  },
  cardTitle: {
    fontSize: 12,
    fontWeight: 500,
    color: '#6B7280',
    textTransform: 'uppercase',
    letterSpacing: '0.05em',
    marginBottom: 8,
  },
  cardValue: {
    fontSize: 18,
    fontWeight: 700,
    color: '#111827',
  },
  cardHint: {
    fontSize: 12,
    color: '#6B7280',
    marginTop: 4,
  },
  statusSection: {
    background: '#fff',
    border: '1px solid #E5E7EB',
    borderRadius: 12,
    overflow: 'hidden',
    marginBottom: 20,
  },
  statusRow: {
    display: 'flex',
    alignItems: 'center',
    justifyContent: 'space-between',
    padding: '14px 20px',
    borderBottom: '1px solid #F3F4F6',
  },
  statusLabel: {
    fontSize: 13,
    fontWeight: 500,
    color: '#374151',
  },
  statusValue: {
    fontSize: 13,
    color: '#111827',
    display: 'flex',
    alignItems: 'center',
    gap: 8,
  },
};

const defaultHealth = {
  php_version: '-',
  wp_version: '-',
  wc_version: '-',
  plugin_version: '-',
  active_modules: 0,
  total_modules: 47,
  db_tables: {
    wsb_analytics: { rows: 0, size: '0 KB' },
    wsb_waitlist: { rows: 0, size: '0 KB' },
    wsb_coupon_clips: { rows: 0, size: '0 KB' },
  },
  object_cache: false,
  memory_limit: '-',
  max_execution_time: '-',
  avg_rule_eval_time: '-',
  queries_per_page: '-',
  transient_count: 0,
};

export default function HealthPage() {
  const [health, setHealth] = useState(defaultHealth);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    (async () => {
      try {
        const data = await apiFetch('health');
        setHealth({ ...defaultHealth, ...data });
      } catch {
        // Use defaults
      } finally {
        setLoading(false);
      }
    })();
  }, []);

  if (loading) {
    return (
      <>
        <PageHeader title="Health Monitor" description="System status and performance" />
        <ContentArea>
          <div style={{ textAlign: 'center', padding: 60, color: '#6B7280' }}>Loading health data...</div>
        </ContentArea>
      </>
    );
  }

  return (
    <>
      <PageHeader title="Health Monitor" description="System status and performance diagnostics" />
      <ContentArea>
        <div style={styles.grid}>
          <div style={styles.card}>
            <div style={styles.cardTitle}>PHP Version</div>
            <div style={styles.cardValue}>{health.php_version}</div>
            <div style={styles.cardHint}>Minimum required: 7.4</div>
          </div>
          <div style={styles.card}>
            <div style={styles.cardTitle}>WordPress Version</div>
            <div style={styles.cardValue}>{health.wp_version}</div>
            <div style={styles.cardHint}>Minimum required: 6.0</div>
          </div>
          <div style={styles.card}>
            <div style={styles.cardTitle}>WooCommerce Version</div>
            <div style={styles.cardValue}>{health.wc_version}</div>
            <div style={styles.cardHint}>Minimum required: 8.0</div>
          </div>
          <div style={styles.card}>
            <div style={styles.cardTitle}>Plugin Version</div>
            <div style={styles.cardValue}>{health.plugin_version}</div>
          </div>
          <div style={styles.card}>
            <div style={styles.cardTitle}>Active Modules</div>
            <div style={styles.cardValue}>
              {health.active_modules} / {health.total_modules}
            </div>
          </div>
          <div style={styles.card}>
            <div style={styles.cardTitle}>Object Cache</div>
            <div style={styles.cardValue}>
              <Badge status={health.object_cache ? 'active' : 'inactive'} label={health.object_cache ? 'Enabled' : 'Disabled'} />
            </div>
          </div>
        </div>

        <div style={styles.statusSection}>
          <div style={{ ...styles.statusRow, background: '#F9FAFB' }}>
            <span style={{ ...styles.statusLabel, fontWeight: 600 }}>Performance Metrics</span>
            <span style={{ fontSize: 12, color: '#6B7280' }}>Status</span>
          </div>
          <div style={styles.statusRow}>
            <span style={styles.statusLabel}>Avg Rule Evaluation Time</span>
            <span style={styles.statusValue}>{health.avg_rule_eval_time}</span>
          </div>
          <div style={styles.statusRow}>
            <span style={styles.statusLabel}>Queries Per Page Load</span>
            <span style={styles.statusValue}>{health.queries_per_page}</span>
          </div>
          <div style={styles.statusRow}>
            <span style={styles.statusLabel}>Memory Limit</span>
            <span style={styles.statusValue}>{health.memory_limit}</span>
          </div>
          <div style={styles.statusRow}>
            <span style={styles.statusLabel}>Max Execution Time</span>
            <span style={styles.statusValue}>{health.max_execution_time}</span>
          </div>
          <div style={styles.statusRow}>
            <span style={styles.statusLabel}>Active Transients</span>
            <span style={styles.statusValue}>{health.transient_count}</span>
          </div>
        </div>

        <div style={styles.statusSection}>
          <div style={{ ...styles.statusRow, background: '#F9FAFB' }}>
            <span style={{ ...styles.statusLabel, fontWeight: 600 }}>Database Tables</span>
            <span style={{ display: 'flex', gap: 40 }}>
              <span style={{ fontSize: 12, color: '#6B7280', width: 60, textAlign: 'right' }}>Rows</span>
              <span style={{ fontSize: 12, color: '#6B7280', width: 80, textAlign: 'right' }}>Size</span>
            </span>
          </div>
          {Object.entries(health.db_tables || {}).map(([name, info]) => (
            <div key={name} style={styles.statusRow}>
              <span style={{ ...styles.statusLabel, fontFamily: 'monospace', fontSize: 12 }}>{name}</span>
              <span style={{ display: 'flex', gap: 40 }}>
                <span style={{ fontSize: 13, width: 60, textAlign: 'right' }}>{info.rows}</span>
                <span style={{ fontSize: 13, color: '#6B7280', width: 80, textAlign: 'right' }}>{info.size}</span>
              </span>
            </div>
          ))}
        </div>
      </ContentArea>
    </>
  );
}
