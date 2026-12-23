import React, { useState, useEffect, useCallback } from 'react';
import { apiFetch } from '../utils/api';

const styles = {
  wrapper: {
    display: 'flex',
    flexDirection: 'column',
    gap: 8,
  },
  label: {
    fontSize: 'var(--wsb-text-sm, 13px)',
    fontWeight: 500,
    color: 'var(--wsb-gray-700, #374151)',
  },
  tree: {
    border: '1px solid var(--wsb-gray-200, #E5E7EB)',
    borderRadius: 'var(--wsb-radius-sm, 6px)',
    maxHeight: 260,
    overflowY: 'auto',
    padding: 8,
    background: '#fff',
  },
  node: {
    display: 'flex',
    alignItems: 'center',
    gap: 6,
    padding: '4px 0',
    fontSize: 'var(--wsb-text-sm, 13px)',
    color: 'var(--wsb-gray-900, #111827)',
    cursor: 'pointer',
    userSelect: 'none',
  },
  checkbox: {
    width: 16,
    height: 16,
    accentColor: 'var(--wsb-primary-600, #4F46E5)',
    cursor: 'pointer',
    flexShrink: 0,
  },
  toggle: {
    background: 'none',
    border: 'none',
    cursor: 'pointer',
    fontSize: 12,
    color: 'var(--wsb-gray-500, #596070)',
    padding: '0 2px',
    lineHeight: 1,
    flexShrink: 0,
    width: 16,
    textAlign: 'center',
  },
  children: {
    paddingLeft: 22,
  },
  pills: {
    display: 'flex',
    flexWrap: 'wrap',
    gap: 6,
  },
  pill: {
    display: 'inline-flex',
    alignItems: 'center',
    gap: 6,
    padding: '4px 10px',
    background: 'var(--wsb-primary-50, #EEF2FF)',
    color: 'var(--wsb-primary-700, #4338CA)',
    borderRadius: 'var(--wsb-radius-sm, 6px)',
    fontSize: 'var(--wsb-text-xs, 12px)',
    fontWeight: 500,
  },
  pillRemove: {
    background: 'none',
    border: 'none',
    color: 'var(--wsb-primary-500, #6366F1)',
    cursor: 'pointer',
    fontSize: 14,
    lineHeight: 1,
    padding: 0,
  },
  loading: {
    padding: '16px 0',
    fontSize: 'var(--wsb-text-sm, 13px)',
    color: 'var(--wsb-gray-500, #596070)',
    textAlign: 'center',
  },
  error: {
    padding: '12px 0',
    fontSize: 'var(--wsb-text-sm, 13px)',
    color: 'var(--wsb-danger, #EF4444)',
    textAlign: 'center',
  },
  search: {
    padding: '6px 10px',
    fontSize: 'var(--wsb-text-sm, 13px)',
    border: '1px solid var(--wsb-gray-200, #E5E7EB)',
    borderRadius: 'var(--wsb-radius-sm, 6px)',
    outline: 'none',
    fontFamily: 'var(--wsb-font, sans-serif)',
    boxSizing: 'border-box',
    width: '100%',
  },
};

function CategoryNode({ category, selectedIds, onToggle, expanded, onToggleExpand, filterText }) {
  const isChecked = selectedIds.includes(category.id);
  const hasChildren = category.children && category.children.length > 0;
  const isExpanded = expanded[category.id] ?? true;

  // Filter: show node if it matches or any child matches
  const matchesFilter = !filterText || category.name.toLowerCase().includes(filterText.toLowerCase());
  const childrenMatch = hasChildren && category.children.some(
    (child) => matchesFilterRecursive(child, filterText)
  );

  if (filterText && !matchesFilter && !childrenMatch) {
    return null;
  }

  return (
    <div>
      <div style={styles.node}>
        {hasChildren ? (
          <button
            type="button"
            style={styles.toggle}
            onClick={() => onToggleExpand(category.id)}
          >
            {isExpanded ? '\u25BE' : '\u25B8'}
          </button>
        ) : (
          <span style={{ ...styles.toggle, visibility: 'hidden' }}>&bull;</span>
        )}
        <input
          type="checkbox"
          style={styles.checkbox}
          checked={isChecked}
          onChange={() => onToggle(category.id)}
        />
        <span onClick={() => onToggle(category.id)} style={{ cursor: 'pointer' }}>
          {category.name}
          {category.count !== undefined && (
            <span style={{ color: 'var(--wsb-gray-500, #596070)', fontSize: 11, marginLeft: 4 }}>
              ({category.count})
            </span>
          )}
        </span>
      </div>
      {hasChildren && isExpanded && (
        <div style={styles.children}>
          {category.children.map((child) => (
            <CategoryNode
              key={child.id}
              category={child}
              selectedIds={selectedIds}
              onToggle={onToggle}
              expanded={expanded}
              onToggleExpand={onToggleExpand}
              filterText={filterText}
            />
          ))}
        </div>
      )}
    </div>
  );
}

