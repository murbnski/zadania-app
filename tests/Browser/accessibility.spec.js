import { AxeBuilder } from '@axe-core/playwright';
import { ADMIN, EMPLOYEE, expect, logIn, test } from './support';

// Grey helper text (#8D95A1) from the design has a contrast of about 3:1, below the required 4.5:1.
// Remove this exception when the colour changes.
const KNOWN_LOW_CONTRAST = '#8d95a1';

async function expectAccessible(page, name) {
    const { violations } = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();

    const problems = violations.flatMap(({ id, nodes }) => nodes
        .filter(({ any }) => id !== 'color-contrast' || any[0]?.data?.fgColor !== KNOWN_LOW_CONTRAST)
        .map(({ target }) => `${id}: ${target.join(' ')}`));

    expect(problems, name).toEqual([]);
}

test('pages meet WCAG AA rules that can be checked automatically', async ({ page }) => {
    await page.goto('/login');
    await expectAccessible(page, '/login');

    await logIn(page, ADMIN);

    for (const url of ['/', '/cmp-guide', '/cmp-guide/media', '/cmp-guide/categories', '/users', '/users/create', '/permissions', '/password']) {
        await page.goto(url);
        await expectAccessible(page, url);
    }
});

test('open dialogs meet WCAG AA rules', async ({ page }) => {
    await logIn(page, ADMIN);

    await page.goto('/cmp-guide/media');
    await page.getByRole('link', { name: 'Dodaj materiał' }).click();
    const form = page.getByRole('dialog', { name: 'Dodaj materiał' });
    await form.getByRole('button', { name: 'Dodaj materiał' }).click();
    await expect(form.getByText('Pole tytuł jest wymagane.')).toBeVisible();
    await expectAccessible(page, 'form with errors');
    await page.keyboard.press('Escape');

    await page.getByRole('button', { name: /^Usuń/ }).first().click();
    await expect(page.getByRole('alertdialog')).toBeVisible();
    await expectAccessible(page, 'confirmation');
});

test('login and film work with the keyboard only', async ({ page }) => {
    await page.goto('/login');
    await expect(page.getByLabel('Adres e-mail')).toBeFocused();
    await page.keyboard.type(EMPLOYEE.email);
    await page.keyboard.press('Tab');
    await page.keyboard.type(EMPLOYEE.password);
    await page.keyboard.press('Enter');
    await expect(page.getByRole('button', { name: 'Wyloguj' })).toBeVisible();

    await page.goto('/cmp-guide');
    const card = page.getByRole('link', { name: /^Witamy w firmie/ });

    for (let presses = 0; presses < 20 && !(await card.evaluate((element) => element === document.activeElement)); presses++) {
        await page.keyboard.press('Tab');
    }

    await expect(card).toBeFocused();
    await page.keyboard.press('Enter');
    const dialog = page.getByRole('dialog', { name: 'Witamy w firmie' });
    await expect(dialog).toBeVisible();

    await page.keyboard.press('Escape');
    await expect(dialog).toBeHidden();
    // Back where the user was.
    await expect(card).toBeFocused();
});
