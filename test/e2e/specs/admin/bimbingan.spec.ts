import { test, expect, expectNoServerLeak, expectGetRejected } from '../../fixtures/test';
import { AdminCrudListPage } from '../../fixtures/pages';

test.describe('E2E-ADM-BIM — Modul Bimbingan Sempro & Skripsi Admin (sesi admin)', () => {
  test('E2E-ADM-BIM-001: halaman /admin/sempro/bimbingan dimuat dengan HTTP 200 dan tabel daftar', async ({
    page,
  }) => {
    const bimPage = new AdminCrudListPage(page, '/admin/sempro/bimbingan', /bimbingan proposal/i, '#bimbingan-search');
    const response = await bimPage.goto();
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/admin\/sempro\/bimbingan\/?$/);

    await expect(bimPage.heading).toBeVisible();
    await expect(bimPage.searchInput).toBeVisible();
    await expect(page.getByRole('link', { name: /tambah bimbingan/i })).toBeVisible();
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-BIM-002: halaman /admin/skripsi/bimbingan dimuat dengan HTTP 200', async ({ page }) => {
    const bimPage = new AdminCrudListPage(page, '/admin/skripsi/bimbingan', /bimbingan skripsi/i, '#bimbingan-search');
    const response = await bimPage.goto();
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/admin\/skripsi\/bimbingan\/?$/);

    await expect(bimPage.heading).toBeVisible();
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-BIM-003: akses GET ke endpoint /store ditolak 404/405 serta /create & UUID invalid 404 tertangani', async ({
    page,
  }) => {
    await expectGetRejected(page, '/admin/sempro/bimbingan/store');
    await expectGetRejected(page, '/admin/skripsi/bimbingan/store');

    for (const base of ['/admin/sempro/bimbingan', '/admin/skripsi/bimbingan']) {
      const resCreate = await page.goto(`${base}/create`);
      expect(resCreate?.status()).toBe(200);
      await expectNoServerLeak(page);

      const res404 = await page.goto(`${base}/00000000-0000-0000-0000-000000000000`);
      expect(res404?.status()).toBe(404);
      await expectNoServerLeak(page);
    }
  });
});
