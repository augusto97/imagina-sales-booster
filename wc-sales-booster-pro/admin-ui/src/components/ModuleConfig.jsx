import React from 'react';
import Toggle from './Toggle';
import ColorPicker from './ColorPicker';

const styles = {
  form: {
    display: 'flex',
    flexDirection: 'column',
    gap: 16,
  },
  field: {
    display: 'flex',
    flexDirection: 'column',
    gap: 4,
  },
  label: {
    fontSize: 'var(--wsb-text-sm, 13px)',
    fontWeight: 500,
    color: 'var(--wsb-gray-700, #374151)',
  },
  hint: {
    fontSize: 'var(--wsb-text-xs, 12px)',
    color: 'var(--wsb-gray-500, #6B7280)',
    marginTop: 2,
  },
  input: {
    padding: '8px 12px',
    fontSize: 'var(--wsb-text-sm, 13px)',
    border: '1px solid var(--wsb-gray-200, #E5E7EB)',
    borderRadius: 'var(--wsb-radius-sm, 6px)',
    color: 'var(--wsb-gray-900, #111827)',
    outline: 'none',
    fontFamily: 'var(--wsb-font, sans-serif)',
  },
  textarea: {
    padding: '8px 12px',
    fontSize: 'var(--wsb-text-sm, 13px)',
    border: '1px solid var(--wsb-gray-200, #E5E7EB)',
    borderRadius: 'var(--wsb-radius-sm, 6px)',
    color: 'var(--wsb-gray-900, #111827)',
    outline: 'none',
    fontFamily: 'var(--wsb-font, sans-serif)',
    resize: 'vertical',
    minHeight: 80,
  },
  select: {
    padding: '8px 12px',
    fontSize: 'var(--wsb-text-sm, 13px)',
    border: '1px solid var(--wsb-gray-200, #E5E7EB)',
    borderRadius: 'var(--wsb-radius-sm, 6px)',
    color: 'var(--wsb-gray-900, #111827)',
    outline: 'none',
    background: '#fff',
    fontFamily: 'var(--wsb-font, sans-serif)',
  },
  toggleRow: {
    display: 'flex',
    alignItems: 'center',
    justifyContent: 'space-between',
    padding: '8px 0',
  },
  itemsList: {
    display: 'flex',
    flexDirection: 'column',
    gap: 8,
  },
  itemRow: {
    display: 'flex',
    gap: 8,
    alignItems: 'center',
    background: 'var(--wsb-gray-50, #F9FAFB)',
    border: '1px solid var(--wsb-gray-200, #E5E7EB)',
    borderRadius: 'var(--wsb-radius-sm, 6px)',
    padding: 8,
  },
  itemInput: {
    flex: 1,
    padding: '6px 10px',
    fontSize: 'var(--wsb-text-xs, 12px)',
    border: '1px solid var(--wsb-gray-200, #E5E7EB)',
    borderRadius: 4,
    outline: 'none',
    fontFamily: 'var(--wsb-font, sans-serif)',
  },
  removeBtn: {
    background: 'none',
    border: 'none',
    color: 'var(--wsb-danger, #EF4444)',
    cursor: 'pointer',
    fontSize: 16,
    lineHeight: 1,
    padding: '2px 4px',
  },
  addBtn: {
    alignSelf: 'flex-start',
    padding: '6px 12px',
    fontSize: 'var(--wsb-text-xs, 12px)',
    background: 'var(--wsb-gray-100, #F3F4F6)',
    border: '1px solid var(--wsb-gray-200, #E5E7EB)',
    borderRadius: 'var(--wsb-radius-sm, 6px)',
    cursor: 'pointer',
    color: 'var(--wsb-gray-700, #374151)',
    fontFamily: 'var(--wsb-font, sans-serif)',
  },
};

