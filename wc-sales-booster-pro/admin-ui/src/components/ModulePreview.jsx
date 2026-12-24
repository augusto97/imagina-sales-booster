import React, { useEffect, useRef, useState, useCallback } from 'react';
import { apiFetch } from '../utils/api';
import PreviewProductPicker from './PreviewProductPicker';
import { LineIcon } from './IconPicker';
import { tx } from '../i18n';

/**
 * Live preview of a module, rendered by its own PHP render().
 *
 * The markup arrives from the server and is injected into an iframe rather
 * than the admin document. That isolates styles in both directions: the
 * module's front-end CSS cannot bleed into the admin UI, and the admin's
 * reset cannot distort how the block will actually look on the storefront.
 */

const DEVICES = [
  { id: 'desktop', label: 'Desktop' },
  { id: 'mobile', label: 'Mobile' },
];

// Real widths, scaled down to fit the panel: blocks across the page need a
// page; the ones next to the photo live in a column of about 520px.
const WIDE = ['offer_bar', 'sticky_add_to_cart', 'recent_purchases', 'added_to_cart_popup', 'bought_together', 'personalized_recommendations', 'comparison_table', 'cart_addons', 'review_filters'];
const widthOf = (moduleId, device) => (device === 'mobile' ? 390 : WIDE.includes(moduleId) ? 1000 : 520);

const REASONS = {
  no_product: {
    title: 'No products yet',
    body: 'Add a product to your store to see this module previewed against real data.',
  },
  empty: {
    title: 'This module produced no output',
    body: 'The preview fills in sample data where a setting is empty, so this is unusual. It normally means a required option above still needs a value — check the settings, then refresh.',
  },
  no_renderer: {
    title: 'Module not loaded',
    body: 'The module files could not be loaded on the server. Reinstall the plugin zip and try again.',
  },
  error: {
    title: 'Preview failed',
    body: 'The server could not render the preview. The details below say why.',
  },
};

// Blocks that live in a fixed position on the storefront (top / bottom bar,
// floating popup): the preview gives them a page-sized stage to sit in.
// Blocks whose content does not depend on the product shown: no product picker.
const PRODUCT_INDEPENDENT = ['offer_bar'];

const FLOATING = ['offer_bar', 'sticky_add_to_cart', 'recent_purchases', 'added_to_cart_popup'];

