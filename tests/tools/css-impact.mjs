#!/usr/bin/env node
// Asset and CSS impact check (testing plan, section 6.5).
//
// Builds the assets inside build/asset-build/ (public/assets is never written), then compares
//   tests/__snapshots__/css-selectors.json  compiled CSS, selector by selector
//   tests/__snapshots__/assets.json         output files, sizes, manifest keys, missing files
// and maps every changed class name to the Blade and JS files that use it.
//
// Usage: node tests/tools/css-impact.mjs [--out result.json] [--resources dir] [--snapshots dir]
// Exit:  0 unchanged, 1 changed (a *.new file was written), 2 build failed.
// UPDATE_SNAPSHOTS=1 makes the current output the baseline.

import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import { Script } from 'node:vm';
import { createRequire } from 'node:module';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const require = createRequire(path.join(root, 'package.json'));
const postcss = require('postcss');

const option = (name, fallback) => {
    const index = process.argv.indexOf('--' + name);
    return index > -1 ? path.resolve(process.argv[index + 1]) : fallback;
};
const resources = option('resources', path.join(root, 'resources'));
const snapshots = option('snapshots', path.join(root, 'tests/__snapshots__'));
const outFile = option('out', path.join(root, 'build/css-impact.json'));
const workDir = path.join(root, 'build/asset-build-' + process.pid);
const update = process.env.UPDATE_SNAPSHOTS === '1';
const SIZE_TOLERANCE = 0.05;
const FEATURES = ['INF-03'];

const { styles, scripts } = require(path.join(root, 'asset-sources.cjs'));

function prepareWorkDir() {
    fs.rmSync(workDir, { recursive: true, force: true });
    fs.mkdirSync(path.join(workDir, 'public'), { recursive: true });
    for (const file of ['build-assets.cjs', 'asset-sources.cjs', 'package.json']) {
        fs.copyFileSync(path.join(root, file), path.join(workDir, file));
    }
    // Copied, not linked, so relative imports such as ../../node_modules resolve from any --resources folder.
    fs.cpSync(resources, path.join(workDir, 'resources'), { recursive: true });
    fs.symlinkSync(path.join(root, 'node_modules'), path.join(workDir, 'node_modules'));
    // Some JS sources live under public/; copy them so the build never touches the real folder.
    for (const source of [...Object.values(styles), ...Object.values(scripts).flat()].filter(file => file.startsWith('public/'))) {
        fs.mkdirSync(path.dirname(path.join(workDir, source)), { recursive: true });
        fs.copyFileSync(path.join(root, source), path.join(workDir, source));
    }
}

function build(production) {
    execFileSync(process.execPath, ['build-assets.cjs', ...(production ? ['--production'] : [])], {
        cwd: workDir,
        stdio: ['ignore', 'pipe', 'pipe'],
        maxBuffer: 64 * 1024 * 1024,
    });
}

// { "selector" or "@media (…) | selector": "prop: value; …" }
function selectorMap(css) {
    const map = new Map();
    const add = (key, value) => map.set(key, map.has(key) ? map.get(key) + ' ++ ' + value : value);
    const squash = text => text.replace(/\s+/g, ' ').trim();
    const walk = (container, context) => {
        for (const node of container.nodes ?? []) {
            if (node.type === 'rule') {
                const body = node.nodes
                    .filter(child => child.type === 'decl')
                    .map(child => `${child.prop}: ${squash(child.value)}${child.important ? ' !important' : ''}`)
                    .join('; ');
                for (const selector of node.selectors) add([...context, squash(selector)].join(' | '), body);
            } else if (node.type === 'atrule') {
                const name = squash(`@${node.name} ${node.params}`);
                if (node.nodes?.some(child => child.type === 'decl')) {
                    add([...context, name].join(' | '), node.nodes.filter(c => c.type === 'decl').map(c => `${c.prop}: ${squash(c.value)}`).join('; '));
                } else if (node.nodes) {
                    walk(node, [...context, name]);
                } else {
                    add([...context, name].join(' | '), '');
                }
            }
        }
    };
    walk(postcss.parse(css), []);
    return Object.fromEntries([...map].sort(([a], [b]) => (a < b ? -1 : a > b ? 1 : 0)));
}

