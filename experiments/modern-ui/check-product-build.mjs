import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';

const output = new URL('../../public/build-modern/', import.meta.url);
const manifest = JSON.parse(await readFile(new URL('manifest.json', output), 'utf8'));
const entry = manifest['src/app.js'];
assert.ok(entry?.isEntry && entry.file && entry.css?.length, 'Missing Laravel manifest entry');
assert.ok(entry.file.startsWith('assets/'));
await readFile(new URL(entry.file, output));
const styles = (await Promise.all(entry.css.map(file => readFile(new URL(file, output), 'utf8')))).join('\n');
assert.ok(styles.includes('tw\\:bg-emerald-600'), 'Blade-only Tailwind class was not compiled');
assert.ok(styles.includes('.modern-shell'));
for (const marker of ['--ui-primary', '.ui-button', '.ui-control', '.ui-pagination', 'data-theme', '.ui-admin-shell', '.ui-admin-sidebar', '.ui-admin-breadcrumbs', '.modern-public', '.ui-public-container', '.ui-public-header', '.ui-public-footer', '.ui-public-filters']) {
    assert.ok(styles.includes(marker), `Missing shared design system CSS: ${marker}`);
}
console.log('Laravel manifest and Blade-scanned CSS verified');

// Optional toolkit entry points are built, but must never become eager app dependencies.
for (const name of ['src/atorit-icons.js', 'src/atorit-charts.js']) {
    assert.ok(manifest[name]?.isEntry, 'Missing toolkit entry: ' + name);
    await readFile(new URL(manifest[name].file, output));
    assert.ok(!(entry.imports ?? []).includes(name), 'Toolkit loaded eagerly: ' + name);
}
assert.ok(manifest['src/atorit-charts.js'].dynamicImports?.length, 'Charts must load dynamically');
for (const key of manifest['src/atorit-charts.js'].dynamicImports) {
    assert.ok(manifest[key]?.file, 'Missing lazy chart asset');
    await readFile(new URL(manifest[key].file, output));
}