export default function ModulePreview({ moduleId, config, productId, variationId, onSelect }) {
  const [state, setState] = useState({ loading: true, html: '', css: '', js: '', reason: '', detail: '', demo: false, product: null });
  const [device, setDevice] = useState('desktop');
  const [nothingShown, setNothingShown] = useState(false);
  const [large, setLarge] = useState(false);
  const [room, setRoom] = useState(0);
  const [height, setHeight] = useState(120);
  const stageRef = useRef(null);
  const frameRef = useRef(null);
  const timerRef = useRef(null);
  const reqRef = useRef(0);
  const renderRef = useRef(0);
  // Product:variation pairs whose block the module's own script hid in the
  // iframe; the server is asked to show the block with another one instead.
  const skipRef = useRef([]);

  const load = useCallback(async () => {
    const seq = ++reqRef.current;
    setState((s) => ({ ...s, loading: true }));
    try {
      const data = await apiFetch(`modules/${moduleId}/preview`, {
        method: 'POST',
        body: { ...config, preview_product_id: productId || 0, preview_variation_id: variationId || 0, preview_skip: skipRef.current },
      });
      if (seq !== reqRef.current) return; // a newer request already won
      setState({ loading: false, ...data });
    } catch (e) {
      if (seq !== reqRef.current) return;
      const status = e?.status ? `HTTP ${e.status}: ` : '';
      const hint = e?.status === 403 || e?.status === 401
        ? ' — your session may have expired (reload the page), or a security plugin / firewall is blocking requests to /wp-json/.'
        : (e?.status >= 500 ? ' — the server hit a PHP error; check the PHP error log for details.' : '');
      setState((s) => ({ ...s, loading: false, html: '', css: '', js: '', reason: 'error', detail: status + (e?.message || 'Request failed') + hint, demo: false }));
    }
  }, [moduleId, config, productId, variationId]);

  useEffect(() => {
    if (!stageRef.current || typeof ResizeObserver === 'undefined') return undefined;
    const ro = new ResizeObserver(([e]) => setRoom(Math.floor(e.contentRect.width)));
    ro.observe(stageRef.current);
    return () => ro.disconnect();
  }, []);

  useEffect(() => {
    if (!large) return undefined;
    const esc = (e) => { if (e.key === 'Escape') setLarge(false); };
    document.addEventListener('keydown', esc);
    return () => document.removeEventListener('keydown', esc);
  }, [large]);

  // Never so small that it cannot be read: a narrow panel shows a narrower
  // page instead, and "enlarge" shows the real one.
  const full = widthOf(moduleId, device);
  const width = room && !large ? Math.min(full, Math.max(360, Math.round(room / 0.72))) : full;
  const scale = room ? Math.min(1, room / width) : 1;

  // Debounced so dragging a colour picker does not fire a request per pixel.
  useEffect(() => {
    clearTimeout(timerRef.current);
    skipRef.current = [];
    timerRef.current = setTimeout(load, 400);
    return () => clearTimeout(timerRef.current);
  }, [load]);

  // Write the document into the iframe and size it to its content. The
  // module's own script runs inside it, as on the storefront; a variable
  // product also gets WooCommerce's variation form emulated (jQuery + the
  // "found_variation" event with the selected variation's data).
  useEffect(() => {
    const frame = frameRef.current;
    if (!frame || !state.html) return undefined;

    const doc = frame.contentDocument;
    if (!doc) return undefined;
    const floating = FLOATING.includes(moduleId) || /wsb-cb--floating/.test(state.html);

    doc.open();
    doc.write(`<!doctype html><html><head><meta charset="utf-8">
      <style>
        html,body{margin:0;padding:0;background:#fff;}
        body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;
             font-size:15px;line-height:1.5;color:#1f2937;padding:20px;${floating ? `min-height:${WIDE.includes(moduleId) ? 600 : 360}px;box-sizing:border-box;` : ''}}
        img{max-width:100%;height:auto;}
        .screen-reader-text{position:absolute!important;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap;}
        ${state.css}
      </style>
      ${state.jquery_url ? `<script src="${state.jquery_url}"><\/script>` : ''}
      </head><body>${state.html}${state.variation_event ? '<form class="variations_form cart" hidden></form>' : ''}</body></html>`);
    doc.close();

    const timers = [];
    setNothingShown(false);
    // document.open() keeps the same window, so "already ran" is tracked per
    // render, not on the window.
    const token = ++renderRef.current;
    let ran = false;
    const fit = () => {
      try {
        const h = doc.body?.scrollHeight || 0;
        setHeight(Math.min(Math.max(h + 8, floating ? (WIDE.includes(moduleId) ? 620 : 380) : 80), 1100));
      } catch { /* cross-document access can fail mid-write */ }
    };

    const run = () => {
      const win = frame.contentWindow;
      if (!win || ran || token !== renderRef.current) return; // once per render
      ran = true;
      try { win.sessionStorage.removeItem('wsb_rp_closed'); win.sessionStorage.removeItem('wsb_rp_shown'); } catch { /* storage may be blocked */ }
      // Recent purchases: show the first one right away, not after seconds.
      doc.querySelectorAll('[data-wsb-module="recent_purchases"][data-wsb-config]').forEach((el) => {
        try { const c = JSON.parse(el.getAttribute('data-wsb-config')); c.initialDelay = 300; c.maxPerSession = 99; el.setAttribute('data-wsb-config', JSON.stringify(c)); } catch { /* keep as is */ }
      });
      if (state.js) {
        try {
          const el = doc.createElement('script');
          el.textContent = state.js;
          doc.body.appendChild(el);
        } catch { /* a preview script failing must never break the editor */ }
      }
      // A shopper choosing the variation.
      if (state.variation_event && win.jQuery) {
        try { win.jQuery(doc.querySelector('form.variations_form')).trigger('found_variation', [state.variation_event]); } catch { /* ignore */ }
      }
      // Sticky bar: shown once the shopper scrolls past the buy button.
      doc.querySelectorAll('.wsb-satc').forEach((el) => { el.classList.add('wsb-satc--visible'); el.removeAttribute('inert'); el.setAttribute('aria-hidden', 'false'); });
      // Added-to-cart popup: open it as after adding this product.
      if (state.added_item) {
        timers.push(setTimeout(() => {
          try { doc.dispatchEvent(new win.CustomEvent('wsb:items-added', { detail: { items: [state.added_item], summary: { count: 1, subtotal: state.added_item.price || '' } } })); } catch { /* ignore */ }
        }, 150));
      }
      fit();
      timers.push(setTimeout(fit, 400), setTimeout(fit, 1200));
      // Rendered but hidden for this product / variation (as the storefront
      // would): say so instead of showing an empty box.
      timers.push(setTimeout(() => {
        if (token !== renderRef.current) return;
        try {
          const visible = [...doc.querySelectorAll('[data-wsb-module]')].some((el) => {
            const r = el.getBoundingClientRect();
            const cs = win.getComputedStyle(el);
            return r.width > 10 && r.height > 8 && cs.display !== 'none' && cs.visibility !== 'hidden' && !el.hidden;
          });
          if (!visible && state.product && skipRef.current.length < 6) {
            skipRef.current = [...skipRef.current, `${state.product.id}:${state.variation ? state.variation.id : 0}`];
            load();
            return;
          }
          setNothingShown(!visible);
        } catch { setNothingShown(false); }
      }, 1300));
    };

    // External jQuery must finish loading before the module script runs.
    if (state.jquery_url && !frame.contentWindow.jQuery) {
      frame.addEventListener('load', run, { once: true });
      timers.push(setTimeout(run, 2500)); // fallback if the load event is missed
    } else {
      run();
    }
    return () => timers.forEach(clearTimeout);
  }, [state.html, state.css, state.js, state.variation_event, state.jquery_url, state.added_item, device, moduleId]); // eslint-disable-line react-hooks/exhaustive-deps

  const reason = state.reason ? REASONS[state.reason] || REASONS.error : null;
  const productBound = !PRODUCT_INDEPENDENT.includes(moduleId);

  return (
    <div className={`wsb-preview${large ? ' wsb-preview--large' : ''}`}>
      {onSelect && productBound && (
        <PreviewProductPicker
          product={state.product}
          variation={state.variation}
          selectedVariation={variationId || 0}
          onChange={onSelect}
        />
      )}
      <div className="wsb-preview__bar">
        {!state.demo && <span className="wsb-preview__title">Preview</span>}
        {state.demo && (
          <span
            className="wsb-preview__demo-badge"
            title="Some values are filled in with sample data so you can see the block. Anything you configure yourself is used instead."
          >
            Sample data
          </span>
        )}

        <div className="wsb-preview__devices">
          {DEVICES.map((d) => (
            <button
              key={d.id}
              type="button"
              className={`wsb-preview__device${device === d.id ? ' is-active' : ''}`}
              onClick={() => setDevice(d.id)}
            >
              {d.label}
            </button>
          ))}
        </div>

        <button type="button" className="wsb-preview__refresh" onClick={() => setLarge(!large)} title={large ? 'Close' : 'Enlarge preview'} aria-label={large ? 'Close' : 'Enlarge preview'} data-wsb-preview-large>
          <LineIcon name={large ? 'close' : 'expand'} size={15} />
        </button>
        <button type="button" className="wsb-preview__refresh" onClick={load} title="Refresh preview">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
            <polyline points="23 4 23 10 17 10" />
            <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10" />
          </svg>
        </button>
      </div>

      {!productBound && (
        <div className="wsb-preview__foot" data-wsb-preview-global>
          This block is the same on every page, so the preview does not need a product.
        </div>
      )}

      <div className="wsb-preview__stage">
       <div ref={stageRef} style={{ flex: 1, minWidth: 0 }}>
        <div className="wsb-preview__frame-wrap" style={reason ? undefined : { width: width * scale, height: nothingShown ? undefined : height * scale, margin: '0 auto' }}>
          {reason ? (
            <div className="wsb-preview__empty">
              <div className="wsb-preview__empty-title">{reason.title}</div>
              <p className="wsb-preview__empty-body">{reason.body}</p>
              {state.detail && <code className="wsb-preview__detail">{state.detail}</code>}
            </div>
          ) : (
            <iframe
              ref={frameRef}
              className="wsb-preview__frame"
              style={{ width, height, transform: `scale(${scale})`, transformOrigin: '0 0' }}
              title="Module preview"
              sandbox="allow-scripts allow-same-origin"
            />
          )}
          {nothingShown && !reason && !state.loading && (
            <div className="wsb-preview__empty" data-wsb-preview-nothing>
              <div className="wsb-preview__empty-title">{state.variation ? 'Hidden for this variation' : 'Hidden for this product'}</div>
              <p className="wsb-preview__empty-body">
                {tx('On the storefront this block stays hidden for {item} (for example: out of stock, stock above the threshold, no sale running). Choose another product or variation above, or "Automatic" to let the preview pick one that shows it.', { item: <strong>{state.product && state.product.name}{state.variation ? ` – ${state.variation.label}` : ''}</strong> })}
              </p>
            </div>
          )}
          {state.loading && <div className="wsb-preview__loading">Updating…</div>}
        </div>
       </div>
      </div>

      {productBound && !state.loading && !reason && <PreviewNote state={state} />}
    </div>
  );
}

