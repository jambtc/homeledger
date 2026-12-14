import { test, expect, chromium } from '@playwright/test';

test.skip(!process.env.HOMELEDGER_E2E_URL || process.env.HOMELEDGER_EMAIL_E2E !== '1', 'Requires isolated email fixtures and explicit opt-in');
let browser;
test.beforeAll(async () => {
    browser = process.env.HOMELEDGER_CDP_URL ? await chromium.connectOverCDP(process.env.HOMELEDGER_CDP_URL) : await chromium.launch();
});
test.afterAll(async () => { if (browser) await browser.close(); });

for (const width of [320, 1280]) {
    test(`Email income confirmation, link/unlink and reject at ${width}px`, async ({}, testInfo) => {
        const root = process.env.HOMELEDGER_E2E_URL.replace(/\/$/, '');
        const prefix = `SIP025 E2E ${width}`;
        const context = await browser.newContext({ viewport: { width, height: 900 }, serviceWorkers: 'block' });
        const page = await context.newPage();
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        const emailDeletes = [];
        let movementDelete;
        try {
            await page.goto(root + '/site/login');
            await page.locator('[name="LoginForm[username]"]').fill('theme-demo@example.test');
            await page.locator('[name="LoginForm[password]"]').fill('Tabler41-Test-2026');
            await page.locator('#login-form button[type=submit]').click();
            await expect(page.locator('#dashboard-page')).toBeVisible();
            await page.goto(root + '/email-imports/index');
            const cards = page.locator('.draft-card').filter({ hasText: prefix });
            await expect(cards).toHaveCount(3);
            // Resolve cleanup URLs through genuine detail pages; never touch real mail.
            const detailUrls = await cards.evaluateAll(nodes => nodes.map(node => node.dataset.viewUrl));
            for (const detail of detailUrls) {
                await page.goto(new URL(detail, root).href);
                emailDeletes.push(new URL(await page.locator('a[data-method=post][href*="delete-email"]').getAttribute('href'), root).href);
            }
            await page.goto(root + '/email-imports/index');
            const income = page.locator('.draft-card').filter({ hasText: prefix + ' Income' });
            const incomeDetail = new URL(await income.getAttribute('data-view-url'), root).href;
            await income.locator('.btn-confirm-draft').click();
            await expect(page.locator('#confirmDraftModal')).toBeVisible();
            await expect(page).toHaveURL(/email-imports\/index/);
            await expect(page.locator('#modal-type')).toHaveValue('income');
            await expect(page.locator('#modal-amount')).toHaveValue('84.31');
            await page.locator('#confirmDraftForm button[type=submit]').click();
            await expect(income).toHaveCount(0);
            await page.goto(root + '/transactions/index?TransactionsSearch%5Bdescription%5D=' + encodeURIComponent(prefix));
            await expect(page.locator('.merge-movement:visible')).toHaveCount(1);
            const row = width < 768 ? page.locator('.dashboard-mobile-item') : page.locator('tbody tr');
            await expect(row).toContainText('84,31');
            await expect(row.getByText('Entrata', { exact: true })).toBeVisible();
            const collected = row.locator('[data-payment-status="collected"]');
            await expect(collected).toBeVisible();
            await expect(collected).toHaveText('Incassato');
            movementDelete = new URL(await row.locator('a[data-method=post]').getAttribute('href'), root).href;
            await page.goto(incomeDetail);
            await expect(page.locator('.email-evidence .list-group-item')).toHaveCount(1);
            await page.goto(root + '/email-imports/index');
            const bank = page.locator('.draft-card').filter({ hasText: prefix + ' Bank' });
            const bankDetail = new URL(await bank.getAttribute('data-view-url'), root).href;
            // Clicking card content opens detail; the nested action does not.
            await bank.locator('.fw-bold').first().click();
            await expect(page).toHaveURL(bankDetail);
            for (let attempt = 0; attempt < 2; attempt++) {
                await page.locator('.email-evidence a[href*="associate"]').click();
                await expect(page.locator('#email-reconciliation-page')).toBeVisible();
                await page.locator('.reconciliation-candidate').filter({ hasText: 'SIP042 fixture Invoice' }).locator('button[type=submit]').click();
                await expect(page.locator('.reconciliation-unlink-form')).toBeVisible();
                await expect(page.locator('.email-evidence .list-group-item')).toHaveCount(1);
                if (attempt === 0) {
                    await page.locator('.reconciliation-unlink-form button').click();
                    await expect(page.locator('.reconciliation-unlink-form')).toHaveCount(0);
                }
            }
            expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)).toBe(true);
            await page.screenshot({ path: testInfo.outputPath('linked.png') });
            await page.goto(root + '/transactions/index?TransactionsSearch%5Bdescription%5D=SIP042%20fixture');
            await expect(page.locator('.merge-movement:visible')).toHaveCount(3);
            await page.goto(root + '/email-imports/index');
            const reject = page.locator('.draft-card').filter({ hasText: prefix + ' Reject' });
            // Bootstrap ignores hide() while the show transition runs: act only once the dialog is shown.
            const openConfirmation = async () => {
                const shown = page.evaluate(() => new Promise(resolve => document.addEventListener('shown.bs.modal', resolve, { once: true })));
                await reject.locator('.btn-reject-draft').click();
                await shown;
            };
            await openConfirmation();
            const confirmation = page.locator('.bootstrap-dialog.modal.show');
            await expect(confirmation).toBeVisible();
            await expect(page).toHaveURL(/email-imports\/index/);
            await confirmation.locator('.modal-footer button').first().click();
            await expect(confirmation).toBeHidden();
            await expect(reject).toHaveCount(1);
            await openConfirmation();
            await expect(confirmation).toBeVisible();
            await confirmation.locator('.modal-footer button.btn-warning').click();
            await expect(page.locator('.draft-card').filter({ hasText: prefix + ' Reject' })).toHaveCount(0);
            await expect(page).toHaveURL(/email-imports\/index/);
            expect(errors).toEqual([]);
        } catch (error) {
            await page.screenshot({ path: testInfo.outputPath('failure.png'), fullPage: true });
            throw error;
        } finally {
            try {
                const csrf = await page.evaluate(() => ({ name: document.querySelector('meta[name=csrf-param]').content, token: document.querySelector('meta[name=csrf-token]').content }));
                for (const url of emailDeletes) expect((await context.request.post(url, { form: { [csrf.name]: csrf.token } })).ok()).toBe(true);
                if (movementDelete) expect((await context.request.post(movementDelete, { form: { [csrf.name]: csrf.token } })).ok()).toBe(true);
            } finally { await context.close(); }
        }
    });
}
