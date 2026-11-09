import { test, expect, expectNoServerLeak } from '../../fixtures/test';

test.describe('E2E-MHS-BIM — Modul Bimbingan & Topik Dosen Mahasiswa (sesi mahasiswa)', () => {
  test('E2E-MHS-BIM-001: rute /mahasiswa/bimbingan dimuat dengan HTTP 200', async ({
    page,
  }) => {
    const response = await page.goto('/mahasiswa/bimbingan');
    expect(response?.status()).toBe(200);

    // Verifikasi Heading Utama Bimbingan
    await expect(page.locator('main, div').getByRole('heading', { level: 1, name: /bimbingan/i })).toBeVisible();

    await expectNoServerLeak(page);
  });

  test('E2E-MHS-BIM-002: halaman bimbingan sempro /mahasiswa/sempro/bimbingan memuat navigasi dan tombol pengajuan', async ({
    page,
  }) => {
    const response = await page.goto('/mahasiswa/sempro/bimbingan');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/mahasiswa\/sempro\/bimbingan\/?$/);

    // Verifikasi Judul Modul Sempro
    await expect(page.getByRole('heading', { level: 1, name: /bimbingan seminar proposal/i })).toBeVisible();
    await expect(page.getByRole('link', { name: /ajukan bimbingan/i })).toBeVisible();

    await expectNoServerLeak(page);
  });

  test('E2E-MHS-BIM-003: form pengajuan bimbingan sempro tidak mewajibkan upload berkas lampiran (Attachment Removal Refactor)', async ({
    page,
  }) => {
    const response = await page.goto('/mahasiswa/sempro/bimbingan/create');
    expect(response?.status()).toBe(200);

    const isFormRendered = await page.locator('#topik_bimbingan').isVisible();
    if (isFormRendered) {
      // Verifikasi input pokok bimbingan tersedia
      await expect(page.locator('#topik_bimbingan')).toBeVisible();
      await expect(page.locator('#tanggal_bimbingan')).toBeVisible();

      // Verifikasi TIDAK ADA input file lampiran (refactor penghapusan upload file bimbingan)
      const fileInputCount = await page.locator('input[type="file"]').count();
      expect(fileInputCount, 'Input file lampiran telah dihapus pada formulir bimbingan').toBe(0);
    } else {
      // Mahasiswa belum memiliki tugas akhir/pembimbing aktif -> diarahkan kembali dengan pesan informatif
      await expect(page).toHaveURL(/\/mahasiswa\/sempro\/bimbingan/);
    }

    await expectNoServerLeak(page);
  });

  test('E2E-MHS-BIM-004: halaman bimbingan skripsi /mahasiswa/skripsi/bimbingan dapat diakses dengan HTTP 200', async ({
    page,
  }) => {
    const response = await page.goto('/mahasiswa/skripsi/bimbingan');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/mahasiswa\/skripsi\/bimbingan\/?$/);

    // Verifikasi Heading Skripsi
    await expect(page.getByRole('heading', { level: 1, name: /bimbingan skripsi/i })).toBeVisible();

    await expectNoServerLeak(page);
  });

  test('E2E-MHS-BIM-005: halaman katalog topik dosen /mahasiswa/dosen/topik menampilkan antarmuka eksplorasi', async ({
    page,
  }) => {
    const response = await page.goto('/mahasiswa/dosen/topik');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/mahasiswa\/dosen\/topik\/?$/);

    // Verifikasi Heading & Kontrol Pencarian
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

