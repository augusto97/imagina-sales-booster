const cfg = (typeof window !== 'undefined' && window.wsbAdmin) || {};

/** Locale of the store (es_CO → es-CO): its decimal mark and date order. */
export const LOCALE = (() => {
  const l = String(cfg.locale || '').split('_').slice(0, 2).join('-');
  try { return Intl.NumberFormat.supportedLocalesOf(l)[0]; } catch { return undefined; }
})();

export const number = (n, opts) => new Intl.NumberFormat(LOCALE, opts).format(n || 0);

export const percent = (n, digits) => `${number(n, { minimumFractionDigits: digits, maximumFractionDigits: digits })}%`;

/** "2026-12-30", "2026-12-30T18:00" or "2026-12-30 18:00:00" as the store writes dates. The value is shown as it is, never moved to another time zone. */
export function date(value) {
  const m = String(value || '').match(/^(\d{4})-(\d\d)-(\d\d)(?:[T ](\d\d):(\d\d))?/);
  if (!m) return value || '—';
  const d = new Date(+m[1], m[2] - 1, +m[3], +(m[4] || 0), +(m[5] || 0));
  const opts = { day: '2-digit', month: '2-digit', year: 'numeric' };
  return d.toLocaleString(LOCALE, m[4] ? { ...opts, hour: '2-digit', minute: '2-digit' } : opts);
}
