import { test, expect, expectNoServerLeak, expectNoReflectedXss, expectGetRejected } from '../../fixtures/test';
import { AdminLokasiPage } from '../../fixtures/pages';

test.describe('E2E-ADM-LOK — Modul Lokasi Sidang Admin (sesi admin)', () => {
  test('E2E-ADM-LOK-001: halaman index /admin/lokasi dimuat dengan status HTTP 200 dan elemen tabel lengkap', async ({
    page,
  }) => {
    const lokasiPage = new AdminLokasiPage(page);
    const response = await lokasiPage.goto();
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/admin\/lokasi\/?$/);

    await expect(lokasiPage.heading).toBeVisible();
    await expect(lokasiPage.addLink).toBeVisible();
    await expect(lokasiPage.searchInput).toBeVisible();

    await expect(lokasiPage.table).toBeVisible();
    await expect(lokasiPage.table.getByRole('columnheader', { name: /gedung/i })).toBeVisible();
    await expect(lokasiPage.table.getByRole('columnheader', { name: /ruangan/i })).toBeVisible();
    await expect(lokasiPage.table.getByRole('columnheader', { name: /jenis pelaksanaan/i })).toBeVisible();
    await expect(lokasiPage.table.getByRole('columnheader', { name: /link \/ tautan/i })).toBeVisible();
    await expect(lokasiPage.table.getByRole('columnheader', { name: /aksi/i })).toBeVisible();

    await expectNoServerLeak(page);
  });

  test('E2E-ADM-LOK-002: pencarian lokasi (?q=...) menyaring daftar tanpa membocorkan error', async ({ page }) => {
    const lokasiPage = new AdminLokasiPage(page);
    const response = await lokasiPage.goto('?q=Ruang');
    expect(response?.status()).toBe(200);
    await expect(lokasiPage.searchInput).toHaveValue('Ruang');
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-LOK-003: parameter pencarian (?q=...) aman dari Reflected XSS', async ({ page }) => {
    await expectNoReflectedXss(page, '/admin/lokasi');
  });

  test('E2E-ADM-LOK-004: halaman tambah lokasi /admin/lokasi/create memuat form dan field konfigurasi', async ({
    page,
  }) => {
    const lokasiPage = new AdminLokasiPage(page);
    const response = await lokasiPage.gotoCreate();
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/admin\/lokasi\/create\/?$/);

    await expect(lokasiPage.gedungInput).toBeVisible();
    await expect(lokasiPage.ruanganInput).toBeVisible();
    await expect(lokasiPage.jenisPelaksanaanSelect).toBeVisible();
    await expect(lokasiPage.linkInput).toBeVisible();
    await expect(lokasiPage.submitButton).toBeVisible();

    await expectNoServerLeak(page);
  });

  test('E2E-ADM-LOK-005: akses GET langsung ke endpoint mutasi /admin/lokasi/store ditolak dengan 404/405', async ({
    page,
  }) => {
    await expectGetRejected(page, '/admin/lokasi/store');
  });

  test('E2E-ADM-LOK-006: detail lokasi dengan ID tidak valid / tidak terdaftar menghasilkan HTTP 404 tanpa leak', async ({
    page,
  }) => {
    const lokasiPage = new AdminLokasiPage(page);
    const response = await lokasiPage.gotoDetail('999999');
    expect(response?.status(), 'ID tidak terdaftar harus menghasilkan HTTP 404').toBe(404);
    await expectNoServerLeak(page);
  });
});
