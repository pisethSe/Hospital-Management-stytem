import { expect, test } from '@playwright/test'

test.beforeEach(async ({ page }) => {
  await page.goto('/')
  await expect(page.getByRole('heading', { name: 'Staff sign in' })).toBeVisible()
  if (!process.env.HMS_TEST_URL) {
    // A stale Next.js build could still be proxying to a different database.
    const cookies = await page.context().cookies()
    expect(cookies.map((cookie) => cookie.name)).toContain('hms_e2e_session')
  }
})

test('nurse can sign in and view attendance without administrator access', async ({ page }) => {
  await page.getByLabel('Email address').fill('nurse@hms.test')
  await page.locator('input[name=password]').fill('Hms-demo-2026')
  await page.getByRole('button', { name: 'Sign in', exact: true }).click()
  await expect(page.getByRole('heading', { name: 'Hospital overview' })).toBeVisible()
  await expect(page.getByRole('link', { name: 'Add patient' })).toHaveCount(0)
  await page.getByRole('button', { name: 'Staff', exact: true }).click()
  await page.getByRole('link', { name: 'Attendance', exact: true }).click()
  await expect(page.getByRole('heading', { name: 'Attendance' })).toBeVisible()
  await expect(page.getByRole('button', { name: 'Clock in' })).toBeVisible()
  await expect(page.getByRole('link', { name: 'New attendance record' })).toHaveCount(0)
  const restricted = await page.request.get('/api/attendances/create', {
    headers: { Accept: 'application/json' },
  })
  expect(restricted.status()).toBe(403)
})

test.describe('administrator', () => {
  test.beforeEach(async ({ page }) => {
    await page.getByRole('button', { name: 'Open demo workspace' }).click()
    await expect(page.getByRole('heading', { name: 'Hospital overview' })).toBeVisible()
  })

  test('chart, search, account and sign out on a small screen', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 })
    await page.getByLabel('Chart period').selectOption('14')
    await expect(page.locator('.plot button')).toHaveCount(14)
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBe(390)
    await page.getByRole('button', { name: 'Search', exact: true }).click()
    await page.getByRole('dialog').getByRole('textbox').fill('PT-00001')
    await page.getByRole('link', { name: /John Smith.*PT-00001/ }).click()
    await expect(page.getByRole('heading', { name: 'John Smith' })).toBeVisible()
    await page.getByRole('link', { name: 'Medical history', exact: true }).click()
    await expect(page.getByRole('heading', { name: 'Prescriptions' })).toBeVisible()
    await page.getByRole('button', { name: 'Menu', exact: true }).click()
    await page.getByRole('button', { name: 'Sign out' }).click()
    await expect(page.getByRole('heading', { name: 'Staff sign in' })).toBeVisible()
  })

  test('register, find, book and reload an appointment', async ({ page }) => {
    const name = 'Browser' + Date.now()
    await page.getByRole('link', { name: 'Add patient', exact: true }).click()
    await page.locator('[name=first_name]').fill(name)
    await page.locator('[name=last_name]').fill('Sok')
    await page.locator('[name=gender]').selectOption('other')
    await page.getByRole('button', { name: 'Add patient' }).click()
    await page.getByRole('searchbox').fill(name)
    await page.getByRole('button', { name: 'Apply' }).click()
    await page
      .getByRole('link', { name: new RegExp(name) })
      .first()
      .click()
    await page.getByRole('link', { name: 'New appointment' }).click()
    await expect(page.locator('[name=patient_id] option:checked')).toContainText(name)
    await page.locator('[name=doctor_id]').selectOption('1')
    await page
      .locator('[name=appointment_date]')
      .fill(new Date(Date.now() + 86400000 * 10).toISOString().slice(0, 10))
    await page.locator('[name=appointment_time]').fill('16:' + String(Date.now() % 60).padStart(2, '0'))
    await page.locator('[name=reason]').fill('Booking check')
    await page.locator('form button[type=submit], form button.primary').last().click()
    await expect(page.getByRole('row').filter({ hasText: name })).toBeVisible()
    await page.reload()
    const row = page.getByRole('row').filter({ hasText: name })
    await expect(row).toContainText('Booking check')
    await row.click()
    await page.getByRole('link', { name: 'Edit' }).click()
    await page.locator('[name=status]').selectOption('confirmed')
    await page.getByRole('button', { name: 'Save changes' }).click()
    await expect(row).toContainText('Confirmed')
    // Release the slot for repeat runs against a disposable demo database.
    await row.click()
    page.once('dialog', (d) => d.accept())
    await page.getByRole('button', { name: 'Delete appointment' }).click()
    await expect(page.getByRole('heading', { name: 'Appointments', exact: true })).toBeVisible()
  })

  test('open every permitted module, form and report', async ({ page }) => {
    test.setTimeout(480000)
    const failures: string[] = []
    page.on('pageerror', (e) => failures.push(e.message))
    page.on('response', (r) => {
      if (r.status() >= 400) failures.push(r.url() + ' ' + r.status())
    })
    const session = await (await page.request.get('/api/session')).json()
    const routes = [
      'profile',
      'ux-settings',
      'stock/report',
      'schedules/calendar',
      'queue/dashboard',
      'reports/insurance',
      'reports/revenue',
      'reports/medicines',
      'reports/lab',
      'reports/patients',
      'reports/appointments',
      'lab-orders/1/result',
      'invoices/1/print',
      'prescriptions/1',
      'visits/1',
    ]
    for (const key of session.modules) {
      routes.push(key)
      if (!['audit-logs', 'reports', 'notifications'].includes(key)) routes.push(key + '/create')
    }
    for (const path of routes) {
      await test.step(path, async () => {
        await page.goto('/' + path)
        await expect(page.locator('main h1')).toBeVisible()
        await expect(page.locator('main [role=alert]')).toHaveCount(0)
        expect(
          await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth),
        ).toBeTruthy()
      })
    }
    expect(failures).toEqual([])
  })
})
