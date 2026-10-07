import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import { resolve } from 'path';

export default defineConfig({
  // Visible text goes through the translation runtime (src/i18n).
  plugins: [react({ jsxImportSource: 'wsb-i18n' })],
  resolve: {
    alias: {
      'wsb-i18n/jsx-runtime': resolve(__dirname, 'src/i18n/jsx-runtime.js'),
      'wsb-i18n/jsx-dev-runtime': resolve(__dirname, 'src/i18n/jsx-dev-runtime.js'),
    },
  },
  build: {
    outDir: 'build',
    emptyOutDir: true,
    rollupOptions: {
      input: resolve(__dirname, 'src/index.jsx'),
      output: {
        // IIFE is required, not cosmetic. Without a wrapper Rollup emits
        // top-level declarations that land on `window`, and the minifier is
        // free to name one of them `wp` — which overwrites WordPress's own
        // `wp` namespace and breaks core scripts (svg-painter, the media
        // modal, the colour picker) on this admin page.
        format: 'iife',
        entryFileNames: 'admin.js',
        assetFileNames: (assetInfo) => {
          if (assetInfo.name && assetInfo.name.endsWith('.css')) {
            return 'admin.css';
          }
          return 'assets/[name]-[hash][extname]';
        },
        manualChunks: undefined,
      },
    },
    cssCodeSplit: false,
  },
  define: {
    'process.env.NODE_ENV': JSON.stringify('production'),
  },
});
