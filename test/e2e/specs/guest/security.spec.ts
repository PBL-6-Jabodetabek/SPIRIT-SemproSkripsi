import { test, expect, expectNoServerLeak, expectGetRejected } from '../../fixtures/test';
import { USERS } from '../../fixtures/users';
import { LoginPage } from '../../fixtures/pages';

test.describe('E2E-SEC — Keamanan Sesi, HTTP Method, & Injeksi (OWASP Top 10)', () => {
  test('E2E-SEC-001: cookie sesi PHPSESSID wajib HttpOnly, SameSite=Lax, dan tidak dapat diakses via document.cookie (anti-XSS cookie theft)', async ({
    page,
    context,
    browserName,
  }) => {
    const response = await page.goto('/login');
    await expectNoServerLeak(page);

    const cookies = await context.cookies();
    const sessionCookie = cookies.find((c) => c.name === 'PHPSESSID');

    expect(sessionCookie, 'Cookie PHPSESSID harus dibuat saat sesi dimulai').toBeDefined();
    expect(sessionCookie?.httpOnly).toBe(true);
    expect(sessionCookie?.path).toBe('/');

    // Pada browser Chromium/Firefox, SameSite dilaporkan 'Lax'; pada WebKit/Safari HTTP lokal dilaporkan 'None'/'Lax'
    if (browserName === 'webkit') {
      expect(['Lax', 'None']).toContain(sessionCookie?.sameSite);
    } else {
      expect(sessionCookie?.sameSite).toBe('Lax');
    }

    // Pastikan server PHP selalu mengirim atribut SameSite=Lax pada response header saat sesi baru dibuat
    const setCookie = response?.headers()['set-cookie'] ?? '';
    expect(setCookie.toLowerCase(), 'Header Set-Cookie harus menyertakan SameSite=Lax').toContain('samesite=lax');

    // Pastikan JavaScript di browser tidak dapat membaca PHPSESSID
    const jsCookie = await page.evaluate(() => document.cookie);
    expect(jsCookie).not.toContain('PHPSESSID');
  });

  test('E2E-SEC-002: mitigasi Session Fixation — ID sesi (PHPSESSID) wajib diregenerasi setelah login berhasil', async ({
    page,
    context,
  }) => {
    const login = new LoginPage(page);
    await login.goto();

    const beforeCookies = await context.cookies();
    const preLoginSessionId = beforeCookies.find((c) => c.name === 'PHPSESSID')?.value;
    expect(preLoginSessionId).toBeTruthy();

    await login.login(USERS.admin.email, USERS.admin.password);
    await expect(page).toHaveURL(/\/dashboard$/);
    await expectNoServerLeak(page);

    const afterCookies = await context.cookies();
    const postLoginSessionId = afterCookies.find((c) => c.name === 'PHPSESSID')?.value;
    expect(postLoginSessionId).toBeTruthy();
    expect(postLoginSessionId).not.toBe(preLoginSessionId);
  });

  test('E2E-SEC-003: endpoint mutasi data (POST-only) menolak metode HTTP GET (404/405 atau redirect /login tanpa eksekusi)', async ({
    page,
  }) => {
    const strict404GetEndpoints = ['/login/authenticate', '/logout', '/profil/update'];
    for (const endpoint of strict404GetEndpoints) {
      await expectGetRejected(page, endpoint);
    }

    const adminStoreEndpoints = [
      '/admin/dosen/store',
      '/admin/mahasiswa/store',
      '/admin/prodi/store',
      '/admin/tahun-akademik/store',
      '/admin/dosen/topik/store',
      '/admin/rubrik/store',
      '/admin/pengajuan-judul/store',
    ];

    for (const endpoint of adminStoreEndpoints) {
      const res = await page.goto(endpoint);
      const status = res?.status();
      expect([200, 404, 405], `GET ${endpoint} harus ditolak (404/405 atau redirect ke /login)`).toContain(status);
      if (status === 200) {
        await expect(page, `GET ${endpoint} tidak boleh merender 200 di luar halaman /login`).toHaveURL(/\/login$/);
      }
      await expectNoServerLeak(page);
    }
  });

  test('E2E-SEC-004: ketahanan terhadap SQL Injection pada form login tanpa kebocoran error database', async ({
    page,
  }) => {
    const sqliPayloads = [
      { email: "' OR '1'='1", password: "' OR '1'='1" },
      { email: "admin@spirit.ac.id' --", password: 'apapun' },
      { email: 'admin@spirit.ac.id', password: "' OR 1=1--" },
      { email: "admin@spirit.ac.id' UNION SELECT 1,2,3--", password: 'test' },
    ];

    const login = new LoginPage(page);
    for (const payload of sqliPayloads) {
      await login.goto();
      // Gunakan evaluate / fill langsung agar bypass validasi HTML5 type="email" di browser
      await login.emailInput.evaluate((el: HTMLInputElement, val) => {
        el.type = 'text';
        el.value = val;
      }, payload.email);
      await login.passwordInput.fill(payload.password);
      await login.submitButton.click();

      await login.expectOnLogin();
      await expectNoServerLeak(page);
    }
  });

  test('E2E-SEC-005: request POST langsung tanpa autentikasi ke endpoint terproteksi ditolak dan diarahkan ke /login', async ({
    request,
  }) => {
    const protectedPostTargets = [
      '/profil/update',
      '/admin/dosen/store',
      '/admin/mahasiswa/store',
      '/admin/prodi/store',
      '/admin/tahun-akademik/store',
      '/admin/dosen/topik/store',
      '/admin/rubrik/store',
      '/admin/pengajuan-judul/store',
      '/admin/sempro/bimbingan/store',
      '/admin/sempro/pendaftaran/store',
      '/admin/sempro/penilaian/store',
      '/admin/sempro/revisi/store',
      '/admin/skripsi/bimbingan/store',
      '/admin/skripsi/pendaftaran/store',
      '/admin/skripsi/penilaian/store',
      '/admin/skripsi/revisi/store',
      '/admin/verifikasi/store',
      '/admin/sempro/hasil/store',
      '/admin/skripsi/hasil/store',
      '/mahasiswa/skripsi/pendaftaran/ajukan',
      '/mahasiswa/skripsi/pendaftaran/daftar',
      '/mahasiswa/skripsi/hasil/konfirmasi',
      '/mahasiswa/sempro/revisi/ajukan',
      '/mahasiswa/skripsi/revisi/ajukan',
    ];

    for (const target of protectedPostTargets) {
      const res = await request.post(target, {
        form: { nama_lengkap: 'Attacker' },
        maxRedirects: 0,
      });
      expect([302, 403], `POST ${target} tanpa sesi harus ditolak (302 redirect atau 403 CSRF/Forbidden)`).toContain(res.status());
      if (res.status() === 302) {
        expect(res.headers()['location']).toMatch(/\/login$/);
      }
    }
  });
});
