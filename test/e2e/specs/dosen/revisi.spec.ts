import { test, expect, expectNoServerLeak } from '../../fixtures/test';

test.describe('E2E-DSN-REV — Modul Revisi Sempro & Skripsi Dosen (sesi dosen)', () => {
  for (const target of [
    { id: 'Sempro', path: '/dosen/sempro/revisi' },
    { id: 'Skripsi', path: '/dosen/skripsi/revisi' },
  ]) {
    test(`E2E-DSN-REV-001 [${target.id}]: halaman ${target.path} dimuat dengan HTTP 200 dan kontrol filter`, async ({
      page,
    }) => {
      const response = await page.goto(target.path);
      expect(response?.status()).toBe(200);
      await expect(page).toHaveURL(new RegExp(`${target.path.replace(/\//g, '\\/')}/?$`));

      await expect(
        page.locator('main').getByRole('heading', { level: 1, name: /daftar revisi mahasiswa bimbingan/i })
      ).toBeVisible();
      await expect(page.locator('input[name="search"]')).toBeVisible();
      await expect(page.locator('select[name="status"]')).toBeVisible();
      await expectNoServerLeak(page);
    });

    test(`E2E-DSN-REV-002 [${target.id}]: parameter ?search= aman dari Reflected XSS`, async ({ page }) => {
      const xssPayload = '<script>window.__xssExecuted = true;</script>';
      const response = await page.goto(`${target.path}?search=${encodeURIComponent(xssPayload)}`);
      expect(response?.status()).toBe(200);

      const xssTriggered = await page.evaluate(() => (window as unknown as Record<string, unknown>).__xssExecuted);
      expect(xssTriggered).toBeUndefined();
      await expectNoServerLeak(page);
    });

    test(`E2E-DSN-REV-003 [${target.id}]: detail revisi UUID tidak terdaftar dan GET mutasi (/terima, /tolak) aman tanpa leak`, async ({
      page,
    }) => {
      const missingId = '00000000-0000-0000-0000-000000000000';
      const detailRes = await page.goto(`${target.path}/${missingId}`);
      expect([200, 404]).toContain(detailRes?.status());
      await expectNoServerLeak(page);

      for (const action of ['/terima', '/tolak']) {
        const mutRes = await page.goto(`${target.path}/${missingId}${action}`);
        expect([404, 405]).toContain(mutRes?.status());
        await expectNoServerLeak(page);
      }
    });
  }
});
