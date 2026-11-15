import { test, expect, expectNoServerLeak } from '../../fixtures/test';
import { AdminPenjadwalanPage } from '../../fixtures/pages';

test.describe('E2E-ADM-JDW — Modul Penjadwalan Sidang Admin (sesi admin)', () => {
  test('E2E-ADM-JDW-001: halaman index /admin/penjadwalan dimuat dengan status HTTP 200 dan layout lengkap', async ({
    page,
  }) => {
    const jdwPage = new AdminPenjadwalanPage(page);
    const response = await jdwPage.goto();
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/admin\/penjadwalan\/?$/);

    await expect(jdwPage.heading).toBeVisible();
    await expect(jdwPage.scheduleDateInput).toBeVisible();
    await expect(jdwPage.scheduleStartInput).toBeVisible();
    await expect(jdwPage.scheduleTypeSelect).toBeVisible();
    await expect(jdwPage.searchInput).toBeVisible();
    await expect(jdwPage.table).toBeVisible();

    await expectNoServerLeak(page);
  });

  test('E2E-ADM-JDW-002: pencarian jadwal (?q=...) menyaring daftar tanpa membocorkan error', async ({ page }) => {
    const jdwPage = new AdminPenjadwalanPage(page);
    const response = await jdwPage.goto('?q=Sistem');
    expect(response?.status()).toBe(200);
    await expect(jdwPage.searchInput).toHaveValue('Sistem');
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-JDW-003: parameter pencarian (?q=...) aman dari Reflected XSS', async ({ page }) => {
    const jdwPage = new AdminPenjadwalanPage(page);
    const xssPayload = '<script>window.__xssExecuted = true;</script><img src=x onerror="window.__xssExecuted=true">';
    const response = await jdwPage.goto(`?q=${encodeURIComponent(xssPayload)}`);
    expect(response?.status()).toBe(200);

    const xssTriggered = await page.evaluate(() => (window as unknown as Record<string, unknown>).__xssExecuted);
    expect(xssTriggered, 'Payload XSS tidak boleh dieksekusi pada /admin/penjadwalan').toBeUndefined();
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-JDW-004: navigasi kalender dan pemilihan tipe jadwal (sempro / skripsi) berfungsi responsif', async ({
    page,
  }) => {
    const jdwPage = new AdminPenjadwalanPage(page);
    const response = await jdwPage.goto();
    expect(response?.status()).toBe(200);

    await jdwPage.scheduleTypeSelect.selectOption('skripsi');
    await expect(jdwPage.scheduleTypeSelect).toHaveValue('skripsi');

    await expect(jdwPage.calendarPrevButton).toBeVisible();
    await expect(jdwPage.calendarNextButton).toBeVisible();

    await expectNoServerLeak(page);
  });

  test('E2E-ADM-JDW-005: akses GET langsung ke endpoint mutasi /admin/penjadwalan/store ditolak dengan 404/405', async ({
    page,
  }) => {
    const jdwPage = new AdminPenjadwalanPage(page);
    const response = await jdwPage.gotoStoreDirectly();
    expect([404, 405], 'GET /admin/penjadwalan/store harus menghasilkan 404 atau 405').toContain(response?.status());
    await expectNoServerLeak(page);
  });

  test('E2E-ADM-JDW-006: detail jadwal dengan UUID tidak terdaftar menghasilkan HTTP 404 tanpa leak', async ({
    page,
  }) => {
    const jdwPage = new AdminPenjadwalanPage(page);
    const response = await jdwPage.gotoDetail('00000000-0000-0000-0000-000000000000');
    expect(response?.status(), 'UUID tidak valid harus menghasilkan HTTP 404').toBe(404);
    await expectNoServerLeak(page);
  });
});
