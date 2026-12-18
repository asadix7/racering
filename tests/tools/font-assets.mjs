#!/usr/bin/env node
import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const sources = [
    ['resources/css/font.css', 'public/assets/css'],
    ['resources/sass/chats.scss', 'public/assets/css'],
    ['public/assets/css/style.css', 'public/assets/css'],
    ['public/assets/vendor/vazirmatn/Vazirmatn-font-face.css', 'public/assets/vendor/vazirmatn'],
    ['public/assets/vendor/bootstrap-icons/bootstrap-icons.min.css', 'public/assets/vendor/bootstrap-icons'],
    ['public/assets/vendor/fontawesome/css/all.min.css', 'public/assets/vendor/fontawesome/css'],
];
const seen = new Set();
const counts = new Map();
const yekan = /font-family\s*:\s*["']?(?:YekanBakh|Yekan Bakh FaNum VF)["']?\s*;/i;
function verify(url, directory) {
    const clean = decodeURIComponent(url.split(/[?#]/)[0]);
    if (/^(?:data:|https?:|\/\/)/i.test(clean)) return;
    const filename = path.resolve(root, directory, clean);
    assert.ok(filename.startsWith(path.join(root, 'public') + path.sep), 'Font outside public: ' + filename);
    if (seen.has(filename)) return;
    const bytes = fs.readFileSync(filename);
    const ext = path.extname(filename).toLowerCase();
    const magic = bytes.subarray(0, 4).toString('ascii');
    if (ext === '.woff2' || ext === '.woff') {
        assert.equal(magic, ext === '.woff2' ? 'wOF2' : 'wOFF', 'Invalid font signature: ' + filename);
        assert.equal(bytes.readUInt32BE(8), bytes.length, 'Invalid font length: ' + filename);
    } else if (ext === '.ttf' || ext === '.otf') {
        assert.ok(bytes.subarray(0, 4).equals(Buffer.from([0,1,0,0])) || magic === 'OTTO', 'Invalid sfnt signature: ' + filename);
        const tables = bytes.readUInt16BE(4);
        assert.ok(tables > 0 && 12 + tables * 16 <= bytes.length, 'Invalid table directory: ' + filename);
        for (let i = 0; i < tables; i++) {
            const offset = bytes.readUInt32BE(12 + i * 16 + 8);
            const length = bytes.readUInt32BE(12 + i * 16 + 12);
            assert.ok(offset + length <= bytes.length, 'Truncated font table: ' + filename);
        }
    }
    seen.add(filename);
}
for (const [source, directory] of sources) {
    let count = 0;
    for (const [, body] of read(source).matchAll(/@font-face\s*\{([^}]+)\}/gi)) {
        const urls = [...body.matchAll(/url\(\s*(?:"([^"]+)"|'([^']+)'|([^)]*))\s*\)/gi)].map(m => (m[1] || m[2] || m[3]).trim());
        if (yekan.test(body)) {
            count++;
            assert.match(body, /font-display\s*:\s*swap/i, source);
            assert.ok(urls.length && urls.every(url => /\.ttf\?v=3$/.test(url)), source + ': stale Yekan URL');
        }
        for (const url of urls) verify(url, directory);
    }
    counts.set(source, count);
}
assert.equal(counts.get('resources/css/font.css'), 19);
assert.equal(counts.get('resources/sass/chats.scss'), 0);
assert.equal(counts.get('public/assets/css/style.css'), 19);
const layout = read('resources/views/frontend/layouts/helmet.blade.php');
assert.match(layout, /rel="preload"[^>]+Yekan Bakh FaNum 04 Regular\.ttf'\) \}\}\?v=3[^>]+crossorigin/);
for (const file of ['iranyekan-regular.woff2','iranyekan-bold.woff2']) verify(file, 'public/assets/img');
assert.match(read('public/.htaccess'), /Header set Cache-Control "public, max-age=31536000"/);
console.log('Verified ' + seen.size + ' distinct font files and source/generated Yekan definitions.');
