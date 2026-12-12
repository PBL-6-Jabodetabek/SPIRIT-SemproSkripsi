import { test, expect, expectNoServerLeak, expectNoReflectedXss, expectGetRejected } from '../../fixtures/test';

test.describe('E2E-DSN-PJS — Modul Pengajuan Maju Sidang Skripsi Dosen (sesi dosen)', () => {
  test('E2E-DSN-PJS-001: halaman /dosen/skripsi/pengajuan dimuat dengan HTTP 200, filter, dan heading utama', async ({
    page,
  }) => {
    const response = await page.goto('/dosen/skripsi/pengajuan');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/dosen\/skripsi\/pengajuan\/?$/);

    await expect(
      page.locator('main').getByRole('heading', { level: 1, name: /pengajuan maju sidang skripsi/i })
    ).toBeVisible();
    await expect(page.locator('#nama')).toBeVisible();
    await expect(page.locator('#status')).toBeVisible();
    await expectNoServerLeak(page);
  });

  test('E2E-DSN-PJS-002: filter ?nama= aman dari Reflected XSS', async ({ page }) => {
    await expectNoReflectedXss(page, '/dosen/skripsi/pengajuan', 'nama');
  });

  test('E2E-DSN-PJS-003: detail UUID tidak terdaftar mengembalikan HTTP 404 dan GET mutasi (/setujui, /tolak) ditolak', async ({
    page,
  }) => {
    const missingId = '00000000-0000-0000-0000-000000000000';
    expect((await page.goto(`/dosen/skripsi/pengajuan/${missingId}`))?.status()).toBe(404);
    await expectNoServerLeak(page);

    await expectGetRejected(page, `/dosen/skripsi/pengajuan/${missingId}/setujui`);
    await expectGetRejected(page, `/dosen/skripsi/pengajuan/${missingId}/tolak`);
  });
});
