import { test, expect, expectNoServerLeak } from '../../fixtures/test';

test.describe('E2E-DSN-REV — Modul Revisi Sempro & Skripsi Dosen (sesi dosen)', () => {
  for (const target of [
    {
      id: 'Sempro',
      path: '/dosen/sempro/revisi',
      heading: /daftar revisi mahasiswa bimbingan/i,
      searchSelector: 'input[name="search"]',
      extraSelector: 'select[name="status"]',
    },
    {
      id: 'Skripsi',
      path: '/dosen/skripsi/revisi',
      heading: /antrean konfirmasi revisi sidang skripsi/i,
      searchSelector: '#tableSearchInput',
      extraSelector: '#tableRevisiSkripsi',
    },
  ]) {
    test(`E2E-DSN-REV-001 [${target.id}]: halaman ${target.path} dimuat dengan HTTP 200 dan kontrol filter`, async ({
      page,
    }) => {
      const response = await page.goto(target.path);
      expect(response?.status()).toBe(200);
      await expect(page).toHaveURL(new RegExp(`${target.path.replace(/\//g, '\\/')}/?$`));

      await expect(
        page.locator('main').first().getByRole('heading', { level: 1, name: target.heading })
      ).toBeVisible();
      await expect(page.locator(target.searchSelector)).toBeVisible();
      await expect(page.locator(target.extraSelector)).toBeVisible();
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
