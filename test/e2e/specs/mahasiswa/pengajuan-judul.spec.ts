import { test, expect, expectNoServerLeak } from '../../fixtures/test';

test.describe('E2E-MHS-JUD — Modul Pengajuan Judul Mahasiswa (sesi mahasiswa)', () => {
  test('E2E-MHS-JUD-001: halaman /mahasiswa/pengajuan-judul dimuat dengan HTTP 200 dan heading utama', async ({
    page,
  }) => {
    const response = await page.goto('/mahasiswa/pengajuan-judul');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/mahasiswa\/pengajuan-judul\/?$/);

    // Verifikasi Heading Utama
    await expect(page.locator('main').getByRole('heading', { level: 1, name: /pengajuan judul/i })).toBeVisible();

    await expectNoServerLeak(page);
  });

  test('E2E-MHS-JUD-002: struktur halaman menampilkan form pengajuan atau informasi pengajuan aktif', async ({
    page,
  }) => {
    const response = await page.goto('/mahasiswa/pengajuan-judul');
    expect(response?.status()).toBe(200);

    // Deteksi mode: Form Pengajuan Baru VS Rangkuman Pengajuan Aktif
    const hasSubmissionSummary = await page.locator('text=Judul Penelitian').isVisible();

    if (hasSubmissionSummary) {
      // Mahasiswa sudah memiliki pengajuan aktif di database
      await expect(page.getByRole('heading', { level: 2 })).toBeVisible();
      await expect(page.getByText(/sumber referensi/i).first()).toBeVisible();
      await expect(page.getByText(/status & pengajuan/i)).toBeVisible();
      await expect(page.getByText(/dosen pilihan/i)).toBeVisible();
    } else {
      // Mahasiswa belum mengajukan judul -> Form pengajuan terbuka
      await expect(page.locator('#judul')).toBeVisible();
      await expect(page.locator('#abstrak')).toBeVisible();
      await expect(page.locator('#add-reference')).toBeVisible();
      await expect(page.getByRole('button', { name: /kirim pengajuan/i })).toBeVisible();
    }

    await expectNoServerLeak(page);
  });

  test('E2E-MHS-JUD-003: rute alias /pengajuan-judul dapat diakses dengan HTTP 200', async ({ page }) => {
    const response = await page.goto('/pengajuan-judul');
    expect(response?.status()).toBe(200);
    await expect(page.locator('main').getByRole('heading', { level: 1, name: /pengajuan judul/i })).toBeVisible();
    await expectNoServerLeak(page);
  });

  test('E2E-MHS-JUD-004: interaktivitas referensi berfungsi jika form baru aktif', async ({ page }) => {
    await page.goto('/mahasiswa/pengajuan-judul');

    const addRefBtn = page.locator('#add-reference');
    const isFormVisible = await addRefBtn.isVisible();

    if (isFormVisible) {
      const initialCards = await page.locator('.reference-card').count();
      await addRefBtn.click();
      const afterAddCards = await page.locator('.reference-card').count();
      expect(afterAddCards).toBe(initialCards + 1);
    }

    await expectNoServerLeak(page);
  });

  test('E2E-MHS-JUD-005: halaman pengajuan judul aman dari serangan Reflected XSS', async ({ page }) => {
    const xssPayload = '<script>window.__xssExecuted = true;</script><img src=x onerror="window.__xssExecuted=true">';
    const response = await page.goto(`/mahasiswa/pengajuan-judul?msg=${encodeURIComponent(xssPayload)}`);
    expect(response?.status()).toBe(200);

    const xssTriggered = await page.evaluate(() => (window as unknown as Record<string, unknown>).__xssExecuted);
    expect(xssTriggered, 'Payload XSS tidak boleh dieksekusi pada /mahasiswa/pengajuan-judul').toBeUndefined();

    await expectNoServerLeak(page);
  });
});

