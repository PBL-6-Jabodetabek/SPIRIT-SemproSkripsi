import { test, expect, expectNoServerLeak } from '../../fixtures/test';

test.describe('E2E-MHS-HSL — Modul Hasil Seminar Proposal Mahasiswa (sesi mahasiswa)', () => {
  test('E2E-MHS-HSL-001: halaman /hasil-sempro dimuat dengan HTTP 200 dan status hasil tampil', async ({
    page,
  }) => {
    const response = await page.goto('/hasil-sempro');
    expect(response?.status()).toBe(200);
    await expect(page.locator('main')).toBeVisible();
    await expect(page.locator('#result-status-top')).toBeVisible();

    await expectNoServerLeak(page);
  });

  test('E2E-MHS-HSL-002: mode pratinjau menunggu menampilkan waiting-state tanpa kebocoran error', async ({
    page,
  }) => {
    const response = await page.goto('/hasil-sempro?preview_status=menunggu');
    expect(response?.status()).toBe(200);
    await expect(page.locator('#waiting-state')).toBeVisible();
    await expectNoServerLeak(page);
  });

  test('E2E-MHS-HSL-003: parameter query ?mahasiswa= aman dari Reflected XSS', async ({ page }) => {
    const xssPayload = '<script>window.__xssExecuted = true;</script>';
    const response = await page.goto(`/hasil-sempro?mahasiswa=${encodeURIComponent(xssPayload)}`);
    expect(response?.status()).toBe(200);

    const xssTriggered = await page.evaluate(() => (window as unknown as Record<string, unknown>).__xssExecuted);
    expect(xssTriggered).toBeUndefined();
    await expectNoServerLeak(page);
  });
});
