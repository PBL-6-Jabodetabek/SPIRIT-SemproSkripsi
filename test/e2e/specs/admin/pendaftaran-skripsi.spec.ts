import { test, expect, expectNoServerLeak, expectNoReflectedXss, expectGetRejected } from '../../fixtures/test';
import { AdminCrudListPage } from '../../fixtures/pages';

test.describe('E2E-ADM-PSKR — Modul Pendaftaran Sidang Skripsi Admin (sesi admin)', () => {
  test('E2E-ADM-PSKR-001: halaman /admin/skripsi/pendaftaran dimuat dengan HTTP 200, pencarian, dan filter status', async ({
    page,
  }) => {
    const pskrPage = new AdminCrudListPage(page, '/admin/skripsi/pendaftaran', /pendaftaran sidang skripsi/i, '#q');
    const response = await pskrPage.goto();
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/admin\/skripsi\/pendaftaran\/?$/);

    await expect(pskrPage.heading).toBeVisible();
    await expect(pskrPage.searchInput).toBeVisible();
    await expect(page.locator('#status')).toBeVisible();
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-PSKR-002: halaman tambah pendaftaran /admin/skripsi/pendaftaran/create memuat select tugas akhir', async ({
    page,
  }) => {
    const pskrPage = new AdminCrudListPage(page, '/admin/skripsi/pendaftaran', /pendaftaran sidang skripsi/i, '#q');
    const response = await pskrPage.gotoCreate();
    expect(response?.status()).toBe(200);
    await expect(page.locator('#tugas_akhir_id')).toBeVisible();
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-PSKR-003: parameter pencarian (?q=...) aman dari Reflected XSS', async ({ page }) => {
    await expectNoReflectedXss(page, '/admin/skripsi/pendaftaran');
  });

  test('E2E-ADM-PSKR-004: GET /store & /verifikasi-sertifikat ditolak 404/405 dan detail UUID tidak terdaftar menghasilkan HTTP 404', async ({
    page,
  }) => {
    const fakeId = '00000000-0000-0000-0000-000000000000';
    await expectGetRejected(page, '/admin/skripsi/pendaftaran/store');
    await expectGetRejected(page, `/admin/skripsi/pendaftaran/${fakeId}/verifikasi-sertifikat`);

    const pskrPage = new AdminCrudListPage(page, '/admin/skripsi/pendaftaran', /pendaftaran sidang skripsi/i, '#q');
    expect((await pskrPage.gotoDetail(fakeId))?.status()).toBe(404);
    await expectNoServerLeak(page);
  });
});
