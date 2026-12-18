#!/usr/bin/env node
// Writes build/impact/<timestamp>/report.md (testing plan, section 12). Host Node only, no PHP.
//
// Reads from the run folder:  steps.tsv, junit*.xml, css-impact.json, feature-map.json (optional), e2e/
// Reads from the repository:  tests/__snapshots__/**/*.new, tests/feature-map.php (optional),
//                             docs/feature-catalog.md, git's list of changed files
//
// Usage: node tests/tools/impact-report.mjs <run-folder> [quick|standard|full]

import { spawnSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const runDir = path.resolve(process.argv[2] ?? path.join(root, 'build/impact/manual'));
const mode = process.argv[3] ?? 'unknown';
const snapshotDir = path.join(root, 'tests/__snapshots__');
fs.mkdirSync(runDir, { recursive: true });

const FEATURE_ID = /\b(?:PUB|AUTH|ACC|DASH|TRN|MAT|PAY|COM|CNT|SUP|NOT|ADM|API|JOB|INF)-\d{2}\b/g;
const KB_ID = /\bKB-\d{2,}\b/g;
const ids = (text, pattern = FEATURE_ID) => [...new Set(String(text).match(pattern) ?? [])];
const read = file => (fs.existsSync(file) ? fs.readFileSync(file, 'utf8') : null);
const readJson = file => {
    try {
        return JSON.parse(read(file));
    } catch {
        return null;
    }
};
const listFiles = dir => (!fs.existsSync(dir) ? [] : fs.readdirSync(dir, { withFileTypes: true }).flatMap(entry => {
    const full = path.join(dir, entry.name);
    return entry.isDirectory() ? listFiles(full) : [full];
}));
const cell = text => String(text).replace(/\|/g, '\\|').replace(/\s+/g, ' ');
const link = file => path.relative(runDir, file).split(path.sep).join('/');
const cut = (text, max = 240) => (text.length > max ? text.slice(0, max) + '…' : text);
const some = (list, max = 5) => list.slice(0, max).join(', ') + (list.length > max ? ` +${list.length - max} more` : '');

// ---------------------------------------------------------------- feature catalog

function loadCatalog() {
    const features = new Map();
    const text = read(path.join(root, 'docs/feature-catalog.md')) ?? '';
    for (const [, id, priority, name] of text.matchAll(/^\*\*([A-Z]+-\d{2}) · (P\d) · (.+?)\.?\*\*/gm)) {
        features.set(id, { id, priority, name });
    }
    for (const [, id, priority, name] of text.matchAll(/^\| *([A-Z]+-\d{2}) *\| *(P\d) *\| *([^|]+?) *\|/gm)) {
        if (!features.has(id)) features.set(id, { id, priority, name: name.split(':')[0] });
    }
    return features;
}

// ---------------------------------------------------------------- feature map (written by another part of the plan)

// The map's exact layout is not assumed: every "something => feature ids" pair in it is collected,
// in either direction.
function loadFeatureMap() {
    const pairs = [];
    const add = (key, found) => found.length && pairs.push({ key: String(key), features: found });
    const json = readJson(path.join(runDir, 'feature-map.json'));
    if (json) {
        const walk = value => {
            if (!value || typeof value !== 'object') return;
            for (const [key, child] of Object.entries(value)) {
                const strings = typeof child === 'string' ? [child]
                    : Array.isArray(child) && child.every(item => typeof item === 'string') ? child : null;
                if (/^[A-Z]+-\d{2}$/.test(key) && strings) strings.forEach(item => add(item, [key]));
                else if (strings) add(key, ids(strings.join(' ')));
                else walk(child);
            }
        };
        walk(json);
        return { pairs, source: 'tests/feature-map.php' };
    }
    const php = read(path.join(root, 'tests/feature-map.php'));
    if (php === null) return { pairs, source: null };
    for (const [, , key, value] of php.matchAll(/(['"])((?:(?!\1).)+)\1\s*=>\s*(\[[^\][]*\]|(['"])[^'"]*\4)/g)) {
        add(key, ids(value));
    }
    return { pairs, source: 'tests/feature-map.php (read as text)' };
}

const catalog = loadCatalog();
const featureMap = loadFeatureMap();

const viewName = text => text
    .replace(/^(resources\/views\/|V\/)/, '')
    .replace(/\.blade\.php$/, '')
    .replace(/\/?\*+$/, '')
    .replace(/\./g, '/')
    .replace(/\/+$/, '');

function featuresForFile(file) {
    if (!file.startsWith('resources/views/')) {
        return featureMap.pairs.filter(pair => pair.key === file).flatMap(pair => pair.features);
    }
    const view = viewName(file);
    let best = 0;
    let found = [];
    for (const pair of featureMap.pairs) {
        if (/\s/.test(pair.key) || pair.key.startsWith('/')) continue;
        const key = viewName(pair.key);
        if (!key || !(view === key || view.startsWith(key + '/'))) continue;
        if (key.length > best) [best, found] = [key.length, [...pair.features]];
        else if (key.length === best) found.push(...pair.features);
    }
    return [...new Set(found)];
}

function featuresForRoute(text) {
    const match = String(text).match(/\b(GET|HEAD|POST|PUT|PATCH|DELETE|ANY)(?:\|[A-Z]+)*\s+(\S+)/);
    if (!match) return [];
    const [, method, uri] = match;
    const clean = value => value.replace(/^\/+/, '');
    return [...new Set(featureMap.pairs.filter(pair => {
        const [first, second] = pair.key.split(/\s+/);
        return second ? first.split('|').includes(method) && clean(second) === clean(uri) : clean(first) === clean(uri);
    }).flatMap(pair => pair.features))];
}

// ---------------------------------------------------------------- run steps

const steps = (read(path.join(runDir, 'steps.tsv')) ?? '').split('\n').filter(Boolean).map(line => {
    const [name, status, note, log] = line.split('\t');
    return { name, status, note: note === '-' ? '' : note, log: log === '-' ? '' : log };
});

// ---------------------------------------------------------------- JUnit

const unescapeXml = text => text
    .replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&quot;/g, '"').replace(/&apos;/g, "'")
    .replace(/&#(\d+);/g, (_, code) => String.fromCodePoint(Number(code)))
    .replace(/&#x([0-9a-f]+);/gi, (_, code) => String.fromCodePoint(parseInt(code, 16)))
    .replace(/&amp;/g, '&');

function parseJunit(file) {
    const cases = [];
    const xml = read(file) ?? '';
    for (const [, attributes, body = ''] of xml.matchAll(/<testcase\b((?:[^>"]|"[^"]*")*?)(?:\/>|>([\s\S]*?)<\/testcase>)/g)) {
        const attr = Object.fromEntries([...attributes.matchAll(/([\w:-]+)="([^"]*)"/g)].map(([, k, v]) => [k, unescapeXml(v)]));
        const problem = body.match(/<(failure|error)\b[^>]*?(?:\/>|>([\s\S]*?)<\/\1>)/);
        const message = problem ? unescapeXml((problem[2] ?? '').replace(/<!\[CDATA\[|\]\]>/g, '')).trim() : '';
        cases.push({
            name: attr.name ?? '?',
            class: attr.class ?? attr.classname ?? '',
            file: attr.file ?? '',
            state: problem ? 'failed' : /<skipped\b/.test(body) ? 'skipped' : 'passed',
            message,
        });
    }
    return cases;
}

// PHPUnit's JUnit file has no groups, so read the #[Group('…')] attributes from the test source.
const sources = new Map();
function groupsOf(test) {
    const local = test.file.replace(/^\/app\//, '');
    const file = path.resolve(root, local);
    if (!sources.has(file)) sources.set(file, local && fs.existsSync(file) ? fs.readFileSync(file, 'utf8') : '');
    const source = sources.get(file);
    const groupsIn = text => [...text.matchAll(/\bGroup\(\s*['"]([^'"]+)['"]\s*\)|@group\s+(\S+)/g)].map(m => m[1] ?? m[2]);
    const classAt = source.search(/^\s*(?:(?:final|abstract)\s+)*class\s+\w+/m);
    const groups = classAt > -1 ? groupsIn(source.slice(0, classAt)) : [];
    const method = test.name.split(/ with data set| #|\(/)[0].trim();
    const methodAt = source.search(new RegExp(`function\\s+${method.replace(/[^\w]/g, '')}\\s*\\(`));
    if (methodAt > -1) {
        const before = source.slice(0, methodAt);
        // Attributes and doc comment sit between the previous block's end and this method.
        const start = Math.max(before.lastIndexOf('\n    }'), before.lastIndexOf(';\n'), classAt);
        groups.push(...groupsIn(before.slice(start)));
    }
    // Browser tests carry the tag in the title, e.g. "@PAY-03 paid entry".
    groups.push(...ids(test.name), ...ids(test.name, KB_ID));
    return [...new Set(groups)];
}

const junitFiles = listFiles(runDir).filter(file => /junit[^/]*\.xml$/.test(file));
const gate = new Map();
const knownLane = new Map();
for (const file of junitFiles) {
    const lane = /known/i.test(path.basename(file)) ? knownLane : gate;
    for (const test of parseJunit(file)) {
        const key = `${test.class}::${test.name}`;
        if (lane.get(key)?.state === 'failed') continue;
        const groups = groupsOf(test);
        lane.set(key, { ...test, key, groups, features: groups.filter(g => ids(g).length) });
    }
}
const isSnapshotFailure = test => /Snapshot "[^"]+" changed/.test(test.message);
const failed = [...gate.values()].filter(test => test.state === 'failed');
const broken = failed.filter(test => !isSnapshotFailure(test));
const stillOpen = [...knownLane.values()].filter(test => test.state === 'failed');
const nowPassing = [...knownLane.values()].filter(test => test.state === 'passed');
const kbName = test => test.groups.find(g => /^KB-\d+/.test(g)) ?? test.key;

// ---------------------------------------------------------------- snapshot differences

// Lists of records are compared by their identifying fields, not by position.
function keyed(value) {
    if (!Array.isArray(value)) return value;
    const out = {};
    value.forEach((item, index) => {
        let key = String(index);
        if (item === null || typeof item !== 'object') key = String(item);
        else if (item.uri) key = `${[item.method ?? item.methods ?? ''].flat().join('|')} ${item.uri}`.trim();
        else if (item.name ?? item.command ?? item.key ?? item.id) key = String(item.name ?? item.command ?? item.key ?? item.id);
        while (key in out) key += '+';
        out[key] = item;
    });
    return out;
}

function diffData(before, after, trail = [], out = []) {
    const a = keyed(before);
    const b = keyed(after);
    if (a && b && typeof a === 'object' && typeof b === 'object') {
        for (const key of new Set([...Object.keys(a), ...Object.keys(b)])) {
            if (!(key in a)) out.push({ type: 'added', trail: [...trail, key], value: b[key] });
            else if (!(key in b)) out.push({ type: 'removed', trail: [...trail, key], value: a[key] });
            else diffData(a[key], b[key], [...trail, key], out);
        }
    } else if (JSON.stringify(a) !== JSON.stringify(b)) {
        out.push({ type: 'changed', trail, value: b, old: a });
    }
    return out;
}

const TYPES = [
    [/^routes/, 'Routes'], [/^route-matrix/, 'Route matrix'], [/^pages/, 'Pages'], [/^api[/-]/, 'API'],
    [/^(notifications|mail|sms|broadcasts)/, 'Notifications'], [/^schema/, 'Schema'], [/^ledger/, 'Ledger'],
    [/^packages/, 'Packages'], [/^(css-selectors|assets)/, 'CSS and assets'], [/^console/, 'Browser console'],
];

const snapshotChanges = listFiles(snapshotDir).filter(file => file.endsWith('.new')).sort().map(file => {
    const base = file.slice(0, -4);
    const name = path.relative(snapshotDir, base).replace(/\.(json|txt)$/, '');
    const next = readJson(file);
    const previous = readJson(base);
    let entries = [];
    let features = next?.features ?? [];
    if (next && previous) entries = diffData(previous.data ?? previous, next.data ?? next);
    const diffFile = path.join(runDir, 'diffs', name.replace(/\//g, '__') + '.diff');
    fs.mkdirSync(path.dirname(diffFile), { recursive: true });
    const diff = spawnSync('git', ['diff', '--no-index', '--no-color', '--', base, file], { cwd: root, encoding: 'utf8', maxBuffer: 64 * 1024 * 1024 });
    fs.writeFileSync(diffFile, diff.stdout ?? '');
    const lines = entries.slice(0, 20).map(entry => {
        const label = entry.trail.join(' › ');
        const own = [...ids(JSON.stringify(entry.value?.features ?? entry.value?.feature ?? '')), ...featuresForRoute(label)];
        const detail = entry.type === 'changed' ? `: ${cut(JSON.stringify(entry.old), 80)} → ${cut(JSON.stringify(entry.value), 80)}` : '';
        return { text: `${entry.type} \`${cut(label, 160)}\`${detail}`, features: [...new Set(own)] };
    });
    const entryFeatures = entries.flatMap(entry => featuresForRoute(entry.trail.join(' › ')));
    // Whole-app snapshots touch many features, so entry-level ids win over the file-level list.
    features = [...new Set(entryFeatures.length ? entryFeatures : features)];
    return {
        name,
        type: TYPES.find(([pattern]) => pattern.test(name))?.[1] ?? 'Other',
        features,
        lines,
        more: Math.max(0, entries.length - lines.length),
        count: entries.length,
        entries,
        diffFile,
    };
});

// ---------------------------------------------------------------- CSS impact

const cssResult = readJson(path.join(runDir, 'css-impact.json'));
const cssChanges = (cssResult?.css?.changes ?? []).map(change => ({
    ...change,
    features: [...new Set(change.files.flatMap(featuresForFile))],
}));

// ---------------------------------------------------------------- browser

const crawlReport = readJson(path.join(runDir, 'crawl-report.json'));
const crawlSummary = crawlReport ? `${crawlReport.counts.blocking} blocking, ${crawlReport.counts.known} known, ${crawlReport.counts.warning} warnings, ${crawlReport.counts.report} external` : 'crawl not run';
const browserStep = steps.find(step => step.name.startsWith('browser'));
const browserRan = Boolean(browserStep && browserStep.status !== 'skipped');
const screenshotDiffs = [...listFiles(path.join(runDir, 'e2e')), ...listFiles(path.join(root, 'tests/e2e/test-results'))]
    .filter(file => /(?:test-failed|failure|attachment).*\.png$/.test(path.basename(file)));

// ---------------------------------------------------------------- changed files

const git = args => (spawnSync('git', args, { cwd: root, encoding: 'utf8', maxBuffer: 64 * 1024 * 1024 }).stdout ?? '').split('\n').filter(Boolean);
const changedFiles = [...new Set([...git(['diff', '--name-only', 'HEAD']), ...git(['ls-files', '--others', '--exclude-standard'])])]
    .filter(file => /^(app|resources|routes|config|database)\//.test(file));
const touched = new Map();
for (const file of changedFiles) {
    for (const id of featuresForFile(file)) {
        if (!touched.has(id)) touched.set(id, []);
        touched.get(id).push(file);
    }
}

// ---------------------------------------------------------------- per-feature status

const rows = new Map([...catalog.values()].map(feature => [feature.id, { ...feature, broken: [], changed: [], passed: 0, deep: 0 }]));
const row = id => {
    if (!rows.has(id)) rows.set(id, { id, priority: 'P?', name: '(not in catalog)', broken: [], changed: [], passed: 0, deep: 0 });
    return rows.get(id);
};
for (const test of gate.values()) {
    for (const id of test.features) {
        if (test.state === 'failed') (isSnapshotFailure(test) ? row(id).changed : row(id).broken).push(`test \`${test.name}\``);
        if (test.state === 'passed') {
            row(id).passed += 1;
            if (!/Surface/.test(test.class + test.file)) row(id).deep += 1;
        }
    }
}
for (const change of snapshotChanges) {
    for (const id of change.features) row(id).changed.push(`[${change.name}](${link(change.diffFile)})`);
}
for (const change of cssChanges) {
    for (const id of change.features) row(id).changed.push(`CSS \`${cut(change.selector, 60)}\``);
}
const statusOf = r => (r.broken.length ? 'broken' : r.changed.length ? 'changed' : r.passed ? 'ok' : 'uncovered');
const order = { broken: 0, changed: 1, ok: 2, uncovered: 3 };
const sorted = [...rows.values()].sort((a, b) =>
    a.priority.localeCompare(b.priority) || order[statusOf(a)] - order[statusOf(b)] || a.id.localeCompare(b.id));
const count = status => sorted.filter(r => statusOf(r) === status).length;

// ---------------------------------------------------------------- report

const stepsBy = status => steps.filter(step => step.status === status);
const testsRan = gate.size > 0;
const verdict = [
    `${count('changed')} features changed`,
    testsRan ? `${count('broken')} broken${broken.length ? ` (${broken.length} failing tests)` : ''}` : 'broken: unknown (no tests ran)',
    browserRan ? crawlSummary : 'browser not run',
    knownLane.size ? `${stillOpen.length} known bugs still open, ${nowPassing.length} KB now passing` : 'known bugs not run',
].join(', ');
const problems = [
    stepsBy('failed').length && `**${stepsBy('failed').length} step(s) failed**`,
    stepsBy('changed').length && `${stepsBy('changed').length} step(s) found changes`,
    broken.length && `${broken.length} failing test(s)`,
    snapshotChanges.length && `${snapshotChanges.length} snapshot(s) waiting for review`,
    stepsBy('skipped').length && `${stepsBy('skipped').length} step(s) skipped (not checked)`,
].filter(Boolean);

const md = [];
const section = title => md.push('', `## ${title}`, '');
md.push(`# Impact report (${mode}, ${path.basename(runDir)})`, '', `**${verdict}**`);
if (problems.length) md.push('', problems.join(' · '));

section('Steps');
if (!steps.length) md.push('No step list found.');
else {
    md.push('| Step | Result | Note |', '|---|---|---|');
    for (const step of steps) {
        const note = [step.note && cell(step.note), step.log && `[log](${step.log})`].filter(Boolean).join(' · ');
        md.push(`| ${cell(step.name)} | ${step.status === 'failed' ? '**failed**' : step.status} | ${note} |`);
    }
}

section('1. Features');
if (!featureMap.source) md.push('_`tests/feature-map.php` is not there yet, so routes, views and CSS cannot be linked to features._', '');
md.push(`broken ${count('broken')} · changed ${count('changed')} · ok ${count('ok')} · uncovered ${count('uncovered')} (uncovered = no test tagged with the feature ran)`, '');
const interesting = sorted.filter(r => statusOf(r) !== 'uncovered');
if (interesting.length) {
    md.push('| ID | P | Feature | Status | Evidence |', '|---|---|---|---|---|');
    for (const r of interesting) {
        const status = statusOf(r);
        const evidence = status === 'ok' ? `${r.passed} passing test(s)` : some([...new Set([...r.broken, ...r.changed])], 4);
        md.push(`| ${r.id} | ${r.priority} | ${cell(r.name)} | ${status === 'broken' ? '**broken**' : status} | ${cell(evidence)} |`);
    }
}
const uncovered = sorted.filter(r => statusOf(r) === 'uncovered');
if (uncovered.length) {
    md.push('', '<details><summary>Uncovered features</summary>', '');
    for (const priority of [...new Set(uncovered.map(r => r.priority))]) {
        md.push(`- ${priority}: ${uncovered.filter(r => r.priority === priority).map(r => r.id).join(', ')}`);
    }
    md.push('', '</details>');
}

section('2. Broken');
for (const step of stepsBy('failed')) md.push(`- Step **${step.name}** failed${step.note ? `: ${step.note}` : ''}${step.log ? ` ([log](${step.log}))` : ''}`);
if (cssResult?.status === 'build-failed') md.push('', '```', cut(cssResult.error, 1500), '```');
// One line per distinct error, so a single setup problem does not print once per test.
const byMessage = new Map();
for (const test of broken) {
    // PHPUnit's first line is the test's own name; the assertion message follows it.
    const first = test.message.split('\n').map(l => l.trim()).find(l => l && !l.startsWith(test.class + '::')) ?? 'no message';
    if (!byMessage.has(first)) byMessage.set(first, []);
    byMessage.get(first).push(test);
}
for (const [message, tests] of byMessage) {
    const features = [...new Set(tests.flatMap(test => test.features))];
    md.push(`- [${features.join(', ') || 'untagged'}] ${cut(message)}`);
    md.push(`  - ${tests.length} test(s): ${some(tests.map(test => `\`${test.key.replace(/^Tests\\/, '')}\``), 3)}`);
}
if (!stepsBy('failed').length && !broken.length) md.push(testsRan ? 'No failing tests.' : 'No tests ran, so nothing is proven either way.');

section('3. Changed');
if (!snapshotChanges.length && !cssChanges.length) md.push('No snapshot differences are waiting for review.');
const startedAt = fs.existsSync(path.join(runDir, '.started')) ? fs.statSync(path.join(runDir, '.started')).mtimeMs : 0;
for (const type of [...new Set(snapshotChanges.map(change => change.type))]) {
    md.push(`### ${type}`, '');
    for (const change of snapshotChanges.filter(c => c.type === type)) {
        const old = fs.statSync(path.join(snapshotDir, change.name + '.json.new'), { throwIfNoEntry: false })?.mtimeMs < startedAt - 1000;
        md.push(`**${change.name}** → ${change.features.join(', ') || 'no feature id'} · [full diff](${link(change.diffFile)})${old ? ' · _left over from an earlier run_' : ''}`, '');
        if (change.name !== 'css-selectors') {
            for (const line of change.lines) md.push(`- ${line.text}${line.features.length ? ` · ${line.features.join(', ')}` : ''}`);
            if (change.more) md.push(`- … ${change.more} more`);
            md.push('');
        }
    }
}
if (cssChanges.length) {
    md.push('### CSS selectors → views', '');
    for (const change of cssChanges.slice(0, 60)) {
        const users = change.global ? 'element selector, may affect every page'
            : change.files.length ? some(change.files.map(f => `\`${f.replace('resources/', '')}\``)) : 'no view or JS file uses it';
        md.push(`- ${change.type} \`${change.selector}\` (${path.basename(change.file)}) → ${users}${change.features.length ? ` → ${some(change.features, 8)}` : ''}`);
    }
    if (cssChanges.length > 60) md.push(`- … ${cssChanges.length - 60} more in [css-impact.json](css-impact.json)`);
    md.push('');
}
if (cssResult?.assets?.notes?.length) md.push('### Assets', '', ...cssResult.assets.notes.map(note => `- ${note}`), '');
const missing = Object.entries(cssResult?.assets?.missing ?? {});
if (missing.length) {
    md.push('### Files that views reference but do not exist (bugs, see KB-26)', '', ...missing.map(([file, views]) => `- \`${file}\` ← ${some(views.map(v => v.replace('resources/views/', '')), 3)}`));
}

section('4. Browser');
if (!browserRan) md.push(`Not run${browserStep?.note ? `: ${browserStep.note}` : ' (only `bin/impact full` runs it)'}.`);
else {
    md.push(`Result: ${browserStep.status}. ${crawlSummary}.`);
    if (crawlReport) {
        md.push(`Visited ${crawlReport.visited}/${crawlReport.expected} role/page combinations. [Full findings](crawl-report.json).`);
        for (const finding of crawlReport.findings.filter(f => f.severity === 'blocking')) md.push(`- ${finding.role} ${finding.path}: ${finding.event}`);
    }
}
for (const file of screenshotDiffs.slice(0, 30)) md.push('', `${path.basename(file)}`, '', `<img src="${link(file)}" width="320">`);

section('5. Known bugs');
if (!knownLane.size) md.push('Known-bug lane did not run.');
else {
    md.push(`Still failing (expected until fixed): ${stillOpen.length}`);
    for (const test of stillOpen) md.push(`- ${kbName(test)} [${test.features.join(', ') || 'untagged'}] \`${test.name}\``);
    md.push('', `Now passing: ${nowPassing.length}`);
    for (const test of nowPassing) md.push(`- **${kbName(test)} now passing: fixed? Remove it from the register.** \`${test.name}\``);
}

section('6. Not covered');
if (!featureMap.source) md.push('Needs `tests/feature-map.php`.');
else if (!testsRan) md.push(`No tests ran. Features touched by uncommitted changes: ${[...touched.keys()].sort().join(', ') || 'none found'}.`);
else {
    const weak = [...touched.keys()].sort().filter(id => !row(id).deep);
    if (!weak.length) md.push('Every feature touched by uncommitted changes has at least one deeper (non-surface) test.');
    else {
        md.push('Touched by uncommitted changes, but without a deeper test. Check these by hand:', '');
        for (const id of weak) md.push(`- ${id} ${row(id).name}: ${some(touched.get(id), 3)}`);
    }
}
md.push('', `${changedFiles.length} uncommitted source file(s) under app, resources, routes, config, database.`, '');

fs.writeFileSync(path.join(runDir, 'report.md'), md.join('\n'));
console.log(verdict);
console.log(path.relative(root, path.join(runDir, 'report.md')));
