import { test, expect, expectNoServerLeak, expectNoReflectedXss, expectGetRejected } from '../../fixtures/test';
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
    await expectNoReflectedXss(page, '/dosen/sempro/pengajuan', 'nama');
  });

  test('E2E-DSN-SEM-003: detail pengajuan sempro UUID tidak terdaftar 404 dan GET mutasi (/setujui, /tolak) ditolak 404/405', async ({
    page,
  }) => {
    const fakeId = '00000000-0000-0000-0000-000000000000';
    const response = await page.goto(`/dosen/sempro/pengajuan/${fakeId}`);
    expect(response?.status()).toBe(404);
    await expectNoServerLeak(page);

    await expectGetRejected(page, `/dosen/sempro/pengajuan/${fakeId}/setujui`);
    await expectGetRejected(page, `/dosen/sempro/pengajuan/${fakeId}/tolak`);
  });
});
