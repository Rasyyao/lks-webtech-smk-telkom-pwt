import { test, expect } from '@playwright/test';

test('[F1] Login success', async ({ page }) => {
  await page.goto('/login');
  await page.getByTestId('login-email').fill('admin@mail.com');
  await page.getByTestId('login-password').fill('password');
  await page.getByTestId('login-submit').click();
  await expect(page).toHaveURL(/\/products$/);
});

test('[F2] Product list renders seeded items', async ({ page }) => {
  await page.goto('/login');
  await page.getByTestId('login-email').fill('admin@mail.com');
  await page.getByTestId('login-password').fill('password');
  await page.getByTestId('login-submit').click();
  await expect(page.getByTestId('product-card').first()).toBeVisible();
});

test('[F3] Logout redirects to login', async ({ page }) => {
  await page.goto('/login');
  await page.getByTestId('login-email').fill('admin@mail.com');
  await page.getByTestId('login-password').fill('password');
  await page.getByTestId('login-submit').click();
  await page.getByTestId('logout-button').click();
  await expect(page).toHaveURL(/\/login$/);
});

test('[C1] Login with own backend', { tag: '@connection' }, async ({ page }) => {
  await page.goto('/login');
  await page.getByTestId('login-email').fill('admin@mail.com');
  await page.getByTestId('login-password').fill('password');
  await page.getByTestId('login-submit').click();
  await expect(page.getByTestId('product-card').first()).toBeVisible();
});
