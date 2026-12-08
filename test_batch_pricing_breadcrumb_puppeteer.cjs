const puppeteer = require('puppeteer');
const fs = require('fs');
const path = require('path');

(async () => {
    console.log('Starting Puppeteer verification for Central Batch & Pricing Control Breadcrumb...');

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

        // 2. Open Central Batch & Pricing Control Page (/admin/inventory/batch-pricing)
        console.log('Navigating to Central Batch & Pricing Control (/admin/inventory/batch-pricing)...');
        await page.goto('http://127.0.0.1:8000/admin/inventory/batch-pricing', { waitUntil: 'networkidle2' });

        // 3. Inspect Breadcrumb Element
        const breadcrumbData = await page.evaluate(() => {
            const nav = document.querySelector('nav[aria-label="Breadcrumb"]');
            if (!nav) return { error: 'Breadcrumb nav element not found' };

            const rawText = nav.innerText.replace(/\s+/g, ' ').trim();
            const links = Array.from(nav.querySelectorAll('a')).map(a => ({
                label: a.innerText.trim(),
                href: a.href
            }));

            const current = nav.querySelector('strong[aria-current="page"]');
            const currentData = current ? {
                label: current.innerText.trim(),
                color: window.getComputedStyle(current).color,
                tagName: current.tagName
            } : null;

            return {
                rawText,
                links,
                currentData
            };
        });

        console.log('\n--- BREADCRUMB VERIFICATION DATA ---');
        console.log('Raw Breadcrumb Text:', breadcrumbData.rawText);
        console.log('Clickable Links:', breadcrumbData.links);
        console.log('Active Current Page:', breadcrumbData.currentData);

        // 4. Test Click on Inventory
        console.log('\nTesting click on "Inventory"...');
        const inventoryLink = await page.$('nav[aria-label="Breadcrumb"] a:nth-of-type(2)');
        if (inventoryLink) {
            await Promise.all([
                page.waitForNavigation({ waitUntil: 'networkidle2' }),
                inventoryLink.click()
            ]);
            console.log('Navigated to Inventory:', page.url());
        }

        // 5. Test Click on Dashboard
        console.log('Testing click on "Dashboard"...');
        await page.goto('http://127.0.0.1:8000/admin/inventory/batch-pricing', { waitUntil: 'networkidle2' });
        const dashboardLink = await page.$('nav[aria-label="Breadcrumb"] a:nth-of-type(1)');
        if (dashboardLink) {
            await Promise.all([
                page.waitForNavigation({ waitUntil: 'networkidle2' }),
                dashboardLink.click()
            ]);
            console.log('Navigated to Dashboard:', page.url());
        }

        // 6. Navigate back to Batch & Pricing Control Page for Screenshot
        await page.goto('http://127.0.0.1:8000/admin/inventory/batch-pricing', { waitUntil: 'networkidle2' });
        const artifactDir = 'C:\\Users\\jonty\\.gemini\\antigravity\\brain\\29d17f5d-a673-4d5d-99d1-bf0f5a30dc8b';
        const screenshotPath = path.join(artifactDir, 'batch_pricing_breadcrumb_verification.png');
        await page.screenshot({ path: screenshotPath, fullPage: true });
        console.log('\nScreenshot saved to:', screenshotPath);

    } catch (err) {
        console.error('Error during Puppeteer verification:', err);
    } finally {
        await browser.close();
        console.log('Browser closed.');
    }
})();
