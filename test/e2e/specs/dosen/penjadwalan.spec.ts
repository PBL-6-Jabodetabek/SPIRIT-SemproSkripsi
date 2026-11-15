import { test, expect, expectNoServerLeak } from '../../fixtures/test';

test.describe('E2E-DSN-JDW — Modul Jadwal Menguji Dosen (sesi dosen)', () => {
  test('E2E-DSN-JDW-001: halaman /dosen/penjadwalan dimuat dengan HTTP 200 dan heading utama', async ({
    page,
  }) => {
    const response = await page.goto('/dosen/penjadwalan');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/dosen\/penjadwalan\/?$/);

    await expect(page.locator('main').getByRole('heading', { level: 1, name: /jadwal menguji/i })).toBeVisible();
    await expectNoServerLeak(page);
  });

  test('E2E-DSN-JDW-002: dosen ditolak (403) mengakses jadwal mahasiswa /mahasiswa/penjadwalan', async ({
    page,
  }) => {
    const response = await page.goto('/mahasiswa/penjadwalan');
    expect(response?.status()).toBe(403);
    await expectNoServerLeak(page);
  });
});
