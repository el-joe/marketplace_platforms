const { defineConfig } = require('@playwright/test');
const path = require('path');

const root = path.resolve(__dirname, '..');

module.exports = defineConfig({
  testDir: './tests',
  fullyParallel: true,
  workers: Number(process.env.E2E_WORKERS || 4),
  retries: 0, // flakiness must be visible
  timeout: 90_000,
  expect: { timeout: 20_000 },
  forbidOnly: !!process.env.CI,
  reporter: [['list'], ['html', { open: 'never' }], ['json', { outputFile: 'test-results/results.json' }]],
  use: {
    // Desktop Chromium UA at phone size: an Android UA switches Flutter web to its
    // mobile-browser text input path, which is not a target of this app.
    viewport: { width: 390, height: 844 },
    deviceScaleFactor: 1,
    locale: 'en-US',
    timezoneId: 'Asia/Dubai',
    baseURL: process.env.APP_URL || 'http://localhost:5173',
    trace: 'retain-on-failure',
    screenshot: 'only-on-failure',
    actionTimeout: 20_000,
  },
  webServer: [
    {
      command: 'PHP_CLI_SERVER_WORKERS=8 php artisan serve --host 0.0.0.0 --port 8090 --no-reload',
      cwd: path.resolve(root, '../backend'),
      url: 'http://localhost:8090/api/customer/v1/countries',
      reuseExistingServer: true,
      timeout: 60_000,
    },
    {
      command: 'python3 -m http.server 5173',
      cwd: path.resolve(root, 'build/web_local'),
      url: 'http://localhost:5173/index.html',
      reuseExistingServer: true,
      timeout: 30_000,
    },
  ],
});
