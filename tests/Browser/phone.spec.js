import { ADMIN, expect, logIn, test } from './support';

test.use({ viewport: { width: 375, height: 667 }, hasTouch: true, isMobile: true });

// The layout viewport grows when something sticks out, so the width is compared with the screen.
const pageWidth = (page) => page.evaluate(() => Math.max(document.documentElement.scrollWidth, window.innerWidth));

test('pages fit the screen of a phone', async ({ page }) => {
    await page.goto('/login');
    expect(await pageWidth(page), '/login').toBe(375);

    await logIn(page, ADMIN);

    for (const url of ['/', '/cmp-guide', '/cmp-guide/media', '/cmp-guide/categories', '/cmp-guide/media/create', '/users', '/users/create', '/permissions', '/password']) {
        await page.goto(url);
        expect(await pageWidth(page), url).toBe(375);
    }
});

test('slider shows one card at a time', async ({ page }) => {
    await logIn(page, ADMIN);
    await page.goto('/cmp-guide');

    const section = page.getByRole('region', { name: 'Pierwsze kroki' });
    await expect(section.getByRole('button', { name: /^Strona/ })).toHaveCount(6);

    await section.scrollIntoViewIfNeeded();
    await section.getByRole('button', { name: /^Następne/ }).tap();
    await expect(section.getByRole('link').nth(1)).toBeInViewport({ ratio: 0.9 });
    await expect(section.getByRole('link').first()).not.toBeInViewport();
});

test('long form can be scrolled and sent in the dialog', async ({ page }) => {
    await logIn(page, ADMIN);
    await page.goto('/cmp-guide/media');
    await page.getByRole('link', { name: 'Dodaj materiał' }).tap();

    const dialog = page.getByRole('dialog', { name: 'Dodaj materiał' });
    const box = await dialog.boundingBox();
    expect(box.x).toBeGreaterThanOrEqual(0);
    expect(box.x + box.width).toBeLessThanOrEqual(375);

    await dialog.getByRole('button', { name: 'Dodaj materiał' }).tap();
    await expect(dialog.getByText('Pole tytuł jest wymagane.')).toBeInViewport();
});
