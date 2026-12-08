import { test, expect, expectNoServerLeak, expectNoReflectedXss } from '../../fixtures/test';

test.describe('E2E-DSN-MHS — Modul Daftar Mahasiswa Bimbingan Dosen (sesi dosen)', () => {
  test('E2E-DSN-MHS-001: halaman /dosen/mahasiswa-bimbingan dimuat dengan HTTP 200 dan kontrol filter', async ({
    page,
  }) => {
    const response = await page.goto('/dosen/mahasiswa-bimbingan');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/dosen\/mahasiswa-bimbingan\/?$/);

    await expect(
      page.locator('main').getByRole('heading', { level: 1, name: /daftar mahasiswa bimbingan/i })
    ).toBeVisible();
    await expect(page.locator('#filter-q')).toBeVisible();
    await expect(page.locator('#filter-status')).toBeVisible();
    await expectNoServerLeak(page);
  });

  test('E2E-DSN-MHS-002: parameter pencarian (?q=...) aman dari Reflected XSS dan status tidak valid ditangani aman', async ({
    page,
  }) => {
    await expectNoReflectedXss(page, '/dosen/mahasiswa-bimbingan');

    const invalidStatusRes = await page.goto('/dosen/mahasiswa-bimbingan?status=status_tidak_valid');
    expect(invalidStatusRes?.status()).toBe(200);
    await expectNoServerLeak(page);
  });
});
