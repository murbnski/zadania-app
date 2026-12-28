import { test as base, expect } from '@playwright/test';

export { expect };

// Accounts from DatabaseSeeder.
export const ADMIN = { email: 'admin@intranet.local', password: 'Admin123!' };
export const EMPLOYEE = { email: 'user@intranet.local', password: 'User123!' };

export const SAMPLES = 'database/seeders/files/guide';

export const test = base.extend({
    page: async ({ page, baseURL }, use) => {
        const errors = [];

        page.on('pageerror', (error) => errors.push(error.message));
        // Tests must not depend on other sites, e.g. thumbnails from YouTube.
        await page.route((url) => url.origin !== new URL(baseURL).origin, (route) => route.abort());

        await use(page);

        expect(errors, 'JavaScript errors on the page').toEqual([]);
    },
});

export async function logIn(page, { email, password }) {
    await page.goto('/login');
    await page.getByLabel('Adres e-mail').fill(email);
    await page.getByLabel('Hasło').fill(password);
    await page.getByRole('button', { name: 'Zaloguj się' }).click();
    await expect(page.getByRole('button', { name: 'Wyloguj' })).toBeVisible();
}

// Tests share the database, so each one uses its own names.
export function unique(name) {
    return `${name} ${Date.now().toString(36)}${Math.random().toString(36).slice(2, 6)}`;
}

export async function addCategory(page, name) {
    await page.goto('/cmp-guide/categories');
    await page.getByRole('link', { name: 'Dodaj kategorię' }).click();

    const dialog = page.getByRole('dialog', { name: 'Dodaj kategorię' });
    await dialog.getByLabel('Nazwa').fill(name);
    await dialog.getByRole('button', { name: 'Dodaj kategorię' }).click();
    await expect(page.getByRole('status')).toHaveText(`Dodano kategorię: ${name}.`);
}

/**
 * Opens the "Dodaj materiał" dialog and fills in the title and category.
 */
export async function openItemForm(page, title, category) {
    await page.goto('/cmp-guide/media');
    await page.getByRole('link', { name: 'Dodaj materiał' }).click();

    const dialog = page.getByRole('dialog', { name: 'Dodaj materiał' });
    await dialog.getByLabel('Tytuł').fill(title);
    await dialog.getByLabel('Kategoria').selectOption({ label: category });

    return dialog;
}
