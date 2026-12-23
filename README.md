# HMS · Hospital Management

**Project owner** [pisethSe](https://github.com/pisethSe)

HMS brings appointment bookings, patient charts, the waiting queue, clinical records and hospital billing into a staff workspace. The dashboard shows appointments for the last 7 or 14 days, who is waiting and how many beds are available.

![HMS dashboard showing appointment volume and the patient queue](docs/dashboard.png)

## Run locally

Install PHP 8.3 or later with PDO SQLite, SQLite3, mbstring, XML, cURL and the standard Laravel extensions. Install Composer 2, Node.js 22.13 or later and pnpm 11. The tested setup uses PHP 8.4 and Node.js 24.

```sh
git clone https://github.com/pisethSe/Hospital-Management-stytem.git
cd Hospital-Management-stytem
pnpm install --frozen-lockfile
pnpm run setup
```

Choose one setup for the empty local database.

- **Try sample data.** Run `php api/artisan db:seed` before creating any accounts. Then run `pnpm dev`, visit [localhost:3000](http://localhost:3000) and choose **Open demo workspace**.
- **Start empty.** Run `pnpm dev` and visit [localhost:3000](http://localhost:3000). Create the first administrator. Add staff under **Administration → Staff accounts** and create doctors under **Staff → Doctors**. First-account registration closes after setup.

The setup script installs PHP dependencies and creates `api/.env`, an application key and `api/database/database.sqlite`. Existing keys and databases are preserved. Keep the PHP service on the loopback interface. Next.js forwards same-origin requests under `/api` to Laravel on port 8100. Laravel handles session cookies, CSRF checks, role authorization and validation. Password reset messages use the local log mailer by default. Set `APP_URL` and configure mail delivery for another environment.

### Demo roles

On a seeded local installation, use the password `Hms-demo-2026` for any account below.

| Role | Email |
| --- | --- |
| Administrator | admin@hms.test |
| Receptionist | receptionist@hms.test |
| Doctor | doctor1@hms.test |
| Nurse | nurse@hms.test |
| Pharmacist | pharmacist@hms.test |
| Laboratory | labstaff@hms.test |
| Cashier | cashier@hms.test |

Use synthetic records only. The demo credentials are public. Never expose a seeded database to the internet or store real patient information in it. This is a development project. A clinical deployment needs independent privacy and security review, a production PHP server, TLS, access and retention policies, backup recovery tests, and a protected database.

## Staff workflows

- **Reception** — Search by patient name, phone or ID. Book appointments, check doctor availability for the selected time, issue queue tickets and call the next patient.
- **Clinical care** — Record visits, diagnoses, observations, treatment plans, allergies and chronic conditions. Review patient history, issue prescriptions and enter lab results.
- **Inpatient care** — Assign rooms and available beds, discharge patients and write discharge summaries.
- **Pharmacy and laboratory** — Track stock movements, suppliers, purchase orders, partial deliveries, dispensing and lab tests. Print lab results from the order.
- **Billing** — Create itemized invoices, take payments, manage insurance providers and policies, and review claims. Print invoices and filter reports.
- **Administration** — Manage users, departments, monthly staff schedules, attendance and audit logs. Staff can clock themselves in and out. Administrators can correct attendance records.
- **Preferences** — Adjust language, theme, text size, sidebar, landing page, table density, row count and form layout. Khmer uses the bundled translations, with English fallback for missing labels.

## Project layout

| Location | Purpose |
| --- | --- |
| `app/`, `components/`, `lib/` | Next.js 16 App Router, React, TypeScript and Tailwind CSS 4 |
| `public/` | HMS mark and hospital illustration |
| `api/` | Laravel 13 JSON controllers, routes, Eloquent models, SQLite migrations, seeders and PHP tests |
| `tests/` | Playwright browser checks |
| `docs/` | [Design notes](docs/design.md) and screenshots |

## Verify changes

```sh
pnpm test
pnpm build
pnpm start
```

The first command runs Laravel tests with in-memory SQLite followed by TypeScript checks. The last two build and serve the optimized web client alongside the local PHP server. Stop the development server before starting the optimized build.

To run the browser suite, start the app with a disposable seeded database, then run the commands below in a second terminal. The tests write a synthetic patient and create, update and delete a booking.

```sh
pnpm exec playwright install chromium
pnpm test:e2e
```

Set `CHROMIUM_PATH` to use an existing Chromium binary. Set `HMS_TEST_URL` to change the local test URL.

The application uses the [MIT license](LICENSE). The project-local [Unslop skill](.agents/skills/unslop/SKILL.md) by Damir Sokolovsky retains its separate [CC BY 4.0 license](.agents/skills/unslop/LICENSE).
