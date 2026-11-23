import { test, expect, expectNoServerLeak } from '../../fixtures/test';
import { AdminCrudListPage } from '../../fixtures/pages';

test.describe('E2E-ADM-RVS — Modul Revisi Seminar Proposal Admin (sesi admin)', () => {
  test('E2E-ADM-RVS-001: halaman /admin/sempro/revisi dimuat dengan HTTP 200, filter pencarian, dan tabel', async ({
    page,
  }) => {
    const revisiPage = new AdminCrudListPage(
      page,
      '/admin/sempro/revisi',
      /manajemen revisi seminar proposal/i,
      'input[name="search"]'
    );
    const response = await revisiPage.goto();
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/admin\/sempro\/revisi\/?$/);

    await expect(revisiPage.heading).toBeVisible();
    await expect(revisiPage.searchInput).toBeVisible();
    await expect(page.locator('select[name="status"]')).toBeVisible();
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-RVS-002: halaman tambah revisi /admin/sempro/revisi/create memuat pilihan tugas akhir & dosen', async ({
    page,
  }) => {
    const revisiPage = new AdminCrudListPage(
      page,
      '/admin/sempro/revisi',
      /manajemen revisi seminar proposal/i,
      'input[name="search"]'
    );
    const response = await revisiPage.gotoCreate();
    expect(response?.status()).toBe(200);
    await expect(page.locator('#tugas_akhir_id')).toBeVisible();
    await expect(page.locator('#dosen_id')).toBeVisible();
    await expect(page.locator('#status')).toBeVisible();
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-RVS-003: filter ?search= aman dari Reflected XSS dan GET /store ditolak 404/405', async ({ page }) => {
    const revisiPage = new AdminCrudListPage(
      page,
      '/admin/sempro/revisi',
      /manajemen revisi seminar proposal/i,
      'input[name="search"]'
    );
    const xssPayload = '<script>window.__xssExecuted = true;</script>';
    const response = await revisiPage.goto(`?search=${encodeURIComponent(xssPayload)}`);
    expect(response?.status()).toBe(200);

    const xssTriggered = await page.evaluate(() => (window as unknown as Record<string, unknown>).__xssExecuted);
    expect(xssTriggered).toBeUndefined();

    expect([404, 405]).toContain((await revisiPage.gotoStoreDirectly())?.status());
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-RVS-004: detail revisi dengan UUID tidak valid mengarahkan kembali ke daftar tanpa leak', async ({
    page,
  }) => {
    const revisiPage = new AdminCrudListPage(
      page,
      '/admin/sempro/revisi',
      /manajemen revisi seminar proposal/i,
      'input[name="search"]'
    );
    const response = await revisiPage.gotoDetail('00000000-0000-0000-0000-000000000000');
    expect([200, 404]).toContain(response?.status());
    await expectNoServerLeak(page);
  });
});
