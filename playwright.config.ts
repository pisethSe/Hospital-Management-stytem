import { defineConfig } from '@playwright/test'

export default defineConfig({
  testDir: 'tests',
  timeout: 120000,
  workers: 1,
  expect: { timeout: 15000 },
  use: {
    baseURL: process.env.HMS_TEST_URL || 'http://localhost:3000',
    viewport: { width: 1440, height: 960 },
    launchOptions: { executablePath: process.env.CHROMIUM_PATH || undefined },
  },
})
