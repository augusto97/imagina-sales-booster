import React, { useState, useEffect } from 'react';
import PageHeader from '../components/Layout/PageHeader';
import ContentArea from '../components/Layout/ContentArea';
import Toggle from '../components/Toggle';
import { useToast } from '../hooks/useToast';
import { apiFetch } from '../utils/api';

const styles = {
  section: {
    background: '#fff',
    border: '1px solid #E5E7EB',
    borderRadius: 12,
    padding: 24,
    marginBottom: 20,
    maxWidth: 680,
  },
  sectionTitle: {
    fontSize: 15,
    fontWeight: 600,
    color: '#111827',
    marginBottom: 16,
  },
  row: {
    display: 'flex',
    alignItems: 'center',
    justifyContent: 'space-between',
    padding: '14px 0',
    borderBottom: '1px solid #F3F4F6',
  },
  rowLabel: {
    fontSize: 13,
    fontWeight: 500,
    color: '#374151',
  },
  rowHint: {
    fontSize: 12,
    color: '#6B7280',
    marginTop: 2,
  },
};

const defaultSettings = {
  analytics_enabled: true,
  analytics_retention_days: 90,
  debug_mode: false,
  lazy_load: true,
  object_cache: true,
  defer_js: true,
  inline_critical_css: true,
};

export default function SettingsPage() {
  const { addToast } = useToast();
  const [settings, setSettings] = useState(defaultSettings);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);

  useEffect(() => {
    (async () => {
      try {
        const data = await apiFetch('settings');
        setSettings({ ...defaultSettings, ...data });
      } catch {
        // Use defaults
      } finally {
        setLoading(false);
      }
    })();
  }, []);

  const handleSave = async () => {
    setSaving(true);
    try {
      await apiFetch('settings', {
        method: 'PUT',
        body: settings,
      });
      addToast('Settings saved successfully', 'success');
    } catch {
      addToast('Failed to save settings', 'error');
    } finally {
      setSaving(false);
    }
  };

  const update = (key, value) => {
    setSettings((prev) => ({ ...prev, [key]: value }));
  };

  return (
    <>
      <PageHeader title="Settings" description="Global plugin configuration">
        <button className="wsb-btn wsb-btn--primary" onClick={handleSave} disabled={saving}>
          {saving ? 'Saving...' : 'Save Settings'}
        </button>
      </PageHeader>

      <ContentArea>
        {loading ? (
          <div style={{ textAlign: 'center', padding: 60, color: '#6B7280' }}>Loading settings...</div>
        ) : (
          <>
            <div style={styles.section}>
              <div style={styles.sectionTitle}>Analytics</div>
              <div style={styles.row}>
                <div>
                  <div style={styles.rowLabel}>Enable Analytics</div>
                  <div style={styles.rowHint}>Track module impressions, clicks, and conversions</div>
                </div>
                <Toggle checked={settings.analytics_enabled} onChange={(v) => update('analytics_enabled', v)} />
              </div>
              <div className="wsb-form-group" style={{ marginTop: 16 }}>
                <label className="wsb-label">Retention Days</label>
                <input
                  className="wsb-input"
                  type="number"
                  min="7"
                  max="365"
                  value={settings.analytics_retention_days}
                  onChange={(e) => update('analytics_retention_days', parseInt(e.target.value, 10))}
                  style={{ maxWidth: 120 }}
                />
                <div className="wsb-form-hint">Analytics data older than this will be auto-purged</div>
              </div>
            </div>

            <div style={styles.section}>
              <div style={styles.sectionTitle}>Performance</div>
              <div style={styles.row}>
                <div>
                  <div style={styles.rowLabel}>Lazy Load Modules</div>
                  <div style={styles.rowHint}>Use IntersectionObserver to lazy-initialize below-fold modules</div>
                </div>
                <Toggle checked={settings.lazy_load} onChange={(v) => update('lazy_load', v)} />
              </div>
              <div style={styles.row}>
                <div>
                  <div style={styles.rowLabel}>Object Cache</div>
                  <div style={styles.rowHint}>Use WordPress object cache for module configs</div>
                </div>
                <Toggle checked={settings.object_cache} onChange={(v) => update('object_cache', v)} />
              </div>
              <div style={styles.row}>
                <div>
                  <div style={styles.rowLabel}>Defer JavaScript</div>
                  <div style={styles.rowHint}>Load all frontend JS with defer attribute</div>
                </div>
                <Toggle checked={settings.defer_js} onChange={(v) => update('defer_js', v)} />
              </div>
              <div style={styles.row}>
                <div>
                  <div style={styles.rowLabel}>Inline Critical CSS</div>
                  <div style={styles.rowHint}>Inline critical CSS for above-the-fold modules</div>
                </div>
                <Toggle checked={settings.inline_critical_css} onChange={(v) => update('inline_critical_css', v)} />
              </div>
            </div>

            <div style={styles.section}>
              <div style={styles.sectionTitle}>Developer</div>
              <div style={styles.row}>
                <div>
                  <div style={styles.rowLabel}>Debug Mode</div>
                  <div style={styles.rowHint}>Log rule evaluations and performance data to console</div>
                </div>
                <Toggle checked={settings.debug_mode} onChange={(v) => update('debug_mode', v)} />
              </div>
            </div>

            <div style={styles.section}>
              <div style={styles.sectionTitle}>Media</div>
              <div style={styles.row}>
                <div>
                  <div style={styles.rowLabel}>Enable SVG Uploads</div>
                  <div style={styles.rowHint}>Allow uploading SVG files to the WordPress Media Library. Files are sanitized on upload to remove scripts and unsafe content.</div>
                </div>
                <Toggle checked={settings.enable_svg_upload} onChange={(v) => update('enable_svg_upload', v)} />
              </div>
            </div>

            <div style={styles.section}>
              <div style={styles.sectionTitle}>Import / Export</div>
              <div style={{ display: 'flex', gap: 8 }}>
                <button
                  className="wsb-btn"
                  onClick={async () => {
                    try {
                      const data = await apiFetch('settings/export');
                      const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' });
                      const url = URL.createObjectURL(blob);
                      const a = document.createElement('a');
                      a.href = url;
                      a.download = 'wsb-settings-export.json';
                      a.click();
                      URL.revokeObjectURL(url);
                      addToast('Settings exported', 'success');
                    } catch {
                      addToast('Export failed', 'error');
                    }
                  }}
                >
                  Export Configuration
                </button>
                <button
                  className="wsb-btn"
                  onClick={() => {
                    const input = document.createElement('input');
                    input.type = 'file';
                    input.accept = '.json';
                    input.onchange = async (e) => {
                      const file = e.target.files[0];
                      if (!file) return;
                      try {
                        const text = await file.text();
                        const data = JSON.parse(text);
                        await apiFetch('settings/import', { method: 'POST', body: data });
                        addToast('Settings imported successfully', 'success');
                        window.location.reload();
                      } catch {
                        addToast('Import failed', 'error');
                      }
                    };
                    input.click();
                  }}
                >
                  Import Configuration
                </button>
              </div>
            </div>
          </>
        )}
      </ContentArea>
    </>
  );
}
