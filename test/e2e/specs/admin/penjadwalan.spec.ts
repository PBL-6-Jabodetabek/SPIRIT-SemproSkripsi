import { test, expect, expectNoServerLeak } from '../../fixtures/test';
import { AdminPenjadwalanPage } from '../../fixtures/pages';

const SCHEDULE_TARGETS: Array<{
  label: string;
  basePath: '/admin/sempro/penjadwalan' | '/admin/skripsi/penjadwalan';
}> = [
  { label: 'Sempro', basePath: '/admin/sempro/penjadwalan' },
  { label: 'Skripsi', basePath: '/admin/skripsi/penjadwalan' },
];

test.describe('E2E-ADM-JDW — Modul Penjadwalan Sempro & Skripsi Admin (sesi admin)', () => {
  for (const target of SCHEDULE_TARGETS) {
    test(`E2E-ADM-JDW-001 [${target.label}]: halaman index ${target.basePath} dimuat dengan status HTTP 200 dan layout lengkap`, async ({
      page,
    }) => {
      const jdwPage = new AdminPenjadwalanPage(page, target.basePath);
      const response = await jdwPage.goto();
      expect(response?.status()).toBe(200);
      await expect(page).toHaveURL(new RegExp(`${target.basePath.replace(/\//g, '\\/')}/?$`));

      await expect(jdwPage.heading).toBeVisible();
      await expect(jdwPage.studentSelect).toBeVisible();
      await expect(jdwPage.scheduleDateInput).toBeVisible();
      await expect(jdwPage.scheduleStartInput).toBeVisible();
      await expect(jdwPage.searchInput).toBeVisible();
      await expect(jdwPage.table).toBeVisible();
      await expect(jdwPage.calendarPrevButton).toBeVisible();
      await expect(jdwPage.calendarNextButton).toBeVisible();

      await expectNoServerLeak(page);
    });

    test(`E2E-ADM-JDW-002 [${target.label}]: pencarian jadwal (?q=...) menyaring daftar tanpa membocorkan error`, async ({
      page,
    }) => {
      const jdwPage = new AdminPenjadwalanPage(page, target.basePath);
      const response = await jdwPage.goto('?q=Sistem');
      expect(response?.status()).toBe(200);
      await expect(jdwPage.searchInput).toHaveValue('Sistem');
      await expectNoServerLeak(page);
    });

    test(`E2E-ADM-JDW-003 [${target.label}]: parameter pencarian (?q=...) aman dari Reflected XSS`, async ({
      page,
    }) => {
      const jdwPage = new AdminPenjadwalanPage(page, target.basePath);
      const xssPayload = '<script>window.__xssExecuted = true;</script><img src=x onerror="window.__xssExecuted=true">';
      const response = await jdwPage.goto(`?q=${encodeURIComponent(xssPayload)}`);
      expect(response?.status()).toBe(200);

      const xssTriggered = await page.evaluate(() => (window as unknown as Record<string, unknown>).__xssExecuted);
      expect(xssTriggered, `Payload XSS tidak boleh dieksekusi pada ${target.basePath}`).toBeUndefined();
      await expectNoServerLeak(page);
    });

    test(`E2E-ADM-JDW-004 [${target.label}]: akses GET langsung ke endpoint mutasi ${target.basePath}/store ditolak dengan 404/405`, async ({
      page,
    }) => {
      const jdwPage = new AdminPenjadwalanPage(page, target.basePath);
      const response = await jdwPage.gotoStoreDirectly();
      expect([404, 405], `GET ${target.basePath}/store harus menghasilkan 404 atau 405`).toContain(response?.status());
      await expectNoServerLeak(page);
    });

    test(`E2E-ADM-JDW-005 [${target.label}]: detail jadwal dengan UUID tidak terdaftar menghasilkan HTTP 404 tanpa leak`, async ({
      page,
    }) => {
      const jdwPage = new AdminPenjadwalanPage(page, target.basePath);
      const response = await jdwPage.gotoDetail('00000000-0000-0000-0000-000000000000');
      expect(response?.status(), 'UUID tidak valid harus menghasilkan HTTP 404').toBe(404);
      await expectNoServerLeak(page);
    });

    test(`E2E-ADM-JDW-006 [${target.label}]: dropdown penguji unik menonaktifkan dosen yang sudah dipilih di dropdown penguji lain`, async ({
      page,
    }) => {
      const jdwPage = new AdminPenjadwalanPage(page, target.basePath);
      const response = await jdwPage.goto();
      expect(response?.status()).toBe(200);

      const examinerSelects = page.locator('select[data-examiner-select]');
      expect(await examinerSelects.count()).toBeGreaterThanOrEqual(2);

      const firstSelect = examinerSelects.nth(0);
      const secondSelect = examinerSelects.nth(1);

      const availableValues = await firstSelect.evaluate((el: HTMLSelectElement) =>
        Array.from(el.options)
          .filter((opt) => opt.value !== '' && !opt.disabled)
          .map((opt) => opt.value)
      );

      if (availableValues.length >= 2) {
        const [firstId, secondId] = availableValues;

        await firstSelect.selectOption(firstId);
        await expect(secondSelect.locator(`option[value="${firstId}"]`)).toBeDisabled();
        await expect(secondSelect.locator(`option[value="${secondId}"]`)).toBeEnabled();

        await firstSelect.selectOption(secondId);
        await expect(secondSelect.locator(`option[value="${firstId}"]`)).toBeEnabled();
        await expect(secondSelect.locator(`option[value="${secondId}"]`)).toBeDisabled();

        await firstSelect.selectOption('');
        await expect(secondSelect.locator(`option[value="${secondId}"]`)).toBeEnabled();
      }

      await expectNoServerLeak(page);
    });
  }
});
