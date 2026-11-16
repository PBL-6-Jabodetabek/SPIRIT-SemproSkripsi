import { test, expect, expectNoServerLeak } from '../../fixtures/test';
import { DosenSemproBimbinganPage } from '../../fixtures/pages';

test.describe('E2E-DSN-SEM — Modul Pengajuan Maju Sempro Dosen (sesi dosen)', () => {
  test('E2E-DSN-SEM-001: halaman /dosen/sempro/pengajuan dimuat dengan HTTP 200, filter, dan tabel', async ({
    page,
  }) => {
    const dosenPage = new DosenSemproBimbinganPage(page);
    const response = await page.goto('/dosen/sempro/pengajuan');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/dosen\/sempro\/pengajuan\/?$/);

    await expect(page.getByRole('heading', { level: 1, name: /pengajuan maju seminar proposal/i })).toBeVisible();
    await expect(dosenPage.filterNamaInput).toBeVisible();
    await expect(dosenPage.filterStatusSelect).toBeVisible();
    await expect(dosenPage.table).toBeVisible();

    await expectNoServerLeak(page);
  });

  test('E2E-DSN-SEM-002: filter ?nama= aman dari Reflected XSS', async ({ page }) => {
    const xssPayload = '<script>window.__xssExecuted = true;</script>';
    const response = await page.goto(`/dosen/sempro/pengajuan?nama=${encodeURIComponent(xssPayload)}`);
    expect(response?.status()).toBe(200);

    const xssTriggered = await page.evaluate(() => (window as unknown as Record<string, unknown>).__xssExecuted);
    expect(xssTriggered).toBeUndefined();
    await expectNoServerLeak(page);
  });

  test('E2E-DSN-SEM-003: detail pengajuan sempro dengan UUID tidak terdaftar menghasilkan HTTP 404', async ({
    page,
  }) => {
    const response = await page.goto('/dosen/sempro/pengajuan/00000000-0000-0000-0000-000000000000');
    expect(response?.status()).toBe(404);
    await expectNoServerLeak(page);
  });
});
