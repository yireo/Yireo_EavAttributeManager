import {test as baseTest, expect, Locator, Page} from '@playwright/test';

export const GRID_PATH = 'yireo_eav_attribute_manager/index/grid';
export const FORM_PATH = 'yireo_eav_attribute_manager/index/form';

const LOKI_POST_URL = 'loki_components/index/html';

export type Theme = 'luma' | 'hyva';

export const THEMES: Record<Theme, string> = {
    luma: 'Magento/luma',
    hyva: 'Hyva/default-csp',
};

export type AdminUser = {
    username: string,
    password: string,
    email: string,
    firstname: string,
    lastname: string,
    resources: string[],
};

const BASE_RESOURCES = [
    'Magento_Backend::admin',
    'Magento_Backend::stores',
    'Magento_Backend::stores_attributes',
    'Loki_Components::index',
];

const createAdminUser = (name: string, resources: string[]): AdminUser => ({
    username: 'eavmanager_' + name,
    password: process.env.EAVMANAGER_ADMIN_PASSWORD || 'P@ssw0rd1234x',
    email: `eavmanager_${name}@example.com`,
    firstname: 'EAV',
    lastname: name,
    resources: [...BASE_RESOURCES, ...resources],
});

export const ADMIN_USERS = {
    editor: createAdminUser('editor', [
        'Yireo_EavAttributeManager::index',
        'Yireo_EavAttributeManager::grid',
        'Yireo_EavAttributeManager::save',
        'Yireo_EavAttributeManager::delete',
    ]),
    viewer: createAdminUser('viewer', [
        'Yireo_EavAttributeManager::index',
        'Yireo_EavAttributeManager::grid',
    ]),
    noDelete: createAdminUser('nodelete', [
        'Yireo_EavAttributeManager::index',
        'Yireo_EavAttributeManager::grid',
        'Yireo_EavAttributeManager::save',
    ]),
    none: createAdminUser('none', []),
};

export const adminPath = (): string =>
    (process.env.ADMIN_PATH ?? process.env.MAGENTO_BACKEND_FRONTNAME ?? '').trim().replace(/^\/+|\/+$/g, '') || 'admin';

export const uniqueCode = (prefix: string = 'pw_eav'): string =>
    `${prefix}_${Date.now().toString(36)}${Math.floor(Math.random() * 1000)}`;

export async function configure(page: Page, payload: Record<string, any>) {
    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + encodeURIComponent(process.env.TEST_TOKEN ?? ''), {
        form: {config: JSON.stringify(payload)},
    });

    const body = await response.text();
    let data: any;
    try {
        data = JSON.parse(body);
    } catch (error) {
        throw new Error(`Configure endpoint returned no JSON (status ${response.status()}): ${body.slice(0, 500)}`);
    }

    expect(data.error, 'Configure error').toBeFalsy();
    return data.result ?? {};
}

export async function setupAdminUsers(page: Page) {
    const result = await configure(page, {adminUser: Object.values(ADMIN_USERS)});
    for (const userResult of result.adminUser ?? []) {
        expect(userResult.errors ?? [], `Admin user ${userResult.username}`).toEqual([]);
    }
}

export async function setTheme(page: Page, theme: Theme) {
    const result = await configure(page, {theme: THEMES[theme]});
    expect(result.theme?.errors ?? [], `Theme ${THEMES[theme]}`).toEqual([]);
}

export async function loginAsAdmin(page: Page, user: AdminUser = ADMIN_USERS.editor) {
    await expect(async () => {
        await page.goto('about:blank');
        await page.context().clearCookies();
        await page.goto('/' + adminPath() + '/');
        await expect(page.locator('#username')).toBeVisible({timeout: 5_000});
    }, 'Admin login form not shown').toPass({timeout: 30_000});

    await page.locator('#username').fill(user.username);
    await page.locator('#login').fill(user.password);
    await page.locator('.action-login').click();
    await expect(page.locator('#username'), `Admin login of ${user.username} failed`).toHaveCount(0);
}

/**
 * Wait until the Alpine component containing the element is initialized
 */
