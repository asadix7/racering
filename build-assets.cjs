const { createHash } = require('node:crypto');
const { mkdir, readFile, writeFile, rename, rm } = require('node:fs/promises');
const path = require('node:path');
const webpack = require('webpack');
const MiniCssExtractPlugin = require('mini-css-extract-plugin');
const autoprefixer = require('autoprefixer');
const cssnano = require('cssnano');
const chokidar = require('chokidar');
const terser = require('terser');
const { styles, scripts } = require('./asset-sources.cjs');

const root = __dirname;
const publicDir = path.join(root, 'public');
const production = process.argv.includes('--production');
const hot = process.argv.includes('--hot');
const watch = hot || process.argv.includes('--watch');
const cssLoaders = () => [
    MiniCssExtractPlugin.loader,
    { loader: 'css-loader', options: { url: false, sourceMap: !production, importLoaders: 1 } },
    {
        loader: 'postcss-loader',
        options: {
            sourceMap: !production,
            postcssOptions: { plugins: [autoprefixer(), ...(production ? [cssnano()] : [])] },
        },
    },
];
const compiler = webpack({
    context: root,
    mode: production ? 'production' : 'development',
    entry: Object.fromEntries(
        Object.entries(styles).map(([output, source]) => [output.replace(/\.css$/, ''), './' + source]),
    ),
    output: { path: publicDir },
    devtool: production ? false : 'source-map',
    optimization: { minimize: false },
    performance: false,
    module: {
        rules: [{
            test: /\.scss$/,
            use: [
                ...cssLoaders(),
                { loader: 'sass-loader', options: { sourceMap: !production, implementation: require('sass') } },
            ],
        }, {
            test: /\.css$/,
            include: path.join(publicDir, 'assets/css/frontend'),
            use: cssLoaders(),
        }],
    },
    plugins: [
        new MiniCssExtractPlugin({ filename: '[name].css' }),
        {
            apply(compiler) {
                compiler.hooks.thisCompilation.tap('RemoveStyleEntryScripts', compilation => {
                    compilation.hooks.processAssets.tap(
                        { name: 'RemoveStyleEntryScripts', stage: webpack.Compilation.PROCESS_ASSETS_STAGE_REPORT },
                        () => {
                            for (const asset of compilation.getAssets()) {
                                if (/\.js(?:\.map)?$/.test(asset.name)) compilation.deleteAsset(asset.name);
                            }
                        },
                    );
                });
            },
        },
    ],
});

function compileStyles() {
    return new Promise((resolve, reject) => {
        compiler.run((error, stats) => {
            if (error) {
                reject(error);
                return;
            }
            if (stats.hasErrors()) {
                reject(new Error(stats.toString({ all: false, errors: true, errorDetails: true, colors: false })));
                return;
            }
            if (stats.hasWarnings()) console.warn(stats.toString({ all: false, warnings: true, colors: false }));
            resolve();
        });
    });
}

async function build({ rebuildStyles = true, scriptOutputs = Object.keys(scripts) } = {}) {
    if (rebuildStyles) await compileStyles();
    if (production) {
        await Promise.all(Object.keys(styles).map(file => rm(path.join(publicDir, file + '.map'), { force: true })));
    }
    await Promise.all(scriptOutputs.map(async output => {
        const sources = scripts[output];
        const files = await Promise.all(sources.map(source => readFile(path.join(root, source), 'utf8')));
        const input = files.join('\n;\n');
        const contents = production ? (await terser.minify(input)).code : input;
        const destination = path.join(publicDir, output);
        await mkdir(path.dirname(destination), { recursive: true });
        await writeFile(destination, contents + '\n');
    }));

    const assets = [...Object.keys(styles).flatMap(file => production ? [file] : [file, file + '.map']), ...Object.keys(scripts)];
    const manifest = Object.fromEntries(await Promise.all(assets.map(async file => {
        const contents = await readFile(path.join(publicDir, file));
        const hash = createHash('md5').update(contents).digest('hex');
        return ['/' + file, '/' + file + '?id=' + hash];
    })));
    const manifestPath = path.join(publicDir, 'mix-manifest.json');
    const temporaryManifest = manifestPath + '.' + process.pid;
    await writeFile(temporaryManifest, JSON.stringify(manifest, null, 4) + '\n');
    await rename(temporaryManifest, manifestPath);
    console.log('Compiled Atorit assets');
}

