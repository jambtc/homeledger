import { test, expect, chromium } from '@playwright/test';

test.skip(!process.env.HOMELEDGER_E2E_URL || process.env.HOMELEDGER_REPORT_E2E !== '1', 'Requires isolated report fixtures and explicit opt-in');
let browser;
test.beforeAll(async () => {
    browser = process.env.HOMELEDGER_CDP_URL ? await chromium.connectOverCDP(process.env.HOMELEDGER_CDP_URL) : await chromium.launch();
});
test.afterAll(async () => { if (browser) await browser.close(); });

async function login(page, root) {
    await page.goto(root + '/site/login');
    await page.locator('[name="LoginForm[username]"]').fill('theme-demo@example.test');
    await page.locator('[name="LoginForm[password]"]').fill('Tabler41-Test-2026');
    await page.locator('#login-form button[type=submit]').click();
    await expect(page.locator('#dashboard-page')).toBeVisible();
}

for (const width of [320, 390, 768, 1280]) {
    test(`Category cost history, charts and reset at ${width}px`, async ({}, testInfo) => {
        const root = process.env.HOMELEDGER_E2E_URL.replace(/\/$/, '');
        const context = await browser.newContext({ viewport: { width, height: 900 }, serviceWorkers: 'block' });
        const page = await context.newPage();
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        try {
            await login(page, root);
            await page.goto(root + '/reports/range?fromYear=2022&toYear=2025');
            await page.selectOption('#report-category', { label: 'SIP045 Auto' });
            await expect(page.locator('#report-subcategory')).toBeEnabled();
            await page.selectOption('#report-subcategory', { label: 'SIP045 Insurance' });
            const categoryId = await page.locator('#report-category').inputValue();
            const subcategoryId = await page.locator('#report-subcategory').inputValue();
            await page.locator('#range-report-filters button[type=submit]').click();
            await expect(page).toHaveURL(new RegExp('category_id=' + categoryId));
            await expect(page.locator('#report-category-selection')).toHaveText('SIP045 Auto / SIP045 Insurance');
            await expect(page.locator('#report-subcategory')).toHaveValue(subcategoryId);
            await expect(page.locator('.hl-summary-card.bg-danger')).toContainText('1.545,00');
            const rows = page.locator('[data-report-year]:visible');
            await expect(rows).toHaveCount(4);
            await expect(rows.filter({ has: page.locator('.report-expense-change') }).nth(1).locator('.report-expense-change')).toContainText('+45,00');
            await expect(rows.nth(1).locator('.report-expense-percent')).toContainText('10,00');
            await expect(rows.nth(2).locator('.report-expense-percent')).toContainText('-100,00');
            await expect(rows.nth(3).locator('.report-expense-percent')).toHaveText('-');
            const payload = await page.locator('#range-report-page').evaluate(node => JSON.parse(node.dataset.config));
            expect(payload.yearLabels).toEqual(['2022', '2023', '2024', '2025']);
            expect(payload.yearExpense).toEqual([450, 495, 0, 600]);
            expect(payload.yearIncome).toEqual([0, 30, 0, 0]);
            await expect.poll(() => page.evaluate(() => window.Chart?.getChart('chartRangeLine')?.data.datasets[1].data)).toEqual([450, 495, 0, 600]);
            expect(await page.evaluate(() => Chart.getChart('chartRangeBars').data.datasets[1].data)).toEqual([450, 495, 0, 600]);
            expect(await page.evaluate(() => Chart.getChart('chartRangeExpenseCategories').data.datasets[0].data)).toEqual([1545]);
            await page.evaluate(() => Object.values(Chart.instances).forEach(chart => { chart.stop(); chart.update('none'); }));
            await expect.poll(() => page.locator('#chartRangeLine').evaluate(canvas => {
                const pixels = canvas.getContext('2d').getImageData(0, 0, canvas.width, canvas.height).data;
                let painted = 0;
                for (let index = 3; index < pixels.length; index += 4) if (pixels[index] > 0) painted++;
                return painted;
            })).toBeGreaterThan(500);
            expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)).toBe(true);
            await page.screenshot({ path: testInfo.outputPath('history.png'), fullPage: true });
            await page.reload();
            await expect(page.locator('#report-subcategory')).toHaveValue(subcategoryId);
            await page.locator('#range-report-filters a').click();
            await expect(page.locator('#report-category')).toHaveValue('');
            await expect(page.locator('#report-subcategory')).toBeDisabled();
            await expect(page.locator('#report-from-year')).toHaveValue('2022');
            await expect(page.locator('#report-to-year')).toHaveValue('2025');
            await page.selectOption('#report-category', { label: 'SIP045 Auto' });
            await page.locator('#range-report-filters button[type=submit]').click();
            await expect(page.locator('.hl-summary-card.bg-danger')).toContainText('1.695,00');
            await page.selectOption('#report-subcategory', { label: 'SIP045 Insurance' });
            await page.selectOption('#report-category', { label: 'Casa' });
            await expect(page.locator('#report-subcategory')).toHaveValue('');
            expect(await page.locator('#report-subcategory option').allTextContents()).not.toContain('SIP045 Insurance');
            expect(errors).toEqual([]);
        } catch (error) {
            await page.screenshot({ path: testInfo.outputPath('failure.png'), fullPage: true });
            throw error;
        } finally { await context.close(); }
    });
}

test('Category filters work when the chart CDN is unavailable', async () => {
    const root = process.env.HOMELEDGER_E2E_URL.replace(/\/$/, '');
    const context = await browser.newContext({ serviceWorkers: 'block' });
    const page = await context.newPage();
    try {
        await page.route('**/npm/chart.js*', route => route.abort());
        await login(page, root);
        await page.goto(root + '/reports/range?fromYear=2022&toYear=2025');
        expect(await page.evaluate(() => typeof window.Chart)).toBe('undefined');
        await page.selectOption('#report-category', { label: 'SIP045 Auto' });
        await page.selectOption('#report-subcategory', { label: 'SIP045 Insurance' });
        await page.locator('#range-report-filters button[type=submit]').click();
        await expect(page.locator('.hl-summary-card.bg-danger')).toContainText('1.545,00');
    } finally { await context.close(); }
});
