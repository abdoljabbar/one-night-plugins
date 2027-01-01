const { defineConfig } = require('../../../tools/node_modules/@playwright/test');

module.exports = defineConfig({
  testDir: __dirname,
  testMatch: '*.spec.js',
  outputDir: '../../../tools/test-results/scroll-meter',
  workers: 1,
  timeout: 60000,
  reporter: 'line',
  use: {
    baseURL: 'http://127.0.0.1:' + (process.env.ONE_NIGHT_PORT || '8950'),
    channel: 'chrome',
    screenshot: 'only-on-failure',
  },
});
