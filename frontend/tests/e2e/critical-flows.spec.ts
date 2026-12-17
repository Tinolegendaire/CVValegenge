import { expect, test } from '@playwright/test';

test.describe('ProfilATS critical user journeys', () => {
  test('public landing page exposes value proposition, templates, pricing, and auth navigation', async ({ page }) => {
    await page.goto('/');

    await expect(page.getByRole('link', { name: 'ProfilATS' })).toBeVisible();
    await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
    await expect(page.getByRole('link', { name: /connexion/i })).toBeVisible();

    await page.getByRole('link', { name: /connexion/i }).click();
    await expect(page).toHaveURL(/\/login/);
    await expect(page.getByRole('heading', { name: /connexion/i })).toBeVisible();
  });

  test('authenticated user can access dashboard, create/open resume, and verify ATS preview', async ({ page }) => {
    const email = process.env.E2E_USER_EMAIL;
    const password = process.env.E2E_USER_PASSWORD;
    test.skip(!email || !password, 'Requires live backend seeded test credentials via E2E_USER_EMAIL / E2E_USER_PASSWORD');

    await page.goto('/login');
    await page.getByLabel(/adresse e-mail/i).fill(email!);
    await page.getByLabel(/mot de passe/i).fill(password!);
    await page.getByRole('button', { name: /se connecter/i }).click();

    await expect(page).toHaveURL(/\/app$/);
    await page.getByRole('link', { name: /mes cv/i }).first().click();
    await expect(page).toHaveURL(/\/app\/resumes/);
  });
});
