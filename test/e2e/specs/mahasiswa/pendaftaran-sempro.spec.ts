import { test, expect, expectNoServerLeak } from '../../fixtures/test';

test.describe('E2E-MHS-SEM — Modul Pendaftaran Seminar Proposal Mahasiswa (sesi mahasiswa)', () => {
  test('E2E-MHS-SEM-001: halaman /mahasiswa/sempro/pendaftaran dimuat dengan HTTP 200 dan heading utama', async ({
    page,
  }) => {
    const response = await page.goto('/mahasiswa/sempro/pendaftaran');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/mahasiswa\/sempro\/pendaftaran\/?$/);

    await expect(page.getByRole('heading', { level: 1, name: /pendaftaran seminar proposal/i })).toBeVisible();
    await expectNoServerLeak(page);
  });

  test('E2E-MHS-SEM-002: halaman menampilkan status tugas akhir aktif atau informasi belum tersedia secara jelas', async ({
    page,
  }) => {
    const response = await page.goto('/mahasiswa/sempro/pendaftaran');
    expect(response?.status()).toBe(200);

    await expect(page.locator('main, div').getByRole('heading').first()).toBeVisible();
    await expect(page.locator('body')).toContainText(/pendaftaran seminar proposal|tugas akhir/i);
    await expectNoServerLeak(page);
  });

  test('E2E-MHS-SEM-003: mahasiswa ditolak (403) mengakses endpoint admin /admin/sempro/pendaftaran', async ({
    page,
  }) => {
    const response = await page.goto('/admin/sempro/pendaftaran');
    expect(response?.status()).toBe(403);
    await expectNoServerLeak(page);
  });
});
