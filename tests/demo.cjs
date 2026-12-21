// SPDX-License-Identifier: GPL-3.0-or-later
const {chromium} = require('playwright');
const fs = require('node:fs');
const assert = require('node:assert/strict');
const {pathToFileURL} = require('node:url');

(async () => {
    const browser = await chromium.launch({executablePath: process.env.CHROMIUM || undefined});
    try {
        for (const width of [1440, 390]) {
            const page = await browser.newPage({viewport: {width, height: 860}});
            await page.context().setOffline(true);
            await page.goto(pathToFileURL(process.argv[2]).href);
            assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
            if (width < 700) await page.selectOption('.pl-picker', 'partial');
            else await page.click('[data-status=partial]');
            const rows = page.locator('.pl-row:visible');
            assert.equal(await rows.count(), 4);
            await page.fill('[name=q]', 'alice');
            assert.equal(await rows.count(), 1);
            await page.locator('summary').first().focus();
            await page.keyboard.press('Enter');
            assert(await page.locator('.pl-detail').first().isVisible());
            const [download] = await Promise.all([page.waitForEvent('download'), page.click('.pl-download')]);
            const csv = fs.readFileSync(await download.path(), 'utf8');
            assert(csv.includes('Alice Borges') && !csv.includes('Bruno Reis'));
            await page.fill('[name=q]', 'zzzz');
            assert(await page.locator('#pl-empty').isVisible());
            assert(await page.locator('.pl-download').isDisabled());
            await page.click('.pl-reset');
            assert.equal(await rows.count(), 6);
            await page.click('.pl-pending');
            assert.equal(await page.textContent('#pl-count'), '7');
            await page.click('#pl-next');
            assert.equal(await rows.count(), 1);
            const [allPages] = await Promise.all([page.waitForEvent('download'), page.click('.pl-download')]);
            assert.equal(fs.readFileSync(await allPages.path(), 'utf8').split('\n').length, 8);
            await page.click('#pl-prev');
            assert.equal(await rows.count(), 6);
            await page.click('.pl-pending');
            assert.equal(await page.textContent('#pl-count'), '12');
            console.log('Demonstração offline aprovada em', width);
            await page.close();
        }
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
