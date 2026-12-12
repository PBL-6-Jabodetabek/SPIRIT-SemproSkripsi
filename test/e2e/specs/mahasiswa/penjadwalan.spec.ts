import { test, expect, expectNoServerLeak } from '../../fixtures/test';

test.describe('E2E-MHS-JDW — RBAC Jadwal & Penilaian Penguji Dosen (sesi mahasiswa)', () => {
  test('E2E-MHS-JDW-001: mahasiswa ditolak (403) mengakses jadwal menguji & penilaian dosen (Sempro & Skripsi)', async ({
    page,
  }) => {
    for (const path of [
      '/dosen/penjadwalan',
      '/dosen/sempro/penjadwalan',
      '/dosen/skripsi/penjadwalan',
      '/penilaian-sempro',
      '/penilaian-skripsi',
    ]) {
      const response = await page.goto(path);
      expect(response?.status(), `GET ${path} harus ditolak 403 untuk mahasiswa`).toBe(403);
      await expectNoServerLeak(page);
    }
  });
});
