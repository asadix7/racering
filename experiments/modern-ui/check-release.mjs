import assert from 'node:assert/strict';
import { createHash } from 'node:crypto';
import { execFileSync } from 'node:child_process';
import { readFile, mkdtemp, cp, rm, stat } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { resolve, join, sep } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../../', import.meta.url));
const publicDir = join(root, 'public');
const hash = async path => createHash('sha256').update(await readFile(path)).digest('hex');
const legacyManifest = join(publicDir, 'mix-manifest.json');
const legacy = JSON.parse(await readFile(legacyManifest, 'utf8'));
const files = [legacyManifest, ...Object.keys(legacy).map(key => resolve(publicDir, key.replace(/^\/+/, '')))];
for (const file of files) assert.ok(file.startsWith(publicDir + sep));
const before = await Promise.all(files.map(hash));

execFileSync('sh', ['bin/build-modern-ui'], { cwd: root, stdio: 'inherit' });
assert.deepEqual(await Promise.all(files.map(hash)), before, 'Modern build altered legacy output');

const release = await mkdtemp(join(tmpdir(), 'atorit-modern-release-'));
try {
    const staged = join(release, 'public', 'build-modern');
    await cp(join(publicDir, 'build-modern'), staged, { recursive: true });
    const manifest = JSON.parse(await readFile(join(staged, 'manifest.json'), 'utf8'));
    assert.ok(manifest['src/app.js']?.isEntry);
    for (const entry of Object.values(manifest)) {
        for (const asset of [entry.file, ...(entry.css ?? []), ...(entry.assets ?? [])]) {
            const file = resolve(staged, asset);
            assert.ok(file.startsWith(staged + sep), 'Asset outside release directory');
            assert.ok((await stat(file)).isFile());
            assert.equal(await hash(file), await hash(join(publicDir, 'build-modern', asset)));
        }
        for (const dependency of [...(entry.imports ?? []), ...(entry.dynamicImports ?? [])]) {
            assert.ok(manifest[dependency], 'Missing manifest dependency');
        }
    }
    console.log('Release copy verified; all legacy manifest and asset hashes unchanged.');
} finally {
    await rm(release, { recursive: true, force: true });
}
