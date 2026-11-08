import { test, expect, expectNoServerLeak } from '../../fixtures/test';

test.describe('E2E-ADM-TPK — Modul Topik Dosen Admin (sesi admin)', () => {
  test('E2E-ADM-TPK-001: halaman index /admin/dosen/topik dimuat dengan status HTTP 200 dan elemen tabel lengkap', async ({
    page,
  }) => {
    const response = await page.goto('/admin/dosen/topik');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/admin\/dosen\/topik\/?$/);

    // Verifikasi Heading & Tombol Tambah
    await expect(page.locator('main').getByRole('heading', { level: 1, name: /topik dosen/i })).toBeVisible();
    await expect(page.getByRole('link', { name: /tambah topik/i })).toBeVisible();

    // Verifikasi Form Pencarian & Filter Dropdown
    await expect(page.locator('input[name="q"]')).toBeVisible();
    await expect(page.locator('select[name="dosen_id"]')).toBeVisible();
    await expect(page.locator('select[name="tahun_akademik_id"]')).toBeVisible();

    // Verifikasi Tabel & Header Kolom
    const table = page.locator('table');
    await expect(table).toBeVisible();
    await expect(table.getByText(/judul topik/i)).toBeVisible();
    await expect(table.getByText(/^dosen$/i)).toBeVisible();
    await expect(table.getByText(/tahun akademik/i)).toBeVisible();
    await expect(table.getByText(/kuota/i)).toBeVisible();
    await expect(table.getByRole('columnheader', { name: 'Aksi' })).toBeVisible();

    await expectNoServerLeak(page);
  });

  test('E2E-ADM-TPK-002: pencarian topik (?q=...) menyaring daftar tanpa membocorkan error', async ({ page }) => {
    const response = await page.goto('/admin/dosen/topik?q=Machine');
    expect(response?.status()).toBe(200);
    await expect(page.locator('input[name="q"]')).toHaveValue('Machine');
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-TPK-003: parameter pencarian (?q=...) aman dari Reflected XSS', async ({ page }) => {
    const xssPayload = '<script>window.__xssExecuted = true;</script><img src=x onerror="window.__xssExecuted=true">';
    const response = await page.goto(`/admin/dosen/topik?q=${encodeURIComponent(xssPayload)}`);
    expect(response?.status()).toBe(200);

    const xssTriggered = await page.evaluate(() => (window as unknown as Record<string, unknown>).__xssExecuted);
    expect(xssTriggered, 'Payload XSS tidak boleh dieksekusi pada /admin/dosen/topik').toBeUndefined();
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-TPK-004: halaman tambah topik /admin/dosen/top/create memuat form dan input konfigurasi kuota', async ({
    page,
  }) => {
    const response = await page.goto('/admin/dosen/topik/create');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/admin\/dosen\/topik\/create\/?$/);

    // Verifikasi Form Fields
    await expect(page.locator('#judul')).toBeVisible();
    await expect(page.locator('#uraian')).toBeVisible();
    await expect(page.locator('#kuota_min')).toBeVisible();
    await expect(page.locator('#kuota_max')).toBeVisible();
    await expect(page.locator('#dosen_id')).toBeVisible();
    await expect(page.locator('#tahun_akademik_id')).toBeVisible();
    await expect(page.getByRole('button', { name: /simpan/i })).toBeVisible();

    await expectNoServerLeak(page);
  });

  test('E2E-ADM-TPK-005: akses GET langsung ke endpoint mutasi /admin/dosen/topik/store ditolak dengan 404', async ({
    page,
  }) => {
    const response = await page.goto('/admin/dosen/topik/store');
    expect(response?.status(), 'GET /admin/dosen/topik/store harus menghasilkan 404').toBe(404);
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-TPK-006: detail topik dengan UUID tidak valid menghasilkan HTTP 404 tanpa leak', async ({
    page,
  }) => {
    const response = await page.goto('/admin/dosen/topik/00000000-0000-0000-0000-000000000000/detail');
    expect(response?.status(), 'UUID tidak valid harus menghasilkan HTTP 404').toBe(404);
    await expectNoServerLeak(page);
  });
});

