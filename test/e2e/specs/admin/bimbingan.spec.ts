import { test, expect, expectNoServerLeak } from '../../fixtures/test';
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

  test('E2E-ADM-BIM-003: akses GET ke /admin/sempro/bimbingan/store dan /admin/skripsi/bimbingan/store ditolak 404/405', async ({
    page,
  }) => {
    const semproBim = new AdminCrudListPage(page, '/admin/sempro/bimbingan', /bimbingan proposal/i);
    const skripsiBim = new AdminCrudListPage(page, '/admin/skripsi/bimbingan', /bimbingan skripsi/i);

    expect([404, 405]).toContain((await semproBim.gotoStoreDirectly())?.status());
    expect([404, 405]).toContain((await skripsiBim.gotoStoreDirectly())?.status());
    await expectNoServerLeak(page);
  });
});
