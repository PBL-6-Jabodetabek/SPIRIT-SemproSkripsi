import { test, expect, expectNoServerLeak } from '../../fixtures/test';
import { DosenTopikPage } from '../../fixtures/pages';

test.describe('E2E-DSN-TPK — Modul Topik & Pengajuan Judul Dosen (sesi dosen)', () => {
  test('E2E-DSN-TPK-001: halaman /dosen/topik dimuat dengan status HTTP 200, tabel topik, dan tombol tambah', async ({
    page,
  }) => {
    const topikPage = new DosenTopikPage(page);
    const response = await page.goto('/dosen/topik');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/dosen\/topik\/?$/);

    await expect(page.locator('main').getByRole('heading', { level: 1, name: /topik dosen saya/i })).toBeVisible();
    await expect(page.getByRole('link', { name: /tambah topik/i }).first()).toBeVisible();
    await expect(topikPage.topicSearchInput).toBeVisible();

    await expect(topikPage.table).toBeVisible();
    await expect(topikPage.table.getByText(/judul topik/i)).toBeVisible();
    await expect(topikPage.table.getByText(/tahun akademik/i)).toBeVisible();
    await expect(topikPage.table.getByText(/kuota/i)).toBeVisible();
    await expect(topikPage.table.getByRole('columnheader', { name: 'Aksi' })).toBeVisible();

    await expectNoServerLeak(page);
  });

  test('E2E-DSN-TPK-002: halaman tambah topik /dosen/topik/create memuat form dan input konfigurasi kuota', async ({
    page,
  }) => {
    const topikPage = new DosenTopikPage(page);
    const response = await page.goto('/dosen/topik/create');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/dosen\/topik\/create\/?$/);

    await expect(topikPage.judulInput).toBeVisible();
    await expect(topikPage.uraianInput).toBeVisible();
    await expect(topikPage.kuotaMinInput).toBeVisible();
    await expect(topikPage.kuotaMaxInput).toBeVisible();
    await expect(topikPage.tahunAkademikSelect).toBeVisible();
    await expect(topikPage.saveTopicButton).toBeVisible();

    await expectNoServerLeak(page);
  });

  test('E2E-DSN-TPK-003: detail topik dengan UUID tidak valid menghasilkan HTTP 404 tanpa leak', async ({
    page,
  }) => {
    const response = await page.goto('/dosen/topik/00000000-0000-0000-0000-000000000000');
    expect(response?.status(), 'UUID tidak valid harus menghasilkan HTTP 404').toBe(404);
    await expectNoServerLeak(page);
  });

  test('E2E-DSN-TPK-004: rute baru /dosen/pengajuan-judul dimuat dengan status HTTP 200 dan daftar pengajuan', async ({
    page,
  }) => {
    const topikPage = new DosenTopikPage(page);
    const response = await page.goto('/dosen/pengajuan-judul');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/dosen\/pengajuan-judul\/?$/);

    await expect(page.locator('main').getByRole('heading', { level: 1, name: /daftar pengajuan judul/i })).toBeVisible();
    await expect(topikPage.requestSearchInput).toBeVisible();

    await expect(topikPage.table).toBeVisible();
    await expect(topikPage.table.getByText(/nama mahasiswa & nim/i)).toBeVisible();
    await expect(topikPage.table.getByText(/judul & topik/i)).toBeVisible();
    await expect(topikPage.table.getByText(/status/i).first()).toBeVisible();

    await expectNoServerLeak(page);
  });

  test('E2E-DSN-TPK-005: detail pengajuan judul dengan UUID tidak terdaftar menghasilkan HTTP 404', async ({
    page,
  }) => {
    const response = await page.goto('/dosen/pengajuan-judul/00000000-0000-0000-0000-000000000000');
    expect(response?.status(), 'UUID tidak terdaftar harus menghasilkan HTTP 404').toBe(404);
    await expectNoServerLeak(page);
  });
});
