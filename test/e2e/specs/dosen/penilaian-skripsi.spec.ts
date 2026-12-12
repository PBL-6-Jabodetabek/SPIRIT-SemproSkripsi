import { test, expect, expectNoServerLeak, expectNoReflectedXss, expectGetRejected } from '../../fixtures/test';

test.describe('E2E-DSN-PNSK — Modul Penilaian & Hasil Sidang Skripsi Dosen (sesi dosen)', () => {
  test('E2E-DSN-PNSK-001: rute legacy /penilaian-skripsi mengarahkan dosen ke /dosen/skripsi/penjadwalan', async ({
    page,
  }) => {
    const response = await page.goto('/penilaian-skripsi');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/dosen\/skripsi\/penjadwalan\/?$/);
    await expect(
      page.locator('main').getByRole('heading', { level: 1, name: /jadwal menguji sidang skripsi/i })
    ).toBeVisible();
    await expectNoServerLeak(page);
  });

  test('E2E-DSN-PNSK-002: penilaian skripsi UUID tidak terdaftar mengembalikan HTTP 404 dan GET mutasi ditolak', async ({
    page,
  }) => {
    const missingId = '00000000-0000-0000-0000-000000000000';
    const base = `/dosen/skripsi/penjadwalan/${missingId}/nilai`;
    expect((await page.goto(base))?.status()).toBe(404);
    await expectNoServerLeak(page);

    expect((await page.goto(`${base}/draf`))?.status()).toBe(404);
    await expectNoServerLeak(page);

    await expectGetRejected(page, `${base}/mulai`);
    await expectGetRejected(page, `${base}/simpan`);
    await expectGetRejected(page, `${base}/kirim-draf`);
    await expectGetRejected(page, `${base}/tutup`);

    expect((await page.goto(`/dosen/skripsi/hasil/${missingId}`))?.status()).toBe(404);
    await expectNoServerLeak(page);
  });

  test('E2E-DSN-PNSK-003: halaman /dosen/skripsi/hasil dan /dosen/hasil-skripsi dimuat dengan HTTP 200 dan aman XSS', async ({
    page,
  }) => {
    for (const path of ['/dosen/skripsi/hasil', '/dosen/hasil-skripsi']) {
      const response = await page.goto(path);
      expect(response?.status()).toBe(200);
      await expect(
        page.locator('main').getByRole('heading', { level: 1, name: /hasil sidang skripsi mahasiswa/i })
      ).toBeVisible();
      await expect(page.locator('#q')).toBeVisible();
      await expectNoServerLeak(page);
    }

    await expectNoReflectedXss(page, '/dosen/skripsi/hasil');
  });
});
