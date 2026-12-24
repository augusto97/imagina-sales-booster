import React, { useState, useEffect } from 'react';
import PageHeader from '../components/Layout/PageHeader';
import ContentArea from '../components/Layout/ContentArea';
import Toggle from '../components/Toggle';
import ColorField from '../components/ColorField';
import { useToast } from '../hooks/useToast';
import { apiFetch } from '../utils/api';
import { useModules } from '../hooks/useModules';
import { __, LANG } from '../i18n';

const s = {
  section: { background: '#fff', border: '1px solid #E5E7EB', borderRadius: 12, padding: 24, marginBottom: 20, maxWidth: 820 },
  title: { fontSize: 15, fontWeight: 600, color: '#111827', marginBottom: 16 },
  row: { display: 'flex', alignItems: 'center', justifyContent: 'space-between', padding: '12px 0', borderBottom: '1px solid #F3F4F6' },
  label: { fontSize: 13, fontWeight: 500, color: '#374151' },
  hint: { fontSize: 12, color: '#596070', marginTop: 2 },
  info: { background: '#F9FAFB', border: '1px solid #E5E7EB', borderRadius: 12, padding: "16px 20px", maxWidth: 820, marginBottom: 20 },
  infoRow: { display: 'flex', justifyContent: 'space-between', padding: '6px 0', fontSize: 13 },
  infoLabel: { color: '#596070' },
  infoValue: { color: '#111827', fontWeight: 500 },
};

const defaultSettings = {
  enable_svg_upload: false,
  analytics_enabled: true,
  analytics_retention_days: 90,
  admin_language: 'auto',
  brand_color: window.wsbAdmin?.brand?.accent || '#111827',
  corners: 'soft',
};

const CORNERS = [
  { value: 'square', label: 'Straight', px: 0 },
  { value: 'soft', label: 'Soft', px: 10 },
  { value: 'round', label: 'Rounded', px: 18 },
];

/** White or dark text, whichever reads better on a colour. */
const readable = (hex) => {
  const c = [1, 3, 5].map((i) => parseInt((hex || '#111827').slice(i, i + 2), 16) / 255).map((v) => (v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4));
  const l = 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
  return 1.05 / (l + 0.05) >= 4.5 ? '#FFFFFF' : '#111827';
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
      const lang = settings.admin_language === 'auto' ? null : settings.admin_language;
      // The panel language and the store style (default of every colour field) are read on load.
      const restyled = settings.brand_color !== window.wsbAdmin?.brand?.accent || (CORNERS.find((c) => c.value === settings.corners) || CORNERS[1]).px !== window.wsbAdmin?.brand?.radius;
      if (restyled || (lang || window.wsbAdmin?.autoLanguage) !== window.wsbAdmin?.language) setTimeout(() => window.location.reload(), 600);
    } catch {
      addToast('Failed to save', 'error');
    } finally { setSaving(false); }
  };

  const update = (key, value) => setSettings((prev) => ({ ...prev, [key]: value }));

  const demoColor = /^#[0-9a-f]{6}$/i.test(settings.brand_color) ? settings.brand_color : '#111827';
  const demoRadius = (CORNERS.find((c) => c.value === settings.corners) || CORNERS[1]).px;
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
          <div style={{ textAlign: 'center', padding: 60, color: '#596070' }}>Loading...</div>
        ) : (
          <>
            {/* Store style */}
            <div style={s.section}>
              <div style={s.title}>Store Style</div>
              <div style={{ ...s.hint, marginTop: -10, marginBottom: 18 }}>The colour and corners every module uses unless you change them in its Design tab. Pick the ones of your store and all the blocks will look like part of it.</div>
              <div className="wsb-style">
                <div>
                  <label style={{ ...s.label, display: 'block', marginBottom: 8 }} htmlFor="wsb-brand">Main Colour</label>
                  <ColorField id="wsb-brand" label="Main Colour" value={settings.brand_color} onChange={(v) => update('brand_color', v)} />
                  <div style={s.hint}>Buttons and chosen options. The colours of your theme are next to it.</div>
                  <div style={{ ...s.label, margin: '20px 0 8px' }} id="wsb-corners">Corners</div>
                  <div className="wsb-style__corners" role="group" aria-labelledby="wsb-corners">
                    {CORNERS.map((c) => (
                      <button key={c.value} type="button" aria-pressed={settings.corners === c.value} onClick={() => update('corners', c.value)}>
                        <i style={{ borderRadius: Math.min(c.px, 14) }} />
                        <span>{__(c.label)}</span>
                      </button>
                    ))}
                  </div>
                </div>
                <div className="wsb-style__demo" aria-hidden="true" style={{ borderRadius: demoRadius }}>
                  <div style={{ fontSize: 13, marginBottom: 8 }}><strong>{LANG === 'es' ? 'Talla' : 'Size'}</strong>: M</div>
                  <div style={{ display: 'flex', gap: 8, marginBottom: 16 }}>
                    {['S', 'M', 'L'].map((z) => (
                      <span key={z} style={{ width: 42, height: 38, display: 'grid', placeItems: 'center', fontSize: 13, fontWeight: 500, borderRadius: demoRadius, border: '1px solid ' + (z === 'M' ? demoColor : '#C9CDD4'), background: z === 'M' ? demoColor : '#fff', color: z === 'M' ? readable(demoColor) : '#111827' }}>{z}</span>
                    ))}
                  </div>
                  <div style={{ padding: '12px 10px', textAlign: 'center', fontSize: 14, fontWeight: 600, borderRadius: demoRadius, background: demoColor, color: readable(demoColor) }}>{__('Add to Cart')}</div>
                </div>
              </div>
            </div>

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
                  aria-label="Admin Panel Language"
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

            {/* Performance */}
            <div style={s.section}>
              <div style={s.title}>Performance</div>
              <div style={{ ...s.row, borderBottom: 'none' }}>
                <div>
                  <div style={s.label}>Combine Files</div>
                  <div style={s.hint}>Loads the styles and scripts of all the blocks on a page as one file each, instead of two per block. Turn it off only if another optimization plugin causes conflicts.</div>
                </div>
                <Toggle aria-label="Combine Files" checked={settings.combine_files ?? true} onChange={(v) => update('combine_files', v)} />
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
                <Toggle aria-label="Enable SVG Uploads" checked={settings.enable_svg_upload} onChange={(v) => update('enable_svg_upload', v)} />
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
                <Toggle aria-label="Record Analytics" checked={settings.analytics_enabled} onChange={(v) => update('analytics_enabled', v)} />
              </div>
              <div style={{ ...s.row, borderBottom: 'none' }}>
                <div>
                  <div style={s.label}>Data Retention</div>
                  <div style={s.hint}>Older records are deleted automatically each week.</div>
                </div>
                <select
                  className="wsb-select wsb-select--auto"
                  aria-label="Data Retention"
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
