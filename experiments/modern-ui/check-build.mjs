import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';

const dist = new URL('./dist/', import.meta.url);
const manifest = JSON.parse(await readFile(new URL('.vite/manifest.json', dist), 'utf8'));
const entry = manifest['index.html'];
assert.ok(entry?.isEntry && entry.file?.endsWith('.js'), 'Expected isolated JS entry');
assert.ok(entry.css?.length, 'Expected isolated CSS outputs');
const html = await readFile(new URL('index.html', dist), 'utf8');
assert.ok(html.includes('src="./' + entry.file + '"'), 'Expected HTML to reference the JS entry');
await readFile(new URL(entry.file, dist));
const styles = await Promise.all(entry.css.map(async file => {
    assert.ok(html.includes('href="./' + file + '"'), 'Expected HTML to reference entry CSS');
    return readFile(new URL(file, dist), 'utf8');
}));
assert.ok(styles.some(style => style.includes('tw\\:bg-indigo-600')), 'Expected prefixed Tailwind utility');
assert.ok(!html.includes('/src/app.js'));
console.log('Modern UI isolated build verified');
