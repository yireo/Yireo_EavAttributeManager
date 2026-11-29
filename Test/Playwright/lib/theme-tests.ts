import {
    test,
    expect,
    Theme,
    setTheme,
    gotoGrid,
    searchGrid,
    getRows,
    getField,
    fillField,
    submitForm,
    waitForForm,
    waitForGrid,
    getButton,
} from './eav-attribute-manager';
import {Locator, Page} from '@playwright/test';

const CUSTOMER_ATTRIBUTE = 'firstname';

function getCustomerFirstnameRow(page: Page): Locator {
    return getRows(page)
        .filter({has: page.locator('td', {hasText: /^\s*firstname\s*$/})})
        .filter({has: page.locator('td code', {hasText: /^\s*customer\s*$/})});
}

async function openCustomerFirstname(page: Page) {
    await gotoGrid(page);
    await searchGrid(page, CUSTOMER_ATTRIBUTE);
    await expect(getCustomerFirstnameRow(page)).toHaveCount(1);
    await getCustomerFirstnameRow(page).getByRole('link', {name: 'Edit'}).click();
    await waitForForm(page);
    await expect(getField(page, 'attribute_code')).toHaveValue(CUSTOMER_ATTRIBUTE);
}

async function saveFrontendLabel(page: Page, label: string) {
    await openCustomerFirstname(page);
    await fillField(page, 'frontend_label', label);
    await submitForm(page, 'Save & Continue');
    await page.reload();
    await waitForForm(page);
    await expect(getField(page, 'frontend_label')).toHaveValue(label);
}

/**
 * Open the customer registration form, bypassing the full page cache with a unique query string
 */
async function openRegistrationForm(page: Page) {
    await page.goto('/customer/account/create/?eav_manager=' + Date.now());
    await expect(page.locator('form#form-validate, form.form-create-account').first()).toBeVisible();
}

async function isHyva(page: Page): Promise<boolean> {
    return page.evaluate(() => typeof (window as any).hyva === 'object');
}

export function defineThemeTests(theme: Theme) {
    test.describe('with the ' + theme + ' theme', function () {
        test.beforeEach(async function ({page}) {
            await setTheme(page, theme);
        });

        test('keeps the grid and form working in the Admin Panel', async function ({page}) {
            await gotoGrid(page);
            await searchGrid(page, CUSTOMER_ATTRIBUTE);
            await expect(getCustomerFirstnameRow(page)).toHaveCount(1);

            await openCustomerFirstname(page);
            await expect(getButton(page, 'Save & Continue')).toBeVisible();
            await expect(getButton(page, 'Save & Duplicate')).toHaveCount(0);
        });

        test('shows a changed attribute label in the storefront', async function ({page}) {
            await openCustomerFirstname(page);
            const originalLabel = await getField(page, 'frontend_label').inputValue();
            const newLabel = 'PW Given Name ' + Date.now();

            try {
                await saveFrontendLabel(page, newLabel);

                await openRegistrationForm(page);
                expect(await isHyva(page), 'Active theme').toBe(theme === 'hyva');
                await expect(page.locator('label[for="firstname"]').first()).toContainText(newLabel);
            } finally {
                await saveFrontendLabel(page, originalLabel);
            }

            await openRegistrationForm(page);
            await expect(page.locator('label[for="firstname"]').first()).toContainText(originalLabel);
            await gotoGrid(page);
            await waitForGrid(page);
        });
    });
}
