import { test, expect, expectNoServerLeak, expectNoReflectedXss, expectGetRejected } from '../../fixtures/test';
import { USERS } from '../../fixtures/users';

test.describe('E2E-ADM — Akses Modul Admin & Keamanan Output (sesi admin)', () => {
  test('E2E-ADM-001: dashboard dapat diakses (HTTP 200)', async ({ page }) => {
    const response = await page.goto('/dashboard');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/dashboard$/);
    await expectNoServerLeak(page);
  });

  const modules = [
    { id: 'E2E-ADM-002', path: '/admin/dosen' },
    { id: 'E2E-ADM-003', path: '/admin/mahasiswa' },
    { id: 'E2E-ADM-004', path: '/admin/prodi' },
    { id: 'E2E-ADM-005', path: '/admin/tahun-akademik' },
    { id: 'E2E-ADM-006', path: '/admin/dosen/topik' },
    { id: 'E2E-ADM-007', path: '/admin/jejak-audit' },
    { id: 'E2E-ADM-011', path: '/admin/lokasi' },
    { id: 'E2E-ADM-012', path: '/admin/sempro/penjadwalan' },
    { id: 'E2E-ADM-013', path: '/admin/skripsi/penjadwalan' },
    { id: 'E2E-ADM-014', path: '/admin/sempro/penilaian' },
    { id: 'E2E-ADM-015', path: '/admin/hasil-seminar' },
    { id: 'E2E-ADM-016', path: '/admin/sempro/revisi' },
    { id: 'E2E-ADM-017', path: '/admin/skripsi/pendaftaran' },
    { id: 'E2E-ADM-018', path: '/admin/skripsi/penilaian' },
    { id: 'E2E-ADM-019', path: '/admin/skripsi/hasil' },
    { id: 'E2E-ADM-020', path: '/admin/skripsi/revisi' },
    { id: 'E2E-ADM-022', path: '/admin/verifikasi' },
  ];

  for (const m of modules) {
    test(`${m.id}: ${m.path} dimuat dengan HTTP 200 tanpa kebocoran error server`, async ({ page }) => {
      const response = await page.goto(m.path);
      expect(response?.status()).toBe(200);
      await expect(page).toHaveURL(new RegExp(`${m.path.replace(/\//g, '\\/')}/?$`));
      await expectNoServerLeak(page);
    });
  }

  test('E2E-ADM-008: halaman profil admin & pencegahan IDOR pada /profil/edit/{id} berjalan aman', async ({ page }) => {
    const response = await page.goto('/profil');
    expect(response?.status()).toBe(200);
    await expectNoServerLeak(page);

    const resEdit = await page.goto('/profil/edit/00000000-0000-0000-0000-000000000000');
    expect(resEdit?.status()).toBe(200);
    await expect(page.locator('input[name="email"]')).toHaveValue(USERS.admin.email);
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-009: parameter pencarian (?q=...) aman dari Reflected XSS pada seluruh modul master & sidang', async ({ page }) => {
    for (const target of [
      '/admin/dosen',
      '/admin/mahasiswa',
      '/admin/prodi',
      '/admin/tahun-akademik',
      '/admin/jejak-audit',
      '/admin/hasil-seminar',
      '/admin/sempro/penilaian',
      '/admin/skripsi/pendaftaran',
      '/admin/skripsi/penilaian',
      '/admin/skripsi/hasil',
      '/admin/verifikasi',
    ]) {
      await expectNoReflectedXss(page, target);
    }
  });

  test('E2E-ADM-010: akses GET langsung ke endpoint mutasi /admin/*/store ditolak dengan 404/405', async ({
    page,
  }) => {
    const storeEndpoints = [
      '/admin/dosen/store',
      '/admin/mahasiswa/store',
      '/admin/prodi/store',
      '/admin/tahun-akademik/store',
      '/admin/dosen/topik/store',
      '/admin/sempro/penjadwalan/store',
      '/admin/skripsi/penjadwalan/store',
      '/admin/sempro/penilaian/store',
      '/admin/sempro/revisi/store',
      '/admin/skripsi/pendaftaran/store',
      '/admin/skripsi/penilaian/store',
      '/admin/skripsi/revisi/store',
      '/admin/verifikasi/store',
      '/admin/sempro/hasil/store',
      '/admin/skripsi/hasil/store',
    ];

    for (const endpoint of storeEndpoints) {
      await expectGetRejected(page, endpoint);
    }
  });

  test('E2E-ADM-021: halaman create & penanganan UUID tidak valid (404) pada master data admin', async ({ page }) => {
    for (const createPath of [
      '/admin/dosen/create',
      '/admin/mahasiswa/create',
      '/admin/prodi/create',
      '/admin/tahun-akademik/create',
    ]) {
      const res = await page.goto(createPath);
      expect(res?.status(), `GET ${createPath} harus dimuat HTTP 200`).toBe(200);
      await expectNoServerLeak(page);
    }

    for (const invalidDetail of [
      '/admin/dosen/00000000-0000-0000-0000-000000000000',
      '/admin/mahasiswa/00000000-0000-0000-0000-000000000000',
      '/admin/prodi/00000000-0000-0000-0000-000000000000',
      '/admin/tahun-akademik/00000000-0000-0000-0000-000000000000',
      '/admin/jejak-audit/00000000-0000-0000-0000-000000000000',
    ]) {
      const res = await page.goto(invalidDetail);
      expect(res?.status(), `GET ${invalidDetail} harus mengembalikan HTTP 404`).toBe(404);
      await expectNoServerLeak(page);
    }
  });
});
