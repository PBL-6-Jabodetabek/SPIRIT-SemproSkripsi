import { test, expect, expectNoServerLeak } from '../../fixtures/test';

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
    { id: 'E2E-ADM-007b', path: '/admin/lokasi' },
    { id: 'E2E-ADM-007c', path: '/admin/sempro/penjadwalan' },
    { id: 'E2E-ADM-007d', path: '/admin/skripsi/penjadwalan' },
    { id: 'E2E-ADM-007e', path: '/admin/sempro/penilaian' },
    { id: 'E2E-ADM-007f', path: '/admin/hasil-seminar' },
    { id: 'E2E-ADM-007g', path: '/admin/sempro/revisi' },
    { id: 'E2E-ADM-007h', path: '/admin/skripsi/pendaftaran' },
    { id: 'E2E-ADM-007i', path: '/admin/skripsi/penilaian' },
    { id: 'E2E-ADM-007j', path: '/admin/skripsi/hasil' },
    { id: 'E2E-ADM-007k', path: '/admin/skripsi/revisi' },
  ];

  for (const m of modules) {
    test(`${m.id}: ${m.path} dimuat dengan HTTP 200 tanpa kebocoran error server`, async ({ page }) => {
      const response = await page.goto(m.path);
      expect(response?.status()).toBe(200);
      await expect(page).toHaveURL(new RegExp(`${m.path.replace(/\//g, '\\/')}/?$`));
      await expectNoServerLeak(page);
    });
  }

  test('E2E-ADM-008: halaman profil admin dapat dibuka (HTTP 200)', async ({ page }) => {
    const response = await page.goto('/profil');
    expect(response?.status()).toBe(200);
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-009: parameter pencarian (?q=...) aman dari Reflected XSS', async ({ page }) => {
    const xssPayload = '<script>window.__xssExecuted = true;</script><img src=x onerror="window.__xssExecuted=true">';

    for (const target of [
      '/admin/dosen',
      '/admin/mahasiswa',
      '/admin/jejak-audit',
      '/admin/sempro/penilaian',
      '/admin/skripsi/pendaftaran',
      '/admin/skripsi/penilaian',
      '/admin/skripsi/hasil',
    ]) {
      const response = await page.goto(`${target}?q=${encodeURIComponent(xssPayload)}`);
      expect(response?.status()).toBe(200);

      const xssTriggered = await page.evaluate(() => (window as unknown as Record<string, unknown>).__xssExecuted);
      expect(xssTriggered, `Payload XSS tidak boleh dieksekusi pada ${target}`).toBeUndefined();
      await expectNoServerLeak(page);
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
    ];

    for (const endpoint of storeEndpoints) {
      const response = await page.goto(endpoint);
      expect.soft([404, 405], `GET ${endpoint} harus menghasilkan 404 atau 405`).toContain(response?.status());
      await expectNoServerLeak(page);
    }
  });
});
