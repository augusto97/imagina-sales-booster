import React, { useState, useEffect, useMemo } from 'react';
import PageHeader from '../components/Layout/PageHeader';
import ContentArea from '../components/Layout/ContentArea';
import { useToast } from '../hooks/useToast';
import { apiFetch } from '../utils/api';
import { MODULES } from '../utils/constants';

const styles = {
  filters: {
    display: 'flex',
    alignItems: 'center',
    gap: 12,
    marginBottom: 24,
    flexWrap: 'wrap',
  },
  summaryCards: {
    display: 'grid',
    gridTemplateColumns: 'repeat(auto-fill, minmax(180px, 1fr))',
    gap: 16,
    marginBottom: 28,
  },
  summaryCard: {
    background: '#fff',
    border: '1px solid #E5E7EB',
    borderRadius: 12,
    padding: '16px 20px',
  },
  summaryValue: {
    fontSize: 22,
    fontWeight: 700,
    color: '#111827',
  },
  summaryLabel: {
    fontSize: 12,
    color: '#6B7280',
    marginTop: 2,
  },
  tableWrap: {
    background: '#fff',
    border: '1px solid #E5E7EB',
    borderRadius: 12,
    overflow: 'hidden',
  },
};

function formatNum(n) {
  if (n >= 1000000) return (n / 1000000).toFixed(1) + 'M';
  if (n >= 1000) return (n / 1000).toFixed(1) + 'K';
  return String(n);
}

export default function AnalyticsPage() {
  const { addToast } = useToast();
  const [data, setData] = useState([]);
  const [loading, setLoading] = useState(true);
  const [dateRange, setDateRange] = useState('30d');
  const [moduleFilter, setModuleFilter] = useState('all');

  useEffect(() => {
    (async () => {
      setLoading(true);
      try {
        const result = await apiFetch(`analytics?range=${dateRange}`);
        setData(Array.isArray(result) ? result : []);
      } catch {
        setData([]);
      } finally {
        setLoading(false);
      }
    })();
  }, [dateRange]);

  const filtered = useMemo(() => {
    if (moduleFilter === 'all') return data;
    return data.filter((row) => row.module === moduleFilter);
  }, [data, moduleFilter]);

  const totals = useMemo(() => {
    return filtered.reduce(
      (acc, row) => ({
        impressions: acc.impressions + (row.impressions || 0),
        clicks: acc.clicks + (row.clicks || 0),
        conversions: acc.conversions + (row.conversions || 0),
      }),
      { impressions: 0, clicks: 0, conversions: 0 }
    );
  }, [filtered]);

  const conversionRate =
    totals.impressions > 0 ? ((totals.conversions / totals.impressions) * 100).toFixed(2) : '0.00';

  const handleExport = async () => {
    try {
      const result = await apiFetch(`analytics/export?range=${dateRange}`);
      const blob = new Blob([typeof result === 'string' ? result : JSON.stringify(result)], { type: 'text/csv' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `wsb-analytics-${dateRange}.csv`;
      a.click();
      URL.revokeObjectURL(url);
      addToast('Analytics exported', 'success');
    } catch {
      addToast('Export failed', 'error');
    }
  };

  return (
    <>
      <PageHeader title="Analytics" description="Module performance metrics">
        <button className="wsb-btn" onClick={handleExport}>Export CSV</button>
      </PageHeader>

      <ContentArea>
        <div style={styles.filters}>
          <select
            className="wsb-select"
            value={dateRange}
            onChange={(e) => setDateRange(e.target.value)}
            style={{ width: 160 }}
          >
            <option value="7d">Last 7 days</option>
            <option value="30d">Last 30 days</option>
            <option value="90d">Last 90 days</option>
          </select>
          <select
            className="wsb-select"
            value={moduleFilter}
            onChange={(e) => setModuleFilter(e.target.value)}
            style={{ width: 200 }}
          >
            <option value="all">All Modules</option>
            {MODULES.map((m) => (
              <option key={m.id} value={m.id}>{m.name}</option>
            ))}
          </select>
        </div>

        <div style={styles.summaryCards}>
          <div style={styles.summaryCard}>
            <div style={styles.summaryValue}>{formatNum(totals.impressions)}</div>
            <div style={styles.summaryLabel}>Impressions</div>
          </div>
          <div style={styles.summaryCard}>
            <div style={styles.summaryValue}>{formatNum(totals.clicks)}</div>
            <div style={styles.summaryLabel}>Clicks</div>
          </div>
          <div style={styles.summaryCard}>
            <div style={styles.summaryValue}>{formatNum(totals.conversions)}</div>
            <div style={styles.summaryLabel}>Conversions</div>
          </div>
          <div style={styles.summaryCard}>
            <div style={{ ...styles.summaryValue, color: '#4F46E5' }}>{conversionRate}%</div>
            <div style={styles.summaryLabel}>Conversion Rate</div>
          </div>
        </div>

        <div style={styles.tableWrap}>
          {loading ? (
            <div style={{ textAlign: 'center', padding: 48, color: '#6B7280' }}>Loading analytics data...</div>
          ) : filtered.length === 0 ? (
            <div style={{ textAlign: 'center', padding: 48, color: '#6B7280' }}>
              No analytics data available for the selected period.
            </div>
          ) : (
            <table className="wsb-table">
              <thead>
                <tr>
                  <th>Module</th>
                  <th>Impressions</th>
                  <th>Clicks</th>
                  <th>Conversions</th>
                  <th>Conv. Rate</th>
                </tr>
              </thead>
              <tbody>
                {filtered.map((row, i) => {
                  const mod = MODULES.find((m) => m.id === row.module);
                  const rate = row.impressions > 0 ? ((row.conversions / row.impressions) * 100).toFixed(2) : '0.00';
                  return (
                    <tr key={i}>
                      <td style={{ fontWeight: 500 }}>{mod?.name || row.module}</td>
                      <td>{formatNum(row.impressions || 0)}</td>
                      <td>{formatNum(row.clicks || 0)}</td>
                      <td>{formatNum(row.conversions || 0)}</td>
                      <td>{rate}%</td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          )}
        </div>
      </ContentArea>
    </>
  );
}
