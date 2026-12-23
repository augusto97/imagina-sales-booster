import React, { useMemo } from 'react';
import { useNavigate } from 'react-router-dom';
import PageHeader from '../components/Layout/PageHeader';
import ContentArea from '../components/Layout/ContentArea';
import DataTable from '../components/DataTable';
import Badge from '../components/Badge';
import Toggle from '../components/Toggle';
import EmptyState from '../components/EmptyState';
import { useModules } from '../hooks/useModules';
import { useToast } from '../hooks/useToast';

const styles = {
  loading: {
    padding: '60px 0',
    textAlign: 'center',
    fontSize: 'var(--wsb-text-sm, 13px)',
    color: 'var(--wsb-gray-500, #596070)',
  },
  moduleName: {
    display: 'flex',
    alignItems: 'center',
    gap: 8,
    fontWeight: 500,
  },
  categoryBadge: {
    fontSize: 'var(--wsb-text-xs, 12px)',
    color: 'var(--wsb-gray-500, #596070)',
    fontWeight: 400,
  },
  link: {
    color: 'var(--wsb-primary-600, #4F46E5)',
    fontSize: 'var(--wsb-text-sm, 13px)',
    background: 'none',
    border: 'none',
    cursor: 'pointer',
    textDecoration: 'underline',
    fontFamily: 'var(--wsb-font, sans-serif)',
    padding: 0,
  },
  conditionsText: {
    fontSize: 'var(--wsb-text-sm, 13px)',
    color: 'var(--wsb-gray-700, #374151)',
  },
};

export default function RulesPage() {
  const navigate = useNavigate();
  const { modules, loading, toggleModule } = useModules();
  const { addToast } = useToast();

  const tableData = useMemo(() => {
    return modules.map((mod) => {
      const rulesGroups = mod.config?.rules?.conditions?.groups || [];
      const conditionsCount = rulesGroups.reduce(
        (sum, group) => sum + (group.rules ? group.rules.length : 0),
        0
      );
      const hasSchedule = !!(mod.config?.rules?.schedule?.start || mod.config?.rules?.schedule?.end);

      let ruleStatus = 'inactive';
      if (mod.enabled && conditionsCount > 0) {
        ruleStatus = 'active';
      } else if (mod.enabled && hasSchedule) {
        ruleStatus = 'scheduled';
      } else if (mod.enabled) {
        ruleStatus = 'active';
      }

      return {
        id: mod.id,
        name: mod.name,
        category: mod.category,
        enabled: mod.enabled,
        ruleStatus,
        conditionsCount,
        hasSchedule,
        description: mod.description,
      };
    });
  }, [modules]);

  const handleToggle = async (moduleId, enabled) => {
    try {
      await toggleModule(moduleId, enabled);
      addToast(`Module ${enabled ? 'enabled' : 'disabled'}`, 'success');
    } catch {
      addToast('Failed to update module', 'error');
    }
  };

  const columns = [
    {
      key: 'name',
      label: 'Module',
      sortable: true,
      render: (_, row) => (
        <div style={styles.moduleName}>
          <span>{row.name}</span>
          <span style={styles.categoryBadge}>{row.category}</span>
        </div>
      ),
    },
    {
      key: 'enabled',
      label: 'Enabled',
      sortable: true,
      render: (_, row) => (
        <Toggle
          checked={row.enabled}
          aria-label={row.name}
          onChange={(val) => handleToggle(row.id, val)}
        />
      ),
    },
    {
      key: 'ruleStatus',
      label: 'Rule Status',
      sortable: true,
      render: (val) => <Badge status={val} />,
    },
    {
      key: 'conditionsCount',
      label: 'Conditions',
      sortable: true,
      render: (val, row) => (
        <span style={styles.conditionsText}>
          {val > 0 ? `${val} condition${val !== 1 ? 's' : ''}` : 'No rules'}
          {row.hasSchedule ? ' + Scheduled' : ''}
        </span>
      ),
    },
    {
      key: 'actions',
      label: '',
      sortable: false,
      render: (_, row) => (
        <button
          type="button"
          style={styles.link}
          onClick={(e) => {
            e.stopPropagation();
            navigate(`/module/${row.id}?tab=rules`);
          }}
        >
          Edit Rules
        </button>
      ),
    },
  ];

  return (
    <>
      <PageHeader
        title="Rules Management"
        description="View and manage display rules across all modules"
      />

      <ContentArea>
        {loading ? (
          <div style={styles.loading}>Loading modules...</div>
        ) : tableData.length === 0 ? (
          <EmptyState
            title="No Modules Found"
            description="Module data could not be loaded. Please check your plugin installation."
          />
        ) : (
          <DataTable
            columns={columns}
            data={tableData}
            onRowClick={(row) => navigate(`/module/${row.id}?tab=rules`)}
          />
        )}
      </ContentArea>
    </>
  );
}
