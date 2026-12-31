const { defineConfig } = require('@playwright/test');

module.exports = defineConfig({
  testDir: '../acceptance',
  outputDir: './test-results',
  workers: 1,
  timeout: 60000,
  reporter: 'line',
  use: {
    baseURL: 'http://127.0.0.1:8947',
    channel: 'chrome',
    screenshot: 'only-on-failure',
  },
});
