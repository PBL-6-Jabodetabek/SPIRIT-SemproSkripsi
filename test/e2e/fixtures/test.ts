import { test as base, expect, Page } from '@playwright/test';

/**
 * Pola string yang menandakan kebocoran error internal PHP / Database pada HTML.
 */
const PHP_ERROR_PATTERNS = [
  /Fatal error:/i,
  /Parse error:/i,
  /Uncaught Error:/i,
  /PDOException/i,
  /SQLSTATE\[/i,
  /Stack trace:/i,
];

/**
 * Payload ganda (script + event handler img onerror) untuk uji ketahanan Reflected XSS.
 */
export const REFLECTED_XSS_PAYLOAD =
  '<script>window.__xssExecuted=true</script><img src=x onerror="window.__xssExecuted=true">';

/**
 * Pastikan halaman tidak membocorkan raw error PHP / SQL ke dalam DOM.
 */
export async function expectNoServerLeak(page: Page): Promise<void> {
  const content = await page.content();
  for (const pattern of PHP_ERROR_PATTERNS) {
    expect(content, `Terdeteksi kebocoran error server yang cocok dengan ${pattern}`).not.toMatch(pattern);
  }
}

/**
 * Uji standar Reflected XSS pada parameter query URL (mis. ?q=... atau ?search=...)
 * sekaligus memverifikasi HTTP 200 dan tidak ada kebocoran error server.
 */
export async function expectNoReflectedXss(
  page: Page,
  basePath: string,
  paramName = 'q'
): Promise<void> {
  const separator = basePath.includes('?') ? '&' : '?';
  const target = `${basePath}${separator}${paramName}=${encodeURIComponent(REFLECTED_XSS_PAYLOAD)}`;
  const response = await page.goto(target);
  expect(response?.status(), `GET ${basePath} dengan payload XSS harus tetap mengembalikan HTTP 200`).toBe(200);
  const executed = await page.evaluate(
    () => (window as unknown as Record<string, unknown>).__xssExecuted
  );
  expect(executed, `Reflected XSS tereksekusi pada ${basePath} (${paramName})`).toBeUndefined();
  await expectNoServerLeak(page);
}

/**
 * Pastikan endpoint mutasi POST-only menolak request HTTP GET (404 atau 405) tanpa kebocoran error server.
 */
export async function expectGetRejected(page: Page, url: string): Promise<void> {
  const response = await page.goto(url);
  expect(
    [404, 405],
    `GET ${url} wajib ditolak dengan HTTP 404/405, bukan ${response?.status()}`
  ).toContain(response?.status());
  await expectNoServerLeak(page);
}

/**
 * Custom test fixture yang secara otomatis memantau uncaught exception JavaScript (`pageerror`)
 * di setiap halaman selama pengujian berlangsung.
 */
export const test = base.extend<{ page: Page }>({
  page: async ({ page }, use) => {
    const pageErrors: Error[] = [];
    page.on('pageerror', (err) => {
      pageErrors.push(err);
    });

    await use(page);

    expect(
      pageErrors,
      `Tidak boleh ada uncaught JavaScript error di browser: ${pageErrors.map((e) => e.message).join('; ')}`
    ).toHaveLength(0);
  },
});

export { expect };
