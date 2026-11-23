import { test, expect, expectNoServerLeak } from '../../fixtures/test';
import { AdminCrudListPage } from '../../fixtures/pages';

test.describe('E2E-ADM-PNS — Modul Penilaian & Hasil Seminar Proposal Admin (sesi admin)', () => {
  test('E2E-ADM-PNS-001: halaman /admin/sempro/penilaian dimuat dengan HTTP 200, pencarian, filter status, dan tabel', async ({
    page,
  }) => {
    const penilaianPage = new AdminCrudListPage(page, '/admin/sempro/penilaian', /penilaian seminar proposal/i, '#q');
    const response = await penilaianPage.goto();
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/admin\/sempro\/penilaian\/?$/);

    await expect(penilaianPage.heading).toBeVisible();
    await expect(penilaianPage.searchInput).toBeVisible();
    await expect(page.locator('#status')).toBeVisible();
    await expect(penilaianPage.table).toBeVisible();
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-PNS-002: halaman tambah penilaian /admin/sempro/penilaian/create memuat pilihan jadwal atau empty-state', async ({
    page,
  }) => {
    const penilaianPage = new AdminCrudListPage(page, '/admin/sempro/penilaian', /penilaian seminar proposal/i, '#q');
    const response = await penilaianPage.gotoCreate();
    expect(response?.status()).toBe(200);
    await expect(
      page.locator('#jadwal_id').or(page.getByText(/belum ada jadwal|sudah memiliki penilaian final/i)).first()
    ).toBeVisible();
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-PNS-003: parameter pencarian (?q=...) aman dari Reflected XSS', async ({ page }) => {
    const penilaianPage = new AdminCrudListPage(page, '/admin/sempro/penilaian', /penilaian seminar proposal/i, '#q');
    const xssPayload = '<script>window.__xssExecuted = true;</script>';
    const response = await penilaianPage.goto(`?q=${encodeURIComponent(xssPayload)}`);
    expect(response?.status()).toBe(200);

    const xssTriggered = await page.evaluate(() => (window as unknown as Record<string, unknown>).__xssExecuted);
    expect(xssTriggered).toBeUndefined();
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-PNS-004: akses GET ke /admin/sempro/penilaian/store ditolak 404/405 dan UUID tidak valid menghasilkan 404', async ({
    page,
  }) => {
    const penilaianPage = new AdminCrudListPage(page, '/admin/sempro/penilaian', /penilaian seminar proposal/i, '#q');
    expect([404, 405]).toContain((await penilaianPage.gotoStoreDirectly())?.status());
    expect((await penilaianPage.gotoDetail('00000000-0000-0000-0000-000000000000'))?.status()).toBe(404);
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-PNS-005: halaman rekap hasil seminar /admin/hasil-seminar dan /admin/sempro/hasil dimuat dengan HTTP 200', async ({
    page,
  }) => {
    for (const path of ['/admin/hasil-seminar', '/admin/sempro/hasil']) {
      const response = await page.goto(path);
      expect(response?.status()).toBe(200);
      await expect(page.locator('main').getByRole('heading', { level: 1, name: /rekap hasil seminar/i })).toBeVisible();
      await expectNoServerLeak(page);
    }
  });
});
