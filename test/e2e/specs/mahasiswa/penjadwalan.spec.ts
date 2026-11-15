import { test, expect, expectNoServerLeak } from '../../fixtures/test';

test.describe('E2E-MHS-JDW — Modul Jadwal Seminar & Sidang Mahasiswa (sesi mahasiswa)', () => {
  test('E2E-MHS-JDW-001: halaman /mahasiswa/penjadwalan dimuat dengan HTTP 200 dan heading utama', async ({
    page,
  }) => {
    const response = await page.goto('/mahasiswa/penjadwalan');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/mahasiswa\/penjadwalan\/?$/);

    await expect(page.locator('main').getByRole('heading', { level: 1, name: /jadwal seminar/i })).toBeVisible();
    await expectNoServerLeak(page);
  });

  test('E2E-MHS-JDW-002: mahasiswa ditolak (403) mengakses jadwal menguji dosen /dosen/penjadwalan', async ({
    page,
  }) => {
    const response = await page.goto('/dosen/penjadwalan');
    expect(response?.status()).toBe(403);
    await expectNoServerLeak(page);
  });
});