export async function waitForAlpineComponent(page: Page, selector: string) {
    await page.waitForFunction((selector: string) => {
        const element = document.querySelector(selector)?.closest('[x-data]') as any;
        return !!element && Array.isArray(element._x_dataStack);
    }, selector);
}

export function getMenuLink(page: Page): Locator {
    return page.locator(`a[href*="${GRID_PATH}"]`).first();
}

/**
 * Open the grid via the admin menu, so that this works with "Add Secret Key to URLs" enabled
 */
export async function gotoGrid(page: Page) {
    if (!page.url().includes('/' + adminPath() + '/')) {
        await page.goto('/' + adminPath() + '/');
    }

    const menuLink = getMenuLink(page);
    await expect(menuLink, 'Menu item "EAV Attribute Manager" not found').toBeAttached();
    await page.goto((await menuLink.getAttribute('href'))!);
    await waitForGrid(page);
}

export async function waitForGrid(page: Page) {
    await expect(page.locator('table[data-role="grid"]')).toBeVisible();
    await waitForAlpineComponent(page, 'table[data-role="grid"]');
    await expect(page.locator('.admin__data-grid-loading-mask').first()).toBeHidden();
}

export async function waitForForm(page: Page) {
    await expect(page.locator('input[data-name="attribute_code"]')).toBeVisible();
    await waitForAlpineComponent(page, 'input[data-name="attribute_code"]');
}

export function waitForLokiPost(page: Page) {
    return page.waitForResponse(response => response.url().includes(LOKI_POST_URL), {timeout: 15_000});
}

export async function updateGrid(page: Page, action: () => Promise<void>) {
    await waitForGrid(page);
    const response = waitForLokiPost(page);
    await action();
    await response;
    await waitForGrid(page);
}

export function getHeaders(page: Page): Locator {
    return page.locator('table[data-role="grid"] thead th[data-column]');
}

export function getRows(page: Page): Locator {
    return page.locator('table[data-role="grid"] tbody tr.data-row');
}

export function getRowByCode(page: Page, attributeCode: string): Locator {
    const escaped = attributeCode.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

    return getRows(page).filter({has: page.locator('td', {hasText: new RegExp(`^\\s*${escaped}\\s*$`)})});
}

export async function searchGrid(page: Page, term: string) {
    await waitForGrid(page);
    const searchField = page.locator('#grid-search');
    if (await searchField.inputValue() === term) {
        return;
    }

    await updateGrid(page, async () => {
        await searchField.fill(term);
        await searchField.dispatchEvent('change');
    });
    await expect(page.locator('#grid-search')).toHaveValue(term);
}

export async function resetGrid(page: Page) {
    await gotoGrid(page);
    await searchGrid(page, '');
}

export function getField(page: Page, name: string): Locator {
    return page.locator(`[data-name="${name}"]:is(input, select, textarea)`).first();
}

export async function fillField(page: Page, name: string, value: string) {
    const field = getField(page, name);
    await field.fill(value);
    await field.dispatchEvent('change');
}

export async function selectField(page: Page, name: string, value: string) {
    await getField(page, name).selectOption(value);
}

export function getSwitch(page: Page, name: string): Locator {
    return page.locator(`label[data-name="${name}"]`);
}

export async function expectSwitch(page: Page, name: string, enabled: boolean) {
    const label = getSwitch(page, name);
    await expect(label.getByText(enabled ? 'Yes' : 'No', {exact: true})).toBeVisible();
    await expect(label.getByText(enabled ? 'No' : 'Yes', {exact: true})).toBeHidden();
    if (enabled) {
        await expect(page.locator(`input[type="checkbox"][name="${name}"]`)).toBeChecked();
    } else {
        await expect(page.locator(`input[type="checkbox"][name="${name}"]`)).not.toBeChecked();
    }
}

/**
 * Find a page action button by its label; the accessible name may start with an icon font glyph
 */
export function getButton(page: Page, label: string): Locator {
    const escapedLabel = label.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

    return page.locator('.page-actions-buttons').getByRole('button', {name: new RegExp(`^\\W*${escapedLabel}$`)});
}

