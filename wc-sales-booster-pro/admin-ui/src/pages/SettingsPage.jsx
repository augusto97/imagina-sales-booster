import React, { useState, useEffect } from 'react';
import PageHeader from '../components/Layout/PageHeader';
import ContentArea from '../components/Layout/ContentArea';
import Toggle from '../components/Toggle';
import { useToast } from '../hooks/useToast';
import { apiFetch } from '../utils/api';

const s = {
  section: { background: '#fff', border: '1px solid #E5E7EB', borderRadius: 12, padding: 24, marginBottom: 20, maxWidth: 680 },
  title: { fontSize: 15, fontWeight: 600, color: '#111827', marginBottom: 16 },
  row: { display: 'flex', alignItems: 'center', justifyContent: 'space-between', padding: '12px 0', borderBottom: '1px solid #F3F4F6' },
  label: { fontSize: 13, fontWeight: 500, color: '#374151' },
  hint: { fontSize: 12, color: '#6B7280', marginTop: 2 },
  info: { background: '#F9FAFB', border: '1px solid #E5E7EB', borderRadius: 12, padding: '16px 20px', maxWidth: 680, marginBottom: 20 },
  infoRow: { display: 'flex', justifyContent: 'space-between', padding: '6px 0', fontSize: 13 },
  infoLabel: { color: '#6B7280' },
  infoValue: { color: '#111827', fontWeight: 500 },
};

const defaultSettings = {
  debug_mode: false,
  lazy_load: true,
  defer_js: true,
  inline_critical_css: true,
  enable_svg_upload: false,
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
      } catch {} finally { setLoading(false); }
    })();
  }, []);

  const handleSave = async () => {
    setSaving(true);
    try {
      await apiFetch('settings', { method: 'PUT', body: settings });
      addToast('Settings saved', 'success');
    } catch {
      addToast('Failed to save', 'error');
    } finally { setSaving(false); }
  };

  const update = (key, value) => setSettings((prev) => ({ ...prev, [key]: value }));

  const pluginVersion = window.wsbAdmin?.version || '?';
  const wpUrl = window.wsbAdmin?.adminUrl || '/wp-admin/';

  return (
    <>
      <PageHeader title="Settings" description="Global plugin configuration">
        <button className="wsb-btn wsb-btn--primary" onClick={handleSave} disabled={saving}>
          {saving ? 'Saving...' : 'Save Settings'}
        </button>
      </PageHeader>

      <ContentArea>
        {loading ? (
          <div style={{ textAlign: 'center', padding: 60, color: '#6B7280' }}>Loading...</div>
        ) : (
          <>
            {/* Plugin Info */}
            <div style={s.info}>
              <div style={{ fontSize: 14, fontWeight: 600, color: '#111827', marginBottom: 8 }}>Plugin Info</div>
              <div style={s.infoRow}>
                <span style={s.infoLabel}>Plugin Version</span>
                <span style={s.infoValue}>{pluginVersion}</span>
              </div>
              <div style={s.infoRow}>
                <span style={s.infoLabel}>WordPress Admin</span>
                <a href={wpUrl} style={{ ...s.infoValue, color: '#4F46E5', textDecoration: 'none' }}>{wpUrl}</a>
              </div>
              <div style={s.infoRow}>
                <span style={s.infoLabel}>WooCommerce</span>
                <a href={wpUrl + 'admin.php?page=wc-settings'} style={{ ...s.infoValue, color: '#4F46E5', textDecoration: 'none' }}>WC Settings →</a>
              </div>
            </div>

            {/* Performance */}
            <div style={s.section}>
              <div style={s.title}>Performance</div>
              <div style={s.row}>
                <div>
                  <div style={s.label}>Lazy Load Modules</div>
                  <div style={s.hint}>Use IntersectionObserver to lazy-initialize below-fold modules</div>
                </div>
                <Toggle checked={settings.lazy_load} onChange={(v) => update('lazy_load', v)} />
              </div>
              <div style={s.row}>
                <div>
                  <div style={s.label}>Defer JavaScript</div>
                  <div style={s.hint}>Load all frontend JS with defer attribute for faster page load</div>
                </div>
                <Toggle checked={settings.defer_js} onChange={(v) => update('defer_js', v)} />
              </div>
              <div style={s.row}>
                <div>
                  <div style={s.label}>Inline Critical CSS</div>
                  <div style={s.hint}>Inline CSS for above-the-fold modules to prevent render-blocking</div>
                </div>
                <Toggle checked={settings.inline_critical_css} onChange={(v) => update('inline_critical_css', v)} />
              </div>
            </div>

            {/* Media */}
            <div style={s.section}>
              <div style={s.title}>Media</div>
              <div style={s.row}>
                <div>
                  <div style={s.label}>Enable SVG Uploads</div>
                  <div style={s.hint}>Allow SVG files in WordPress Media Library (sanitized on upload)</div>
                </div>
                <Toggle checked={settings.enable_svg_upload} onChange={(v) => update('enable_svg_upload', v)} />
              </div>
            </div>

            {/* Developer */}
            <div style={s.section}>
              <div style={s.title}>Developer</div>
              <div style={s.row}>
                <div>
                  <div style={s.label}>Debug Mode</div>
                  <div style={s.hint}>Log rule evaluations and module rendering to browser console</div>
                </div>
                <Toggle checked={settings.debug_mode} onChange={(v) => update('debug_mode', v)} />
              </div>
            </div>

            {/* Import / Export */}
            <div style={s.section}>
              <div style={s.title}>Import / Export</div>
              <div style={s.hint}>Export all module configurations to a JSON file, or import from a previous export.</div>
              <div style={{ display: 'flex', gap: 8, marginTop: 12 }}>
                <button className="wsb-btn" onClick={async () => {
                  try {
                    const data = await apiFetch('settings/export');
                    const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' });
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a'); a.href = url; a.download = 'wsb-config-export.json'; a.click();
                    URL.revokeObjectURL(url);
                    addToast('Configuration exported', 'success');
                  } catch { addToast('Export failed', 'error'); }
                }}>Export Configuration</button>
                <button className="wsb-btn" onClick={() => {
                  const input = document.createElement('input'); input.type = 'file'; input.accept = '.json';
                  input.onchange = async (e) => {
                    const file = e.target.files[0]; if (!file) return;
                    try {
                      const text = await file.text(); const data = JSON.parse(text);
                      await apiFetch('settings/import', { method: 'POST', body: data });
                      addToast('Configuration imported', 'success');
                      window.location.reload();
                    } catch { addToast('Import failed', 'error'); }
                  };
                  input.click();
                }}>Import Configuration</button>
              </div>
            </div>

            {/* Danger Zone */}
            <div style={{ ...s.section, borderColor: '#FECACA' }}>
              <div style={{ ...s.title, color: '#DC2626' }}>Danger Zone</div>
              <div style={s.hint}>These actions cannot be undone. Export your configuration first.</div>
              <div style={{ marginTop: 12 }}>
                <button className="wsb-btn" style={{ color: '#DC2626', borderColor: '#FECACA' }} onClick={async () => {
                  if (!confirm('Are you sure? This will reset ALL module configurations to defaults. This cannot be undone.')) return;
                  try {
                    await apiFetch('settings/reset', { method: 'POST' });
                    addToast('All settings reset to defaults', 'success');
                    window.location.reload();
                  } catch { addToast('Reset failed', 'error'); }
                }}>Reset All Settings to Defaults</button>
              </div>
            </div>
          </>
        )}
      </ContentArea>
    </>
  );
}
