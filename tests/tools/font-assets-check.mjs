#!/usr/bin/env node
import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const sources = ['resources/css/font.css', 'resources/sass/chats.scss'];
const faces = [];

for (const source of sources) {
    const content = fs.readFileSync(path.join(root, source), 'utf8');
    for (const match of content.matchAll(/@font-face\s*\{([^}]+)\}/g)) {
        const block = match[1];
        if (!/font-family:\s*["']?(?:YekanBakh|Yekan Bakh FaNum VF)["']?\s*;/i.test(block)) continue;

        const family = block.match(/font-family:\s*["']?([^;"']+)["']?/i)?.[1]?.trim();
        const weight = block.match(/font-weight:\s*([^;]+);/i)?.[1]?.trim();
        const sourceMatch = block.match(/src:\s*url\(['"]([^'"]+\.ttf)['"]\)\s*format\(['"]truetype['"]\)\s*;/i);

        assert.ok(family && weight, 'Missing font family or weight in ' + source);
        assert.match(block, /font-display:\s*swap\s*;/i, 'Missing font-display: swap for ' + family + ' ' + weight);
        assert.doesNotMatch(block, /\.(?:woff2?|eot)\b/i, 'Unexpected legacy font source for ' + family + ' ' + weight);
        assert.ok(sourceMatch, 'Expected one TrueType source for ' + family + ' ' + weight);

        const fontPath = path.resolve(root, 'public/assets/css', sourceMatch[1]);
        assert.ok(fs.existsSync(fontPath), 'Missing font file: ' + fontPath);
        const bytes = fs.readFileSync(fontPath);
        assert.ok(bytes.length > 0, 'Empty font file: ' + fontPath);
        const signature = bytes.subarray(0, 4).toString('hex');
        assert.ok(['00010000', '4f54544f'].includes(signature), 'Invalid TrueType/OpenType signature in ' + fontPath + ': ' + signature);

        faces.push({ family, weight, source: sourceMatch[1] });
    }
}

assert.equal(faces.length, 19, 'Unexpected number of Yekan Bakh font-face declarations.');
const keys = faces.map(face => face.family.toLowerCase() + '|' + face.weight);
assert.equal(new Set(keys).size, keys.length, 'Duplicate Yekan Bakh family/weight declarations found.');
assert.equal(new Set(faces.map(face => face.source)).size, 8, 'Expected eight distinct static Yekan Bakh font files.');

const helmet = fs.readFileSync(path.join(root, 'resources/views/frontend/layouts/helmet.blade.php'), 'utf8');
assert.match(
    helmet,
    /rel="preload"[^>]*Yekan Bakh FaNum 04 Regular\.ttf[^>]*as="font"[^>]*type="font\/ttf"[^>]*crossorigin="anonymous"/i,
    'The primary regular font must be preloaded with CORS enabled.'
);

console.log('Validated Yekan Bakh font-face declarations and real TrueType assets.');
