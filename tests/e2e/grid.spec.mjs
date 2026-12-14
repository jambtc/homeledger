import { test, expect, chromium } from '@playwright/test';

test.skip(!process.env.HOMELEDGER_E2E_URL || process.env.HOMELEDGER_GRID_E2E !== '1', 'Requires isolated grid fixtures and explicit opt-in');
let browser;
test.beforeAll(async () => {
    browser = process.env.HOMELEDGER_CDP_URL ? await chromium.connectOverCDP(process.env.HOMELEDGER_CDP_URL) : await chromium.launch();
});
test.afterAll(async () => { if (browser) await browser.close(); });

async function openGrid(page) {
    const root = process.env.HOMELEDGER_E2E_URL.replace(/\/$/, '');
    await page.goto(root + '/site/login');
    await page.locator('[name="LoginForm[username]"]').fill('theme-demo@example.test');
    await page.locator('[name="LoginForm[password]"]').fill('Tabler41-Test-2026');
    await page.locator('#login-form button[type=submit]').click();
    await expect(page.locator('#dashboard-page')).toBeVisible();
    await page.goto(root + '/transactions/grid?year=2022&type=expense&show_all=0');
    await page.selectOption('[name=macro_category_id]', { label: 'SIP046 Grid' });
    await page.locator('form[method=get] button').click();
    const cell = page.locator('.grid-cell-btn-td[data-subcategory-name="SIP046 Insurance"][data-month="1"]');
    await cell.focus();
    await cell.press('Enter');
    await expect(page.locator('#grid-cell-save-btn')).toBeEnabled();
    return page.locator('#transactions-grid-page').evaluate(node => JSON.parse(node.dataset.config));
}

async function addMovement(page, amount = '1.20') {
    await page.locator('#grid-cell-form [name=amount]').fill(amount);
    await page.locator('#grid-cell-form [name=description]').fill('SIP046 disposable movement');
    const response = page.waitForResponse(r => r.url().includes('/transactions/grid-save-cell') && r.request().method() === 'POST');
    await page.locator('#grid-cell-save-btn').click();
    const data = await (await response).json();
    expect(data.ok).toBe(true);
    return data.id;
}

async function cleanup(page, config, id) {
    if (!id) return;
    const csrf = await page.evaluate(() => ({ param: document.querySelector('meta[name=csrf-param]').content, token: document.querySelector('meta[name=csrf-token]').content }));
    await page.request.post(new URL(config.deleteMovementUrl, page.url()).href, { form: { id: String(id), [csrf.param]: csrf.token } });
}

for (const width of [320, 390, 768, 1280]) {
    test(`Grid refresh, edit return and full-cell selection at ${width}px`, async ({}, testInfo) => {
        const context = await browser.newContext({ viewport: { width, height: 900 }, serviceWorkers: 'block' });
        const page = await context.newPage();
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        let id;
        let config;
        try {
            config = await openGrid(page);
            const selected = page.locator('.grid-cell-selected');
            await expect(selected).toHaveAttribute('aria-pressed', 'true');
            await expect(selected.locator('button')).toHaveCount(0);
            expect(await selected.evaluate(node => getComputedStyle(node).outlineWidth)).toBe('3px');
            await expect(page.locator('.grid-axis-selected')).toHaveCount(2);
            const sub = await selected.getAttribute('data-subcategory-id');
            await expect(page.locator('#grid-grand-total')).toContainText('35,00');
            const origin = await page.evaluate(() => performance.timeOrigin);
            id = await addMovement(page);
            await expect(page.locator('#grid-grand-total')).toContainText('36,20');
            await expect(selected).toContainText('11,20');
            await expect(page.locator(`[data-grid-row-total="${sub}"]`)).toContainText('31,20');
            await expect(page.locator('[data-grid-column-total="1"]')).toContainText('16,20');
            await expect(selected).toContainText('2 mov.');
            expect(await page.evaluate(() => performance.timeOrigin)).toBe(origin);
            await page.locator(`[data-movement-id="${id}"] a[href*="/transactions/update"]`).click();
            await expect(page.locator('.transactions-update')).toBeVisible();
            await page.locator('[name="Transactions[amount]"]').fill('7.25');
            await page.locator('[name="Transactions[transaction_date]"]').fill('2022-02-18');
            await page.locator('.transactions-update button[type=submit]').click();
            await expect(page).toHaveURL(/\/transactions\/grid(?:\?|\/)/);
            await expect(page.locator('select[name=year]')).toHaveValue('2022');
            await expect(page.locator('[name=macro_category_id]')).toHaveValue(String(config.categoryId));
            await expect(selected).toHaveAttribute('data-month', '1');
            await expect(selected).toContainText('10,00');
            await expect(page.locator('#grid-grand-total')).toContainText('42,25');
            const february = page.locator(`.grid-cell-btn-td[data-subcategory-id="${sub}"][data-month="2"]`);
            await february.click();
            const row = page.locator(`[data-movement-id="${id}"]`);
            await expect(row).toBeVisible();
            const deleteOrigin = await page.evaluate(() => performance.timeOrigin);
            page.once('dialog', dialog => dialog.accept());
            await row.locator('button').click();
            await expect(page.locator('#grid-grand-total')).toContainText('35,00');
            id = null;
            await expect(february).toHaveClass(/grid-cell-selected/);
            await expect(february).toContainText('20,00');
            await expect(february).toContainText('1 mov.');
            await expect(page.locator(`[data-grid-row-total="${sub}"]`)).toContainText('30,00');
            expect(await page.evaluate(() => performance.timeOrigin)).toBe(deleteOrigin);
            expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)).toBe(true);
            await page.screenshot({ path: testInfo.outputPath('grid-light.png'), fullPage: true });
            await page.evaluate(() => document.documentElement.setAttribute('data-bs-theme', 'dark'));
            expect(await february.evaluate(node => getComputedStyle(node).outlineColor)).toBe('rgb(110, 231, 167)');
            expect(await page.locator('#transactions-grid-table tfoot tr').evaluate(node => getComputedStyle(node).backgroundColor)).toBe('rgb(32, 42, 37)');
            await page.screenshot({ path: testInfo.outputPath('grid-dark.png'), fullPage: true });
            await page.reload();
            await expect(page.locator('.grid-cell-selected')).toHaveAttribute('data-month', '2');
            expect(errors).toEqual([]);
        } finally {
            if (config) await cleanup(page, config, id);
            await context.close();
        }
    });
}

test('Failed refresh blocks duplicate submissions after a successful save', async () => {
    const context = await browser.newContext({ serviceWorkers: 'block' });
    const page = await context.newPage();
    let config;
    let id;
    try {
        config = await openGrid(page);
        await page.route(/\/transactions\/grid(?:[/?]|$)/, route => route.request().isNavigationRequest() ? route.continue() : route.fulfill({ status: 503, body: 'Unavailable' }));
        let warning;
        page.once('dialog', async dialog => {
            warning = dialog.message();
            await dialog.accept();
        });
        id = await addMovement(page);
        await expect.poll(() => warning).toMatch(/ricarica|reload/i);
        await expect(page.locator('#grid-cell-save-btn')).toBeDisabled();
        await page.unroute(/\/transactions\/grid(?:[/?]|$)/);
        await page.reload();
        await expect(page.locator('#grid-grand-total')).toContainText('36,20');
    } finally {
        if (config) await cleanup(page, config, id);
        await context.close();
    }
});
