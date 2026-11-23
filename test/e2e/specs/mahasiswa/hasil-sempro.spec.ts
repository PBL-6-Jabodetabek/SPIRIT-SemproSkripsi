import { test, expect, expectNoServerLeak } from '../../fixtures/test';

test.describe('E2E-MHS-HSL — Modul Hasil Seminar Proposal Mahasiswa (sesi mahasiswa)', () => {
  test('E2E-MHS-HSL-001: halaman /hasil-sempro dan /mahasiswa/sempro/hasil dimuat dengan HTTP 200 dan struktur nilai lengkap', async ({
    page,
  }) => {
    for (const path of ['/hasil-sempro', '/mahasiswa/sempro/hasil']) {
      const response = await page.goto(path);
      expect(response?.status()).toBe(200);
      await expect(page.locator('main').first()).toBeVisible();
      await expect(page.locator('main [role="status"]').first()).toBeVisible();
      await expect(page.locator('#score-heading')).toBeVisible();
      await expect(page.locator('#revision-heading')).toBeVisible();
      await expectNoServerLeak(page);
    }
  });

  test('E2E-MHS-HSL-002: parameter query ?mahasiswa= aman dari Reflected XSS', async ({ page }) => {
    const xssPayload = '<script>window.__xssExecuted = true;</script>';
    const response = await page.goto(`/mahasiswa/sempro/hasil?mahasiswa=${encodeURIComponent(xssPayload)}`);
    expect(response?.status()).toBe(200);

    const xssTriggered = await page.evaluate(() => (window as unknown as Record<string, unknown>).__xssExecuted);
    expect(xssTriggered).toBeUndefined();
    await expectNoServerLeak(page);
  });

  test('E2E-MHS-HSL-003: mahasiswa ditolak (403) mengakses rekap hasil seminar dosen & admin', async ({ page }) => {
    for (const path of ['/dosen/sempro/hasil', '/admin/sempro/hasil', '/admin/hasil-seminar']) {
      const response = await page.goto(path);
      expect(response?.status()).toBe(403);
      await expectNoServerLeak(page);
    }
  });
});
