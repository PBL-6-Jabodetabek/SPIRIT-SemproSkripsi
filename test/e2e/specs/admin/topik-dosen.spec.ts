import { test, expect, expectNoServerLeak } from '../../fixtures/test';
import { AdminTopikDosenPage } from '../../fixtures/pages';

test.describe('E2E-ADM-TPK — Modul Topik Dosen Admin (sesi admin)', () => {
  test('E2E-ADM-TPK-001: halaman index /admin/dosen/topik dimuat dengan status HTTP 200 dan elemen tabel lengkap', async ({
    page,
  }) => {
    const topikPage = new AdminTopikDosenPage(page);
    const response = await topikPage.goto();
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/admin\/dosen\/topik\/?$/);

    await expect(topikPage.heading).toBeVisible();
    await expect(topikPage.addLink).toBeVisible();
    await expect(topikPage.searchInput).toBeVisible();
    await expect(topikPage.dosenFilter).toBeVisible();
    await expect(topikPage.tahunAkademikFilter).toBeVisible();

    await expect(topikPage.table).toBeVisible();
    await expect(topikPage.table.getByText(/judul topik/i)).toBeVisible();
    await expect(topikPage.table.getByText(/^dosen$/i)).toBeVisible();
    await expect(topikPage.table.getByText(/tahun akademik/i)).toBeVisible();
    await expect(topikPage.table.getByText(/kuota/i)).toBeVisible();
    await expect(topikPage.table.getByRole('columnheader', { name: 'Aksi' })).toBeVisible();

    await expectNoServerLeak(page);
  });

  test('E2E-ADM-TPK-002: pencarian topik (?q=...) menyaring daftar tanpa membocorkan error', async ({ page }) => {
    const topikPage = new AdminTopikDosenPage(page);
    const response = await topikPage.goto('?q=Machine');
    expect(response?.status()).toBe(200);
    await expect(topikPage.searchInput).toHaveValue('Machine');
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-TPK-003: parameter pencarian (?q=...) aman dari Reflected XSS', async ({ page }) => {
    const topikPage = new AdminTopikDosenPage(page);
    const xssPayload = '<script>window.__xssExecuted = true;</script><img src=x onerror="window.__xssExecuted=true">';
    const response = await topikPage.goto(`?q=${encodeURIComponent(xssPayload)}`);
    expect(response?.status()).toBe(200);

    const xssTriggered = await page.evaluate(() => (window as unknown as Record<string, unknown>).__xssExecuted);
    expect(xssTriggered, 'Payload XSS tidak boleh dieksekusi pada /admin/dosen/topik').toBeUndefined();
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-TPK-004: halaman tambah topik /admin/dosen/topik/create memuat form dan input konfigurasi kuota', async ({
    page,
  }) => {
    const topikPage = new AdminTopikDosenPage(page);
    const response = await topikPage.gotoCreate();
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/admin\/dosen\/topik\/create\/?$/);

    await expect(topikPage.judulInput).toBeVisible();
    await expect(topikPage.uraianInput).toBeVisible();
    await expect(topikPage.kuotaMinInput).toBeVisible();
    await expect(topikPage.kuotaMaxInput).toBeVisible();
    await expect(topikPage.dosenSelect).toBeVisible();
    await expect(topikPage.tahunAkademikSelect).toBeVisible();
    await expect(topikPage.submitButton).toBeVisible();

    await expectNoServerLeak(page);
  });

  test('E2E-ADM-TPK-005: akses GET langsung ke endpoint mutasi /admin/dosen/topik/store ditolak dengan 404/405', async ({
    page,
  }) => {
    const topikPage = new AdminTopikDosenPage(page);
    const response = await topikPage.gotoStoreDirectly();
    expect([404, 405], 'GET /admin/dosen/topik/store harus menghasilkan 404 atau 405').toContain(response?.status());
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-TPK-006: detail topik dengan UUID tidak valid menghasilkan HTTP 404 tanpa leak', async ({
    page,
  }) => {
    const topikPage = new AdminTopikDosenPage(page);
    const response = await topikPage.gotoDetail('00000000-0000-0000-0000-000000000000', '/detail');
    expect(response?.status(), 'UUID tidak valid harus menghasilkan HTTP 404').toBe(404);
    await expectNoServerLeak(page);
  });
});
