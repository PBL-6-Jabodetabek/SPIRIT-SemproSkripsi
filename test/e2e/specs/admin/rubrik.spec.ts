import { test, expect, expectNoServerLeak } from '../../fixtures/test';

test.describe('E2E-ADM-RBK — Modul Rubrik Penilaian Admin (sesi admin)', () => {
  test('E2E-ADM-RBK-001: halaman index /admin/rubrik dimuat dengan status HTTP 200 dan elemen tabel lengkap', async ({
    page,
  }) => {
    const response = await page.goto('/admin/rubrik');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/admin\/rubrik\/?$/);

    // Verifikasi Heading & Tombol Tambah
    await expect(page.locator('main').getByRole('heading', { name: /rubrik penilaian/i })).toBeVisible();
    await expect(page.getByRole('link', { name: /tambah rubrik/i })).toBeVisible();

    // Verifikasi Filter Pencarian
    await expect(page.locator('#q')).toBeVisible();

    // Verifikasi Tabel & Header Kolom
    const table = page.locator('table');
    await expect(table).toBeVisible();
    await expect(table.getByText(/nama rubrik/i)).toBeVisible();
    await expect(table.getByText(/tipe/i)).toBeVisible();
    await expect(table.getByText(/tahun akademik/i)).toBeVisible();

    await expectNoServerLeak(page);
  });

  test('E2E-ADM-RBK-002: pencarian rubrik (?q=...) menyaring daftar tanpa membocorkan error', async ({ page }) => {
    const response = await page.goto('/admin/rubrik?q=Proposal');
    expect(response?.status()).toBe(200);
    await expect(page.locator('#q')).toHaveValue('Proposal');
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-RBK-003: parameter pencarian (?q=...) aman dari Reflected XSS', async ({ page }) => {
    const xssPayload = '<script>window.__xssExecuted = true;</script><img src=x onerror="window.__xssExecuted=true">';
    const response = await page.goto(`/admin/rubrik?q=${encodeURIComponent(xssPayload)}`);
    expect(response?.status()).toBe(200);

    const xssTriggered = await page.evaluate(() => (window as unknown as Record<string, unknown>).__xssExecuted);
    expect(xssTriggered, 'Payload XSS tidak boleh dieksekusi pada /admin/rubrik').toBeUndefined();
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-RBK-004: halaman tambah rubrik /admin/rubrik/create memuat form dan komponen kalkulasi', async ({
    page,
  }) => {
    const response = await page.goto('/admin/rubrik/create');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/admin\/rubrik\/create\/?$/);

    // Verifikasi Form Utama
    await expect(page.locator('#nama')).toBeVisible();
    await expect(page.locator('#tipe')).toBeVisible();
    await expect(page.locator('#tahun_akademik_display')).toBeVisible();

    // Verifikasi Section Komponen Penilaian & Indikator Bobot saat tipe skripsi
    await page.locator('#tipe').selectOption('skripsi');
    await expect(page.locator('#total-bobot-wrap')).toBeVisible();
    await expect(page.getByRole('button', { name: /simpan/i })).toBeVisible();

    await expectNoServerLeak(page);
  });

  test('E2E-ADM-RBK-005: akses GET langsung ke endpoint mutasi /admin/rubrik/store ditolak dengan 404', async ({
    page,
  }) => {
    const response = await page.goto('/admin/rubrik/store');
    expect(response?.status(), 'GET /admin/rubrik/store harus menghasilkan 404').toBe(404);
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-RBK-006: detail rubrik dengan UUID tidak terdaftar menghasilkan HTTP 404 tanpa leak', async ({
    page,
  }) => {
    const response = await page.goto('/admin/rubrik/00000000-0000-0000-0000-000000000000');
    expect(response?.status(), 'UUID tidak valid harus menghasilkan HTTP 404').toBe(404);
    await expectNoServerLeak(page);
  });
});

