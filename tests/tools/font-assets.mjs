#!/usr/bin/env node
import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const sources = ['resources/css/font.css', 'resources/sass/chats.scss'];
let checked = 0;

for (const source of sources) {
    const content = fs.readFileSync(path.join(root, source), 'utf8');

    for (const [, body] of content.matchAll(/@font-face\s*\{([^}]+)\}/g)) {
        if (!/font-family\s*:\s*(?:"Yekan Bakh FaNum VF"|YekanBakh)\s*;/i.test(body)) continue;

        assert.match(body, /font-display\s*:\s*swap/i, source + ': Yekan Bakh faces must use font-display: swap');
        assert.doesNotMatch(body, /\.(?:eot|woff2?)\b/i, source + ': Yekan Bakh must not reference mislabeled legacy formats');

        const urls = [...body.matchAll(/url\(\s*['"]?([^'")]+\.ttf(?:\?[^'")]+)?)['"]?\s*\)/gi)];
        assert.ok(urls.length > 0, source + ': every Yekan Bakh face must reference a TrueType file');

        for (const [, url] of urls) {
            const filename = path.resolve(root, 'public/assets/css', url.split('?')[0]);
            assert.ok(fs.existsSync(filename), 'Missing font asset: ' + filename);
            const signature = fs.readFileSync(filename).subarray(0, 4);
            const isTrueType = signature.equals(Buffer.from([0x00, 0x01, 0x00, 0x00]))
                || signature.equals(Buffer.from('OTTO'));
            assert.ok(isTrueType, 'Invalid TrueType signature: ' + filename);
            checked++;
        }
    }
}

const layout = fs.readFileSync(path.join(root, 'resources/views/frontend/layouts/helmet.blade.php'), 'utf8');
assert.match(layout, /rel="preload"[^>]+Yekan Bakh FaNum 04 Regular\.ttf'\) \}\}?\?v=2/, 'Primary font preload is missing');

const htaccess = fs.readFileSync(path.join(root, 'public/.htaccess'), 'utf8');
assert.match(htaccess, /Header set Cache-Control "public, max-age=31536000"/, 'Long-lived font cache header is missing');

console.log('Persian font assets: ' + checked + ' TrueType references verified; swap, preload and cache rules are present.');
