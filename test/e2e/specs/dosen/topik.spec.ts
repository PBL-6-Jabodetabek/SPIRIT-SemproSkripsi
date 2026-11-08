import { test, expect, expectNoServerLeak } from '../../fixtures/test';

test.describe('E2E-DSN-TPK — Modul Topik & Pengajuan Judul Dosen (sesi dosen)', () => {
  test('E2E-DSN-TPK-001: halaman /dosen/topik dimuat dengan status HTTP 200, tabel topik, dan tombol tambah', async ({
    page,
  }) => {
    const response = await page.goto('/dosen/topik');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/dosen\/topik\/?$/);

    // Verifikasi Heading & Tombol Tambah
    await expect(page.locator('main').getByRole('heading', { level: 1, name: /topik dosen saya/i })).toBeVisible();
    await expect(page.getByRole('link', { name: /tambah topik/i }).first()).toBeVisible();

    // Verifikasi Filter Pencarian
    await expect(page.locator('#topic-search')).toBeVisible();

    // Verifikasi Tabel Topik Dosen
    const table = page.locator('table');
    await expect(table).toBeVisible();
    await expect(table.getByText(/judul topik/i)).toBeVisible();
    await expect(table.getByText(/tahun akademik/i)).toBeVisible();
    await expect(table.getByText(/kuota/i)).toBeVisible();
    await expect(table.getByRole('columnheader', { name: 'Aksi' })).toBeVisible();

    await expectNoServerLeak(page);
  });

  test('E2E-DSN-TPK-002: halaman tambah topik /dosen/topik/create memuat form dan input konfigurasi kuota', async ({
    page,
  }) => {
    const response = await page.goto('/dosen/topik/create');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/dosen\/topik\/create\/?$/);

    // Verifikasi Form Fields
    await expect(page.locator('#judul')).toBeVisible();
    await expect(page.locator('#uraian')).toBeVisible();
    await expect(page.locator('#kuota_min')).toBeVisible();
    await expect(page.locator('#kuota_max')).toBeVisible();
    await expect(page.locator('#tahun_akademik_id')).toBeVisible();
    await expect(page.getByRole('button', { name: /simpan topik/i })).toBeVisible();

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
    const response = await page.goto('/dosen/pengajuan-judul');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/dosen\/pengajuan-judul\/?$/);

    // Verifikasi Heading & Kontrol Pencarian
    await expect(page.locator('main').getByRole('heading', { level: 1, name: /daftar pengajuan judul/i })).toBeVisible();
    await expect(page.locator('#request-search')).toBeVisible();

    // Verifikasi Tabel Pengajuan
    const table = page.locator('table');
    await expect(table).toBeVisible();
    await expect(table.getByText(/nama mahasiswa & nim/i)).toBeVisible();
    await expect(table.getByText(/judul & topik/i)).toBeVisible();
    await expect(table.getByText(/status/i).first()).toBeVisible();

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

