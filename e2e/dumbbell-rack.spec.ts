import { expect, test, type Page } from '@playwright/test';

async function loginAsUser(page: Page): Promise<void> {
    await page.goto('/login');
    await page.getByLabel(/email address/i).fill('user1@test.com');
    await page.getByLabel(/^password$/i).fill('password');
    await page.getByRole('button', { name: /log in/i }).click();
    await expect(page).toHaveURL(/\/dashboard/);
}

/** Desktop editor and mobile stage both render; only one is visible. */
function visibleInput(page: Page, label: string) {
    return page.getByLabel(label, { exact: true }).filter({ visible: true }).first();
}

async function abandonOpenWorkout(page: Page): Promise<void> {
    // One in-progress workout per user, so a leftover session disables Start.
    if ((await page.getByRole('link', { name: 'Resume' }).count()) === 0) {
        return;
    }

    await page.getByRole('button', { name: 'Abandon' }).first().click();

    const dialog = page.getByRole('dialog');
    await dialog.getByRole('button', { name: 'Abandon' }).click();
    await expect(dialog).toBeHidden({ timeout: 15_000 });
}

async function removeEveryRackWeight(page: Page): Promise<void> {
    await page.goto('/settings/training');

    // Chips carry an aria-label like "Remove 7.5 kg"; click until none remain.
    const removeChip = page.getByRole('button', { name: /^Remove [\d.]+ kg$/ });

    while ((await removeChip.count()) > 0) {
        await removeChip.first().click();
    }

    await page.getByRole('button', { name: 'Save dumbbell rack' }).click();
    await expect(page.getByTestId('rack-saved')).toBeVisible({ timeout: 15_000 });
}

test.describe('dumbbell rack', () => {
    test.beforeEach(async ({ page }) => {
        await page.setViewportSize({ width: 1280, height: 900 });
        await loginAsUser(page);
    });

    test.afterEach(async ({ page }) => {
        // Leave the seeded account rack-free so later specs see the stock UI.
        await removeEveryRackWeight(page);
    });

    test('fills run-the-rack from a saved rack and guides Play', async ({ page }) => {
        await page.goto('/settings/training');
        await expect(page.getByRole('heading', { name: 'Dumbbell rack' })).toBeVisible();

        await visibleInput(page, 'Start kg').fill('5');
        await visibleInput(page, 'End kg').fill('20');
        await visibleInput(page, 'Step kg').fill('2.5');
        await page.getByRole('button', { name: 'Fill list from ranges' }).click();
        await expect(page.getByTestId('rack-count')).toContainText('7 weights in the list');

        // A dumbbell the gym does not actually have.
        await page.getByRole('button', { name: 'Remove 7.5 kg' }).click();
        await expect(page.getByTestId('rack-count')).toContainText('6 weights in the list');
        await expect(page.getByTestId('rack-saved')).toBeHidden();

        await page.getByRole('button', { name: 'Save dumbbell rack' }).click();

        // Confirmed where the button is, not only in the flash banner up top.
        await expect(page.getByTestId('rack-saved')).toBeVisible({ timeout: 15_000 });
        await expect(page.getByTestId('rack-saved')).toContainText('Dumbbell rack saved.');

        await page.reload();
        await expect(page.getByTestId('rack-count')).toContainText('6 weights in the list');

        // The editor fills the dropset from the rack inside Start 20 / End 10.
        await page.goto('/routines/dumbbell-accessories/edit');
        await expect(page.locator('[data-catalog-ready]')).toBeVisible({ timeout: 15_000 });

        await page
            .getByRole('button', { name: /Dropsets/ })
            .filter({ visible: true })
            .first()
            .click();
        await page.getByTestId('dropset-kind').filter({ visible: true }).first().selectOption('dropset');

        await expect(page.getByRole('button', { name: 'Fill from rack (5)', exact: true }).filter({ visible: true }).first()).toBeVisible();

        // Play guides the same lift against the saved rack.
        await page.goto('/dashboard');
        await abandonOpenWorkout(page);
        const card = page.locator('div.rounded-xl.border').filter({ has: page.getByRole('heading', { name: 'Dumbbell Accessories', level: 3 }) });
        await card.getByRole('button', { name: 'Start' }).click();
        await expect(page).toHaveURL(/\/workouts\//);
        await expect(page.getByTestId('dumbbell-guide').first()).toBeVisible({ timeout: 15_000 });

        await page.getByRole('button', { name: 'Abandon' }).click();
        await page.getByRole('dialog').getByRole('button', { name: 'Abandon' }).click();
        await expect(page).toHaveURL(/\/dashboard/);
    });
});
