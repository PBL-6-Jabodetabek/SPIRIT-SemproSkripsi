import { test, expect, expectNoServerLeak } from '../../fixtures/test';

test.describe('E2E-ADM-JDW — Modul Penjadwalan Sidang Admin (sesi admin)', () => {
  test('E2E-ADM-JDW-001: halaman index /admin/penjadwalan dimuat dengan status HTTP 200 dan layout lengkap', async ({
    page,
  }) => {
    const response = await page.goto('/admin/penjadwalan');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/admin\/penjadwalan\/?$/);

    // Verifikasi Heading & Subtitle
    await expect(page.locator('main').getByRole('heading', { level: 1, name: /penjadwalan seminar & sidang/i })).toBeVisible();

    // Verifikasi Input Form Penjadwalan
    await expect(page.locator('#schedule-date')).toBeVisible();
    await expect(page.locator('#schedule-start')).toBeVisible();
    await expect(page.locator('#schedule-type')).toBeVisible();

    // Verifikasi Tabel Daftar Jadwal & Input Pencarian
    await expect(page.locator('#search-input')).toBeVisible();
    const table = page.locator('table');
    await expect(table).toBeVisible();

    await expectNoServerLeak(page);
  });

  test('E2E-ADM-JDW-002: pencarian jadwal (?q=...) menyaring daftar tanpa membocorkan error', async ({ page }) => {
    const response = await page.goto('/admin/penjadwalan?q=Sistem');
    expect(response?.status()).toBe(200);
    await expect(page.locator('#search-input')).toHaveValue('Sistem');
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-JDW-003: parameter pencarian (?q=...) aman dari Reflected XSS', async ({ page }) => {
    const xssPayload = '<script>window.__xssExecuted = true;</script><img src=x onerror="window.__xssExecuted=true">';
    const response = await page.goto(`/admin/penjadwalan?q=${encodeURIComponent(xssPayload)}`);
    expect(response?.status()).toBe(200);

    const xssTriggered = await page.evaluate(() => (window as unknown as Record<string, unknown>).__xssExecuted);
    expect(xssTriggered, 'Payload XSS tidak boleh dieksekusi pada /admin/penjadwalan').toBeUndefined();
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-JDW-004: navigasi kalender dan pemilihan tipe jadwal (sempro / skripsi) berfungsi responsif', async ({
    page,
  }) => {
    const response = await page.goto('/admin/penjadwalan');
    expect(response?.status()).toBe(200);

    // Ganti tipe penjadwalan ke skripsi
    const typeSelect = page.locator('#schedule-type');
    await typeSelect.selectOption('skripsi');
    await expect(typeSelect).toHaveValue('skripsi');

    // Verifikasi tombol navigasi kalender
    await expect(page.locator('#calendar-prev')).toBeVisible();
    await expect(page.locator('#calendar-next')).toBeVisible();

    await expectNoServerLeak(page);
  });

  test('E2E-ADM-JDW-005: akses GET langsung ke endpoint mutasi /admin/penjadwalan/store ditolak dengan 404', async ({
    page,
  }) => {
    const response = await page.goto('/admin/penjadwalan/store');
    expect(response?.status(), 'GET /admin/penjadwalan/store harus menghasilkan 404').toBe(404);
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-JDW-006: detail jadwal dengan UUID tidak terdaftar menghasilkan HTTP 404 tanpa leak', async ({
    page,
  }) => {
    const response = await page.goto('/admin/penjadwalan/00000000-0000-0000-0000-000000000000');
    expect(response?.status(), 'UUID tidak valid harus menghasilkan HTTP 404').toBe(404);
    await expectNoServerLeak(page);
  });
});
