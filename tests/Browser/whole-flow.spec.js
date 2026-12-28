import { readFileSync } from 'node:fs';
import { ADMIN, addCategory, EMPLOYEE, expect, logIn, openItemForm, SAMPLES, test, unique } from './support';

test('material added by an admin can be read by an employee', async ({ page }) => {
    const category = unique('Dokumenty');
    const title = unique('Regulamin');

    await logIn(page, ADMIN);
    await addCategory(page, category);
    const form = await openItemForm(page, title, category);
    await form.getByRole('radio', { name: 'Plik' }).check();
    await form.locator('#file').setInputFiles(`${SAMPLES}/instrukcja.pdf`);
    await form.getByRole('button', { name: 'Dodaj materiał' }).click();
    await expect(page.getByRole('status')).toHaveText(`Dodano materiał: ${title}.`);

    await page.getByRole('button', { name: 'Wyloguj' }).click();
    await expect(page).toHaveURL('/login');

    await logIn(page, EMPLOYEE);
    const menu = page.getByRole('navigation', { name: 'Menu główne' });
    await expect(menu.getByRole('link', { name: 'Użytkownicy' })).toHaveCount(0);
    await menu.getByRole('link', { name: 'Poradnik CMP' }).click();

    await expect(page.getByRole('heading', { name: `${category} (1)` })).toBeVisible();
    await expect(page.getByRole('link', { name: 'Zarządzanie mediami' })).toHaveCount(0);

    const card = page.getByRole('link', { name: title });
    await expect(card).toHaveAttribute('target', '_blank');

    // The browser's PDF viewer is outside the page, so the file itself is compared.
    const file = await page.request.get(await card.getAttribute('href'));
    expect(file.headers()['content-type']).toBe('application/pdf');
    expect((await file.body()).equals(readFileSync(`${SAMPLES}/instrukcja.pdf`))).toBe(true);
});

test('wrong password shows a message', async ({ page }) => {
    await page.goto('/login');
    await page.getByLabel('Adres e-mail').fill('nikt@intranet.local');
    await page.getByLabel('Hasło').fill('zle-haslo');
    await page.getByRole('button', { name: 'Zaloguj się' }).click();

    await expect(page.getByText('Nieprawidłowy adres e-mail lub hasło.')).toBeVisible();
});
