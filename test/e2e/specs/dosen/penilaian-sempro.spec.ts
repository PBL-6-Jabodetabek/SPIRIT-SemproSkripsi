import { test, expect, expectNoServerLeak, expectNoReflectedXss, expectGetRejected } from '../../fixtures/test';

test.describe('E2E-DSN-NIL — Modul Penilaian & Hasil Seminar Proposal Dosen (sesi dosen)', () => {
  test('E2E-DSN-NIL-001: rute legacy /penilaian-sempro mengarahkan dosen ke /dosen/sempro/penjadwalan', async ({
    page,
  }) => {
    const response = await page.goto('/penilaian-sempro');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/dosen\/sempro\/penjadwalan\/?$/);
    await expect(
      page.locator('main').getByRole('heading', { level: 1, name: /jadwal menguji seminar proposal/i })
    ).toBeVisible();
    await expectNoServerLeak(page);
  });

  test('E2E-DSN-NIL-002: akses penilaian sempro dengan UUID tidak valid/tidak terdaftar mengembalikan HTTP 404', async ({
    page,
  }) => {
    const response = await page.goto('/dosen/sempro/penjadwalan/00000000-0000-0000-0000-000000000000/nilai');
    expect(response?.status()).toBe(404);
    await expectNoServerLeak(page);
  });

  test('E2E-DSN-NIL-003: halaman /dosen/sempro/hasil dan /dosen/hasil-seminar dimuat dengan HTTP 200 & aman XSS', async ({
    page,
  }) => {
    for (const path of ['/dosen/sempro/hasil', '/dosen/hasil-seminar']) {
      const response = await page.goto(path);
      expect(response?.status()).toBe(200);
      await expect(
        page.locator('main').getByRole('heading', { level: 1, name: /hasil seminar mahasiswa/i })
      ).toBeVisible();
      await expectNoServerLeak(page);
    }

    await expectNoReflectedXss(page, '/dosen/sempro/hasil');
    expect((await page.goto('/dosen/sempro/hasil/00000000-0000-0000-0000-000000000000'))?.status()).toBe(404);
    await expectNoServerLeak(page);
  });

  test('E2E-DSN-NIL-004: akses GET ke endpoint mutasi penilaian sempro (/mulai, /simpan, /tutup) ditolak 404/405', async ({
    page,
  }) => {
    const base = '/dosen/sempro/penjadwalan/00000000-0000-0000-0000-000000000000/nilai';
    for (const suffix of ['/mulai', '/simpan', '/tutup']) {
      await expectGetRejected(page, `${base}${suffix}`);
    }
  });
});
