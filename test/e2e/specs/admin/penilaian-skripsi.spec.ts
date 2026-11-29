import { test, expect, expectNoServerLeak, expectGetRejected } from '../../fixtures/test';
import { AdminCrudListPage } from '../../fixtures/pages';

test.describe('E2E-ADM-PNSK — Modul Penilaian & Hasil Sidang Skripsi Admin (sesi admin)', () => {
  test('E2E-ADM-PNSK-001: halaman /admin/skripsi/penilaian dimuat dengan HTTP 200, filter, dan tabel', async ({
    page,
  }) => {
    const penilaianPage = new AdminCrudListPage(page, '/admin/skripsi/penilaian', /penilaian sidang skripsi/i, '#q');
    const response = await penilaianPage.goto();
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/admin\/skripsi\/penilaian\/?$/);

    await expect(penilaianPage.heading).toBeVisible();
    await expect(penilaianPage.searchInput).toBeVisible();
    await expect(page.locator('#status')).toBeVisible();
    await expect(penilaianPage.table).toBeVisible();
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-PNSK-002: halaman tambah penilaian /admin/skripsi/penilaian/create memuat select jadwal atau empty-state', async ({
    page,
  }) => {
    const penilaianPage = new AdminCrudListPage(page, '/admin/skripsi/penilaian', /penilaian sidang skripsi/i, '#q');
    const response = await penilaianPage.gotoCreate();
    expect(response?.status()).toBe(200);
    await expect(
      page.locator('#jadwal_id').or(page.getByText(/belum ada jadwal|sudah memiliki penilaian final/i)).first()
    ).toBeVisible();
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-PNSK-003: GET /store ditolak 404/405 dan detail UUID tidak terdaftar menghasilkan HTTP 404', async ({
    page,
  }) => {
    await expectGetRejected(page, '/admin/skripsi/penilaian/store');

    const penilaianPage = new AdminCrudListPage(page, '/admin/skripsi/penilaian', /penilaian sidang skripsi/i, '#q');
    expect((await penilaianPage.gotoDetail('00000000-0000-0000-0000-000000000000'))?.status()).toBe(404);
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-PNSK-004: halaman rekap hasil skripsi /admin/skripsi/hasil dan /admin/hasil-skripsi dimuat dengan HTTP 200', async ({
    page,
  }) => {
    for (const path of ['/admin/skripsi/hasil', '/admin/hasil-skripsi']) {
      const response = await page.goto(path);
      expect(response?.status()).toBe(200);
      await expect(
        page.locator('main').getByRole('heading', { level: 1, name: /rekap hasil sidang skripsi/i })
      ).toBeVisible();
      await expect(page.locator('#q')).toBeVisible();
      await expect(page.locator('#tahun')).toBeVisible();
      await expectNoServerLeak(page);
    }
  });
});
