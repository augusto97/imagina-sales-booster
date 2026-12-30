import { LOCALE } from './format';

/** An amount with the store's own currency symbol, without decimals unless it is small. */
export function money(n) {
  const v = Number(n) || 0;
  const digits = v !== 0 && Math.abs(v) < 100 ? 2 : 0;
  return `${(window.wsbAdmin || {}).currSymbol || ''}${v.toLocaleString(LOCALE, { minimumFractionDigits: digits, maximumFractionDigits: digits })}`;
}
