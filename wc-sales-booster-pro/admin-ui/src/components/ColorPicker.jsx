import React from 'react';

const PRESET_COLORS = [
  '#6366F1', '#4F46E5', '#4338CA',
  '#10B981', '#F59E0B', '#EF4444', '#3B82F6',
  '#111827', '#374151', '#6B7280',
  '#E5E7EB', '#F3F4F6', '#FFFFFF',
];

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
  inputRow: {
    display: 'flex',
    gap: 8,
    alignItems: 'center',
  },
  colorInput: {
    width: 40,
    height: 32,
    border: '1px solid var(--wsb-gray-200, #E5E7EB)',
    borderRadius: 'var(--wsb-radius-sm, 6px)',
    padding: 2,
    cursor: 'pointer',
    background: 'none',
  },
  textInput: {
    flex: 1,
    fontSize: 'var(--wsb-text-sm, 13px)',
    padding: '6px 10px',
    border: '1px solid var(--wsb-gray-200, #E5E7EB)',
    borderRadius: 'var(--wsb-radius-sm, 6px)',
    color: 'var(--wsb-gray-900, #111827)',
    fontFamily: 'monospace',
    outline: 'none',
  },
  swatch: {
    width: 24,
    height: 24,
    borderRadius: 'var(--wsb-radius-sm, 6px)',
    border: '2px solid transparent',
    flexShrink: 0,
  },
  presets: {
    display: 'flex',
    gap: 4,
    flexWrap: 'wrap',
  },
  presetBtn: {
    width: 22,
    height: 22,
    borderRadius: 4,
    border: '1px solid var(--wsb-gray-200, #E5E7EB)',
    cursor: 'pointer',
    padding: 0,
    transition: 'transform 0.1s',
  },
};

export default function ColorPicker({ value = '#000000', onChange, label }) {
  const handleTextChange = (e) => {
    const val = e.target.value;
    onChange(val);
  };

  return (
    <div style={styles.wrapper}>
      {label && <span style={styles.label}>{label}</span>}
      <div style={styles.inputRow}>
        <input
          type="color"
          value={value}
          onChange={(e) => onChange(e.target.value)}
          style={styles.colorInput}
        />
        <input
          type="text"
          value={value}
          onChange={handleTextChange}
          placeholder="#000000"
          style={styles.textInput}
          maxLength={7}
        />
        <div
          style={{
            ...styles.swatch,
            background: value,
            border: `2px solid ${value === '#FFFFFF' || value === '#ffffff' ? '#E5E7EB' : 'transparent'}`,
          }}
        />
      </div>
      <div style={styles.presets}>
        {PRESET_COLORS.map((color) => (
          <button
            key={color}
            type="button"
            style={{
              ...styles.presetBtn,
              background: color,
              borderColor: value === color ? 'var(--wsb-primary-600, #4F46E5)' : '#E5E7EB',
              transform: value === color ? 'scale(1.15)' : 'scale(1)',
            }}
            onClick={() => onChange(color)}
            title={color}
          />
        ))}
      </div>
    </div>
  );
}
