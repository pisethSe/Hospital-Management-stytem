import { defineConfig, type PlaywrightTestConfig } from '@playwright/test'
import { randomUUID } from 'node:crypto'
import { rmSync } from 'node:fs'
import { resolve } from 'node:path'

const externalURL = process.env.HMS_TEST_URL

function localServers(): PlaywrightTestConfig['webServer'] {
  const origin = new URL(process.env.HMS_API_ORIGIN || 'http://127.0.0.1:8100')
  if (origin.hostname !== '127.0.0.1' || origin.protocol !== 'http:' || !origin.port)
    throw new Error('Local browser tests need an HTTP API on 127.0.0.1 with a port.')

  const db = resolve('api/database', 'playwright-' + randomUUID() + '.sqlite')
  process.once('exit', () => rmSync(db, { force: true }))

  return [
    {
      command:
        'php api/artisan migrate --seed --force --quiet && php -S 127.0.0.1:' +
        origin.port +
        ' -t api/public api/public/index.php',
      port: Number(origin.port),
      reuseExistingServer: false,
      stderr: 'ignore',
      env: {
        APP_ENV: 'local',
        APP_CONFIG_CACHE: db + '.config.php',
        DB_CONNECTION: 'sqlite',
        DB_DATABASE: db,
        DB_URL: '',
        BCRYPT_ROUNDS: '4',
        SESSION_DRIVER: 'database',
        SESSION_COOKIE: 'hms_e2e_session',
        SESSION_SECURE_COOKIE: 'false',
        CACHE_STORE: 'database',
      },
    },
    {
      command: 'pnpm exec next start -H 127.0.0.1 -p 3100',
      url: 'http://127.0.0.1:3100',
      reuseExistingServer: false,
    },
  ]
}

export default defineConfig({
  testDir: 'tests',
  testMatch: '**/*.spec.ts',
  timeout: 120000,
  workers: 1,
  expect: { timeout: 15000 },
  webServer: externalURL ? undefined : localServers(),
  use: {
    baseURL: externalURL || 'http://127.0.0.1:3100',
    viewport: { width: 1440, height: 960 },
    launchOptions: { executablePath: process.env.CHROMIUM_PATH || undefined },
  },
})
