import { test, expect, expectNoServerLeak } from '../../fixtures/test';

test.describe('E2E-MHS-HSKR — Modul Hasil Sidang Skripsi Mahasiswa (sesi mahasiswa)', () => {
  test('E2E-MHS-HSKR-001: halaman /hasil-skripsi dan /mahasiswa/skripsi/hasil dimuat dengan HTTP 200 dan struktur nilai lengkap', async ({
    page,
  }) => {
    for (const path of ['/hasil-skripsi', '/mahasiswa/skripsi/hasil']) {
      const response = await page.goto(path);
      expect(response?.status()).toBe(200);
      await expect(page.locator('main').first()).toBeVisible();
      await expect(page.locator('main [role="status"]').first()).toBeVisible();
      await expect(page.locator('#score-heading')).toBeVisible();
      await expect(page.locator('#revision-heading')).toBeVisible();
      await expectNoServerLeak(page);
    }
  });

  test('E2E-MHS-HSKR-002: parameter query ?mahasiswa= aman dari Reflected XSS', async ({ page }) => {
    const xssPayload = '<script>window.__xssExecuted = true;</script>';
    const response = await page.goto(`/mahasiswa/skripsi/hasil?mahasiswa=${encodeURIComponent(xssPayload)}`);
    expect(response?.status()).toBe(200);

    const xssTriggered = await page.evaluate(() => (window as unknown as Record<string, unknown>).__xssExecuted);
    expect(xssTriggered).toBeUndefined();
    await expectNoServerLeak(page);
  });

  test('E2E-MHS-HSKR-003: mahasiswa ditolak (403) mengakses rekap hasil skripsi dosen & admin', async ({ page }) => {
    for (const path of ['/dosen/skripsi/hasil', '/admin/skripsi/hasil', '/admin/hasil-skripsi']) {
      const response = await page.goto(path);
      expect(response?.status()).toBe(403);
      await expectNoServerLeak(page);
    }
  });

  test('E2E-MHS-HSKR-004: akses GET ke endpoint mutasi /mahasiswa/skripsi/hasil/konfirmasi ditolak 404/405', async ({
    page,
  }) => {
    const response = await page.goto('/mahasiswa/skripsi/hasil/konfirmasi');
    expect([404, 405], 'GET /mahasiswa/skripsi/hasil/konfirmasi harus menghasilkan 404 atau 405').toContain(
      response?.status()
    );
    await expectNoServerLeak(page);
  });
});
