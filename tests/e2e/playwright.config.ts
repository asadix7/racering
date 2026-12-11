import { defineConfig } from '@playwright/test';

// Run through tests/e2e/run.sh (or `bin/impact full`), never directly on the host.
export default defineConfig({
    testDir: '.',
    outputDir: '/run-dir/e2e',
    snapshotPathTemplate: '{testDir}/__screenshots__/{arg}{ext}',
    // One worker, no retries: the tests share one database, and a flaky test must show up, not be retried away.
    workers: 1,
    retries: 0,
    fullyParallel: false,
    timeout: 90_000,
    expect: {
        timeout: 10_000,
        toHaveScreenshot: { maxDiffPixelRatio: 0.002, animations: 'disabled', caret: 'hide', scale: 'css' },
    },
    reporter: [['list'], ['junit', { outputFile: '/run-dir/junit-e2e.xml' }]],
    use: {
        baseURL: process.env.BASE_URL,
        locale: 'fa-IR',
        timezoneId: 'Asia/Tehran',
        viewport: { width: 1440, height: 900 },
        reducedMotion: 'reduce',
        serviceWorkers: 'block',
        actionTimeout: 15_000,
        navigationTimeout: 30_000,
        screenshot: 'only-on-failure',
        // draw every layer completely before a screenshot is taken
        launchOptions: { args: ['--disable-gpu', '--disable-partial-raster', '--disable-checker-imaging', '--run-all-compositor-stages-before-draw', '--force-color-profile=srgb'] },
    },
    // With one worker the files run in this order. Journeys change data, so they come last.
    projects: [
        { name: 'setup', testMatch: 'auth.setup.ts' },
        { name: 'visual', testMatch: 'visual.spec.ts', dependencies: ['setup'] },
        { name: 'crawl', testMatch: 'crawl.spec.ts', dependencies: ['setup'] },
        { name: 'journeys', testMatch: 'journeys/*.spec.ts', dependencies: ['setup'] },
    ],
});
