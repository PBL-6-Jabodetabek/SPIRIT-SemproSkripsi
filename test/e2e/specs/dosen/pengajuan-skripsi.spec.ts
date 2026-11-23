import { test, expect, expectNoServerLeak } from '../../fixtures/test';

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
    const xssPayload = '<script>window.__xssExecuted = true;</script>';
    const response = await page.goto(`/dosen/skripsi/pengajuan?nama=${encodeURIComponent(xssPayload)}`);
    expect(response?.status()).toBe(200);

    const xssTriggered = await page.evaluate(() => (window as unknown as Record<string, unknown>).__xssExecuted);
    expect(xssTriggered).toBeUndefined();
    await expectNoServerLeak(page);
  });

  test('E2E-DSN-PJS-003: detail UUID tidak terdaftar mengembalikan HTTP 404 dan GET mutasi (/setujui, /tolak) ditolak', async ({
    page,
  }) => {
    const missingId = '00000000-0000-0000-0000-000000000000';
    expect((await page.goto(`/dosen/skripsi/pengajuan/${missingId}`))?.status()).toBe(404);
    await expectNoServerLeak(page);

    for (const action of ['/setujui', '/tolak']) {
      expect([404, 405]).toContain((await page.goto(`/dosen/skripsi/pengajuan/${missingId}${action}`))?.status());
      await expectNoServerLeak(page);
    }
  });
});
