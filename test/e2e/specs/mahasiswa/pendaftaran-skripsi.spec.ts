import { test, expect, expectNoServerLeak } from '../../fixtures/test';

test.describe('E2E-MHS-PSKR — Modul Pengajuan & Pendaftaran Sidang Skripsi Mahasiswa (sesi mahasiswa)', () => {
  test('E2E-MHS-PSKR-001: halaman /mahasiswa/skripsi/pendaftaran dimuat dengan HTTP 200 dan heading utama', async ({
    page,
  }) => {
    const response = await page.goto('/mahasiswa/skripsi/pendaftaran');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/mahasiswa\/skripsi\/pendaftaran\/?$/);
    await expect(page.getByRole('heading', { level: 1, name: /pendaftaran sidang skripsi/i })).toBeVisible();
    await expectNoServerLeak(page);
  });

  test('E2E-MHS-PSKR-002: rute legacy /mahasiswa/skripsi/pengajuan telah dihapus dan mengembalikan 404 tanpa kebocoran error', async ({
    page,
  }) => {
    const response = await page.goto('/mahasiswa/skripsi/pengajuan');
    expect(response?.status()).toBe(404);
    await expectNoServerLeak(page);
  });

  test('E2E-MHS-PSKR-003: akses GET ke endpoint mutasi pendaftaran skripsi (/ajukan, /daftar) ditolak 404/405', async ({
    page,
  }) => {
    for (const endpoint of ['/mahasiswa/skripsi/pendaftaran/ajukan', '/mahasiswa/skripsi/pendaftaran/daftar']) {
      const response = await page.goto(endpoint);
      expect([404, 405], `GET ${endpoint} harus menghasilkan 404 atau 405`).toContain(response?.status());
      await expectNoServerLeak(page);
    }
  });

  test('E2E-MHS-PSKR-004: mahasiswa ditolak (403) mengakses modul pengajuan dosen & pendaftaran admin skripsi', async ({
    page,
  }) => {
    for (const path of ['/dosen/skripsi/pengajuan', '/admin/skripsi/pendaftaran']) {
      const response = await page.goto(path);
      expect(response?.status()).toBe(403);
      await expectNoServerLeak(page);
    }
  });
});
