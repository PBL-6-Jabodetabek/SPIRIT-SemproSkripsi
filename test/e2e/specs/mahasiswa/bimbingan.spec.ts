import { test, expect, expectNoServerLeak } from '../../fixtures/test';
import { MahasiswaPortalPage } from '../../fixtures/pages';

test.describe('E2E-MHS-BIM — Modul Bimbingan & Topik Mahasiswa (sesi mahasiswa)', () => {
  test('E2E-MHS-BIM-001: rute /mahasiswa/sempro/bimbingan dimuat dengan HTTP 200 dan heading utama', async ({
    page,
  }) => {
    const response = await page.goto('/mahasiswa/sempro/bimbingan');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/mahasiswa\/sempro\/bimbingan\/?$/);

    await expect(page.getByRole('heading', { level: 1, name: /log bimbingan proposal/i })).toBeVisible();

    await expectNoServerLeak(page);
  });

  test('E2E-MHS-BIM-002: halaman bimbingan sempro /mahasiswa/sempro/bimbingan memuat form tambah log dan riwayat', async ({
    page,
  }) => {
    const response = await page.goto('/mahasiswa/sempro/bimbingan');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/mahasiswa\/sempro\/bimbingan\/?$/);

    await expect(page.getByRole('heading', { level: 1, name: /log bimbingan proposal/i })).toBeVisible();
    await expect(page.locator('#bimbingan-form')).toBeVisible();
    await expect(page.locator('#tanggal_bimbingan')).toBeVisible();
    await expect(page.locator('#topik_bimbingan')).toBeVisible();
    await expect(page.locator('#submit-log')).toBeVisible();

    await expectNoServerLeak(page);
  });

  test('E2E-MHS-BIM-003: form pengajuan bimbingan sempro atau guard redirect bekerja tanpa input lampiran', async ({
    page,
  }) => {
    const mhsPage = new MahasiswaPortalPage(page);
    const response = await page.goto('/mahasiswa/sempro/bimbingan/create');
    expect(response?.status()).toBe(200);

    expect(await mhsPage.fileInputs.count(), 'Input file lampiran telah dihapus pada formulir bimbingan').toBe(0);

    await expect(mhsPage.topikBimbinganInput.or(mhsPage.alertBanner).first()).toBeVisible();

    if (/\/mahasiswa\/sempro\/bimbingan\/create\/?$/.test(page.url())) {
      await expect(mhsPage.topikBimbinganInput).toBeVisible();
      await expect(mhsPage.tanggalBimbinganInput).toBeVisible();
    } else {
      await expect(page).toHaveURL(/\/mahasiswa\/sempro\/bimbingan\/?$/);
      await expect(page.getByRole('heading', { level: 1, name: /log bimbingan proposal/i })).toBeVisible();
    }

    await expectNoServerLeak(page);
  });

  test('E2E-MHS-BIM-004: halaman bimbingan skripsi /mahasiswa/skripsi/bimbingan dapat diakses dengan HTTP 200', async ({
    page,
  }) => {
    const response = await page.goto('/mahasiswa/skripsi/bimbingan');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/mahasiswa\/skripsi\/bimbingan\/?$/);

    await expect(page.getByRole('heading', { level: 1, name: /bimbingan skripsi/i })).toBeVisible();

    await expectNoServerLeak(page);
  });

  test('E2E-MHS-BIM-005: halaman katalog topik dosen /mahasiswa/dosen/topik menampilkan antarmuka eksplorasi', async ({
    page,
  }) => {
    const response = await page.goto('/mahasiswa/dosen/topik');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/mahasiswa\/dosen\/topik\/?$/);

    await expect(page.getByRole('heading', { level: 1, name: /topik dosen/i })).toBeVisible();

    await expectNoServerLeak(page);
  });

  test('E2E-MHS-BIM-006: detail topik dosen dengan UUID tidak valid menghasilkan HTTP 404 tanpa leak', async ({
    page,
  }) => {
    const response = await page.goto('/mahasiswa/dosen/topik/00000000-0000-0000-0000-000000000000');
    expect(response?.status(), 'UUID tidak valid harus menghasilkan HTTP 404').toBe(404);
    await expectNoServerLeak(page);
  });
});
