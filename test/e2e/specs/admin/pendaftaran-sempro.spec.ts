import { test, expect, expectNoServerLeak, expectNoReflectedXss, expectGetRejected } from '../../fixtures/test';
import { AdminCrudListPage } from '../../fixtures/pages';

test.describe('E2E-ADM-SEM — Modul Pendaftaran Sempro Admin (sesi admin)', () => {
  test('E2E-ADM-SEM-001: halaman /admin/sempro/pendaftaran dimuat dengan HTTP 200 dan ringkasan status', async ({
    page,
  }) => {
    const semproPage = new AdminCrudListPage(
      page,
      '/admin/sempro/pendaftaran',
      /pendaftaran seminar proposal/i,
      'input[name="q"]'
    );
    const response = await semproPage.goto();
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/admin\/sempro\/pendaftaran\/?$/);

    await expect(semproPage.heading).toBeVisible();
    await expect(page.getByText(/siap dijadwalkan/i).first()).toBeVisible();
    await expect(page.getByRole('link', { name: /tambah pendaftaran/i })).toBeVisible();
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-SEM-002: halaman tambah pendaftaran /admin/sempro/pendaftaran/create dimuat dengan HTTP 200', async ({
    page,
  }) => {
    const semproPage = new AdminCrudListPage(page, '/admin/sempro/pendaftaran', /pendaftaran seminar proposal/i);
    const response = await semproPage.gotoCreate();
    expect(response?.status()).toBe(200);
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-SEM-003: parameter pencarian (?q=...) aman dari Reflected XSS', async ({ page }) => {
    await expectNoReflectedXss(page, '/admin/sempro/pendaftaran');
  });

  test('E2E-ADM-SEM-004: akses GET ke /admin/sempro/pendaftaran/store ditolak 404/405 dan UUID tidak valid menghasilkan 404', async ({
    page,
  }) => {
    await expectGetRejected(page, '/admin/sempro/pendaftaran/store');

    const semproPage = new AdminCrudListPage(page, '/admin/sempro/pendaftaran', /pendaftaran seminar proposal/i);
    expect((await semproPage.gotoDetail('00000000-0000-0000-0000-000000000000'))?.status()).toBe(404);
    await expectNoServerLeak(page);
  });
});
