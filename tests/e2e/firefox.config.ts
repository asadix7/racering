import { defineConfig } from '@playwright/test';
import common from './playwright.config';

export default defineConfig({
    ...common,
    outputDir: '/run-dir/firefox',
    reporter: [['list'], ['junit', { outputFile: '/run-dir/junit-firefox.xml' }]],
    projects: [{ name: 'firefox', testMatch: 'firefox-diagnostic.spec.ts', use: { browserName: 'firefox' } }],
});
