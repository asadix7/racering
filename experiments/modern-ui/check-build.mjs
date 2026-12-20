import assert from 'node:assert/strict';
import { readFile, readdir } from 'node:fs/promises';

const files = await readdir(new URL('./dist/assets/', import.meta.url));
const css = files.find(name => name.endsWith('.css'));
const js = files.find(name => name.endsWith('.js'));
assert.ok(css && js, 'Expected isolated CSS and JS outputs');
const styles = await readFile(new URL('./dist/assets/' + css, import.meta.url), 'utf8');
assert.ok(styles.includes('tw\\:bg-indigo-600'), 'Expected prefixed Tailwind utility');
const html = await readFile(new URL('./dist/index.html', import.meta.url), 'utf8');
assert.ok(html.includes('./assets/' + js));
assert.ok(!html.includes('/src/app.js'));
console.log('Modern UI isolated build verified');
