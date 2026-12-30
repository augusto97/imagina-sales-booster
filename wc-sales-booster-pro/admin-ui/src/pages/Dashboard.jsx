import React, { useState, useMemo, useEffect } from 'react';
import PageHeader from '../components/Layout/PageHeader';
import ContentArea from '../components/Layout/ContentArea';
import ModuleCard from '../components/ModuleCard';
import { useModules } from '../hooks/useModules';
import { useToast } from '../hooks/useToast';
import { MODULE_CATEGORIES } from '../utils/constants';
import { Link } from 'react-router-dom';
import { money } from '../utils/money';
import { apiFetch } from '../utils/api';
import { moduleNeeds } from '../utils/needs';

const categoryOrder = [
  'urgency', 'social', 'trust', 'value', 'conversion',
];

const styles = {
  filterBar: {
    display: 'flex',
    alignItems: 'center',
    gap: 12,
    marginBottom: 24,
    flexWrap: 'wrap',
  },
  searchInput: {
    padding: '8px 12px',
    fontSize: 13,
    border: '1px solid #E5E7EB',
    borderRadius: 8,
    background: '#fff',
    outline: 'none',
    width: 260,
    fontFamily: 'inherit',
  },
  filterBtn: {
    padding: '6px 14px',
    fontSize: 12,
    fontWeight: 500,
    border: '1px solid #E5E7EB',
    borderRadius: 20,
    background: '#fff',
    color: '#596070',
    cursor: 'pointer',
    fontFamily: 'inherit',
    transition: 'all 0.15s',
  },
  filterBtnActive: {
    background: '#EEF2FF',
    color: '#4F46E5',
    borderColor: '#C7D2FE',
  },
  section: {
    marginBottom: 32,
  },
  sectionHeader: {
    display: 'flex',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginBottom: 16,
    cursor: 'pointer',
    width: '100%',
    padding: 0,
    border: 'none',
    background: 'none',
    fontFamily: 'inherit',
    textAlign: 'left',
  },
  sectionTitle: {
    margin: 0,
    fontSize: 16,
    fontWeight: 600,
    color: '#111827',
    display: 'flex',
    alignItems: 'center',
    gap: 8,
  },
  sectionCount: {
    fontSize: 12,
    color: '#596070',
    fontWeight: 400,
  },
  grid: {
    display: 'grid',
    gridTemplateColumns: 'repeat(auto-fill, minmax(280px, 1fr))',
    gap: 16,
  },
  stats: {
    display: 'flex',
    gap: 16,
    marginBottom: 28,
    flexWrap: 'wrap',
  },
  statCard: {
    flex: '1 1 160px',
    background: '#fff',
    border: '1px solid #E5E7EB',
    borderRadius: 12,
    padding: '16px 20px',
  },
  statValue: {
    fontSize: 24,
    fontWeight: 700,
    color: '#111827',
  },
  statLabel: {
    fontSize: 12,
    color: '#596070',
    marginTop: 2,
  },
};