async function startReloadServer() {
    const express = require('express');
    const app = express();
    app.disable('x-powered-by');
    const port = 8080;
    const hotFile = path.join(publicDir, 'hot');
    const clients = new Set();
    const reload = `\n;(() => {
        if (window.atoritAssetReload) return;
        const endpoint = new URL('/__asset_reload', document.currentScript.src);
        window.atoritAssetReload = new EventSource(endpoint);
        window.atoritAssetReload.addEventListener('reload', () => location.reload());
    })();\n`;

    app.use((req, res, next) => {
        res.set('Access-Control-Allow-Origin', '*');
        next();
    });
    app.get('/__asset_reload', (req, res) => {
        res.set({ 'Content-Type': 'text/event-stream', 'Cache-Control': 'no-store' });
        res.flushHeaders();
        clients.add(res);
        res.on('close', () => clients.delete(res));
    });
    for (const file of Object.keys(scripts)) {
        app.get('/' + file, async (req, res, next) => {
            try {
                const contents = await readFile(path.join(publicDir, file), 'utf8');
                res.set('Cache-Control', 'no-store').type('js').send(contents + reload);
            } catch (error) {
                next(error);
            }
        });
    }
    app.use('/assets', express.static(path.join(publicDir, 'assets')));

    const server = await new Promise((resolve, reject) => {
        const listener = app.listen(port, '127.0.0.1', () => resolve(listener));
        listener.once('error', reject);
    });
    try {
        await writeFile(hotFile, 'http://127.0.0.1:' + port + '\n');
    } catch (error) {
        server.close();
        throw error;
    }
    console.log('Asset live reload is running on http://127.0.0.1:' + port);
    return {
        reload() {
            for (const client of clients) client.write('event: reload\ndata: assets\n\n');
        },
        async close() {
            for (const client of clients) client.end();
            server.close();
            await rm(hotFile, { force: true });
        },
    };
}

function affectedAssets(changedPaths) {
    const normalized = changedPaths.map(file => file.split(path.sep).join('/'));
    const rebuildStyles = normalized.some(file => /^(resources\/(sass|css)\/|node_modules\/)/.test(file) || Object.values(styles).includes(file));
    const scriptOutputs = Object.keys(scripts).filter(output => scripts[output].some(source => normalized.includes(source)));
    return { rebuildStyles, scriptOutputs };
}

async function main() {
    let fullBuildNeeded = false;
    try {
        await build();
    } catch (error) {
        if (!watch) throw error;
        fullBuildNeeded = true;
        console.error(error);
    }
    if (!watch) {
        compiler.close(() => {});
        return;
    }

    const reloadServer = hot ? await startReloadServer() : null;
    const watcher = chokidar.watch(['resources/sass', 'resources/css', ...Object.values(styles), ...Object.values(scripts).flat(), ...(hot ? ['resources/views'] : [])], {
        cwd: root,
        ignoreInitial: true,
        useFsEvents: false,
        usePolling: process.argv.includes('--poll'),
        interval: 1000,
    });
    watcher.once('ready', () => console.log('Watching Atorit asset sources'));
    watcher.on('error', error => console.error(error));
    let building = false;
    const pending = new Set();
    watcher.on('all', async (event, file) => {
        if (!['add', 'change', 'unlink'].includes(event)) return;
        pending.add(file);
        if (building) return;
        building = true;
        while (pending.size) {
            const changes = [...pending];
            pending.clear();
            const affected = affectedAssets(changes);
            try {
                if (fullBuildNeeded) await build();
                else if (affected.rebuildStyles || affected.scriptOutputs.length) await build(affected);
                fullBuildNeeded = false;
                reloadServer?.reload();
            } catch (error) {
                fullBuildNeeded = true;
                console.error(error);
            }
        }
        building = false;
    });

    const stop = async () => {
        await watcher.close();
        await reloadServer?.close();
        compiler.close(() => {});
    };
    process.once('SIGINT', stop);
    process.once('SIGTERM', stop);
}

main().catch(error => {
    console.error(error);
    process.exitCode = 1;
});
