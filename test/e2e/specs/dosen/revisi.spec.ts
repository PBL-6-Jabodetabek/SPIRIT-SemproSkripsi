import { test, expect, expectNoServerLeak, expectNoReflectedXss, expectGetRejected } from '../../fixtures/test';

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
      await expectNoReflectedXss(page, target.path, 'search');
    });

    test(`E2E-DSN-REV-003 [${target.id}]: detail revisi UUID tidak terdaftar dan GET mutasi (/terima, /tolak) aman tanpa leak`, async ({
      page,
    }) => {
      const missingId = '00000000-0000-0000-0000-000000000000';
      const detailRes = await page.goto(`${target.path}/${missingId}`);
      const status = detailRes?.status();
      expect([200, 404]).toContain(status);
      if (status === 200) {
        await expect(page).toHaveURL(new RegExp(`${target.path.replace(/\//g, '\\/')}/?$`));
      }
      await expectNoServerLeak(page);

      await expectGetRejected(page, `${target.path}/${missingId}/terima`);
      await expectGetRejected(page, `${target.path}/${missingId}/tolak`);
    });
  }
});
