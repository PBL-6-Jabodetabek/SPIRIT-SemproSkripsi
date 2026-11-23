import { test, expect, expectNoServerLeak } from '../../fixtures/test';

test.describe('E2E-DSN-JDW — Modul Jadwal Menguji Sempro & Skripsi Dosen (sesi dosen)', () => {
  test('E2E-DSN-JDW-001: halaman /dosen/sempro/penjadwalan dan alias /dosen/penjadwalan dimuat dengan HTTP 200', async ({
    page,
  }) => {
    for (const path of ['/dosen/penjadwalan', '/dosen/sempro/penjadwalan']) {
      const response = await page.goto(path);
      expect(response?.status()).toBe(200);
      await expect(
        page.locator('main').getByRole('heading', { level: 1, name: /jadwal menguji seminar proposal/i })
      ).toBeVisible();
      await expectNoServerLeak(page);
    }
  });

  test('E2E-DSN-JDW-002: halaman /dosen/skripsi/penjadwalan dimuat dengan HTTP 200 dan heading utama', async ({
    page,
  }) => {
    const response = await page.goto('/dosen/skripsi/penjadwalan');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/dosen\/skripsi\/penjadwalan\/?$/);
    await expect(
      page.locator('main').getByRole('heading', { level: 1, name: /jadwal menguji sidang skripsi/i })
    ).toBeVisible();
    await expectNoServerLeak(page);
  });

  test('E2E-DSN-JDW-003: dosen ditolak (403) mengakses halaman pendaftaran mahasiswa Sempro & Skripsi', async ({
    page,
  }) => {
    for (const path of ['/mahasiswa/sempro/pendaftaran', '/mahasiswa/skripsi/pendaftaran']) {
      const response = await page.goto(path);
      expect(response?.status()).toBe(403);
      await expectNoServerLeak(page);
    }
  });
});
