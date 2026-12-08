import { test, expect, expectNoServerLeak, expectGetRejected } from '../../fixtures/test';

test.describe('E2E-MHS-REV — Modul Revisi Sempro & Skripsi Mahasiswa (sesi mahasiswa)', () => {
  test('E2E-MHS-REV-001: halaman /mahasiswa/sempro/revisi dimuat dengan HTTP 200 dan heading Revisi Proposal', async ({
    page,
  }) => {
    const response = await page.goto('/mahasiswa/sempro/revisi');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/mahasiswa\/sempro\/revisi\/?$/);
    await expect(page.locator('main').getByRole('heading', { level: 1, name: /revisi proposal/i })).toBeVisible();
    await expectNoServerLeak(page);
  });

  test('E2E-MHS-REV-002: halaman /mahasiswa/skripsi/revisi dimuat dengan HTTP 200 dan bagian status & catatan revisi', async ({
    page,
  }) => {
    const response = await page.goto('/mahasiswa/skripsi/revisi');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/mahasiswa\/skripsi\/revisi\/?$/);
    await expect(page.locator('main').first()).toBeVisible();
    await expect(page.locator('#status-revisi-heading')).toBeVisible();
    await expect(page.locator('#catatan-revisi-heading')).toBeVisible();
    await expectNoServerLeak(page);
  });

  test('E2E-MHS-REV-003: akses GET ke endpoint mutasi revisi (/ajukan, /store) ditolak 404/405', async ({ page }) => {
    for (const endpoint of [
      '/mahasiswa/sempro/revisi/ajukan',
      '/mahasiswa/sempro/revisi/store',
      '/mahasiswa/skripsi/revisi/ajukan',
      '/mahasiswa/skripsi/revisi/store',
    ]) {
      await expectGetRejected(page, endpoint);
    }
  });

  test('E2E-MHS-REV-004: mahasiswa ditolak (403) mengakses halaman revisi dosen (/dosen/*/revisi)', async ({ page }) => {
    for (const path of ['/dosen/sempro/revisi', '/dosen/skripsi/revisi']) {
      const response = await page.goto(path);
      expect(response?.status()).toBe(403);
      await expectNoServerLeak(page);
    }
  });
});
