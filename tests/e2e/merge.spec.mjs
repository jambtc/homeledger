import { test, expect, chromium } from '@playwright/test';

test.skip(!process.env.HOMELEDGER_E2E_URL || process.env.HOMELEDGER_MERGE_E2E !== '1', 'Requires isolated merge fixtures and explicit opt-in');
let browser;
test.beforeAll(async () => {
    browser = process.env.HOMELEDGER_CDP_URL
        ? await chromium.connectOverCDP(process.env.HOMELEDGER_CDP_URL)
        : await chromium.launch();
});
test.afterAll(async () => { if (browser) await browser.close(); });

async function fits(page) {
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)).toBe(true);
}

for (const width of [320, 390, 1280]) {
    for (const entry of ['list', 'grid']) {
        test(`Merge and undo from ${entry} at ${width}px`, async ({}, testInfo) => {
            const root = process.env.HOMELEDGER_E2E_URL.replace(/\/$/, '');
            const context = await browser.newContext({ viewport: { width, height: 900 }, serviceWorkers: 'block' });
            const page = await context.newPage();
            const errors = [];
            page.on('pageerror', error => errors.push(error.message));
            let undoAction;
            try {
                await page.goto(root + '/site/login');
                await page.locator('[name="LoginForm[username]"]').fill('theme-demo@example.test');
                await page.locator('[name="LoginForm[password]"]').fill('Tabler41-Test-2026');
                await page.locator('#login-form button[type=submit]').click();
                await expect(page.locator('#dashboard-page')).toBeVisible();
                if (entry === 'list') {
                    await page.goto(root + '/transactions/index?TransactionsSearch%5Bdescription%5D=SIP042%20fixture');
                    await page.locator('.merge-movement:visible').first().click();
                } else {
                    await page.goto(root + '/transactions/grid?year=2026&type=expense');
                    await page.selectOption('select[name="macro_category_id"]', { label: 'SIP042 fixture' });
                    await page.locator('form[method=get] button.btn-primary').click();
                    await page.locator('.grid-cell-btn-td[data-month="11"]').first().click();
                    await expect(page.locator('#grid-cell-list .merge-movement')).toHaveCount(3);
                    await page.locator('#grid-cell-list .merge-movement').first().click();
                }
                await expect(page.locator('#merge-selection')).toBeVisible();
                await fits(page);
                const candidates = page.locator('#merge-selection input[type=checkbox]');
                // Restrict the selected duplicates to the synthetic fixture category.
                const fixtureCandidates = page.locator('.merge-candidate').filter({ hasText: 'SIP042 fixture' });
                await expect(fixtureCandidates).toHaveCount(2);
                const previewButton = page.locator('#merge-selection button[type=submit]');
                await expect(previewButton).toBeDisabled();
                expect(await page.locator('#merge-selection').evaluate(form => !form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true })))).toBe(true);
                const firstChoice = fixtureCandidates.first().locator('input[type=checkbox]');
                await firstChoice.check();
                await expect(previewButton).toBeEnabled();
                await firstChoice.uncheck();
                await expect(previewButton).toBeDisabled();
                for (const candidate of await fixtureCandidates.all()) await candidate.locator('input[type=checkbox]').check();
                await expect(previewButton).toBeEnabled();
                expect(await candidates.count()).toBeGreaterThanOrEqual(2);
                await page.locator('#merge-selection button[type=submit]').click();
                await expect(page.locator('#merge-confirmation')).toBeVisible();
                await fits(page);
                await page.locator('input[name="TransactionMergeForm[field_sources][notes]"]').last().check();
                await page.screenshot({ path: testInfo.outputPath('preview.png'), fullPage: true });
                const chosenNotes = await page.locator('input[name="TransactionMergeForm[field_sources][notes]"]:checked').inputValue();
                // Simulate a stale snapshot without changing any database records.
                await page.locator('input[name="TransactionMergeForm[fingerprint]"]').evaluate(node => { node.value = '0'.repeat(64); });
                await page.locator('input[type=checkbox][name="TransactionMergeForm[confirmed]"]').check();
                await page.locator('#merge-confirmation button[type=submit]').click();
                await expect(page.locator('#merge-confirmation')).toBeVisible();
                await expect(page.locator('.merge-warning')).toBeVisible();
                await expect(page.locator('#toast-container .toast-warning')).toBeVisible();
                await expect(page.locator('input[name="TransactionMergeForm[field_sources][notes]"]:checked')).toHaveValue(chosenNotes);
                await expect(page.locator('input[type=checkbox][name="TransactionMergeForm[confirmed]"]')).not.toBeChecked();
                await fits(page);
                await page.locator('#toast-container .toast-warning .toast-close-button').click();
                await expect(page.locator('#toast-container .toast-warning')).toBeHidden();
                await page.screenshot({ path: testInfo.outputPath('conflict.png'), fullPage: true });
                await page.locator('input[type=checkbox][name="TransactionMergeForm[confirmed]"]').check();
                await page.locator('#merge-confirmation button[type=submit]').click();
                await expect(page.locator('.merge-undo-form')).toBeVisible();
                undoAction = await page.locator('.merge-undo-form').getAttribute('action');
                await expect(page.locator('.merge-original')).toHaveCount(3);
                await expect(page.locator('.email-evidence .list-group-item')).toHaveCount(3);
                await fits(page);
                await page.screenshot({ path: testInfo.outputPath('merged.png'), fullPage: true });
                // Submit the genuine form without the optional JS confirmation dialog.
                await page.locator('.merge-undo-form button').evaluate(node => node.removeAttribute('data-confirm'));
                await page.locator('.merge-undo-form button').click();
                await expect(page).toHaveURL(/transactions\/index/);
                undoAction = null;
                await page.goto(root + '/transactions/index?TransactionsSearch%5Bdescription%5D=SIP042%20fixture');
                await expect(page.locator('.merge-movement:visible')).toHaveCount(3);
                expect(errors).toEqual([]);
            } catch (error) {
                await page.screenshot({ path: testInfo.outputPath('failure.png'), fullPage: true });
                throw error;
            } finally {
                if (undoAction) {
                    const csrf = await page.evaluate(() => ({ name: document.querySelector('meta[name=csrf-param]').content, token: document.querySelector('meta[name=csrf-token]').content }));
                    await page.request.post(new URL(undoAction, root).href, { form: { [csrf.name]: csrf.token } });
                }
                await context.close();
            }
        });
    }
}
