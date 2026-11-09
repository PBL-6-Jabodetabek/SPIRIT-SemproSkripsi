import { expect, Locator, Page } from '@playwright/test';

/**
 * Page Object Model (POM) untuk halaman login (views/login/index.php).
 * Mematuhi prioritas selector aksesibilitas (getByLabel, getByRole) sesuai SKILL.md.
 */
export class LoginPage {
  readonly emailInput: Locator;
  readonly passwordInput: Locator;
  readonly submitButton: Locator;
  readonly alertMessage: Locator;

  constructor(private readonly page: Page) {
    this.emailInput = page.getByLabel(/email/i);
    this.passwordInput = page.getByLabel(/password|kata sandi/i);
    this.submitButton = page.getByRole('button', { name: /login|masuk/i });
    this.alertMessage = page.getByRole('alert');
  }

  async goto(): Promise<void> {
    await this.page.goto('/login');
  }

  async login(email: string, password: string): Promise<void> {
    await this.emailInput.fill(email);
    await this.passwordInput.fill(password);
    await this.submitButton.click();
  }

  async expectOnLogin(): Promise<void> {
    await expect(this.page).toHaveURL(/\/login$/);
    await expect(this.emailInput).toBeVisible();
    await expect(this.passwordInput).toBeVisible();
    await expect(this.submitButton).toBeVisible();
  }

  async expectErrorMessage(pattern: string | RegExp): Promise<void> {
    await expect(this.alertMessage).toBeVisible();
    await expect(this.alertMessage).toHaveText(pattern);
  }
}

/**
 * Klik tombol Logout pada sidebar (form POST /logout).
 * PERINGATAN: Jangan panggil di dalam project yang berbagi storageState (.auth/*.json)
 * karena session_destroy() di PHP akan menghapus sesi server untuk test berikutnya.
 */
export async function logout(page: Page): Promise<void> {
  const logoutBtn = page.getByRole('button', { name: /logout|keluar/i }).or(page.locator('form[action$="/logout"] button')).first();
  if (await logoutBtn.isVisible()) {
    await logoutBtn.click();
  } else {
    // Pada viewport mobile di mana sidebar disembunyikan (hidden md:flex), submit form logout langsung
    await page.locator('form[action$="/logout"]').first().evaluate((form: HTMLFormElement) => form.submit());
  }
}
