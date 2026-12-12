import { test, expect, expectNoServerLeak, expectNoReflectedXss, expectGetRejected } from '../../fixtures/test';
import { AdminCrudListPage } from '../../fixtures/pages';

test.describe('E2E-ADM-JUD — Modul Pengajuan Judul Admin (sesi admin)', () => {
  test('E2E-ADM-JUD-001: halaman /admin/pengajuan-judul dimuat dengan HTTP 200 dan kontrol pencarian', async ({
    page,
  }) => {
    const judPage = new AdminCrudListPage(page, '/admin/pengajuan-judul', /pengajuan judul/i, 'input[name="q"]');
    const response = await judPage.goto();
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/admin\/pengajuan-judul\/?$/);

    await expect(judPage.heading).toBeVisible();
    await expect(judPage.searchInput).toBeVisible();
    await expect(judPage.table).toBeVisible();
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-JUD-002: parameter pencarian (?q=...) aman dari Reflected XSS', async ({ page }) => {
    await expectNoReflectedXss(page, '/admin/pengajuan-judul');
  });

  test('E2E-ADM-JUD-003: akses GET ke /store ditolak 404/405 serta /create & UUID invalid 404 tertangani', async ({
    page,
  }) => {
    await expectGetRejected(page, '/admin/pengajuan-judul/store');

    const judPage = new AdminCrudListPage(page, '/admin/pengajuan-judul', /pengajuan judul/i);
    expect((await judPage.gotoCreate())?.status()).toBe(200);
    await expectNoServerLeak(page);

    expect((await judPage.gotoDetail('00000000-0000-0000-0000-000000000000'))?.status()).toBe(404);
    await expectNoServerLeak(page);
  });
});