function matchesFilterRecursive(category, filterText) {
  if (!filterText) return true;
  if (category.name.toLowerCase().includes(filterText.toLowerCase())) return true;
  if (category.children) {
    return category.children.some((child) => matchesFilterRecursive(child, filterText));
  }
  return false;
}

function flattenCategories(categories, map = {}) {
  for (const cat of categories) {
    map[cat.id] = cat;
    if (cat.children) {
      flattenCategories(cat.children, map);
    }
  }
  return map;
}

export default function CategoryPicker({ value = [], onChange, label }) {
  const [categories, setCategories] = useState([]);
  const [categoryMap, setCategoryMap] = useState({});
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [expanded, setExpanded] = useState({});
  const [filterText, setFilterText] = useState('');

  useEffect(() => {
    const fetchCategories = async () => {
      setLoading(true);
      setError(null);
      try {
        const data = await apiFetch('categories');
        const tree = Array.isArray(data) ? data : [];
        setCategories(tree);
        setCategoryMap(flattenCategories(tree));
      } catch (err) {
        setError(err.message || 'Failed to load categories');
      } finally {
        setLoading(false);
      }
    };

    fetchCategories();
  }, []);

  const handleToggle = useCallback((categoryId) => {
    const isSelected = value.includes(categoryId);
    const newValue = isSelected
      ? value.filter((id) => id !== categoryId)
      : [...value, categoryId];
    onChange(newValue);
  }, [value, onChange]);

  const handleToggleExpand = useCallback((categoryId) => {
    setExpanded((prev) => ({
      ...prev,
      [categoryId]: prev[categoryId] === undefined ? false : !prev[categoryId],
    }));
  }, []);

  const removeCategory = useCallback((categoryId) => {
    onChange(value.filter((id) => id !== categoryId));
  }, [value, onChange]);

  return (
    <div style={styles.wrapper}>
      {label && <span style={styles.label}>{label}</span>}

      {/* Selected categories as pills */}
      {value.length > 0 && (
        <div style={styles.pills}>
          {value.map((id) => {
            const cat = categoryMap[id];
            return (
              <span key={id} style={styles.pill}>
                {cat ? cat.name : `#${id}`}
                <button
                  type="button"
                  style={styles.pillRemove}
                  onClick={() => removeCategory(id)}
                  title="Remove"
                >
                  &times;
                </button>
              </span>
            );
          })}
        </div>
      )}

      {/* Search filter */}
      <input
        type="text"
        style={styles.search}
        value={filterText}
        onChange={(e) => setFilterText(e.target.value)}
        placeholder="Filter categories..."
      />

      {/* Category tree */}
      <div style={styles.tree}>
        {loading && <div style={styles.loading}>Loading categories...</div>}
        {error && <div style={styles.error}>{error}</div>}
        {!loading && !error && categories.length === 0 && (
          <div style={styles.loading}>No categories found</div>
        )}
        {!loading && !error && categories.map((category) => (
          <CategoryNode
            key={category.id}
            category={category}
            selectedIds={value}
            onToggle={handleToggle}
            expanded={expanded}
            onToggleExpand={handleToggleExpand}
            filterText={filterText}
          />
        ))}
      </div>
    </div>
  );
}
