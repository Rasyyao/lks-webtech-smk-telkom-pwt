import { test, expect } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';

/**
 * Automatic page health checks and 1440px / 390px screenshots (KAN-40).
 * Reads MODULE_JSON_PATH and SCREENSHOTS_DIR from environment.
 */
const moduleJsonPath = process.env.MODULE_JSON_PATH;
const screenshotsDir = process.env.SCREENSHOTS_DIR || './screenshots';

if (moduleJsonPath && fs.existsSync(moduleJsonPath)) {
  const mod = JSON.parse(fs.readFileSync(moduleJsonPath, 'utf8'));
  const pages = mod.pages || [];
  const account = mod.test_account || null;

  for (const pageDef of pages) {
    test(`Page health: ${pageDef.path}`, async ({ page }) => {
      const jsErrors: string[] = [];
      const failedRequests: string[] = [];

      page.on('pageerror', (err) => jsErrors.push(err.message));
      page.on('response', (res) => {
        if (res.status() >= 500) {
          failedRequests.push(`${res.status()} ${res.url()}`);
        }
      });

      if (pageDef.auth && account) {
        await page.goto('/login');
        await page.getByTestId('login-email').fill(account.email);
        await page.getByTestId('login-password').fill(account.password);
        await page.getByTestId('login-submit').click();
        await page.waitForLoadState('networkidle');
      }

      const slug = pageDef.path.replace(/^\/+/, '').replace(/[^a-z0-9]+/gi, '-') || 'home';
      fs.mkdirSync(screenshotsDir, { recursive: true });

      // Desktop 1440px
      await page.setViewportSize({ width: 1440, height: 900 });
      await page.goto(pageDef.path);
      await page.waitForLoadState('networkidle');
      const bodyText = (await page.locator('body').innerText()).trim();
      expect(bodyText.length).toBeGreaterThan(0);
      await page.screenshot({ path: path.join(screenshotsDir, `${slug}-desktop.png`), fullPage: true });

      // Reload check
      await page.reload();
      await page.waitForLoadState('networkidle');
      expect((await page.locator('body').innerText()).trim().length).toBeGreaterThan(0);

      // Mobile 390px
      await page.setViewportSize({ width: 390, height: 844 });
      await page.screenshot({ path: path.join(screenshotsDir, `${slug}-mobile.png`), fullPage: true });

      expect(jsErrors).toEqual([]);
      expect(failedRequests).toEqual([]);
    });
  }
}
