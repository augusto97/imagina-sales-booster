/**
 * Minify the shop's CSS/JS: every module's frontend.css / frontend.js and
 * core.js get a .min file next to them, which is what visitors download.
 *
 * Part of `npm run build`. Run it after touching any of those files: the
 * plugin serves the .min version unless SCRIPT_DEBUG is on.
 */
import { readdirSync, existsSync, readFileSync, writeFileSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';
import { transform } from 'esbuild';

const root = join(dirname(fileURLToPath(import.meta.url)), '..', '..');
const modules = join(root, 'includes', 'modules');
const files = readdirSync(modules)
  .flatMap((m) => [join(modules, m, 'frontend.css'), join(modules, m, 'frontend.js')])
  .concat(
    join(root, 'assets', 'frontend', 'js', 'core.js'),
    join(root, 'assets', 'frontend', 'js', 'picker.js'),
    join(root, 'assets', 'frontend', 'css', 'ui.css'),
  )
  .filter(existsSync);

let before = 0;
let after = 0;
for (const file of files) {
  const css = file.endsWith('.css');
  const code = readFileSync(file, 'utf8');
  const out = await transform(code, {
    loader: css ? 'css' : 'js',
    minify: true,
    charset: 'utf8',
    legalComments: 'none',
    target: css ? ['chrome87', 'edge88', 'firefox78', 'safari14'] : ['es2017'],
  });
  before += Buffer.byteLength(code);
  after += Buffer.byteLength(out.code);
  writeFileSync(file.replace(/\.(css|js)$/, '.min.$1'), out.code);
}
console.log(`minify-frontend: ${files.length} files, ${(before / 1024).toFixed(0)} KB -> ${(after / 1024).toFixed(0)} KB`);
