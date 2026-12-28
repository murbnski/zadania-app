import { ADMIN, EMPLOYEE, addCategory, expect, logIn, test, unique } from './support';

test.beforeEach(({ page }) => logIn(page, ADMIN));

test('category is deleted only after the confirmation', async ({ page }) => {
    const name = unique('Do usunięcia');
    await addCategory(page, name);

    const remove = page.getByRole('row', { name }).getByRole('button', { name: /^Usuń/ });
    const dialog = page.getByRole('alertdialog', { name: 'Usunąć kategorię?' });

    for (const refuse of [
        () => dialog.getByRole('button', { name: 'Anuluj' }).click(),
        () => page.keyboard.press('Escape'),
        // Outside the dialog.
        () => page.mouse.click(5, 5),
    ]) {
        await remove.click();
        await expect(dialog).toContainText(name);
        await expect(dialog.getByRole('button', { name: 'Anuluj' })).toBeFocused();
        await refuse();
        await expect(dialog).toBeHidden();
    }

    await page.reload();
    await remove.click();
    await dialog.getByRole('button', { name: 'Usuń' }).click();

    await expect(page.getByRole('status')).toHaveText(`Usunięto kategorię: ${name}.`);
    await expect(page.getByRole('row', { name })).toHaveCount(0);
});

test('account is deactivated only after the confirmation', async ({ page }) => {
    // The test001..test100 accounts have a random status, this one is always active.
    await page.goto(`/users?search=${EMPLOYEE.email}`);
    const row = page.getByRole('row', { name: EMPLOYEE.email });
    const dialog = page.getByRole('alertdialog', { name: 'Dezaktywować konto?' });

    await row.getByRole('button', { name: /^Dezaktywuj/ }).click();
    await dialog.getByRole('button', { name: 'Anuluj' }).click();
    await page.reload();
    await expect(row.getByText('Aktywny', { exact: true })).toBeVisible();

    await row.getByRole('button', { name: /^Dezaktywuj/ }).click();
    await dialog.getByRole('button', { name: 'Dezaktywuj' }).click();
    await expect(row.getByText('Nieaktywny', { exact: true })).toBeVisible();

    // Activation is harmless, so it does not ask.
    await row.getByRole('button', { name: /^Aktywuj/ }).click();
    await expect(row.getByText('Aktywny', { exact: true })).toBeVisible();
});
