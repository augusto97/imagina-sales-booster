import React, { useState, useEffect } from 'react';
import PageHeader from '../components/Layout/PageHeader';
import ContentArea from '../components/Layout/ContentArea';
import { useModules } from '../hooks/useModules';
import { MODULES, MODULE_CATEGORIES } from '../utils/constants';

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
      <PageHeader title="Analytics & Overview" description="Module status and plugin overview" />

      <ContentArea>
        {loading ? (
          <div style={s.empty}>Loading...</div>
        ) : (
          <>
            {/* Summary Cards */}
            <div style={s.grid}>
              <div style={s.card}>
                <div style={s.val}>{modules.length}</div>
                <div style={s.label}>Total Modules</div>
              </div>
              <div style={s.card}>
                <div style={{ ...s.val, color: '#10B981' }}>{activeModules.length}</div>
                <div style={s.label}>Active</div>
              </div>
              <div style={s.card}>
                <div style={{ ...s.val, color: '#9CA3AF' }}>{inactiveModules.length}</div>
                <div style={s.label}>Inactive</div>
              </div>
              <div style={s.card}>
                <div style={{ ...s.val, color: '#4F46E5' }}>
                  {modules.length > 0 ? Math.round((activeModules.length / modules.length) * 100) : 0}%
                </div>
                <div style={s.label}>Activation Rate</div>
              </div>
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
              <strong style={{ color: '#374151' }}>About Analytics</strong>
              <p style={{ margin: '6px 0 0' }}>
                This page shows the current status of all modules. Detailed analytics tracking
                (impressions, clicks, conversions per module) will be available in a future update.
              </p>
            </div>
          </>
        )}
      </ContentArea>
    </>
  );
}
