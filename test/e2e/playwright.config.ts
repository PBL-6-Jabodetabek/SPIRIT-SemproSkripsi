import { defineConfig, devices } from '@playwright/test';
import path from 'path';
import { AUTH_STATE } from './fixtures/users';

/**
 * SPIRIT Academic — E2E Test Configuration (Playwright)
 *
 * Prasyarat:
 *  - Database (PostgreSQL/MySQL) aktif dan sudah di-migrate + di-seed (`php jabodetabek migrate` & seed).
 *  - File `.env` di root proyek sudah terisi koneksi DB yang valid.
 *
 * Server PHP built-in dinyalakan otomatis oleh Playwright (lihat `webServer`).
 */
const ROOT_DIR = path.resolve(__dirname, '..', '..');
const HOST = process.env.E2E_HOST ?? '127.0.0.1';
const PORT = Number(process.env.E2E_PORT ?? 8000);
const BASE_URL = process.env.E2E_BASE_URL ?? `http://${HOST}:${PORT}`;

/**
 * Matriks Target Perangkat: 3 Desktop Browser (Laptop/Desktop) + 2 Tablet (iPad Portrait & Landscape) + 1 Mobile (Smartphone).
 * Ukuran layar mobile menggunakan profil Google Pixel 7 (412x839 touch viewport).
 */
const TARGET_DEVICES = [
  // 3 Desktop Browsers
  { id: 'chromium', device: devices['Desktop Chrome'] },
  { id: 'firefox', device: devices['Desktop Firefox'] },
  { id: 'webkit', device: devices['Desktop Safari'] },

  // Tablet Portrait & Landscape (iPad Pro 11)
  { id: 'tablet', device: devices['iPad Pro 11'] },
  { id: 'tablet-landscape', device: devices['iPad Pro 11 landscape'] },

  // Mobile (Smartphone Portrait)
  { id: 'mobile', device: devices['Pixel 7'] },
];

export default defineConfig({
  testDir: path.resolve(__dirname, 'specs'),
  outputDir: path.resolve(__dirname, '.artifacts', 'results'),
  fullyParallel: false, // PHP built-in server bersifat single-thread & data DB dibagi bersama
  workers: 1,
  retries: process.env.CI ? 1 : 0,
  timeout: 30_000,
  expect: { timeout: 5_000 },
  reporter: [
    ['list'],
    ['html', { outputFolder: path.resolve(__dirname, '.artifacts', 'html-report'), open: 'never' }],
  ],
  use: {
    baseURL: BASE_URL,
    locale: 'id-ID',
    trace: 'retain-on-failure',
    screenshot: 'only-on-failure',
    video: 'retain-on-failure',
  },
  projects: [
    // 1) Login sekali per role -> simpan storageState di ./.auth/*.json (berjalan di Chromium, session cookie valid lintas browser)
    {
      name: 'setup',
      testMatch: /auth\.setup\.ts/,
      use: { ...devices['Desktop Chrome'] },
    },

    // 2) Matriks pengujian lengkap per perangkat dan per role
    ...TARGET_DEVICES.flatMap(({ id, device }) => [
      {
        name: `${id}-guest`,
        testMatch: /guest\/.*\.spec\.ts/,
        use: { ...device },
      },
      {
        name: `${id}-admin`,
        testMatch: /admin\/.*\.spec\.ts/,
        dependencies: ['setup'],
        use: { ...device, storageState: AUTH_STATE('admin') },
      },
      {
        name: `${id}-dosen`,
        testMatch: /dosen\/.*\.spec\.ts/,
        dependencies: ['setup'],
        use: { ...device, storageState: AUTH_STATE('dosen') },
      },
      {
        name: `${id}-mahasiswa`,
        testMatch: /mahasiswa\/.*\.spec\.ts/,
        dependencies: ['setup'],
        use: { ...device, storageState: AUTH_STATE('mahasiswa') },
      },
    ]),
  ],
  webServer: {
    command: `php -S ${HOST}:${PORT} index.php`,
    cwd: ROOT_DIR,
    url: `${BASE_URL}/login`,
    reuseExistingServer: !process.env.CI,
    timeout: 30_000,
  },
});

