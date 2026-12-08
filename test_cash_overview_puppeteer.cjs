const puppeteer = require('puppeteer');
const fs = require('fs');
const path = require('path');

(async () => {
    console.log('Starting Puppeteer verification for Admin Cash Overview Redesign...');

    const browser = await puppeteer.launch({
        headless: true,
        args: ['--no-sandbox', '--disable-setuid-sandbox']
    });

    const page = await browser.newPage();
    await page.setViewport({ width: 1440, height: 900 });

    try {
        // 1. Log in as Admin
        console.log('Navigating to login...');
        await page.goto('http://127.0.0.1:8000/login', { waitUntil: 'networkidle2' });
        
        await page.type('#loginInput', 'admin@davahome.com');
        await page.type('input[name="password"]', 'password');
        await page.click('button[type="submit"]');
        await page.waitForNavigation({ waitUntil: 'networkidle2' });
        console.log('Logged in successfully. Current URL:', page.url());

        // 2. Navigate to Admin Cash Overview
        console.log('Navigating to Admin Cash Overview (/admin/cash-overview)...');
        await page.goto('http://127.0.0.1:8000/admin/cash-overview', { waitUntil: 'networkidle2' });

        const pageTitle = await page.title();
        console.log('Page Title:', pageTitle);

        // Verify Breadcrumb
        const breadcrumbText = await page.evaluate(() => {
            const bc = document.querySelector('nav[aria-label="breadcrumb"]');
            return bc ? bc.innerText.replace(/\s+/g, ' ').trim() : 'NOT FOUND';
        });
        console.log('Breadcrumb:', breadcrumbText);

        // Verify Surface Header Title
        const headerTitle = await page.evaluate(() => {
            const h5 = document.querySelector('h5');
            return h5 ? h5.innerText.trim() : 'NOT FOUND';
        });
        console.log('Header H5 Title:', headerTitle);

        // Verify Pending Approvals link
        const approvalsLink = await page.evaluate(() => {
            const a = document.querySelector('a[href*="cash-approvals"]');
            return a ? a.href : 'NOT FOUND';
        });
        console.log('View Approvals Link:', approvalsLink);

        // Verify CSV Export button link
        const exportLink = await page.evaluate(() => {
            const a = document.querySelector('a[href*="cash-overview/export"]');
            return a ? a.href : 'NOT FOUND';
        });
        console.log('Export CSV Link:', exportLink);

        // Verify Top KPI values
        const kpiValues = await page.evaluate(() => {
            return Array.from(document.querySelectorAll('.dh-kpi-card-navy')).map(card => {
                const title = card.querySelector('.kpi-title')?.innerText.trim();
                const val = card.querySelector('.kpi-val')?.innerText.trim();
                return `${title}: ${val}`;
            });
        });
        console.log('KPI Cards:', kpiValues);

        // 3. Take Screenshot
        const artifactDir = 'C:\\Users\\jonty\\.gemini\\antigravity\\brain\\29d17f5d-a673-4d5d-99d1-bf0f5a30dc8b';
        const screenshotPath = path.join(artifactDir, 'admin_cash_overview_redesign.png');
        await page.screenshot({ path: screenshotPath, fullPage: true });
        console.log('Screenshot saved to:', screenshotPath);

    } catch (err) {
        console.error('Error during Puppeteer verification:', err);
    } finally {
        await browser.close();
        console.log('Browser closed.');
    }
})();
