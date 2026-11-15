import { test, expect, expectNoServerLeak } from '../../fixtures/test';

test.describe('E2E-ADM-LOK — Modul Lokasi Sidang Admin (sesi admin)', () => {
  test('E2E-ADM-LOK-001: halaman index /admin/lokasi dimuat dengan status HTTP 200 dan elemen tabel lengkap', async ({
    page,
  }) => {
    const response = await page.goto('/admin/lokasi');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/admin\/lokasi\/?$/);

    // Verifikasi Heading & Tombol Tambah
    await expect(page.locator('main').getByRole('heading', { name: /manajemen lokasi/i })).toBeVisible();
    await expect(page.getByRole('link', { name: /tambah lokasi/i })).toBeVisible();

    // Verifikasi Input Pencarian
    await expect(page.locator('input[name="q"]')).toBeVisible();

    // Verifikasi Tabel & Header Kolom
    const table = page.locator('table');
    await expect(table).toBeVisible();
    await expect(table.getByText(/^gedung$/i)).toBeVisible();
    await expect(table.getByText(/^ruangan$/i)).toBeVisible();
    await expect(table.getByText(/jenis pelaksanaan/i)).toBeVisible();
    await expect(table.getByText(/link \/ tautan/i)).toBeVisible();
    await expect(table.getByRole('columnheader', { name: /aksi/i })).toBeVisible();

    await expectNoServerLeak(page);
  });

  test('E2E-ADM-LOK-002: pencarian lokasi (?q=...) menyaring daftar tanpa membocorkan error', async ({ page }) => {
    const response = await page.goto('/admin/lokasi?q=Ruang');
    expect(response?.status()).toBe(200);
    await expect(page.locator('input[name="q"]')).toHaveValue('Ruang');
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-LOK-003: parameter pencarian (?q=...) aman dari Reflected XSS', async ({ page }) => {
    const xssPayload = '<script>window.__xssExecuted = true;</script><img src=x onerror="window.__xssExecuted=true">';
    const response = await page.goto(`/admin/lokasi?q=${encodeURIComponent(xssPayload)}`);
    expect(response?.status()).toBe(200);

    const xssTriggered = await page.evaluate(() => (window as unknown as Record<string, unknown>).__xssExecuted);
    expect(xssTriggered, 'Payload XSS tidak boleh dieksekusi pada /admin/lokasi').toBeUndefined();
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-LOK-004: halaman tambah lokasi /admin/lokasi/create memuat form dan field konfigurasi', async ({
    page,
  }) => {
    const response = await page.goto('/admin/lokasi/create');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/admin\/lokasi\/create\/?$/);

    // Verifikasi Form Fields
    await expect(page.locator('#gedung')).toBeVisible();
    await expect(page.locator('#ruangan')).toBeVisible();
    await expect(page.locator('#jenis_pelaksanaan')).toBeVisible();
    await expect(page.locator('#link')).toBeVisible();
    await expect(page.getByRole('button', { name: /simpan data/i })).toBeVisible();

    await expectNoServerLeak(page);
  });

  test('E2E-ADM-LOK-005: akses GET langsung ke endpoint mutasi /admin/lokasi/store ditolak dengan 404', async ({
    page,
  }) => {
    const response = await page.goto('/admin/lokasi/store');
    expect(response?.status(), 'GET /admin/lokasi/store harus menghasilkan 404').toBe(404);
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-LOK-006: detail lokasi dengan ID tidak valid / tidak terdaftar menghasilkan HTTP 404 tanpa leak', async ({
    page,
  }) => {
    const response = await page.goto('/admin/lokasi/999999');
    expect(response?.status(), 'ID tidak terdaftar harus menghasilkan HTTP 404').toBe(404);
    await expectNoServerLeak(page);
  });
});
