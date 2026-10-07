// JSX runtime that translates visible text (see ./index.js).
import * as R from 'react/jsx-runtime';
import { __, translating } from './index';

const TEXT_PROPS = ['placeholder', 'title', 'aria-label', 'alt', 'label'];

function tr(props) {
  if (!translating || !props) return props;
  let out = props;
  const c = props.children;
  if (typeof c === 'string') {
    const t = __(c);
    if (t !== c) out = { ...out, children: t };
  } else if (Array.isArray(c)) {
    let changed = false;
    const next = c.map((x) => {
      if (typeof x !== 'string') return x;
      const t = __(x);
      if (t !== x) changed = true;
      return t;
    });
    if (changed) out = { ...out, children: next };
  }
  for (const p of TEXT_PROPS) {
    const v = props[p];
    if (typeof v === 'string') {
      const t = __(v);
      if (t !== v) out = out === props ? { ...props, [p]: t } : Object.assign(out, { [p]: t });
    }
  }
  return out;
}

export const Fragment = R.Fragment;
export function jsx(type, props, key) { return R.jsx(type, tr(props), key); }
export function jsxs(type, props, key) { return R.jsxs(type, tr(props), key); }
export function jsxDEV(type, props, key) { return R.jsx(type, tr(props), key); }
