import React, { useEffect, useRef, useState, useCallback } from 'react';
import { apiFetch } from '../utils/api';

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
    title: 'No preview available',
    body: 'This module has no visual output of its own.',
  },
  error: {
    title: 'Preview failed',
    body: 'The module raised an error while rendering. The details are shown below.',
  },
};

export default function ModulePreview({ moduleId, config, productId, onPickProduct }) {
  const [state, setState] = useState({ loading: true, html: '', css: '', js: '', reason: '', detail: '', demo: false, product: null });
  const [device, setDevice] = useState('desktop');
  const frameRef = useRef(null);
  const timerRef = useRef(null);
  const reqRef = useRef(0);

  const load = useCallback(async () => {
    const seq = ++reqRef.current;
    setState((s) => ({ ...s, loading: true }));
    try {
      const data = await apiFetch(`modules/${moduleId}/preview`, {
        method: 'POST',
        body: { ...config, preview_product_id: productId || 0 },
      });
      if (seq !== reqRef.current) return; // a newer request already won
      setState({ loading: false, ...data });
    } catch (e) {
      if (seq !== reqRef.current) return;
      setState({ loading: false, html: '', css: '', js: '', reason: 'error', detail: e?.message || 'Request failed', demo: false, product: null });
    }
  }, [moduleId, config, productId]);

  // Debounced so dragging a colour picker does not fire a request per pixel.
  useEffect(() => {
    clearTimeout(timerRef.current);
    timerRef.current = setTimeout(load, 400);
    return () => clearTimeout(timerRef.current);
  }, [load]);

  // Write the document into the iframe and size it to its content.
  useEffect(() => {
    const frame = frameRef.current;
    if (!frame || !state.html) return;

    const doc = frame.contentDocument;
    if (!doc) return;

    doc.open();
    doc.write(`<!doctype html><html><head><meta charset="utf-8">
      <style>
        html,body{margin:0;padding:0;background:#fff;}
        body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;
             font-size:15px;line-height:1.5;color:#1f2937;padding:20px;}
        img{max-width:100%;height:auto;}
        ${state.css}
      </style></head><body>${state.html}</body></html>`);
    doc.close();

    // Module scripts expect a DOM that already exists.
    if (state.js) {
      try {
        const el = doc.createElement('script');
        el.textContent = state.js;
        doc.body.appendChild(el);
      } catch {
        /* a preview script failing must never break the editor */
      }
    }

    const fit = () => {
      try {
        const h = doc.body?.scrollHeight || 0;
        frame.style.height = Math.min(Math.max(h + 8, 80), 700) + 'px';
      } catch { /* cross-document access can fail mid-write */ }
    };
    fit();
    const t1 = setTimeout(fit, 250);
    const t2 = setTimeout(fit, 900);
    return () => { clearTimeout(t1); clearTimeout(t2); };
  }, [state.html, state.css, state.js, device]);

  const reason = state.reason ? REASONS[state.reason] || REASONS.error : null;

  return (
    <div className="wsb-preview">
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
          {state.loading && <div className="wsb-preview__loading">Updating…</div>}
        </div>
      </div>

      {state.product && (
        <div className="wsb-preview__foot">
          Previewing with <strong>{state.product.name}</strong>
          {onPickProduct && (
            <button type="button" className="wsb-preview__change" onClick={onPickProduct}>
              Change product
            </button>
          )}
        </div>
      )}
    </div>
  );
}
