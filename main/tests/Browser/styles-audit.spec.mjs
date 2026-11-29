import { test, expect } from '@playwright/test';
import { mkdir } from 'node:fs/promises';
import { audit } from './support/audit.mjs';
import { finishSignIn } from './support/sign-in.mjs';

const evidence = 'storage/app/private/styles-audit-2026-11-22';
test.beforeEach(async ({ page }) => {
    await mkdir(evidence, { recursive: true });
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.addInitScript(() => {
        localStorage.setItem('kody-tour-v1', 'dismissed');
        localStorage.setItem('kody-companion-v1', JSON.stringify({ hidden: true }));
    });
    await page.route('**/*', route => new URL(route.request().url()).origin === process.env.KODY_BROWSER_BASE_URL ? route.continue() : route.abort());
});

for (const theme of ['light', 'dark']) {
    test(`public pages share readable unobstructed ${theme} controls`, async ({ page }) => {
        test.setTimeout(180000);
        for (const width of [1440, 320]) {
            await page.setViewportSize({ width, height: 900 });
            for (const path of ['/welcome', '/learn', '/learn/courses', '/challenges', '/help', '/contact', '/register', '/login']) {
                await page.goto(path);
                await page.evaluate(value => document.documentElement.dataset.theme = value, theme);
                await expect(page.locator('.page-navigation')).toHaveCount(0);
                await audit(page);
                expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(width + 1);
                for (const button of await page.locator('.button:visible, .primary-button:visible').all()) {
                    expect((await button.boundingBox()).height).toBeGreaterThanOrEqual(43);
                }
                await page.screenshot({ path: `${evidence}/${path.slice(1).replaceAll('/', '-')}-${theme}-${width}.png`, fullPage: true });
            }
        }
    });
}

test('staff forms and workspace icons stay usable on desktop and mobile', async ({ page }) => {
    test.setTimeout(180000);
    await page.goto('/login');
    await page.getByLabel('Email or username').fill('browser_administrator');
    await page.getByLabel(/^Password/).fill('BrowserStrong12!');
    await page.getByRole('button', { name: /Sign in/ }).click();
    await finishSignIn(page);
    const rail = page.locator('[data-navigation-rail]');
    await expect(rail.getByRole('link', { name: 'Modules', exact: true }).locator('use')).toHaveAttribute('href', /#module$/);
    await expect(rail.getByRole('link', { name: 'Courses', exact: true }).locator('use')).toHaveAttribute('href', /#course$/);
    for (const width of [1440, 390, 320]) {
        await page.setViewportSize({ width, height: 900 });
        for (const path of ['/manage/accounts', '/manage/game-presets', '/help', '/updates', '/account', '/manage/site']) {
            await page.goto(path);
            await audit(page);
            await expect(page.locator('.page-navigation')).toHaveCount(0);
            expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(width + 1);
            await page.screenshot({ path: `${evidence}/staff-${path.replaceAll('/', '-')}-${width}.png`, fullPage: true });
        }
    }
    await page.goto('/playground?game=number-machine');
    const focused = page.locator('[data-focus-surface="game"]');
    await expect(focused).toBeVisible();
    await expect(focused.getByRole('navigation', { name: 'Game navigation' })).toHaveCount(0);
    await expect(page.locator('.app-header-shell')).toBeInViewport();
    await page.screenshot({ path: `${evidence}/staff-focused-320.png` });
});

test('focus play fits inside the site shell with stable learning tools and settings @cross-browser', async ({ page }) => {
    for (const width of [1440, 390, 320]) {
        await page.setViewportSize({ width, height: 844 });
        await page.goto('/playground?game=number-machine');
        const surface = page.locator('[data-focus-surface="game"]');
        await expect(surface).toBeVisible();
        await expect(page.locator('.focus-game-shell')).toHaveCount(0);
        // Settings (activity switcher & difficulty) stay directly reachable without exiting focus.
        await expect(page.getByRole('navigation', { name: 'Practice difficulty' })).toBeHidden();
        await expect(page.getByText('Change activity', { exact: true })).toBeVisible();
        await expect(page.locator('.app-header-shell')).toBeInViewport();
        const run = surface.getByRole('button', { name: 'Run', exact: true });
        await expect(run).toBeInViewport({ ratio: 1 });
        const before = await run.boundingBox();
        const learn = surface.getByRole('button', { name: 'Learn', exact: true });
        await learn.press('Enter');
        await expect(surface.getByRole('region', { name: 'Activity explanation' })).toBeVisible();
        await expect(surface.getByRole('link', { name: 'Related modules' })).toHaveAttribute('href', /template=number-machine/);
        await expect(surface.getByRole('button', { name: 'Close', exact: true })).toBeFocused();
        await surface.getByText('Show a hint', { exact: true }).click();
        expect(Math.abs((await run.boundingBox()).y - before.y)).toBeLessThan(2);
        await surface.getByText('Show a hint', { exact: true }).press('Escape');
        await expect(learn).toBeFocused();
        await expect(learn).toHaveAttribute('aria-expanded', 'false');
        const change = page.getByText('Change activity', { exact: true });
        await change.click();
        await expect(page.getByRole('navigation', { name: 'Practice activities' })).toBeVisible();
        await expect(page.getByRole('navigation', { name: 'Practice difficulty' })).toBeVisible();
        expect(Math.abs((await run.boundingBox()).y - before.y)).toBeLessThan(2);
        await change.click();
        await audit(page);
        await page.screenshot({ path: `${evidence}/focus-${width}.png` });
    }
});

test('quiz steps retain answers, reveal errors and complete through a final check @cross-browser', async ({ page }) => {
    for (const width of [1440, 390, 320]) {
        await page.setViewportSize({ width, height: 740 });
        await page.goto('/playground?game=quiz-lab');
        await expect(page.locator('[data-focus-surface="quiz"]')).toBeVisible();
        await audit(page);
        await expect(page.getByRole('button', { name: 'Check answers' })).toBeVisible();
        await page.screenshot({ path: `${evidence}/quiz-choice-${width}.png` });
    }
    const quiz = page.locator('[data-focus-surface="quiz"]');
    await expect(quiz).toBeVisible();
    await expect(quiz.locator('[data-quiz-question]:visible')).toHaveCount(1);
    await quiz.getByLabel('True', { exact: true }).check();
    await quiz.getByRole('button', { name: 'Next question' }).click();
    await quiz.getByLabel('Your short answer').fill(' IF ');
    await quiz.getByRole('button', { name: 'Previous question' }).click();
    await expect(quiz.getByLabel('True', { exact: true })).toBeChecked();
    await quiz.getByRole('button', { name: 'Check answers' }).click();
    await expect(quiz.locator('.quiz-current-question')).toHaveText('Question 3 of 3');
    for (const [label, value] of [['Loop', 'loop'], ['Variable', 'variable'], ['Condition', 'condition']]) {
        await quiz.getByLabel(label, { exact: true }).selectOption(value);
    }
    await expect(quiz.locator('[data-quiz-navigation]')).toContainText('3 of 3 answered');
    await quiz.locator('form').evaluate(element => { element.scrollTop = 0; });
    await expect(quiz.getByRole('button', { name: 'Check answers' })).toBeInViewport();
    await audit(page);
    await page.screenshot({ path: `${evidence}/quiz-320.png` });
    await quiz.getByRole('button', { name: 'Check answers' }).click();
    await expect(page.locator('[data-game-result]')).toBeVisible();
    await expect(page.locator('[data-result-message]')).toContainText('local practice');
    await page.locator('[data-result-return]').click();
    await expect(quiz.getByRole('button', { name: 'Check answers' })).toBeFocused();
});
