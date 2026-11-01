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
 * Pastikan halaman tidak membocorkan raw error PHP / SQL ke dalam DOM.
 */
export async function expectNoServerLeak(page: Page): Promise<void> {
  const content = await page.content();
  for (const pattern of PHP_ERROR_PATTERNS) {
    expect(content, `Terdeteksi kebocoran error server yang cocok dengan ${pattern}`).not.toMatch(pattern);
  }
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

