import { test, expect, chromium } from '@playwright/test';

test.skip(!process.env.HOMELEDGER_E2E_URL, 'Requires an explicitly selected isolated app with theme fixture');
let browser;
test.beforeAll(async () => {
    browser = process.env.HOMELEDGER_CDP_URL
        ? await chromium.connectOverCDP(process.env.HOMELEDGER_CDP_URL)
        : await chromium.launch();
});
test.afterAll(async () => { if (browser) await browser.close(); });

async function checkAssets(page) {
    await expect(page.locator('link[rel="stylesheet"][href*="tabler.min.css"]')).toHaveCount(1);
    const styles = await page.locator('link[rel="stylesheet"]').evaluateAll(nodes => nodes.map(node => node.href));
    expect(styles.filter(url => /\/(bootstrap(?:\.min)?|adminlte)\.css(?:\?|$)/.test(url))).toHaveLength(0);
    await expect(page.locator('script[src*="bootstrap.bundle.js"]')).toHaveCount(1);
    await expect(page.locator('script[src*="tabler.js"]')).toHaveCount(0);
    const layout = await page.evaluate(() => ({
        width: innerWidth, documentWidth: document.documentElement.scrollWidth,
        wide: [...document.querySelectorAll('body *')].filter(node => node.getBoundingClientRect().right > innerWidth + 1)
            .slice(0, 10).map(node => ({tag: node.tagName, class: node.className?.baseVal ?? node.className, right: node.getBoundingClientRect().right})),
    }));
    expect(layout.documentWidth, page.url() + ' ' + JSON.stringify(layout)).toBeLessThanOrEqual(layout.width + 1);
}

async function checkContrast(page) {
    const failures = await page.locator('.badge[class*="bg-"], .hl-summary-card .h4, .hl-summary-card .small').evaluateAll(nodes => {
        const rgb = value => (value.match(/[\d.]+/g) || []).slice(0, 3).map(Number);
        const luminance = color => rgb(color).map(value => {
            const channel = value / 255;
            return channel <= 0.04045 ? channel / 12.92 : ((channel + 0.055) / 1.055) ** 2.4;
        }).reduce((sum, value, index) => sum + value * [0.2126, 0.7152, 0.0722][index], 0);
        return nodes.filter(node => node.getClientRects().length).flatMap(node => {
            let background = node;
            while (background && getComputedStyle(background).backgroundColor === 'rgba(0, 0, 0, 0)') background = background.parentElement;
            if (!background) return [{ text: node.textContent, reason: 'No opaque background' }];
            const style = getComputedStyle(node);
            const light = luminance(style.color);
            const dark = luminance(getComputedStyle(background).backgroundColor);
            const ratio = (Math.max(light, dark) + 0.05) / (Math.min(light, dark) + 0.05);
            return ratio >= 4.5 && Number(style.opacity) === 1 ? [] : [{ text: node.textContent.trim(), ratio, opacity: style.opacity }];
        });
    });
    expect(failures, 'Readable badge and dashboard text (contrast >= 4.5:1)').toEqual([]);
    const gaps = await page.locator('.btn:has(> i)').evaluateAll(nodes => nodes
        .filter(node => node.getClientRects().length && node.textContent.trim())
        .map(node => parseFloat(getComputedStyle(node).columnGap)));
    expect(gaps.every(gap => gap >= 4), 'Icon/label gap on mobile and desktop').toBe(true);
}

