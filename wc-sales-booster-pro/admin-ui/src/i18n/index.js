/**
 * Admin UI translations.
 *
 * The app is written in English; when the admin language is Spanish every
 * visible string is looked up in es.json. The custom JSX runtime
 * (./jsx-runtime.js) runs each text child and text-like prop (placeholder,
 * title, aria-label, alt, label) through __(), so components need no
 * changes. Sentences built around values use tx(), which keeps the whole
 * sentence translatable: tx('Showing {p} with {v}', { p: <b>…</b>, v: … }).
 */
import React from 'react';
import ES from './es.json';

const cfg = (typeof window !== 'undefined' && window.wsbAdmin) || {};
export const LANG = cfg.language === 'es' ? 'es' : 'en';

const DICT = LANG === 'es' ? ES.strings : null;
const PATTERNS = LANG === 'es'
  ? Object.entries(ES.patterns).map(([from, to]) => {
      const names = [];
      const src = from.replace(/[.*+?^$()|[\]\\]/g, '\\$&').replace(/\\?\{(\w+)\\?\}/g, (m, n) => { names.push(n); return '([\\s\\S]+?)'; });
      return { re: new RegExp(`^${src}$`), names, to };
    })
  : [];
const cache = new Map();

/** Translate one string (whitespace around it is kept). */
export function __(s) {
  if (!DICT || typeof s !== 'string' || !s.trim()) return s;
  if (cache.has(s)) return cache.get(s);
  const m = s.match(/^(\s*)([\s\S]*?)(\s*)$/);
  const key = m[2].replace(/\s+/g, ' ');
  let out = DICT[key];
  if (out === undefined) {
    for (const p of PATTERNS) {
      const r = key.match(p.re);
      if (r) {
        out = p.to.replace(/\{(\w+)\}/g, (x, n) => { const i = p.names.indexOf(n); return i < 0 ? x : __(r[i + 1]); });
        break;
      }
    }
  }
  const res = out === undefined ? s : m[1] + out + m[3];
  if (cache.size < 5000) cache.set(s, res);
  return res;
}

/** Translate a sentence and drop values (text or elements) into it. */
export function tx(template, vars = {}) {
  const parts = __(template).split(/\{(\w+)\}/);
  return React.createElement(React.Fragment, null, ...parts.map((p, i) => {
    if (i % 2 === 0) return p;
    const v = vars[p];
    return v === undefined ? `{${p}}` : React.isValidElement(v) ? React.cloneElement(v, { key: i }) : String(v);
  }));
}

/** Same as tx() for plain strings (toasts, confirm dialogs…). */
export function ts(template, vars = {}) {
  return __(template).replace(/\{(\w+)\}/g, (m, n) => (vars[n] === undefined ? m : String(vars[n])));
}

export const translating = !!DICT;
