import { ADMIN, addCategory, EMPLOYEE, expect, logIn, openItemForm, SAMPLES, test, unique } from './support';

// Seeded: "Pierwsze kroki" has 6 items, 3 fit on a wide screen. "Bezpieczeństwo danych" has 2.
const slider = (page, name) => page.getByRole('region', { name });

test('slider moves with arrows and dots', async ({ page }) => {
    await logIn(page, EMPLOYEE);
    await page.goto('/cmp-guide');

    const section = slider(page, 'Pierwsze kroki');
    const prev = section.getByRole('button', { name: /^Poprzednie/ });
    const next = section.getByRole('button', { name: /^Następne/ });
    const first = section.getByRole('link').first();
    const last = section.getByRole('link').last();
    const dots = section.getByRole('button', { name: /^Strona/ });

    await section.scrollIntoViewIfNeeded();
    await expect(dots).toHaveCount(2);
    await expect(prev).toBeDisabled();
    await expect(first).toBeInViewport();
    await expect(last).not.toBeInViewport();

    await next.click();
    await expect(last).toBeInViewport({ ratio: 0.9 });
    await expect(first).not.toBeInViewport();
    await expect(next).toBeDisabled();
    await expect(dots.nth(1)).toHaveAttribute('aria-current', 'true');

    await dots.nth(0).click();
    await expect(first).toBeInViewport({ ratio: 0.9 });
    await expect(prev).toBeDisabled();

    await next.click();
    await expect(prev).toBeEnabled();
    await prev.click();
    await expect(first).toBeInViewport({ ratio: 0.9 });
});

test('slider with one screen of cards has no arrows', async ({ page }) => {
    await logIn(page, EMPLOYEE);
    await page.goto('/cmp-guide');

    const section = slider(page, 'Bezpieczeństwo danych');
    await expect(section.getByRole('link')).toHaveCount(2);
    await expect(section.getByRole('button')).toHaveCount(0);
});

// WebM, because Chromium used in tests has no codec for the MP4 sample.
test('added film plays in the dialog and stops after closing', async ({ page }) => {
    const category = unique('Filmy');
    const title = unique('Film');
    await logIn(page, ADMIN);
    await addCategory(page, category);

    const form = await openItemForm(page, title, category);
    await form.getByLabel('Opis').fill('Opis filmu');
    await form.getByRole('radio', { name: 'Plik' }).check();
    await form.locator('#file').setInputFiles('tests/Browser/files/film.webm');
    await form.locator('#thumbnail').setInputFiles(`${SAMPLES}/film.jpg`);
    await form.getByRole('button', { name: 'Dodaj materiał' }).click();
    await expect(page.getByRole('status')).toHaveText(`Dodano materiał: ${title}.`);

    await page.goto('/cmp-guide');
    await page.getByRole('link', { name: title }).click();

    const dialog = page.getByRole('dialog', { name: title });
    const video = dialog.locator('video');
    await expect(dialog.getByText('Opis filmu')).toBeVisible();
    await expect.poll(() => video.evaluate((element) => element.currentTime)).toBeGreaterThan(0);
    await expect(dialog.getByText('Nie udało się odtworzyć filmu.')).toBeHidden();

    await page.keyboard.press('Escape');
    await expect(dialog).toBeHidden();
    await expect(page.locator('#guide-video video')).not.toHaveAttribute('src');
    await expect(page).toHaveURL('/cmp-guide');
});

test('film that cannot be loaded shows a message', async ({ page }) => {
    await logIn(page, EMPLOYEE);
    await page.goto('/cmp-guide');
    await page.route('**/cmp-guide/*/file', (route) => route.fulfill({ status: 404 }));
    await page.getByRole('link', { name: /^Witamy w firmie/ }).click();

    const dialog = page.getByRole('dialog', { name: 'Witamy w firmie' });
    await expect(dialog.getByText('Nie udało się odtworzyć filmu.')).toBeVisible();

    await dialog.getByRole('button', { name: 'Zamknij' }).click();
    await expect(dialog).toBeHidden();
});
