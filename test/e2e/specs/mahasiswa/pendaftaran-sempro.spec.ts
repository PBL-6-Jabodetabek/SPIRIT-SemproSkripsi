import { test, expect, expectNoServerLeak, expectGetRejected } from '../../fixtures/test';

test.describe('E2E-MHS-SEM — Modul Pendaftaran Seminar Proposal Mahasiswa (sesi mahasiswa)', () => {
  test('E2E-MHS-SEM-001: halaman /mahasiswa/sempro/pendaftaran dimuat dengan HTTP 200 dan heading utama', async ({
    page,
  }) => {
    const response = await page.goto('/mahasiswa/sempro/pendaftaran');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/mahasiswa\/sempro\/pendaftaran\/?$/);

    await expect(page.locator('main').getByRole('heading', { level: 1, name: /pendaftaran seminar proposal/i })).toBeVisible();
    await expectNoServerLeak(page);
  });

  test('E2E-MHS-SEM-002: akses GET ke endpoint mutasi (/upload-draft, /ajukan, /daftar) ditolak 404/405', async ({
    page,
  }) => {
    await expectGetRejected(page, '/mahasiswa/sempro/pendaftaran/upload-draft');
    await expectGetRejected(page, '/mahasiswa/sempro/pendaftaran/ajukan');
    await expectGetRejected(page, '/mahasiswa/sempro/pendaftaran/daftar');
  });

  test('E2E-MHS-SEM-003: mahasiswa ditolak (403) mengakses endpoint admin /admin/sempro/pendaftaran', async ({
    page,
  }) => {
    const response = await page.goto('/admin/sempro/pendaftaran');
    expect(response?.status()).toBe(403);
    await expectNoServerLeak(page);
  });
});