function FieldRenderer({ field, value, onChange }) {
  const { type, key, label, hint, options, placeholder, min, max, step, itemFields } = field;

  switch (type) {
    case 'text':
      return (
        <div style={styles.field}>
          <label style={styles.label}>{label}</label>
          <input
            style={styles.input}
            type="text"
            value={value || ''}
            onChange={(e) => onChange(key, e.target.value)}
            placeholder={placeholder || ''}
          />
          {hint && <span style={styles.hint}>{hint}</span>}
        </div>
      );

    case 'number':
      return (
        <div style={styles.field}>
          <label style={styles.label}>{label}</label>
          <input
            style={{ ...styles.input, maxWidth: 160 }}
            type="number"
            value={value ?? ''}
            onChange={(e) => onChange(key, e.target.value === '' ? '' : Number(e.target.value))}
            placeholder={placeholder || ''}
            min={min}
            max={max}
            step={step || 1}
          />
          {hint && <span style={styles.hint}>{hint}</span>}
        </div>
      );

    case 'toggle':
      return (
        <div style={styles.toggleRow}>
          <div>
            <div style={styles.label}>{label}</div>
            {hint && <span style={styles.hint}>{hint}</span>}
          </div>
          <Toggle checked={!!value} onChange={(val) => onChange(key, val)} />
        </div>
      );

    case 'select':
      return (
        <div style={styles.field}>
          <label style={styles.label}>{label}</label>
          <select
            style={styles.select}
            value={value || ''}
            onChange={(e) => onChange(key, e.target.value)}
          >
            {(options || []).map((opt) => {
              const optValue = typeof opt === 'object' ? opt.value : opt;
              const optLabel = typeof opt === 'object' ? opt.label : opt;
              return (
                <option key={optValue} value={optValue}>
                  {optLabel}
                </option>
              );
            })}
          </select>
          {hint && <span style={styles.hint}>{hint}</span>}
        </div>
      );

    case 'color':
      return (
        <div style={styles.field}>
          <ColorPicker
            label={label}
            value={value || '#000000'}
            onChange={(val) => onChange(key, val)}
          />
          {hint && <span style={styles.hint}>{hint}</span>}
        </div>
      );

    case 'textarea':
      return (
        <div style={styles.field}>
          <label style={styles.label}>{label}</label>
          <textarea
            style={styles.textarea}
            value={value || ''}
            onChange={(e) => onChange(key, e.target.value)}
            placeholder={placeholder || ''}
            rows={field.rows || 3}
          />
          {hint && <span style={styles.hint}>{hint}</span>}
        </div>
      );

    case 'items-list': {
      const items = Array.isArray(value) ? value : [];
      const fields = itemFields || [{ key: 'text', placeholder: 'Enter value' }];

      const updateItem = (index, itemKey, itemValue) => {
        const updated = items.map((item, i) => {
          if (i !== index) return item;
          if (fields.length === 1 && fields[0].key === 'text') {
            return itemValue;
          }
          return { ...item, [itemKey]: itemValue };
        });
        onChange(key, updated);
      };

      const addItem = () => {
        if (fields.length === 1 && fields[0].key === 'text') {
          onChange(key, [...items, '']);
        } else {
          const newItem = {};
          fields.forEach((f) => { newItem[f.key] = ''; });
          onChange(key, [...items, newItem]);
        }
      };

      const removeItem = (index) => {
        onChange(key, items.filter((_, i) => i !== index));
      };

      return (
        <div style={styles.field}>
          <label style={styles.label}>{label}</label>
          {hint && <span style={styles.hint}>{hint}</span>}
          <div style={styles.itemsList}>
            {items.map((item, index) => (
              <div key={index} style={styles.itemRow}>
                {fields.length === 1 && fields[0].key === 'text' ? (
                  <input
                    style={styles.itemInput}
                    value={typeof item === 'string' ? item : ''}
                    onChange={(e) => updateItem(index, 'text', e.target.value)}
                    placeholder={fields[0].placeholder || ''}
                  />
                ) : (
                  fields.map((f) => (
                    <input
                      key={f.key}
                      style={styles.itemInput}
                      value={(item && item[f.key]) || ''}
                      onChange={(e) => updateItem(index, f.key, e.target.value)}
                      placeholder={f.placeholder || f.key}
                    />
                  ))
                )}
                <button
                  type="button"
                  style={styles.removeBtn}
                  onClick={() => removeItem(index)}
                  title="Remove"
                >
                  &times;
                </button>
              </div>
            ))}
            <button type="button" style={styles.addBtn} onClick={addItem}>
              + Add Item
            </button>
          </div>
        </div>
      );
    }

    default:
      return null;
  }
}

export default function ModuleConfig({ config = {}, schema = [], onChange }) {
  const handleChange = (key, value) => {
    onChange({ ...config, [key]: value });
  };

  return (
    <div style={styles.form}>
      {schema.map((field) => (
        <FieldRenderer
          key={field.key}
          field={field}
          value={config[field.key]}
          onChange={handleChange}
        />
      ))}
    </div>
  );
}
