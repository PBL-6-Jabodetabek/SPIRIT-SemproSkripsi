import { test, expect, expectNoServerLeak } from '../../fixtures/test';
import { MahasiswaPortalPage } from '../../fixtures/pages';

test.describe('E2E-MHS-JUD — Modul Pengajuan Judul Mahasiswa (sesi mahasiswa)', () => {
  test('E2E-MHS-JUD-001: halaman /mahasiswa/pengajuan-judul dimuat dengan HTTP 200 dan heading utama', async ({
    page,
  }) => {
    const response = await page.goto('/mahasiswa/pengajuan-judul');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/mahasiswa\/pengajuan-judul\/?$/);

    await expect(page.locator('main').getByRole('heading', { level: 1, name: /pengajuan judul/i })).toBeVisible();

    await expectNoServerLeak(page);
  });

  test('E2E-MHS-JUD-002: struktur halaman menampilkan form pengajuan atau rangkuman pengajuan aktif', async ({
    page,
  }) => {
    const mhsPage = new MahasiswaPortalPage(page);
    const response = await page.goto('/mahasiswa/pengajuan-judul');
    expect(response?.status()).toBe(200);

    const summaryMarker = page.getByText('Judul Penelitian');
    await expect(summaryMarker.or(mhsPage.judulInput).first()).toBeVisible();

    if (await summaryMarker.isVisible()) {
      await expect(page.getByRole('heading', { level: 2 })).toBeVisible();
      await expect(page.getByText(/sumber referensi/i).first()).toBeVisible();
      await expect(page.getByText(/status & pengajuan/i)).toBeVisible();
      await expect(page.getByText(/dosen pilihan/i)).toBeVisible();
    } else {
      await expect(mhsPage.judulInput).toBeVisible();
      await expect(mhsPage.abstrakInput).toBeVisible();
      await expect(mhsPage.addReferenceButton).toBeVisible();
      await expect(mhsPage.submitProposalButton).toBeVisible();
    }

    await expectNoServerLeak(page);
  });

  test('E2E-MHS-JUD-003: rute alias /pengajuan-judul dapat diakses dengan HTTP 200', async ({ page }) => {
    const response = await page.goto('/pengajuan-judul');
    expect(response?.status()).toBe(200);
    await expect(page.locator('main').getByRole('heading', { level: 1, name: /pengajuan judul/i })).toBeVisible();
    await expectNoServerLeak(page);
  });

  test('E2E-MHS-JUD-004: interaktivitas referensi berfungsi saat form aktif atau summary tampil saat sudah diajukan', async ({
    page,
  }) => {
    const mhsPage = new MahasiswaPortalPage(page);
    await page.goto('/mahasiswa/pengajuan-judul');

    const summaryMarker = page.getByText('Judul Penelitian');
    await expect(summaryMarker.or(mhsPage.addReferenceButton).first()).toBeVisible();

    if (await mhsPage.addReferenceButton.isVisible()) {
      const initialCards = await mhsPage.referenceCards.count();
      await mhsPage.addReferenceButton.click();
      const afterAddCards = await mhsPage.referenceCards.count();
      expect(afterAddCards).toBe(initialCards + 1);
    } else {
      await expect(summaryMarker).toBeVisible();
      await expect(page.getByText(/status & pengajuan/i)).toBeVisible();
    }

    await expectNoServerLeak(page);
  });

  test('E2E-MHS-JUD-005: POST /mahasiswa/pengajuan-judul tanpa token CSRF ditolak dengan 403 Forbidden', async ({
    request,
  }) => {
    const response = await request.post('/mahasiswa/pengajuan-judul', {
      form: { judul: 'Uji Tanpa Token CSRF' },
      maxRedirects: 0,
    });
    expect(response.status(), 'POST tanpa _csrf_token wajib ditolak 403 oleh Router').toBe(403);
  });

  test('E2E-MHS-JUD-006: mahasiswa tidak boleh mengakses modul dosen /dosen/pengajuan-judul', async ({
    page,
  }) => {
    const response = await page.goto('/dosen/pengajuan-judul');
    expect(response?.status(), 'Mahasiswa harus mendapat 403 pada modul dosen').toBe(403);
    await expectNoServerLeak(page);
  });
});
