import {
    test,
    expect,
    openEditForm,
    fillField,
    clickButton,
    submitForm,
    getField,
    getSwitch,
    expectSwitch,
    expectMessage,
    rewriteNextUpdate,
    waitForForm,
    attributeExists,
    GRID_PATH,
} from '@yireo-eavattributemanager/eav-attribute-manager';
import {Page} from '@playwright/test';

async function openSku(page: Page) {
    await openEditForm(page, 'sku');
    await expectSwitch(page, 'is_user_defined', false);
}

test.describe('System attribute protection', function () {
    test('changes and restores the label of the sku attribute', async function ({page}) {
        await openSku(page);
        const originalLabel = await getField(page, 'frontend_label').inputValue();

        try {
            await fillField(page, 'frontend_label', 'Article number');
            await submitForm(page, 'Save & Continue');
            await page.reload();
            await waitForForm(page);
            await expect(getField(page, 'frontend_label')).toHaveValue('Article number');
        } finally {
            await fillField(page, 'frontend_label', originalLabel);
            await submitForm(page, 'Save & Continue');
        }

        await page.reload();
        await waitForForm(page);
        await expect(getField(page, 'frontend_label')).toHaveValue(originalLabel);
    });

    test('saves without errors after toggling a locked switch back', async function ({page}) {
        await openSku(page);

        await getSwitch(page, 'is_user_defined').click();
        await getSwitch(page, 'is_user_defined').click();
        await expectSwitch(page, 'is_user_defined', false);
        await submitForm(page, 'Save & Continue');

        await expect(page.locator('.message-error')).toHaveCount(0);
    });

    test('refuses to rename the sku attribute', async function ({page}) {
        await openSku(page);

        await fillField(page, 'attribute_code', 'sku_renamed');
        await submitForm(page, 'Save & Close');

        await expect(page).not.toHaveURL(new RegExp(GRID_PATH));
        await expectMessage(page, 'error', 'Field "attribute_code" of system attribute "sku" can not be changed');
        expect(await attributeExists(page, 'sku')).toBe(true);
    });

    test('refuses to make the sku attribute user-defined', async function ({page}) {
        await openSku(page);

        await getSwitch(page, 'is_user_defined').click();
        await submitForm(page, 'Save & Continue');

        await expectMessage(page, 'error', 'Field "is_user_defined" of system attribute "sku" can not be changed');
        await page.reload();
        await waitForForm(page);
        await expectSwitch(page, 'is_user_defined', false);
    });

    test('refuses to delete the sku attribute', async function ({page}) {
        await openSku(page);

        await submitForm(page, 'Delete');

        await expectMessage(page, 'error', 'System attribute "sku" can not be deleted');
        expect(await attributeExists(page, 'sku')).toBe(true);
    });

    test('refuses a faked inline edit of the sku attribute code', async function ({page}) {
        await openSku(page);
        const attributeId = page.url().match(/\/id\/(\d+)/)?.[1];
        expect(attributeId, 'Attribute ID in URL').toBeTruthy();

        await rewriteNextUpdate(page, () => ({
            inline_edit: {identifier: attributeId, property: 'attribute_code', value: 'sku_inline'},
        }));
        await submitForm(page, 'Save & Continue');

        expect(await attributeExists(page, 'sku')).toBe(true);
        expect(await attributeExists(page, 'sku_inline')).toBe(false);
    });

    test('refuses a faked duplicate of the sku attribute', async function ({page}) {
        await openSku(page);

        await rewriteNextUpdate(page, update => ({...update, actions: ['duplicate']}));
        await submitForm(page, 'Save & Continue');

        await expect(page).not.toHaveURL(new RegExp(GRID_PATH));
        expect(await attributeExists(page, 'sku')).toBe(true);
    });
});
