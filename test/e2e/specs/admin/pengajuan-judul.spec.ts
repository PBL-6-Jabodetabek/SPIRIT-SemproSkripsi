import { test, expect, expectNoServerLeak } from '../../fixtures/test';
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
    const judPage = new AdminCrudListPage(page, '/admin/pengajuan-judul', /pengajuan judul/i, 'input[name="q"]');
    const xssPayload = '<script>window.__xssExecuted = true;</script>';
    const response = await judPage.goto(`?q=${encodeURIComponent(xssPayload)}`);
    expect(response?.status()).toBe(200);

    const xssTriggered = await page.evaluate(() => (window as unknown as Record<string, unknown>).__xssExecuted);
    expect(xssTriggered).toBeUndefined();
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-JUD-003: akses GET ke /admin/pengajuan-judul/store ditolak dengan 404/405', async ({ page }) => {
    const judPage = new AdminCrudListPage(page, '/admin/pengajuan-judul', /pengajuan judul/i);
    const response = await judPage.gotoStoreDirectly();
    expect([404, 405]).toContain(response?.status());
    await expectNoServerLeak(page);
  });
});
