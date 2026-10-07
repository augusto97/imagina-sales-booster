import React, { useState, useEffect } from 'react';
import PageHeader from '../components/Layout/PageHeader';
import ContentArea from '../components/Layout/ContentArea';
import Toggle from '../components/Toggle';
import { useToast } from '../hooks/useToast';
import { apiFetch } from '../utils/api';
import { useModules } from '../hooks/useModules';
import { __ } from '../i18n';

const s = {
  section: { background: '#fff', border: '1px solid #E5E7EB', borderRadius: 12, padding: 24, marginBottom: 20, maxWidth: 820 },
  title: { fontSize: 15, fontWeight: 600, color: '#111827', marginBottom: 16 },
  row: { display: 'flex', alignItems: 'center', justifyContent: 'space-between', padding: '12px 0', borderBottom: '1px solid #F3F4F6' },
  label: { fontSize: 13, fontWeight: 500, color: '#374151' },
  hint: { fontSize: 12, color: '#6B7280', marginTop: 2 },
  info: { background: '#F9FAFB', border: '1px solid #E5E7EB', borderRadius: 12, padding: "16px 20px", maxWidth: 820, marginBottom: 20 },
  infoRow: { display: 'flex', justifyContent: 'space-between', padding: '6px 0', fontSize: 13 },
  infoLabel: { color: '#6B7280' },
  infoValue: { color: '#111827', fontWeight: 500 },
};

const defaultSettings = {
  enable_svg_upload: false,
  analytics_enabled: true,
  analytics_retention_days: 90,
  admin_language: 'auto',
};

export default function SettingsPage() {
  const { addToast } = useToast();
  const { modules } = useModules();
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
      // The panel language is applied on load.
      const lang = settings.admin_language === 'auto' ? null : settings.admin_language;
      if ((lang || window.wsbAdmin?.autoLanguage) !== window.wsbAdmin?.language) setTimeout(() => window.location.reload(), 600);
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
                <span style={s.infoLabel}>Active Modules</span>
                <span style={s.infoValue}>{modules.filter((m) => m.enabled).length} of {modules.length}</span>
              </div>
              <div style={s.infoRow}>
                <span style={s.infoLabel}>WordPress Admin</span>
                <a href={wpUrl} style={{ ...s.infoValue, color: '#4F46E5', textDecoration: 'none' }}>Open WP Admin →</a>
              </div>
              <div style={s.infoRow}>
                <span style={s.infoLabel}>WooCommerce Settings</span>
                <a href={wpUrl + 'admin.php?page=wc-settings'} style={{ ...s.infoValue, color: '#4F46E5', textDecoration: 'none' }}>WC Settings →</a>
              </div>
            </div>

            {/* Language */}
            <div style={s.section}>
              <div style={s.title}>Language</div>
              <div style={{ ...s.row, borderBottom: 'none' }}>
                <div>
                  <div style={s.label}>Admin Panel Language</div>
                  <div style={s.hint}>Language of this panel. Automatic follows the language of your WordPress profile (Users → Profile). The texts your shoppers see follow the site language (Settings → General).</div>
                </div>
                <select
                  className="wsb-select wsb-select--auto"
                  value={settings.admin_language || 'auto'}
                  onChange={(e) => update('admin_language', e.target.value)}
                  style={{ minWidth: 170 }}
                  data-wsb-admin-language
                >
                  <option value="auto">Automatic</option>
                  <option value="en">English</option>
                  <option value="es">Español</option>
                </select>
              </div>
            </div>

            {/* Media */}
            <div style={s.section}>
              <div style={s.title}>Media</div>
              <div style={{ ...s.row, borderBottom: 'none' }}>
                <div>
                  <div style={s.label}>Enable SVG Uploads</div>
                  <div style={s.hint}>Allow SVG files in WordPress Media Library. Files are sanitized on upload to remove unsafe content.</div>
                </div>
                <Toggle checked={settings.enable_svg_upload} onChange={(v) => update('enable_svg_upload', v)} />
              </div>
            </div>

            {/* Analytics */}
            <div style={s.section}>
              <div style={s.title}>Analytics</div>
              <div style={s.row}>
                <div>
                  <div style={s.label}>Record Analytics</div>
                  <div style={s.hint}>
                    Counts impressions, clicks and conversions per module (see Analytics). The shopper's
                    browser sends one small request after the page has loaded, so it never slows the page
                    down and cached pages are counted too.
                  </div>
                </div>
                <Toggle checked={settings.analytics_enabled} onChange={(v) => update('analytics_enabled', v)} />
              </div>
              <div style={{ ...s.row, borderBottom: 'none' }}>
                <div>
                  <div style={s.label}>Data Retention</div>
                  <div style={s.hint}>Older records are deleted automatically each week.</div>
                </div>
                <select
                  className="wsb-select wsb-select--auto"
                  value={settings.analytics_retention_days}
                  onChange={(e) => update('analytics_retention_days', Number(e.target.value))}
                  style={{ minWidth: 130 }}
                >
                  <option value={30}>30 days</option>
                  <option value={90}>90 days</option>
                  <option value={180}>180 days</option>
                  <option value={365}>1 year</option>
                </select>
              </div>
            </div>

            {/* Import / Export */}
            <div style={s.section}>
              <div style={s.title}>Import / Export</div>
              <div style={s.hint}>Export all module configurations to a JSON file, or import from a previous export. Useful for migrating settings between sites.</div>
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
                  if (!confirm(__('Are you sure? This will reset ALL module configurations to defaults. This cannot be undone.'))) return;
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
