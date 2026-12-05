import { expect, test, type Page } from '@playwright/test';
import { createAndSaveCircuitRoutine, loginAsUser } from './support';

async function clearInProgressWorkout(page: Page): Promise<void> {
    const abandon = page.getByRole('button', { name: 'Abandon' });
    if (await abandon.isVisible()) {
        await abandon.click();
        const dialog = page.getByRole('dialog');
        await expect(dialog.getByRole('heading', { name: 'Abandon this workout?' })).toBeVisible();
        await dialog.getByRole('button', { name: 'Abandon' }).click();
        // Assert on the count, not visibility: the page button and the dialog's button briefly
        // co-exist while the dialog unmounts, and a page-wide locator would break Playwright strict mode.
        await expect(page.getByRole('button', { name: 'Abandon' })).toHaveCount(0, { timeout: 15_000 });
    }
}

async function startBarbellStrength(page: Page): Promise<void> {
    const card = page.locator('div.rounded-xl.border').filter({ has: page.getByRole('heading', { name: 'Barbell Strength', level: 3 }) });
    await card.getByRole('button', { name: 'Start' }).click();
    await expect(page).toHaveURL(/\/workouts\/[0-9A-HJKMNP-TV-Z]{26}/i);
}

async function startSupersetPump(page: Page): Promise<void> {
    const card = page.locator('div.rounded-xl.border').filter({ has: page.getByRole('heading', { name: 'Superset Pump', level: 3 }) });
    await card.getByRole('button', { name: 'Start' }).click();
    await expect(page).toHaveURL(/\/workouts\/[0-9A-HJKMNP-TV-Z]{26}/i);
}

async function completeCurrentSet(page: Page): Promise<void> {
    const targetHit = page.getByRole('button', { name: 'Target hit', exact: true });
    const done = page.getByRole('button', { name: 'Done', exact: true });
    const progressBefore = await page.locator('header .font-mono').textContent();

    if (await targetHit.isVisible()) {
        await targetHit.scrollIntoViewIfNeeded();
        await targetHit.click();
    } else {
        await done.scrollIntoViewIfNeeded();
        await done.click();
        const logSet = page.getByRole('button', { name: 'Log set' });
        // Warm-up Done quick-logs; dropset/timed Done still opens the sheet.
        const sheetOpened = await logSet
            .waitFor({ state: 'visible', timeout: 1_500 })
            .then(() => true)
            .catch(() => false);
        if (sheetOpened) {
            await logSet.click();
        }
    }

    await expect(page.locator('header .font-mono')).not.toHaveText(progressBefore ?? '', { timeout: 30_000 });
    await expect(page.locator('header .font-mono')).toHaveText(/\d+\/\d+/, { timeout: 30_000 });
}

async function skipRest(page: Page): Promise<void> {
    await expect(page.getByRole('button', { name: 'Skip', exact: true })).toBeVisible({ timeout: 15_000 });
    await page.getByRole('button', { name: 'Skip', exact: true }).click();
    await expect(page.getByText('Skip rest?')).toBeVisible();
    await page.getByRole('button', { name: 'Skip', exact: true }).click();
}