export default function Dashboard() {
  const { modules, loading, error, toggleModule } = useModules();
  const { addToast } = useToast();
  const [search, setSearch] = useState('');
  const [filter, setFilter] = useState('all');
  const [collapsedSections, setCollapsedSections] = useState({});
  const [stats, setStats] = useState(null);

  // Views and clicks of the last 30 days (none shown when nothing is recorded).
  useEffect(() => {
    apiFetch('analytics').then((rows) => {
      if (!Array.isArray(rows) || !rows.length) return;
      const byModule = {};
      rows.forEach((r) => {
        const m = (byModule[r.module] = byModule[r.module] || {});
        m[r.event_type] = (m[r.event_type] || 0) + Number(r.count ?? r.total ?? 0);
        // Bought with the module's own button: each sale counts once.
        if (r.event_type === 'direct') m.revenue = (m.revenue || 0) + Number(r.revenue || 0);
      });
      setStats(byModule);
    }).catch(() => {});
  }, []);

  const filteredModules = useMemo(() => {
    let result = modules;

    if (search) {
      const q = search.toLowerCase();
      result = result.filter(
        (m) => m.name.toLowerCase().includes(q) || m.description.toLowerCase().includes(q)
      );
    }

    if (filter === 'active') {
      result = result.filter((m) => m.enabled);
    } else if (filter === 'inactive') {
      result = result.filter((m) => !m.enabled);
    }

    return result;
  }, [modules, search, filter]);

  const groupedModules = useMemo(() => {
    const groups = {};
    filteredModules.forEach((mod) => {
      if (!groups[mod.category]) groups[mod.category] = [];
      groups[mod.category].push(mod);
    });
    return groups;
  }, [filteredModules]);

  const sales = Object.values(stats || {}).reduce((t, m) => t + (m.revenue || 0), 0);
  const activeCount = modules.filter((m) => m.enabled).length;

  const handleToggle = async (id, enabled) => {
    try {
      await toggleModule(id, enabled);
      const needs = enabled && moduleNeeds(id, modules.find((m) => m.id === id)?.config?.settings);
      if (needs) addToast('Switched on, but shoppers do not see it yet: open the module and complete it.', 'warning');
      else addToast(enabled ? 'Module activated' : 'Module deactivated', 'success');
    } catch {
      addToast('Failed to update module', 'error');
    }
  };

  const toggleCollapse = (catId) => {
    setCollapsedSections((prev) => ({ ...prev, [catId]: !prev[catId] }));
  };

  if (loading) {
    return (
      <>
        <PageHeader title="Dashboard" description="Manage all conversion modules" />
        <ContentArea>
          <div style={{ textAlign: 'center', padding: 60, color: '#596070' }}>Loading modules...</div>
        </ContentArea>
      </>
    );
  }

  if (error) {
    return (
      <>
        <PageHeader title="Dashboard" description="Manage all conversion modules" />
        <ContentArea>
          <div style={{ textAlign: 'center', padding: 60 }}>
            <div style={{ color: '#EF4444', fontWeight: 600, marginBottom: 8 }}>Failed to connect to API</div>
            <div style={{ color: '#596070', fontSize: 13, marginBottom: 16 }}>{error.message || 'Could not load modules from the server.'}</div>
            <div style={{ color: '#596070', fontSize: 12 }}>Modules shown below with default states. Changes won't persist until the API is reachable.</div>
          </div>
        </ContentArea>
      </>
    );
  }

  return (
    <>
      <PageHeader title="Dashboard" description="Manage all conversion modules for your store">
        <Link to="/setup" className="wsb-btn wsb-btn--primary">Guided setup</Link>
      </PageHeader>
      <ContentArea>
        <div style={styles.stats}>
          <div style={styles.statCard}>
            <div style={styles.statValue}>{modules.length}</div>
            <div style={styles.statLabel}>Total Modules</div>
          </div>
          <div style={styles.statCard}>
            <div style={{ ...styles.statValue, color: '#047857' }}>{activeCount}</div>
            <div style={styles.statLabel}>Active</div>
          </div>
          <div style={styles.statCard}>
            <div style={styles.statValue}>{modules.length - activeCount}</div>
            <div style={styles.statLabel}>Inactive</div>
          </div>
          {sales > 0 && (
            <div style={styles.statCard}>
              <div style={{ ...styles.statValue, color: '#047857' }}>{money(sales)}</div>
              <div style={styles.statLabel}>Sold with the modules' buttons (30 days)</div>
            </div>
          )}
        </div>

        <div style={styles.filterBar}>
          <input
            style={styles.searchInput}
            type="text"
            placeholder="Search modules..."
            aria-label="Search modules..."
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            onFocus={(e) => { e.target.style.borderColor = '#6366F1'; }}
            onBlur={(e) => { e.target.style.borderColor = '#E5E7EB'; }}
          />
          {['all', 'active', 'inactive'].map((f) => (
            <button
              key={f}
              type="button"
              aria-pressed={filter === f}
              style={{ ...styles.filterBtn, ...(filter === f ? styles.filterBtnActive : {}) }}
              onClick={() => setFilter(f)}
            >
              {f.charAt(0).toUpperCase() + f.slice(1)}
            </button>
          ))}
        </div>

        {categoryOrder.map((catId) => {
          const cat = MODULE_CATEGORIES[catId];
          const mods = groupedModules[catId];
          if (!cat || !mods || mods.length === 0) return null;
          const collapsed = collapsedSections[catId];

          return (
            <div key={catId} style={styles.section}>
              <button type="button" style={styles.sectionHeader} aria-expanded={!collapsed} onClick={() => toggleCollapse(catId)}>
                <h2 style={styles.sectionTitle}>
                  {cat.label}
                  <span style={styles.sectionCount}>({mods.length})</span>
                </h2>
                <svg
                  aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#9CA3AF" strokeWidth="2"
                  style={{ transform: collapsed ? 'rotate(-90deg)' : 'rotate(0)', transition: 'transform 0.2s' }}
                >
                  <polyline points="6 9 12 15 18 9" />
                </svg>
              </button>
              {!collapsed && (
                <div style={styles.grid}>
                  {mods.map((mod) => (
                    <ModuleCard key={mod.id} module={mod} stats={stats ? stats[mod.id] || {} : null} onToggle={handleToggle} />
                  ))}
                </div>
              )}
            </div>
          );
        })}
      </ContentArea>
    </>
  );
}
