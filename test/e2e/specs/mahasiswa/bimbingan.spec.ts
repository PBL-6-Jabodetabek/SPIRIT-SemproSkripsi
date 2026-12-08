import { test, expect, expectNoServerLeak, expectNoReflectedXss, expectGetRejected } from '../../fixtures/test';
import { MahasiswaPortalPage } from '../../fixtures/pages';

test.describe('E2E-MHS-BIM — Modul Bimbingan & Topik Mahasiswa (sesi mahasiswa)', () => {
  test('E2E-MHS-BIM-001: halaman bimbingan proposal /mahasiswa/sempro/bimbingan memuat riwayat dan tombol/guard tambah log', async ({
    page,
  }) => {
    const response = await page.goto('/mahasiswa/sempro/bimbingan');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/mahasiswa\/sempro\/bimbingan\/?$/);

    await expect(page.getByRole('heading', { level: 1, name: /log bimbingan proposal/i })).toBeVisible();
    await expect(page.locator('#history-title')).toBeVisible();
    await expect(page.locator('#history-count')).toBeVisible();

    const addLogLink = page.locator('#btn-tambah-log');
    const disabledAddButton = page.getByRole('button', { name: /tambah log bimbingan/i });

    if ((await addLogLink.count()) > 0) {
      await expect(addLogLink).toBeVisible();
      await expect(addLogLink).toHaveAttribute('href', /\/mahasiswa\/sempro\/bimbingan\/create$/);
    } else {
      await expect(disabledAddButton).toBeVisible();
      await expect(disabledAddButton).toBeDisabled();
      await expect(page.locator('main [role="alert"]').first()).toBeVisible();
    }

    await expectNoServerLeak(page);
  });

  test('E2E-MHS-BIM-002: form pengajuan bimbingan sempro atau guard redirect bekerja tanpa input lampiran', async ({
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

  test('E2E-MHS-BIM-003: halaman bimbingan skripsi (/mahasiswa/skripsi/bimbingan & /create) memuat progress target minimal 10 atau gate skripsi, tanpa input lampiran', async ({
    page,
  }) => {
    const mhsPage = new MahasiswaPortalPage(page);
    const response = await page.goto('/mahasiswa/skripsi/bimbingan');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/mahasiswa\/skripsi\/bimbingan\/?$/);

    await expect(page.getByRole('heading', { level: 1, name: /bimbingan skripsi/i })).toBeVisible();
    const historyTitle = page.locator('#history-title');
    if ((await historyTitle.count()) > 0) {
      await expect(historyTitle).toBeVisible();
      await expect(page.locator('#history-count')).toBeVisible();
      await expect(page.getByText(/target minimum \(\d+\/1\d+ sesi\)/i)).toBeVisible();
    } else {
      await expect(page.getByRole('heading', { level: 1, name: /bimbingan skripsi belum tersedia/i })).toBeVisible();
    }
    expect(await mhsPage.fileInputs.count(), 'Input file lampiran telah dihapus pada bimbingan skripsi').toBe(0);
    await expectNoServerLeak(page);

    const resCreate = await page.goto('/mahasiswa/skripsi/bimbingan/create');
    expect(resCreate?.status()).toBe(200);
    await expectNoServerLeak(page);
  });

  test('E2E-MHS-BIM-004: bimbingan Sempro & Skripsi menolak UUID tidak terdaftar (404) dan GET mutasi (/store, /update, /delete)', async ({
    page,
  }) => {
    const missingId = '00000000-0000-0000-0000-000000000000';
    for (const base of ['/mahasiswa/sempro/bimbingan', '/mahasiswa/skripsi/bimbingan']) {
      expect((await page.goto(`${base}/${missingId}`))?.status()).toBe(404);
      await expectNoServerLeak(page);

      expect((await page.goto(`${base}/${missingId}/edit`))?.status()).toBe(404);
      await expectNoServerLeak(page);

      await expectGetRejected(page, `${base}/store`);
      await expectGetRejected(page, `${base}/${missingId}/update`);
      await expectGetRejected(page, `${base}/${missingId}/delete`);
    }
  });

  test('E2E-MHS-BIM-005: halaman katalog topik dosen /mahasiswa/dosen/topik menampilkan antarmuka eksplorasi dan aman XSS', async ({
    page,
  }) => {
    const response = await page.goto('/mahasiswa/dosen/topik');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/mahasiswa\/dosen\/topik\/?$/);

    await expect(page.getByRole('heading', { level: 1, name: /topik dosen/i })).toBeVisible();
    await expectNoServerLeak(page);

    await expectNoReflectedXss(page, '/mahasiswa/dosen/topik');
  });

  test('E2E-MHS-BIM-006: detail topik dosen dengan UUID tidak valid menghasilkan HTTP 404 tanpa leak', async ({
    page,
  }) => {
    const response = await page.goto('/mahasiswa/dosen/topik/00000000-0000-0000-0000-000000000000');
    expect(response?.status(), 'UUID tidak valid harus menghasilkan HTTP 404').toBe(404);
    await expectNoServerLeak(page);
  });
});