test.describe('workout player', () => {
    test.describe.configure({ mode: 'serial' });

    test.beforeEach(async ({ page }) => {
        await loginAsUser(page);
        await clearInProgressWorkout(page);
    });

    test('starts routine and opens player', async ({ page }) => {
        await startBarbellStrength(page);
        await expect(page.getByRole('heading', { name: 'Barbell Strength' })).toBeVisible();
        await expect(page.getByRole('button', { name: 'Finish', exact: true })).toBeVisible();
    });

    test('completes a warm-up set', async ({ page }) => {
        await startBarbellStrength(page);
        await expect(page.getByText(/warm-up/i)).toBeVisible();
        await expect(page.getByText('Plates', { exact: true })).toBeVisible();
        await completeCurrentSet(page);
        await expect(page.locator('header .font-mono')).toHaveText(/1\/\d+/);
    });

    test('shows rest timer and can skip', async ({ page }) => {
        await startBarbellStrength(page);
        await completeCurrentSet(page);
        await expect(page.getByText('Rest', { exact: true })).toBeVisible();
        await skipRest(page);
        await expect(page.getByText(/warm-up/i)).toBeVisible();
        await expect(page.getByRole('button', { name: 'Done', exact: true })).toBeVisible();
        await expect(page.getByRole('button', { name: 'Edit', exact: true })).toBeVisible();
    });

    test('prompts setup after warm-up block with plate guide', async ({ page }) => {
        await startBarbellStrength(page);
        // Strength profile warm-ups: bar×10, 50%×5, 75%×3, 90%×1
        for (let i = 0; i < 3; i++) {
            await completeCurrentSet(page);
            await skipRest(page);
        }
        await completeCurrentSet(page);
        await expect(page.getByRole('button', { name: 'Setup done' })).toBeVisible();
        await expect(page.getByText(/before working sets/i)).toBeVisible();
        await expect(page.getByText('Plates', { exact: true })).toBeVisible();
        await expect(page.getByRole('button', { name: 'Edit plates' })).toBeVisible();
        await page.getByRole('button', { name: 'Setup done' }).scrollIntoViewIfNeeded();
        await page.getByRole('button', { name: 'Setup done' }).click();
        await skipRest(page);
        await expect(page.getByText(/working/i)).toBeVisible();
        await expect(page.getByText('Plates', { exact: true })).toBeVisible();
    });

    test('plays circuit workout with station controls and skipping', async ({ page }) => {
        const routineName = `E2E Circuit ${Date.now()}`;
        await createAndSaveCircuitRoutine(page, routineName);

        // Go to dashboard to start workout
        await page.goto('/dashboard');
        await expect(page).toHaveURL(/\/dashboard/);

        const card = page.locator('div.rounded-xl.border').filter({ has: page.getByRole('heading', { name: routineName, level: 3 }) });
        await card.getByRole('button', { name: 'Start' }).click();
        await expect(page).toHaveURL(/\/workouts\/[0-9A-HJKMNP-TV-Z]{26}/i);

        // Preview setup stage
        await expect(page.getByRole('button', { name: 'Start circuit' })).toBeVisible();
        await page.getByRole('button', { name: 'Start circuit' }).click();

        // Exercise 1 in circuit
        await expect(page.getByRole('button', { name: 'Skip exercise' })).toBeVisible();
        await expect(page.getByRole('button', { name: 'Skip round' })).toBeVisible();

        // Skip the current exercise directly
        await page.getByRole('button', { name: 'Skip exercise' }).click();

        // Rest countdown appears
        await skipRest(page);

        // Now on exercise 2
        await expect(page.getByRole('button', { name: 'Skip exercise' })).toBeVisible();
    });

    test('rest Up Next shows both exercises before the next superset round', async ({ page }) => {
        await startSupersetPump(page);

        // Park the opening warm-up block so we land on the no-WU Arnold/Hammer superset.
        await expect(page.getByRole('button', { name: 'Later', exact: true })).toBeVisible();
        await page.getByRole('button', { name: 'Later', exact: true }).click();
        await expect(page.getByText('Arnold Dumbbell Press')).toBeVisible({ timeout: 15_000 });

        await completeCurrentSet(page);
        await expect(page.getByText('Alternate Hammer Curl')).toBeVisible({ timeout: 15_000 });
        await completeCurrentSet(page);

        await expect(page.getByText('Rest', { exact: true })).toBeVisible({ timeout: 15_000 });
        const upNext = page
            .locator('div')
            .filter({ has: page.getByText('Up Next:', { exact: true }) })
            .last();
        await expect(upNext).toContainText('A ·');
        await expect(upNext).toContainText('Arnold Dumbbell Press');
        await expect(upNext).toContainText('B ·');
        await expect(upNext).toContainText('Alternate Hammer Curl');
        await expect(upNext).toContainText('Superset');
    });
});
