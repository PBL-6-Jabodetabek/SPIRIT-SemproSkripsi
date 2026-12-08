import { test, expect, expectNoServerLeak, expectGetRejected } from '../../fixtures/test';
import { DosenSemproBimbinganPage } from '../../fixtures/pages';

test.describe('E2E-DSN-BIM — Modul Bimbingan Sempro & Skripsi Dosen (sesi dosen)', () => {
  test('E2E-DSN-BIM-001: halaman /dosen/sempro/bimbingan dimuat dengan HTTP 200 dan kontrol filter', async ({
    page,
  }) => {
    const dosenPage = new DosenSemproBimbinganPage(page);
    const response = await page.goto('/dosen/sempro/bimbingan');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/dosen\/sempro\/bimbingan\/?$/);

    await expect(page.getByRole('heading', { level: 1, name: /bimbingan proposal/i })).toBeVisible();
    await expect(dosenPage.filterNamaInput).toBeVisible();
    await expect(dosenPage.filterTanggalInput).toBeVisible();

    await expectNoServerLeak(page);
  });

  test('E2E-DSN-BIM-002: halaman /dosen/skripsi/bimbingan dimuat dengan HTTP 200 dan kontrol filter', async ({
    page,
  }) => {
    const dosenPage = new DosenSemproBimbinganPage(page);
    const response = await page.goto('/dosen/skripsi/bimbingan');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/dosen\/skripsi\/bimbingan\/?$/);

    await expect(page.getByRole('heading', { level: 1, name: /bimbingan skripsi/i })).toBeVisible();
    await expect(dosenPage.filterNamaInput).toBeVisible();

    await expectNoServerLeak(page);
  });

  test('E2E-DSN-BIM-003: detail bimbingan Sempro & Skripsi UUID tidak terdaftar 404 dan GET mutasi (/store, /update, /delete, /terima, /tolak) ditolak 404/405', async ({
    page,
  }) => {
    const missingId = '00000000-0000-0000-0000-000000000000';
    for (const base of ['/dosen/sempro/bimbingan', '/dosen/skripsi/bimbingan']) {
      const resCreate = await page.goto(`${base}/create`);
      expect(resCreate?.status()).toBe(200);
      await expectNoServerLeak(page);

      const response = await page.goto(`${base}/${missingId}`);
      expect(response?.status()).toBe(404);
      await expectNoServerLeak(page);

      await expectGetRejected(page, `${base}/store`);
      await expectGetRejected(page, `${base}/${missingId}/update`);
      await expectGetRejected(page, `${base}/${missingId}/delete`);
      await expectGetRejected(page, `${base}/${missingId}/terima`);
      await expectGetRejected(page, `${base}/${missingId}/tolak`);
    }
  });
});