export async function clickButton(page: Page, label: string) {
    await getButton(page, label).click();
}

/**
 * Click a button that posts the form and wait for the response
 */
export async function submitForm(page: Page, label: string) {
    const response = waitForLokiPost(page);
    await clickButton(page, label);
    await response;
}

export async function expectMessage(page: Page, type: 'success' | 'error', text: string | RegExp) {
    await expect(page.locator(`.message-${type}`).filter({hasText: text}).first()).toBeVisible();
}

export async function openNewForm(page: Page) {
    await gotoGrid(page);
    await page.getByRole('button', {name: 'Add EAV Attribute'}).click();
    await waitForForm(page);
}

export async function openEditForm(page: Page, attributeCode: string) {
    await gotoGrid(page);
    await searchGrid(page, attributeCode);
    await getRowByCode(page, attributeCode).getByRole('link', {name: 'Edit'}).click();
    await waitForForm(page);
    await expect(getField(page, 'attribute_code')).toHaveValue(attributeCode);
}

export type NewAttribute = {
    attribute_code: string,
    entity_type_id?: string,
    backend_type?: string,
    frontend_input?: string,
    frontend_label?: string,
    backend_model?: string,
    backend_table?: string,
};

export async function fillNewAttribute(page: Page, attribute: NewAttribute) {
    const {backend_type, ...fields} = {entity_type_id: '4', frontend_input: 'text', frontend_label: 'Playwright', backend_type: 'varchar', ...attribute};
    for (const [name, value] of Object.entries(fields)) {
        await fillField(page, name, value);
    }

    await selectField(page, 'backend_type', backend_type);
}

/**
 * Create a new attribute through the form, ending up on the grid again
 */
export async function createAttribute(page: Page, attribute: NewAttribute) {
    await openNewForm(page);
    await fillNewAttribute(page, attribute);
    await clickButton(page, 'Save & Close');

    await expect(page, `Saving attribute "${attribute.attribute_code}" failed`).toHaveURL(new RegExp(GRID_PATH), {timeout: 15_000});
    await waitForGrid(page);
}

export async function attributeExists(page: Page, attributeCode: string): Promise<boolean> {
    await gotoGrid(page);
    await searchGrid(page, attributeCode);

    return await getRowByCode(page, attributeCode).count() > 0;
}

/**
 * Remove attributes that were created by a test, ignoring attributes that are already gone
 */
export async function deleteAttributes(page: Page, attributeCodes: string[]) {
    if (attributeCodes.length < 1) {
        return;
    }

    await loginAsAdmin(page, ADMIN_USERS.editor);
    for (const attributeCode of attributeCodes) {
        if (!await attributeExists(page, attributeCode)) {
            continue;
        }

        await openEditForm(page, attributeCode);
        await clickButton(page, 'Delete');
        await expect(page).toHaveURL(new RegExp(GRID_PATH), {timeout: 15_000});
    }

    await resetGrid(page);
}

/**
 * Change the JSON payload of the next Loki update, to fake a request that the UI does not offer
 */
export async function rewriteNextUpdate(page: Page, rewrite: (update: Record<string, any>) => Record<string, any>) {
    await page.route('**/' + LOKI_POST_URL + '**', async route => {
        const body = JSON.parse(route.request().postData() ?? '{}');
        body.updates = (body.updates ?? []).map((update: Record<string, any>) => ({
            ...update,
            update: rewrite(update.update ?? {}),
        }));

        await route.continue({postData: JSON.stringify(body)});
    }, {times: 1});
}

/**
 * Playwright test with dedicated admin users and a page that is logged in as editor
 */
export const test = baseTest.extend<{}>({
    page: async ({page}, use, testInfo) => {
        testInfo.skip(!process.env.TEST_TOKEN, 'Missing environment variable TEST_TOKEN');

        await setupAdminUsers(page);
        await loginAsAdmin(page, ADMIN_USERS.editor);
        await use(page);
    },
});

export {expect};
