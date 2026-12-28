import { ADMIN, addCategory, expect, logIn, openItemForm, SAMPLES, test, unique } from './support';

test.beforeEach(({ page }) => logIn(page, ADMIN));

test('empty form shows errors in the dialog and keeps it open', async ({ page }) => {
    await page.goto('/cmp-guide/media');
    await page.getByRole('link', { name: 'Dodaj materiał' }).click();

    const dialog = page.getByRole('dialog', { name: 'Dodaj materiał' });
    await expect(dialog.getByLabel('Tytuł')).toBeFocused();
    await dialog.getByRole('button', { name: 'Dodaj materiał' }).click();

    await expect(dialog.getByText('Pole tytuł jest wymagane.')).toBeVisible();
    await expect(dialog.getByLabel('Tytuł')).toHaveAttribute('aria-invalid', 'true');
    await expect(dialog.getByLabel('Tytuł')).toBeFocused();
    await expect(dialog.getByRole('button', { name: 'Dodaj materiał' })).toBeEnabled();
    await expect(page).toHaveURL('/cmp-guide/media');
});

test('corrected form is saved after an error', async ({ page }) => {
    const name = unique('Kategoria');
    await page.goto('/cmp-guide/categories');
    await page.getByRole('link', { name: 'Dodaj kategorię' }).click();

    const dialog = page.getByRole('dialog', { name: 'Dodaj kategorię' });
    await dialog.getByRole('button', { name: 'Dodaj kategorię' }).click();
    await expect(dialog.getByText('Pole nazwa jest wymagane.')).toBeVisible();

    await dialog.getByLabel('Nazwa').fill(name);
    await dialog.getByRole('button', { name: 'Dodaj kategorię' }).click();

    await expect(dialog).toBeHidden();
    await expect(page.getByRole('status')).toHaveText(`Dodano kategorię: ${name}.`);
    await expect(page.getByRole('row', { name })).toBeVisible();
});

for (const [way, close] of Object.entries({
    'Anuluj': (page, dialog) => dialog.getByRole('link', { name: 'Anuluj' }).click(),
    'Zamknij': (page, dialog) => dialog.getByRole('button', { name: 'Zamknij' }).click(),
    'Esc': (page) => page.keyboard.press('Escape'),
})) {
    test(`${way} closes the dialog without saving`, async ({ page }) => {
        const name = unique('Porzucona');
        await page.goto('/cmp-guide/categories');
        const open = page.getByRole('link', { name: 'Dodaj kategorię' });
        await open.click();

        const dialog = page.getByRole('dialog', { name: 'Dodaj kategorię' });
        await dialog.getByLabel('Nazwa').fill(name);
        await close(page, dialog);

        await expect(dialog).toBeHidden();
        await expect(page).toHaveURL('/cmp-guide/categories');

        await open.click();
        await expect(dialog.getByLabel('Nazwa')).toHaveValue('');
        await page.reload();
        await expect(page.getByText(name)).toHaveCount(0);
    });
}

test('only the field of the chosen source is visible', async ({ page }) => {
    await page.goto('/cmp-guide/media');
    await page.getByRole('link', { name: 'Dodaj materiał' }).click();

    const dialog = page.getByRole('dialog', { name: 'Dodaj materiał' });
    const link = dialog.getByLabel('Adres');
    const file = dialog.getByLabel('Plik', { exact: true }).and(page.locator('[type="file"]'));

    await expect(link).toBeVisible();
    await expect(file).toBeHidden();

    await dialog.getByRole('radio', { name: 'Plik' }).check();
    await expect(link).toBeHidden();
    await expect(file).toBeVisible();
});

test('file with content of another type is rejected in the dialog', async ({ page }) => {
    const category = unique('Kategoria');
    await addCategory(page, category);

    const dialog = await openItemForm(page, unique('Podróbka'), category);
    await dialog.getByRole('radio', { name: 'Plik' }).check();
    await dialog.locator('#file').setInputFiles({ name: 'a.pdf', mimeType: 'application/pdf', buffer: Buffer.from('to nie jest PDF') });
    await dialog.getByRole('button', { name: 'Dodaj materiał' }).click();

    await expect(dialog.getByText('Zawartość pliku nie zgadza się z jego rozszerzeniem.')).toBeVisible();
});

test('edited item is saved from the dialog', async ({ page }) => {
    const category = unique('Kategoria');
    const title = unique('Materiał');
    await addCategory(page, category);

    const add = await openItemForm(page, title, category);
    await add.getByRole('radio', { name: 'Plik' }).check();
    await add.locator('#file').setInputFiles(`${SAMPLES}/lista.csv`);
    await add.getByRole('button', { name: 'Dodaj materiał' }).click();
    await expect(page.getByRole('status')).toHaveText(`Dodano materiał: ${title}.`);

    await page.getByRole('row', { name: title }).getByRole('link', { name: /^Edytuj/ }).click();
    const edit = page.getByRole('dialog', { name: 'Edytuj materiał' });
    await expect(edit.getByLabel('Tytuł')).toHaveValue(title);
    await edit.getByLabel('Tytuł').fill(`${title} po zmianie`);
    await edit.getByRole('button', { name: 'Zapisz zmiany' }).click();

    await expect(page.getByRole('status')).toHaveText(`Zapisano materiał: ${title} po zmianie.`);
    await expect(page.getByRole('row', { name: `${title} po zmianie` })).toContainText('Plik do pobrania');
});

test('user is edited in the dialog', async ({ page }) => {
    const lastName = unique('Nowak');
    await page.goto('/users?search=test001@intranet.local');
    await page.getByRole('link', { name: /^Edytuj/ }).click();

    const dialog = page.getByRole('dialog');
    await dialog.getByLabel('Nazwisko').fill(lastName);
    await dialog.getByRole('button', { name: 'Zapisz zmiany' }).click();

    await expect(page.getByRole('row', { name: 'test001@intranet.local' })).toContainText(lastName);
});

for (const [problem, respond, message] of [
    ['too large file', (route) => route.fulfill({ status: 413 }), 'Przesłane pliki są zbyt duże. Wybierz mniejsze.'],
    ['server error', (route) => route.fulfill({ status: 500 }), 'Wystąpił błąd serwera. Spróbuj ponownie za chwilę.'],
    ['lost connection', (route) => route.abort(), 'Nie udało się zapisać zmian. Sprawdź połączenie i spróbuj ponownie.'],
]) {
    test(`${problem} shows a message and keeps the entered data`, async ({ page }) => {
        await page.goto('/cmp-guide/categories');
        await page.getByRole('link', { name: 'Dodaj kategorię' }).click();
        await page.route('**/cmp-guide/categories', (route) => (route.request().method() === 'POST' ? respond(route) : route.fallback()));

        const dialog = page.getByRole('dialog', { name: 'Dodaj kategorię' });
        await dialog.getByLabel('Nazwa').fill('Kategoria');
        await dialog.getByRole('button', { name: 'Dodaj kategorię' }).click();

        await expect(dialog.getByText(message)).toBeVisible();
        await expect(dialog.getByLabel('Nazwa')).toHaveValue('Kategoria');
        await expect(dialog.getByRole('button', { name: 'Dodaj kategorię' })).toBeEnabled();
    });
}
