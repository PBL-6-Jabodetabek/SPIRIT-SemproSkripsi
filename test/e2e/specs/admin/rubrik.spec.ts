import { test, expect, expectNoServerLeak } from '../../fixtures/test';
import { AdminRubrikPage } from '../../fixtures/pages';

test.describe('E2E-ADM-RBK — Modul Rubrik Penilaian Admin (sesi admin)', () => {
  test('E2E-ADM-RBK-001: halaman index /admin/rubrik dimuat dengan status HTTP 200 dan elemen tabel lengkap', async ({
    page,
  }) => {
    const rubrikPage = new AdminRubrikPage(page);
    const response = await rubrikPage.goto();
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/admin\/rubrik\/?$/);

    await expect(rubrikPage.heading).toBeVisible();
    await expect(rubrikPage.addLink).toBeVisible();
    await expect(rubrikPage.searchInput).toBeVisible();

    await expect(rubrikPage.table).toBeVisible();
    await expect(rubrikPage.table.getByText(/nama rubrik/i)).toBeVisible();
    await expect(rubrikPage.table.getByText(/tipe/i)).toBeVisible();
    await expect(rubrikPage.table.getByText(/tahun akademik/i)).toBeVisible();

    await expectNoServerLeak(page);
  });

  test('E2E-ADM-RBK-002: pencarian rubrik (?q=...) menyaring daftar tanpa membocorkan error', async ({ page }) => {
    const rubrikPage = new AdminRubrikPage(page);
    const response = await rubrikPage.goto('?q=Proposal');
    expect(response?.status()).toBe(200);
    await expect(rubrikPage.searchInput).toHaveValue('Proposal');
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-RBK-003: parameter pencarian (?q=...) aman dari Reflected XSS', async ({ page }) => {
    const rubrikPage = new AdminRubrikPage(page);
    const xssPayload = '<script>window.__xssExecuted = true;</script><img src=x onerror="window.__xssExecuted=true">';
    const response = await rubrikPage.goto(`?q=${encodeURIComponent(xssPayload)}`);
    expect(response?.status()).toBe(200);

    const xssTriggered = await page.evaluate(() => (window as unknown as Record<string, unknown>).__xssExecuted);
    expect(xssTriggered, 'Payload XSS tidak boleh dieksekusi pada /admin/rubrik').toBeUndefined();
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-RBK-004: halaman tambah rubrik /admin/rubrik/create memuat form dan komponen kalkulasi', async ({
    page,
  }) => {
    const rubrikPage = new AdminRubrikPage(page);
    const response = await rubrikPage.gotoCreate();
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/admin\/rubrik\/create\/?$/);

    await expect(rubrikPage.namaInput).toBeVisible();
    await expect(rubrikPage.tipeSelect).toBeVisible();
    await expect(rubrikPage.tahunAkademikDisplay).toBeVisible();

    await rubrikPage.tipeSelect.selectOption('skripsi');
    await expect(rubrikPage.totalBobotWrap).toBeVisible();
    await expect(rubrikPage.submitButton).toBeVisible();

    await expectNoServerLeak(page);
  });

  test('E2E-ADM-RBK-005: akses GET langsung ke endpoint mutasi /admin/rubrik/store ditolak dengan 404/405', async ({
    page,
  }) => {
    const rubrikPage = new AdminRubrikPage(page);
    const response = await rubrikPage.gotoStoreDirectly();
    expect([404, 405], 'GET /admin/rubrik/store harus menghasilkan 404 atau 405').toContain(response?.status());
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-RBK-006: detail rubrik dengan UUID tidak terdaftar menghasilkan HTTP 404 tanpa leak', async ({
    page,
  }) => {
    const rubrikPage = new AdminRubrikPage(page);
    const response = await rubrikPage.gotoDetail('00000000-0000-0000-0000-000000000000');
    expect(response?.status(), 'UUID tidak valid harus menghasilkan HTTP 404').toBe(404);
    await expectNoServerLeak(page);
  });
});
