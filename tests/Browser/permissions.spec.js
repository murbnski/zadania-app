import { ADMIN, expect, logIn, test } from './support';

const EMAIL = 'test003@intranet.local';

test('checkboxes in a row stay consistent and are saved', async ({ page }) => {
    await logIn(page, ADMIN);
    await page.goto(`/permissions?module=users&search=${EMAIL}`);

    const row = page.getByRole('row', { name: EMAIL });
    const box = (action) => row.getByRole('checkbox', { name: action });
    const save = async () => {
        await page.getByRole('button', { name: 'Zapisz' }).click();
        await expect(page.getByRole('status')).toHaveText('Zapisano uprawnienia modułu: Użytkownicy.');
        await page.reload();
    };

    // Every action needs the view.
    await box('Edycja').check();
    await box('Dodawanie').check();
    await expect(box('Podgląd')).toBeChecked();
    await expect(box('Usuwanie')).not.toBeChecked();

    await save();
    await expect(box('Podgląd')).toBeChecked();
    await expect(box('Edycja')).toBeChecked();
    await expect(box('Dodawanie')).toBeChecked();
    await expect(box('Usuwanie')).not.toBeChecked();

    // No view means no access to the module.
    await box('Podgląd').uncheck();
    await expect(box('Edycja')).not.toBeChecked();
    await expect(box('Dodawanie')).not.toBeChecked();

    await save();
    await expect(row.getByRole('checkbox', { checked: true })).toHaveCount(0);
});

test('choosing a module shows its permissions at once', async ({ page }) => {
    await logIn(page, ADMIN);
    await page.goto('/permissions?module=users');

    await page.getByLabel('Moduł').selectOption({ label: 'Poradnik CMP' });

    await expect(page).toHaveURL(/module=guide/);
    await expect(page.getByLabel('Moduł')).toHaveValue('guide');
});
