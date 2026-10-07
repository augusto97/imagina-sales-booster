import React, { useEffect, useRef, useState, useCallback } from 'react';
import { apiFetch } from '../utils/api';
import PreviewProductPicker from './PreviewProductPicker';

/**
 * Live preview of a module, rendered by its own PHP render().
 *
 * The markup arrives from the server and is injected into an iframe rather
 * than the admin document. That isolates styles in both directions: the
 * module's front-end CSS cannot bleed into the admin UI, and the admin's
 * reset cannot distort how the block will actually look on the storefront.
 */

const DEVICES = [
  { id: 'desktop', label: 'Desktop', width: '100%' },
  { id: 'mobile', label: 'Mobile', width: '390px' },
];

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
  const frameRef = useRef(null);
  const timerRef = useRef(null);
  const reqRef = useRef(0);
  const renderRef = useRef(0);

  const load = useCallback(async () => {
    const seq = ++reqRef.current;
    setState((s) => ({ ...s, loading: true }));
    try {
      const data = await apiFetch(`modules/${moduleId}/preview`, {
        method: 'POST',
        body: { ...config, preview_product_id: productId || 0, preview_variation_id: variationId || 0 },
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

  // Debounced so dragging a colour picker does not fire a request per pixel.
  useEffect(() => {
    clearTimeout(timerRef.current);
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
             font-size:15px;line-height:1.5;color:#1f2937;padding:20px;${floating ? 'min-height:360px;box-sizing:border-box;' : ''}}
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
        frame.style.height = Math.min(Math.max(h + 8, floating ? 380 : 80), 760) + 'px';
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
        try {
          const visible = [...doc.querySelectorAll('[data-wsb-module]')].some((el) => {
            const r = el.getBoundingClientRect();
            const cs = win.getComputedStyle(el);
            return r.width > 10 && r.height > 8 && cs.display !== 'none' && cs.visibility !== 'hidden' && !el.hidden;
          });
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
  }, [state.html, state.css, state.js, state.variation_event, state.jquery_url, state.added_item, device, moduleId]);

  const reason = state.reason ? REASONS[state.reason] || REASONS.error : null;
  const productBound = !PRODUCT_INDEPENDENT.includes(moduleId);

  return (
    <div className="wsb-preview">
      {onSelect && productBound && (
        <PreviewProductPicker
          product={state.product}
          variation={state.variation}
          selectedVariation={variationId || 0}
          onChange={onSelect}
        />
      )}
      <div className="wsb-preview__bar">
        <span className="wsb-preview__title">Live preview</span>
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
        <div className="wsb-preview__frame-wrap" style={{ width: DEVICES.find((d) => d.id === device).width }}>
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
              title="Module preview"
              sandbox="allow-scripts allow-same-origin"
            />
          )}
          {nothingShown && !reason && !state.loading && (
            <div className="wsb-preview__empty" data-wsb-preview-nothing>
              <div className="wsb-preview__empty-title">Hidden for this {state.variation ? 'variation' : 'product'}</div>
              <p className="wsb-preview__empty-body">
                On the storefront this block stays hidden for {state.variation ? <strong>{state.product && state.product.name} – {state.variation.label}</strong> : <strong>{state.product && state.product.name}</strong>} (for example: out of stock, stock above the threshold, no sale running).
                Choose another {state.variation ? 'variation' : 'product'} above, or "Automatic" to let the preview pick one that shows it.
              </p>
            </div>
          )}
          {state.loading && <div className="wsb-preview__loading">Updating…</div>}
        </div>
      </div>

      {productBound && !state.loading && state.product && state.product.type === 'variable' && !state.variation && (
        <div className="wsb-preview__foot">
          No variation selected: blocks that depend on the chosen size / colour (stock, back in stock, the variation's savings…) stay hidden until the shopper picks one — choose a variation above to see them.
        </div>
      )}
      {productBound && state.variation && (
        <div className="wsb-preview__foot">
          Showing <strong>{state.product && state.product.name}</strong> with <strong>{state.variation.label}</strong> selected, as a shopper would after choosing it.
        </div>
      )}
    </div>
  );
}
