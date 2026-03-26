import React from 'react';
import ColorPicker from './ColorPicker';

const LAYOUT_OPTIONS = [
  { value: 'default', label: 'Default' },
  { value: 'compact', label: 'Compact' },
  { value: 'wide', label: 'Wide' },
  { value: 'centered', label: 'Centered' },
  { value: 'inline', label: 'Inline' },
];

const styles = {
  wrapper: {
    display: 'flex',
    flexDirection: 'column',
    gap: 24,
  },
  section: {
    display: 'flex',
    flexDirection: 'column',
    gap: 16,
  },
  sectionTitle: {
    fontSize: 'var(--wsb-text-sm, 13px)',
    fontWeight: 600,
    color: 'var(--wsb-gray-900, #111827)',
    textTransform: 'uppercase',
    letterSpacing: '0.05em',
    paddingBottom: 8,
    borderBottom: '1px solid var(--wsb-gray-100, #F3F4F6)',
  },
  field: {
    display: 'flex',
    flexDirection: 'column',
    gap: 6,
  },
  label: {
    fontSize: 'var(--wsb-text-sm, 13px)',
    fontWeight: 500,
    color: 'var(--wsb-gray-700, #374151)',
  },
  rangeRow: {
    display: 'flex',
    alignItems: 'center',
    gap: 12,
  },
  rangeInput: {
    flex: 1,
    accentColor: 'var(--wsb-primary-600, #4F46E5)',
  },
  rangeValue: {
    fontSize: 'var(--wsb-text-xs, 12px)',
    color: 'var(--wsb-gray-500, #6B7280)',
    minWidth: 40,
    textAlign: 'right',
    fontFamily: 'monospace',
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
  preview: {
    background: 'var(--wsb-gray-50, #F9FAFB)',
    border: '1px solid var(--wsb-gray-200, #E5E7EB)',
    borderRadius: 'var(--wsb-radius-md, 8px)',
    padding: 24,
    display: 'flex',
    alignItems: 'center',
    justifyContent: 'center',
    minHeight: 80,
  },
  previewBox: {
    padding: '12px 20px',
    fontSize: 14,
    fontWeight: 500,
    transition: 'all 0.2s',
  },
};

export default function DesignEditor({ design = {}, onChange }) {
  const update = (key, value) => {
    onChange({ ...design, [key]: value });
  };

  const borderRadiusPx = design.border_radius ?? 8;
  const fontSizePx = design.font_size ?? 14;
  const paddingPx = design.padding ?? 16;

  const previewVars = {
    '--wsb-preview-primary': design.primary_color || '#4F46E5',
    '--wsb-preview-secondary': design.secondary_color || '#10B981',
    '--wsb-preview-text': design.text_color || '#111827',
    '--wsb-preview-bg': design.bg_color || '#FFFFFF',
    '--wsb-preview-radius': `${borderRadiusPx}px`,
    '--wsb-preview-font-size': `${fontSizePx}px`,
    '--wsb-preview-padding': `${paddingPx}px`,
  };

  return (
    <div style={styles.wrapper}>
      {/* Live Preview */}
      <div style={styles.field}>
        <span style={styles.sectionTitle}>Live Preview</span>
        <div style={{ ...styles.preview, ...previewVars }}>
          <div
            style={{
              ...styles.previewBox,
              background: design.bg_color || '#FFFFFF',
              color: design.text_color || '#111827',
              borderRadius: borderRadiusPx,
              fontSize: fontSizePx,
              padding: paddingPx,
              border: `1px solid ${design.primary_color || '#4F46E5'}`,
            }}
          >
            <span style={{ color: design.primary_color || '#4F46E5', fontWeight: 600 }}>
              Module Preview
            </span>{' '}
            — sample content text
          </div>
        </div>
      </div>

      {/* Colors */}
      <div style={styles.section}>
        <span style={styles.sectionTitle}>Colors</span>

        <ColorPicker
          label="Primary Color"
          value={design.primary_color || '#4F46E5'}
          onChange={(val) => update('primary_color', val)}
        />

        <ColorPicker
          label="Secondary Color"
          value={design.secondary_color || '#10B981'}
          onChange={(val) => update('secondary_color', val)}
        />

        <ColorPicker
          label="Text Color"
          value={design.text_color || '#111827'}
          onChange={(val) => update('text_color', val)}
        />

        <ColorPicker
          label="Background Color"
          value={design.bg_color || '#FFFFFF'}
          onChange={(val) => update('bg_color', val)}
        />
      </div>

      {/* Sizing */}
      <div style={styles.section}>
        <span style={styles.sectionTitle}>Sizing</span>

        <div style={styles.field}>
          <span style={styles.label}>Border Radius</span>
          <div style={styles.rangeRow}>
            <input
              type="range"
              min="0"
              max="32"
              step="1"
              value={borderRadiusPx}
              onChange={(e) => update('border_radius', Number(e.target.value))}
              style={styles.rangeInput}
            />
            <span style={styles.rangeValue}>{borderRadiusPx}px</span>
          </div>
        </div>

        <div style={styles.field}>
          <span style={styles.label}>Font Size</span>
          <div style={styles.rangeRow}>
            <input
              type="range"
              min="10"
              max="24"
              step="1"
              value={fontSizePx}
              onChange={(e) => update('font_size', Number(e.target.value))}
              style={styles.rangeInput}
            />
            <span style={styles.rangeValue}>{fontSizePx}px</span>
          </div>
        </div>

        <div style={styles.field}>
          <span style={styles.label}>Padding</span>
          <div style={styles.rangeRow}>
            <input
              type="range"
              min="4"
              max="48"
              step="2"
              value={paddingPx}
              onChange={(e) => update('padding', Number(e.target.value))}
              style={styles.rangeInput}
            />
            <span style={styles.rangeValue}>{paddingPx}px</span>
          </div>
        </div>
      </div>

      {/* Layout */}
      <div style={styles.section}>
        <span style={styles.sectionTitle}>Layout</span>

        <div style={styles.field}>
          <span style={styles.label}>Layout Style</span>
          <select
            style={styles.select}
            value={design.layout_style || 'default'}
            onChange={(e) => update('layout_style', e.target.value)}
          >
            {LAYOUT_OPTIONS.map((opt) => (
              <option key={opt.value} value={opt.value}>
                {opt.label}
              </option>
            ))}
          </select>
        </div>
      </div>
    </div>
  );
}