function listFiles(dir) {
    if (!fs.existsSync(dir)) return [];
    return fs.readdirSync(dir, { withFileTypes: true }).flatMap(entry => {
        const full = path.join(dir, entry.name);
        return entry.isDirectory() ? listFiles(full) : [full];
    });
}

const relativeResource = file => 'resources/' + path.relative(resources, file);

function sourceIndex() {
    return [...listFiles(path.join(resources, 'views')), ...listFiles(path.join(resources, 'js'))]
        .filter(file => /\.(php|js|jsx|vue)$/.test(file) && !/\.min\.js$/.test(file))
        .map(file => {
            const text = fs.readFileSync(file, 'utf8');
            return { file: relativeResource(file), text, tokens: new Set(text.match(/[A-Za-z0-9_-]+/g) ?? []) };
        });
}

// Files using every class/id of the selector; if none do, files using its rarest one.
function usersOf(selector, index) {
    const plain = selector.split(' | ').pop().replace(/\[[^\]]*\]/g, '').replace(/\\./g, '');
    const names = [...new Set([...plain.matchAll(/[.#](-?[A-Za-z_][A-Za-z0-9_-]*)/g)].map(match => match[1]))];
    if (!names.length) return { names, files: [], global: true };
    const perName = names.map(name => index.filter(source => source.tokens.has(name)).map(source => source.file));
    let files = perName.reduce((all, next) => all.filter(file => next.includes(file)));
    if (!files.length) files = perName.filter(list => list.length).sort((a, b) => a.length - b.length)[0] ?? [];
    return { names, files, global: false };
}

// These two deployment-managed files live on the persistent uploads volume,
// not in a clean Git checkout. Keep all other missing-asset checks strict.
const deploymentAssets = new Set([
    'uploads/assets/enamad.jpg',
    'uploads/assets/saman.webp',
]);
const badgeViews = new Set([
    'resources/views/frontend/layouts/footer.blade.php',
    'resources/views/components/modern/public/footer.blade.php',
]);

function missingReferences(manifest) {
    const missing = new Map();
    for (const file of listFiles(path.join(resources, 'views')).filter(name => name.endsWith('.php'))) {
        const text = fs.readFileSync(file, 'utf8').replace(/\{\{--[\s\S]*?--\}\}/g, '');
        // Only complete string literals; concatenated or variable paths cannot be checked.
        for (const [, helper, , raw] of text.matchAll(/(?<![\w>:])(asset|mix)\(\s*(['"])([^'"$]+?)\2\s*\)/g)) {
            const target = raw.split(/[?#]/)[0].replace(/^\/+/, '');
            if (!/\.[A-Za-z0-9]{2,5}$/.test(target) || /^(https?:|storage\/)/.test(target)) continue;
            if (helper === 'asset' && badgeViews.has(relativeResource(file)) && deploymentAssets.has(target)) continue;
            const found = fs.existsSync(path.join(root, 'public', target))
                || target in scripts || target in styles
                || (helper === 'mix' && '/' + target in manifest);
            if (!found) {
                if (!missing.has(target)) missing.set(target, new Set());
                missing.get(target).add(relativeResource(file));
            }
        }
    }
    return Object.fromEntries([...missing].sort().map(([target, views]) => [target, [...views].sort()]));
}

const serialize = data => JSON.stringify({ features: FEATURES, data }, null, 4) + '\n';

function readBaseline(name) {
    const file = path.join(snapshots, name + '.json');
    return fs.existsSync(file) ? JSON.parse(fs.readFileSync(file, 'utf8')).data : null;
}

function save(name, data, changed) {
    const file = path.join(snapshots, name + '.json');
    fs.mkdirSync(snapshots, { recursive: true });
    if (!fs.existsSync(file) || update) {
        fs.writeFileSync(file, serialize(data));
        fs.rmSync(file + '.new', { force: true });
        return 'baseline written';
    }
    if (changed) {
        fs.writeFileSync(file + '.new', serialize(data));
        return 'changed';
    }
    fs.rmSync(file + '.new', { force: true });
    return 'unchanged';
}

function writeResult(result) {
    fs.mkdirSync(path.dirname(outFile), { recursive: true });
    fs.writeFileSync(outFile, JSON.stringify(result, null, 2) + '\n');
}

// Raw, uncompressed production budgets with headroom over the current baseline.
const budgets = {
    'assets/css/style.css': 1300000,
    'assets/js/app.js': 1500000,
    'assets/js/header.js': 400000,
    'assets/js/frontend/public-search.min.js': 4000,
    'assets/js/frontend/home-popular-games.min.js': 7000,
    'assets/js/frontend/home-community.min.js': 8000,
    'assets/js/frontend/home-best-players.min.js': 5000,
    'assets/js/frontend/home-sliders.min.js': 15000,
    'assets/js/frontend/home-behavior.min.js': 13000,
    'assets/js/frontend/match-reminders.min.js': 13000,
    'assets/js/frontend/competition-rating.min.js': 8000,
    'assets/js/frontend/global-behavior.min.js': 27000,
    'assets/js/frontend/header-behavior.min.js': 47000,
    'assets/css/frontend/helmet-base.min.css': 15000,
    'assets/css/frontend/helmet-components.min.css': 30000,
    'assets/css/frontend/helmet-overrides.min.css': 18000,
    'assets/css/frontend/header-overrides.min.css': 16000,
    'assets/css/frontend/home.min.css': 120000,
    'assets/css/frontend/home-popular-games.min.css': 12000,
    'assets/css/frontend/home-blog.min.css': 11000,
};

const extractedStyles = {
    "helmet-base": "resources/views/frontend/layouts/helmet.blade.php",
    "helmet-components": "resources/views/frontend/layouts/helmet.blade.php",
    "helmet-overrides": "resources/views/frontend/layouts/helmet.blade.php",
    "header-overrides": "resources/views/frontend/layouts/header2.blade.php",
    "home": "resources/views/frontend/home/partials/_styles.blade.php",
    "home-popular-games": "resources/views/frontend/home/partials/_popular_games.blade.php",
    "home-blog": "resources/views/frontend/home/partials/_blog_posts.blade.php"
};

function checkExtractedStyles(manifest, errors) {
    const stripBladeComments = text => text.replace(/\{\{--[\s\S]*?--\}\}/g, '');
    for (const [name, view] of Object.entries(extractedStyles)) {
        const source = 'assets/css/frontend/' + name + '.css';
        const output = 'assets/css/frontend/' + name + '.min.css';
        const css = fs.readFileSync(path.join(root, 'public', source), 'utf8');
        const template = stripBladeComments(fs.readFileSync(path.join(root, view), 'utf8'));
        if (styles[output] !== 'public/' + source) errors.push('Incorrect extracted stylesheet entry: ' + name);
        if (!template.includes("'stylesheet' => '" + name + "'")) errors.push('Missing stylesheet include: ' + name);
        if (/<style\b/i.test(template)) errors.push('Inline stylesheet returned: ' + view);
        if (/\{\{|\{!!/.test(css)) errors.push('Blade expression in static CSS: ' + source);
        const parsed = postcss.parse(css);
        if (!parsed.nodes.length) errors.push('Empty stylesheet source: ' + source);
        for (const match of css.matchAll(/url\(\s*(?:"([^"]*)"|'([^']*)'|([^\s)]+))\s*\)/gi)) {
            const url = (match[1] ?? match[2] ?? match[3]).split(/[?#]/)[0];
            if (!url || /^(?:data:|https?:|\/\/)/i.test(url)) continue;
            const target = url.startsWith('/') ? path.join(root, 'public', url.slice(1)) : path.resolve(root, 'public', path.dirname(source), url);
            if (!fs.existsSync(target)) errors.push('Missing CSS asset: ' + url + ' <- ' + source);
        }
        const compiled = path.join(root, 'public', output);
        if (fs.existsSync(compiled) && fs.statSync(compiled).size >= Buffer.byteLength(css)) errors.push('Extracted production stylesheet is not smaller: ' + output);
        if (!manifest['/' + output]) errors.push('Missing extracted manifest entry: ' + output);
    }
    const helmet = stripBladeComments(fs.readFileSync(path.join(root, extractedStyles['helmet-base']), 'utf8'));
    const order = ["'stylesheet' => 'helmet-base'", "mix('assets/css/style.css')", "'stylesheet' => 'helmet-components'", "'stylesheet' => 'helmet-overrides'", "@yield('head'"];
    if (order.some((token, index) => helmet.indexOf(token) < 0 || (index > 0 && helmet.indexOf(token) <= helmet.indexOf(order[index - 1])))) errors.push('Helmet stylesheet cascade order changed');
}

const extractedScripts = {
    "header-behavior": "resources/views/frontend/layouts/header2.blade.php",
    "global-behavior": "resources/views/frontend/global-scripts.blade.php",
    "competition-rating": "resources/views/frontend/global-scripts.blade.php",
    "match-reminders": "resources/views/frontend/global-scripts.blade.php",
    "home-behavior": "resources/views/frontend/home.blade.php",
    "home-sliders": "resources/views/frontend/home.blade.php",
    "home-best-players": "resources/views/frontend/home/partials/_best_players.blade.php",
    "home-community": "resources/views/frontend/home/partials/_community_hero.blade.php",
    "home-popular-games": "resources/views/frontend/home/partials/_popular_games.blade.php",
    "public-search": "resources/views/frontend/layouts/master.blade.php"
};

function checkExtractedScripts(manifest, errors) {
    for (const [name, view] of Object.entries(extractedScripts)) {
        const source = 'public/assets/js/frontend/' + name + '.js';
        const output = 'assets/js/frontend/' + name + '.min.js';
        const code = fs.readFileSync(path.join(root, source), 'utf8');
        const template = fs.readFileSync(path.join(root, view), 'utf8').replace(/\{\{--[\s\S]*?--\}\}/g, '');
        if (scripts[output]?.length !== 1 || scripts[output][0] !== source) errors.push('Incorrect extracted script entry: ' + name);
        if (!template.includes("'scriptAsset' => '" + name + "'")) errors.push('Missing script include: ' + name);
        if (/\{\{|\{!!/.test(code)) errors.push('Blade expression in static JS: ' + source);
        new Script(code, { filename: source });
        const built = path.join(root, 'public', output);
        if (fs.existsSync(built)) {
            new Script(fs.readFileSync(built, 'utf8'), { filename: output });
            if (fs.statSync(built).size >= Buffer.byteLength(code)) errors.push('Extracted script is not smaller: ' + output);
        }
        if (!manifest['/' + output]) errors.push('Missing extracted script manifest entry: ' + output);
    }
    for (const view of new Set(Object.values(extractedScripts))) {
        const template = fs.readFileSync(path.join(root, view), 'utf8').replace(/\{\{--[\s\S]*?--\}\}/g, '');
        const bytes = [...template.matchAll(/<script>([\s\S]*?)<\/script>/gi)].reduce((sum, match) => sum + Buffer.byteLength(match[1]), 0);
        if (bytes > 1500) errors.push('Large inline executable script returned: ' + view);
    }
}

function checkProduction() {
    const manifest = JSON.parse(fs.readFileSync(path.join(root, 'public/mix-manifest.json'), 'utf8'));
    const baseline = readBaseline('assets');
    if (!baseline) throw new Error('Missing asset baseline for known missing references');
    const errors = [];
    const sizes = {};
    for (const file of [...Object.keys(styles), ...Object.keys(scripts)]) {
        const target = path.join(root, 'public', file);
        if (!fs.existsSync(target) || !manifest['/' + file]) {
            errors.push('Missing generated asset or manifest entry: ' + file);
            continue;
        }
        const size = fs.statSync(target).size;
        sizes[file] = size;
        if (!size) errors.push('Empty generated asset: ' + file);
        if (size > (budgets[file] ?? 500000)) errors.push('Asset budget exceeded: ' + file + ' (' + size + ' bytes)');
    }
    checkExtractedStyles(manifest, errors);
    checkExtractedScripts(manifest, errors);
    const missing = missingReferences(manifest);
    for (const [file, views] of Object.entries(missing)) {
        const newViews = views.filter(view => !(baseline.missing[file] ?? []).includes(view));
        if (newViews.length) errors.push('New missing asset: ' + file + ' <- ' + newViews.join(', '));
    }
    writeResult({ status: errors.length ? 'failed' : 'ok', sizes, budgets, missing, errors });
    for (const error of errors) console.error(error);
    console.log(errors.length ? 'Production asset checks failed' : 'Production assets and budgets OK');
    return errors.length ? 2 : 0;
}

function main() {
    if (process.argv.includes('--check-production')) return checkProduction();
    const css = {};
    const sizes = {};
    let manifest;
    try {
        prepareWorkDir();
        // Production build: what gets deployed (sizes, manifest, proof that it compiles).
        build(true);
        manifest = JSON.parse(fs.readFileSync(path.join(workDir, 'public/mix-manifest.json'), 'utf8'));
        for (const file of [...Object.keys(styles), ...Object.keys(scripts)]) {
            sizes[file] = fs.statSync(path.join(workDir, 'public', file)).size;
        }
        // Development build: not merged by the minifier, so selectors match the SCSS.
        build(false);
        for (const file of Object.keys(styles).sort()) {
            css[file] = selectorMap(fs.readFileSync(path.join(workDir, 'public', file), 'utf8'));
        }
    } catch (error) {
        const message = String(error.stderr || error.stack || error).trim();
        writeResult({ status: 'build-failed', error: message.slice(0, 4000) });
        console.error('Asset build FAILED\n' + message);
        return 2;
    } finally {
        fs.rmSync(workDir, { recursive: true, force: true });
    }

    // CSS
    const oldCss = readBaseline('css-selectors');
    const index = sourceIndex();
    const changes = [];
    if (oldCss) {
        for (const file of new Set([...Object.keys(oldCss), ...Object.keys(css)])) {
            const before = oldCss[file] ?? {};
            const after = css[file] ?? {};
            for (const selector of new Set([...Object.keys(before), ...Object.keys(after)])) {
                if (before[selector] === after[selector]) continue;
                const type = !(selector in before) ? 'added' : !(selector in after) ? 'removed' : 'changed';
                changes.push({ file, selector, type, before: before[selector] ?? null, after: after[selector] ?? null, ...usersOf(selector, index) });
            }
        }
    }
    const cssState = save('css-selectors', css, changes.length > 0);

    // Assets
    const missing = missingReferences(manifest);
    const assets = { sizes, manifest: Object.keys(manifest).sort(), scripts, missing };
    const old = readBaseline('assets');
    const notes = [];
    if (old) {
        for (const file of new Set([...Object.keys(old.sizes), ...Object.keys(sizes)])) {
            const a = old.sizes[file];
            const b = sizes[file];
            if (a === undefined) notes.push(`new output file ${file} (${b} bytes)`);
            else if (b === undefined) notes.push(`output file removed: ${file}`);
            else if (Math.abs(b - a) > a * SIZE_TOLERANCE) notes.push(`size of ${file}: ${a} -> ${b} bytes (${(((b - a) / a) * 100).toFixed(1)}%)`);
        }
        for (const key of assets.manifest.filter(key => !old.manifest.includes(key))) notes.push(`manifest key added: ${key}`);
        for (const key of old.manifest.filter(key => !assets.manifest.includes(key))) notes.push(`manifest key removed: ${key}`);
        for (const output of new Set([...Object.keys(old.scripts), ...Object.keys(scripts)])) {
            if (JSON.stringify(old.scripts[output]) !== JSON.stringify(scripts[output])) notes.push(`JS source list or order changed: ${output}`);
        }
        for (const target of Object.keys(missing).filter(target => !old.missing[target])) {
            notes.push(`NEW missing file ${target}, referenced by ${missing[target].join(', ')}`);
        }
        for (const target of Object.keys(old.missing).filter(target => !missing[target])) notes.push(`no longer missing: ${target}`);
    }
    const assetState = save('assets', assets, notes.length > 0);

    const changed = cssState === 'changed' || assetState === 'changed';
    writeResult({ status: changed ? 'changed' : 'ok', css: { state: cssState, changes }, assets: { state: assetState, notes, missing } });

    console.log(`CSS selectors: ${cssState}${changes.length ? ` (${changes.length})` : ''}`);
    for (const change of changes.slice(0, 40)) {
        const users = change.global ? 'element selector, may affect every page'
            : change.files.length ? change.files.slice(0, 5).join(', ') + (change.files.length > 5 ? ` +${change.files.length - 5} more` : '')
                : 'no view or JS file uses it';
        console.log(`  ${change.type.padEnd(7)} ${change.selector}  [${path.basename(change.file)}] -> ${users}`);
    }
    if (changes.length > 40) console.log(`  ... ${changes.length - 40} more in ${outFile}`);
    console.log(`Assets: ${assetState}`);
    for (const note of notes) console.log('  ' + note);
    for (const [target, views] of Object.entries(missing)) {
        if (!old || old.missing[target]) console.log(`  already missing: ${target} <- ${views.join(', ')}`);
    }
    return changed ? 1 : 0;
}

process.exitCode = main();
