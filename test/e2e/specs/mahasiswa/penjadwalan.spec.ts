import { test, expect, expectNoServerLeak } from '../../fixtures/test';

test.describe('E2E-MHS-JDW — Akses Pendaftaran/Jadwal Mahasiswa & RBAC Jadwal Dosen (sesi mahasiswa)', () => {
  test('E2E-MHS-JDW-001: halaman pendaftaran & jadwal Sempro/Skripsi mahasiswa dimuat dengan HTTP 200', async ({
    page,
  }) => {
    const resSempro = await page.goto('/mahasiswa/sempro/pendaftaran');
    expect(resSempro?.status()).toBe(200);
    await expect(page.getByRole('heading', { level: 1, name: /pendaftaran seminar proposal/i })).toBeVisible();
    await expectNoServerLeak(page);

    const resSkripsi = await page.goto('/mahasiswa/skripsi/pendaftaran');
    expect(resSkripsi?.status()).toBe(200);
    await expect(page.getByRole('heading', { level: 1, name: /pendaftaran sidang skripsi/i })).toBeVisible();
    await expectNoServerLeak(page);
  });

  test('E2E-MHS-JDW-002: mahasiswa ditolak (403) mengakses jadwal menguji dosen (Sempro & Skripsi)', async ({
    page,
  }) => {
    for (const path of ['/dosen/penjadwalan', '/dosen/sempro/penjadwalan', '/dosen/skripsi/penjadwalan']) {
      const response = await page.goto(path);
      expect(response?.status()).toBe(403);
      await expectNoServerLeak(page);
    }
  });
});