for (const width of [320, 390, 768, 1280]) {
    test(`Tabler workflows at ${width}px`, async ({}, testInfo) => {
        const context = await browser.newContext({ viewport: { width, height: 900 }, serviceWorkers: 'block' });
        const page = await context.newPage();
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        try {
            const root = process.env.HOMELEDGER_E2E_URL.replace(/\/$/, '');
            await page.goto(root + '/site/login');
            await checkAssets(page);
            await page.screenshot({ path: testInfo.outputPath('login.png'), fullPage: true });
            await page.locator('[name="LoginForm[username]"]').fill('theme-demo@example.test');
            await page.locator('[name="LoginForm[password]"]').fill('Tabler41-Test-2026');
            await page.locator('#login-form button[type="submit"]').click();
            await expect(page.locator('#dashboard-page')).toBeVisible();
            await checkAssets(page);
            await checkContrast(page);
            await page.screenshot({ path: testInfo.outputPath('dashboard.png'), fullPage: true });
            await page.evaluate(() => window.toastr.info('Movement updated.', undefined, { timeOut: 0, extendedTimeOut: 0 }));
            const notice = page.locator('#toast-container > .toast').first();
            await expect(notice).toBeVisible();
            const noticeBox = await notice.boundingBox();
            const topbarBox = await page.locator('.app-topbar').boundingBox();
            const contentWidth = await page.evaluate(() => document.documentElement.clientWidth);
            expect(contentWidth - noticeBox.x - noticeBox.width).toBeLessThanOrEqual(16);
            expect(noticeBox.y).toBeGreaterThanOrEqual(topbarBox.y + topbarBox.height);
            expect(noticeBox.y + noticeBox.height).toBeLessThan(450);
            expect(noticeBox.x + noticeBox.width).toBeLessThanOrEqual(width);
            await page.screenshot({ path: testInfo.outputPath('notification.png') });
            await notice.locator('.toast-close-button').click();
            await expect(notice).toBeHidden();
            for (const route of ['/transactions/index', '/transactions/grid', '/categories/index', '/reports/annual', '/reports/range', '/installments/index', '/users/me', '/imports/index']) {
                const response = await page.goto(root + route);
                expect(response.status(), route).toBe(200);
                await checkAssets(page);
                await checkContrast(page);
                if (route.startsWith('/reports/')) {
                    await expect(page.locator('.hl-summary-card')).toHaveCount(4);
                    await expect(page.locator('#account-balance-card')).toBeVisible();
                    await page.screenshot({ path: testInfo.outputPath(route.endsWith('annual') ? 'report-annual.png' : 'report-range.png') });
                }
                if (route === '/transactions/index') {
                    await expect(page.locator('.hl-pager')).toHaveCount(1);
                    await expect(page.locator('.hl-pager-number')).toHaveCount(3);
                    await page.locator('.hl-pager .next a').click();
                    await expect(page).toHaveURL(/page=2/);
                }
                if (route === '/transactions/grid') await page.screenshot({ path: testInfo.outputPath('grid.png'), fullPage: true });
            }
            await page.goto(root + '/email-imports/index');
            await checkAssets(page);
            await checkContrast(page);
            // Bootstrap ignores hide() during its show transition.
            const draftShown = page.evaluate(() => new Promise(resolve => {
                document.getElementById('confirmDraftModal').addEventListener('shown.bs.modal', resolve, { once: true });
            }));
            await page.locator('.btn-confirm-draft').first().click();
            await draftShown;
            await expect(page.locator('#confirmDraftModal')).toBeVisible();
            await expect(page.locator('.modal-backdrop')).toHaveCount(1);
            await page.screenshot({ path: testInfo.outputPath('modal.png'), fullPage: true });
            await page.locator('#confirmDraftModal [data-bs-dismiss="modal"]').first().click();
            await expect(page.locator('.modal-backdrop')).toHaveCount(0);
            await page.goto(root + '/settings/index');
            const searchShown = page.evaluate(() => new Promise(resolve => {
                document.getElementById('searchModal').addEventListener('shown.bs.modal', resolve, { once: true });
            }));
            await page.locator('[data-bs-target="#searchModal"]').click();
            await searchShown;
            await expect(page.locator('#searchModal')).toBeVisible();
            await page.locator('#searchModal [data-bs-dismiss="modal"]').click();
            await expect(page.locator('.modal-backdrop')).toHaveCount(0);
            await page.goto(root + '/users/index');
            await page.evaluate(() => document.documentElement.setAttribute('data-bs-theme', 'dark'));
            await checkAssets(page);
            await checkContrast(page);
            await page.screenshot({ path: testInfo.outputPath('dark.png'), fullPage: true });
            expect(errors).toEqual([]);
        } catch (error) {
            await page.screenshot({ path: testInfo.outputPath('failure.png'), fullPage: true });
            throw error;
        } finally {
            await context.close();
        }
    });
}
