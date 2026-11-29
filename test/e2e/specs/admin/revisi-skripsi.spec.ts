import { test, expect, expectNoServerLeak, expectNoReflectedXss, expectGetRejected } from '../../fixtures/test';
import { AdminCrudListPage } from '../../fixtures/pages';

test.describe('E2E-ADM-RVSK — Modul Revisi Sidang Skripsi Admin (sesi admin)', () => {
  test('E2E-ADM-RVSK-001: halaman /admin/skripsi/revisi dimuat dengan HTTP 200 dan kontrol filter', async ({
    page,
  }) => {
    const revisiPage = new AdminCrudListPage(
      page,
      '/admin/skripsi/revisi',
      /manajemen revisi sidang skripsi/i,
      'input[name="search"]'
    );
    const response = await revisiPage.goto();
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/admin\/skripsi\/revisi\/?$/);

    await expect(revisiPage.heading).toBeVisible();
    await expect(revisiPage.searchInput).toBeVisible();
    await expect(page.locator('select[name="status"]')).toBeVisible();
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-RVSK-002: rute legacy /revisi-skripsi mengarahkan admin ke /admin/skripsi/revisi', async ({ page }) => {
    const response = await page.goto('/revisi-skripsi');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/admin\/skripsi\/revisi\/?$/);
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-RVSK-003: halaman tambah revisi /admin/skripsi/revisi/create memuat select tugas akhir & dosen', async ({
    page,
  }) => {
    const revisiPage = new AdminCrudListPage(
      page,
      '/admin/skripsi/revisi',
      /manajemen revisi sidang skripsi/i,
      'input[name="search"]'
    );
    const response = await revisiPage.gotoCreate();
    expect(response?.status()).toBe(200);
    await expect(page.locator('#tugas_akhir_id')).toBeVisible();
    await expect(page.locator('#dosen_id')).toBeVisible();
    await expect(page.locator('#status')).toBeVisible();
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-RVSK-004: filter ?search= aman dari Reflected XSS dan GET /store ditolak 404/405', async ({ page }) => {
    await expectNoReflectedXss(page, '/admin/skripsi/revisi', 'search');
    await expectGetRejected(page, '/admin/skripsi/revisi/store');
  });

  test('E2E-ADM-RVSK-005: detail revisi skripsi dengan UUID tidak valid mengarahkan kembali ke daftar tanpa leak', async ({
    page,
  }) => {
    const revisiPage = new AdminCrudListPage(
      page,
      '/admin/skripsi/revisi',
      /manajemen revisi sidang skripsi/i,
      'input[name="search"]'
    );
    const response = await revisiPage.gotoDetail('00000000-0000-0000-0000-000000000000');
    const status = response?.status();
    expect([200, 404]).toContain(status);
    if (status === 200) {
      await expect(page).toHaveURL(/\/admin\/skripsi\/revisi\/?$/);
    }
    await expectNoServerLeak(page);
  });
});