const name = (s) => <strong>{s}</strong>;

/**
 * What the preview is showing and why: the preview always shows the block,
 * so when the chosen product / variation would not show it on the storefront
 * it says so, and which one (or which sample values) it used instead.
 */
function PreviewNote({ state }) {
  const p = state.product && state.product.name;
  const v = state.variation && state.variation.label;
  const shown = name(v ? `${p} – ${v}` : p);
  let text = null;
  if (state.fallback === 'variation' && state.asked) {
    text = state.asked.variation
      ? tx('{asked} would not show this block on the storefront (it does not meet its conditions — e.g. no sale, stock above the threshold, in stock). Showing it with {variation} selected instead.', { asked: name(`${state.asked.product} – ${state.asked.variation}`), variation: name(v) })
      : tx('With no size / colour chosen yet, this block appears once the shopper picks a variation. Showing it with {variation} selected.', { variation: name(v) });
  } else if (state.fallback === 'product' && state.asked) {
    text = tx('{asked} would not show this block on the storefront (it does not meet its conditions). Showing it on {shown} instead.', { asked: name(state.asked.variation ? `${state.asked.product} – ${state.asked.variation}` : state.asked.product), shown });
  } else if (state.storefront_hidden) {
    text = tx('On the storefront this block would not appear for {shown} right now — its conditions are not met (no sale, stock, dates…) or a required setting above is still empty. The preview fills in sample values so you can see how it will look.', { shown });
  } else if (v) {
    text = tx('Showing {product} with {variation} selected, as a shopper would after choosing it.', { product: name(p), variation: name(v) });
  }
  return text ? <div className="wsb-preview__foot" data-wsb-preview-note={state.fallback || (state.storefront_hidden ? 'hidden' : 'ok')}>{text}</div> : null;
}
