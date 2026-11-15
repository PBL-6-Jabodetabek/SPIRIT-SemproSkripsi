import { test, expect, expectNoServerLeak } from '../../fixtures/test';

test.describe('E2E-DSN-NIL — Modul Penilaian Seminar Proposal Dosen (sesi dosen)', () => {
  test('E2E-DSN-NIL-001: halaman /penilaian-sempro dimuat dengan HTTP 200 dan heading utama', async ({
    page,
  }) => {
    const response = await page.goto('/penilaian-sempro');
    expect(response?.status()).toBe(200);

    await expect(page.locator('main').getByRole('heading', { level: 1, name: /penilaian seminar proposal/i })).toBeVisible();
    await expect(page.locator('#session-status')).toBeVisible();
    await expectNoServerLeak(page);
  });

  test('E2E-DSN-NIL-002: navigasi kembali ke /dosen/penjadwalan tersedia di halaman penilaian', async ({
    page,
  }) => {
    const response = await page.goto('/penilaian-sempro');
    expect(response?.status()).toBe(200);
    await expect(page.getByRole('link', { name: /kembali ke jadwal menguji/i })).toBeVisible();
    await expectNoServerLeak(page);
  });
});
