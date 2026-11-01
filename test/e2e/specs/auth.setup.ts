import { test as setup, expect } from '@playwright/test';
import { USERS, AUTH_STATE, Role } from '../fixtures/users';
import { LoginPage } from '../fixtures/pages';

/**
 * Login sekali untuk setiap role, lalu simpan sesi (cookie PHPSESSID) ke ./.auth/<role>.json
 * agar spesifikasi lain tidak perlu mengulang proses login.
 */
for (const role of Object.keys(USERS) as Role[]) {
  setup(`autentikasi sebagai ${role}`, async ({ page }) => {
    const login = new LoginPage(page);
    await login.goto();
    await login.login(USERS[role].email, USERS[role].password);

    await expect(page).toHaveURL(/\/dashboard$/);
    await page.context().storageState({ path: AUTH_STATE(role) });
  });
}

