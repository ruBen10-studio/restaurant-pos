import { test, expect } from '@playwright/test';

test.describe('QR Coffee Shop End-to-End Flow', () => {
    test('customer customizes drink, submits order, and tracks status', async ({ page }) => {
        await page.goto('/');
        await expect(page.getByText('Roast & Bean Coffee Co.')).toBeVisible();
        await expect(page.getByRole('heading', { name: 'Cafe Latte' })).toBeVisible();

        // Filter by Pastries and back to All
        await page.getByRole('link', { name: 'Pastries' }).click();
        await expect(page.getByRole('heading', { name: 'Butter Croissant' })).toBeVisible();
        await page.getByRole('link', { name: 'All' }).click();

        // Open customization modal for Cafe Latte
        const latteCard = page.locator('article.product-card', { hasText: 'Cafe Latte' });
        await latteCard.getByRole('button', { name: 'Customize' }).click();

        const modal = page.locator('#customizeModal');
        await expect(modal).toBeVisible();
        await expect(modal.getByText('Removing an ingredient does not guarantee an allergen-free product')).toBeVisible();

        // Select Large + Oat Milk + Espresso Shot
        await modal.getByRole('button', { name: /Large/ }).click();
        await modal.getByRole('button', { name: /Oat Milk/ }).click();
        await modal.getByRole('button', { name: /Espresso Shot/ }).click();

        await modal.getByRole('button', { name: 'Add to Order' }).click();
        await page.waitForLoadState('networkidle');

        // Go to Cart and submit order
        await page.getByRole('link', { name: /View Cart & Checkout/ }).click();
        await expect(page.getByRole('heading', { name: 'Your Order' })).toBeVisible();

        await page.locator('input[name="customer_name"]').fill('Playwright Guest');
        await page.locator('textarea[name="allergy_notes"]').fill('Severe Dairy Allergy');
        await page.getByRole('button', { name: 'Place Order' }).click();

        await expect(page).toHaveURL(/\/order\/.+/);
        await expect(page.getByText('Your order has been received!')).toBeVisible();
        await expect(page.getByText('UNPAID')).toBeVisible();
        await expect(page.getByText('Severe Dairy Allergy')).toBeVisible();
    });

    test('admin logs in, views order with allergy warning, updates KDS, and opens receipt', async ({ page }) => {
        await page.goto('/admin/login');
        await page.locator('#email').fill('admin@roastandbean.local');
        await page.locator('#password').fill('Admin@12345!');
        await page.getByRole('button', { name: 'Sign In' }).click();

        await expect(page).toHaveURL(/\/admin$/);
        await expect(page.getByText("Today's Orders")).toBeVisible();

        // Orders page
        await page.getByRole('link', { name: 'Orders', exact: true }).click();
        await expect(page.getByText('ALLERGY WARNING: Severe Dairy Allergy').first()).toBeVisible();

        // KDS page
        await page.getByRole('link', { name: 'Kitchen Display' }).click();
        await expect(page.getByRole('heading', { name: 'Kitchen Display System (KDS)' })).toBeVisible();
        await page.locator('button[value="preparing"]:not([disabled])').first().click();
        await page.waitForLoadState('networkidle');

        // Thermal Receipt page
        await page.getByRole('link', { name: 'Orders', exact: true }).click();
        const [receiptPage] = await Promise.all([
            page.waitForEvent('popup'),
            page.getByRole('link', { name: 'Print Order' }).first().click(),
        ]);
        await receiptPage.waitForLoadState();
        await expect(receiptPage.getByText('PAYMENT STATUS: UNPAID')).toBeVisible();
    });
});
