import { test, expect, expectNoServerLeak, expectNoReflectedXss, expectGetRejected } from '../../fixtures/test';
import { AdminCrudListPage } from '../../fixtures/pages';

test.describe('E2E-ADM-VER — Modul Verifikasi Berkas Sertifikat Admin (sesi admin)', () => {
  test('E2E-ADM-VER-001: /admin/verifikasi dan alias /verifikasi dimuat dengan HTTP 200, filter & pencarian', async ({
    page,
  }) => {
    const verifPage = new AdminCrudListPage(
      page,
      '/admin/verifikasi',
      /verifikasi berkas sertifikat mahasiswa/i,
      '#q'
    );
    const response = await verifPage.goto();
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/admin\/verifikasi\/?$/);

    await expect(verifPage.heading).toBeVisible();
    await expect(verifPage.searchInput).toBeVisible();
    await expect(page.locator('#status')).toBeVisible();
    await expectNoServerLeak(page);

    const aliasRes = await page.goto('/verifikasi');
    expect(aliasRes?.status()).toBe(200);
    await expect(page).toHaveURL(/\/admin\/verifikasi\/?$/);
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-VER-002: halaman /admin/verifikasi/create memuat select mahasiswa', async ({ page }) => {
    const verifPage = new AdminCrudListPage(
      page,
      '/admin/verifikasi',
      /verifikasi berkas sertifikat mahasiswa/i,
      '#q'
    );
    const response = await verifPage.gotoCreate();
    expect(response?.status()).toBe(200);
    await expect(page.locator('#mahasiswa_id')).toBeVisible();
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-VER-003: parameter pencarian (?q=...) aman dari Reflected XSS', async ({ page }) => {
    await expectNoReflectedXss(page, '/admin/verifikasi');
  });

  test('E2E-ADM-VER-004: GET /store & /verifikasi-sertifikat ditolak 404/405 dan UUID tidak terdaftar mengembalikan HTTP 404', async ({
    page,
  }) => {
    const fakeId = '00000000-0000-0000-0000-000000000000';
    await expectGetRejected(page, '/admin/verifikasi/store');
    await expectGetRejected(page, `/admin/verifikasi/${fakeId}/verifikasi-sertifikat`);

    const verifPage = new AdminCrudListPage(
      page,
      '/admin/verifikasi',
      /verifikasi berkas sertifikat mahasiswa/i,
      '#q'
    );
    expect((await verifPage.gotoDetail(fakeId))?.status()).toBe(404);
    await expectNoServerLeak(page);
  });
});
