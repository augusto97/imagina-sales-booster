import React, { useState } from 'react';

const styles = {
  wrapper: {
    border: '1px solid var(--wsb-gray-200, #E5E7EB)',
    borderRadius: 'var(--wsb-radius-md, 8px)',
    overflow: 'hidden',
    background: '#fff',
  },
  table: {
    width: '100%',
    borderCollapse: 'collapse',
    fontSize: 'var(--wsb-text-sm, 13px)',
    fontFamily: 'var(--wsb-font, sans-serif)',
  },
  thead: {
    background: 'var(--wsb-gray-50, #F9FAFB)',
    borderBottom: '1px solid var(--wsb-gray-200, #E5E7EB)',
  },
  th: {
    padding: '10px 16px',
    textAlign: 'left',
    fontWeight: 600,
    color: 'var(--wsb-gray-700, #374151)',
    fontSize: 'var(--wsb-text-xs, 12px)',
    textTransform: 'uppercase',
    letterSpacing: '0.04em',
    whiteSpace: 'nowrap',
    userSelect: 'none',
  },
  thSortable: {
    cursor: 'pointer',
    transition: 'color 0.15s',
  },
  thActive: {
    color: 'var(--wsb-primary-600, #4F46E5)',
  },
  sortIndicator: {
    marginLeft: 4,
    fontSize: 10,
    opacity: 0.7,
  },
  td: {
    padding: '10px 16px',
    color: 'var(--wsb-gray-900, #111827)',
    borderBottom: '1px solid var(--wsb-gray-100, #F3F4F6)',
  },
  trEven: {
    background: 'var(--wsb-gray-50, #F9FAFB)',
  },
  trOdd: {
    background: '#fff',
  },
  trHover: {
    background: 'var(--wsb-primary-50, #EEF2FF)',
  },
  emptyWrapper: {
    padding: '40px 16px',
    textAlign: 'center',
  },
  emptyText: {
    fontSize: 'var(--wsb-text-sm, 13px)',
    color: 'var(--wsb-gray-500, #596070)',
  },
};

export default function DataTable({ columns = [], data = [], onSort, onRowClick }) {
  const [sortKey, setSortKey] = useState(null);
  const [sortDir, setSortDir] = useState('asc');
  const [hoveredRow, setHoveredRow] = useState(-1);

  const handleSort = (column) => {
    if (!column.sortable) return;

    let newDir = 'asc';
    if (sortKey === column.key) {
      newDir = sortDir === 'asc' ? 'desc' : 'asc';
    }

    setSortKey(column.key);
    setSortDir(newDir);

    if (onSort) {
      onSort(column.key, newDir);
    }
  };

  // Sort data locally if no external onSort handler
  const sortedData = React.useMemo(() => {
    if (onSort || !sortKey) return data;

    return [...data].sort((a, b) => {
      const aVal = a[sortKey];
      const bVal = b[sortKey];

      if (aVal == null && bVal == null) return 0;
      if (aVal == null) return 1;
      if (bVal == null) return -1;

      let comparison = 0;
      if (typeof aVal === 'number' && typeof bVal === 'number') {
        comparison = aVal - bVal;
      } else {
        comparison = String(aVal).localeCompare(String(bVal), undefined, { sensitivity: 'base' });
      }

      return sortDir === 'desc' ? -comparison : comparison;
    });
  }, [data, sortKey, sortDir, onSort]);

  if (data.length === 0) {
    return (
      <div style={styles.wrapper}>
        <table style={styles.table}>
          <thead style={styles.thead}>
            <tr>
              {columns.map((col) => (
                <th key={col.key} style={styles.th}>{col.label}</th>
              ))}
            </tr>
          </thead>
        </table>
        <div style={styles.emptyWrapper}>
          <p style={styles.emptyText}>No data available</p>
        </div>
      </div>
    );
  }

  return (
    <div style={styles.wrapper}>
      <table style={styles.table}>
        <thead style={styles.thead}>
          <tr>
            {columns.map((col) => {
              const isActive = sortKey === col.key;
              return (
                <th
                  key={col.key}
                  style={{
                    ...styles.th,
                    ...(col.sortable ? styles.thSortable : {}),
                    ...(isActive ? styles.thActive : {}),
                  }}
                  onClick={() => handleSort(col)}
                >
                  {col.label}
                  {col.sortable && isActive && (
                    <span style={styles.sortIndicator}>
                      {sortDir === 'asc' ? '\u25B2' : '\u25BC'}
                    </span>
                  )}
                  {col.sortable && !isActive && (
                    <span style={{ ...styles.sortIndicator, opacity: 0.3 }}>{'\u25B2'}</span>
                  )}
                </th>
              );
            })}
          </tr>
        </thead>
        <tbody>
          {sortedData.map((row, rowIndex) => (
            <tr
              key={row.id ?? rowIndex}
              style={{
                ...(hoveredRow === rowIndex ? styles.trHover : rowIndex % 2 === 0 ? styles.trOdd : styles.trEven),
                ...(onRowClick ? { cursor: 'pointer' } : {}),
              }}
              onMouseEnter={() => setHoveredRow(rowIndex)}
              onMouseLeave={() => setHoveredRow(-1)}
              onClick={() => onRowClick && onRowClick(row, rowIndex)}
            >
              {columns.map((col) => (
                <td key={col.key} style={styles.td}>
                  {col.render ? col.render(row[col.key], row, rowIndex) : row[col.key]}
                </td>
              ))}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}
