import {
    test,
    expect,
    openNewForm,
    openEditForm,
    fillNewAttribute,
    fillField,
    createAttribute,
    deleteAttributes,
    attributeExists,
    clickButton,
    submitForm,
    getButton,
    getField,
    getSwitch,
    expectSwitch,
    expectMessage,
    waitForForm,
    uniqueCode,
    GRID_PATH,
} from '@yireo-eavattributemanager/eav-attribute-manager';

test.describe('EAV attribute form', function () {
    const createdCodes: string[] = [];

    test.afterEach(async function ({page}) {
        await deleteAttributes(page, createdCodes.splice(0));
    });

    test('offers the backend types and the edit buttons', async function ({page}) {
        await openNewForm(page);

        await expect(getField(page, 'backend_type').locator('option')).toHaveText(['static', 'varchar', 'int', 'text', 'datetime', 'decimal']);
        await expect(getButton(page, 'Save & Close')).toBeVisible();
        await expect(getButton(page, 'Save & Duplicate')).toHaveCount(0);
        await expect(getButton(page, 'Delete')).toHaveCount(0);
    });

    test('creates a user-defined attribute', async function ({page}) {
        const code = uniqueCode();
        createdCodes.push(code);

        await createAttribute(page, {attribute_code: code});

        await openEditForm(page, code);
        await expect(getField(page, 'backend_type')).toHaveValue('varchar');
        await expectSwitch(page, 'is_user_defined', true);
        await expectSwitch(page, 'is_required', false);
        await expectSwitch(page, 'is_unique', false);
        await expect(getButton(page, 'Save & Duplicate')).toHaveCount(0);
    });

    test('toggles a switch and saves its value', async function ({page}) {
        const code = uniqueCode();
        createdCodes.push(code);
        await createAttribute(page, {attribute_code: code});
        await openEditForm(page, code);

        await expectSwitch(page, 'is_required', false);
        await getSwitch(page, 'is_required').click();
        await expectSwitch(page, 'is_required', true);
        await submitForm(page, 'Save & Continue');

        await page.reload();
        await waitForForm(page);
        await expectSwitch(page, 'is_required', true);

        await getSwitch(page, 'is_required').click();
        await expectSwitch(page, 'is_required', false);
        await submitForm(page, 'Save & Continue');

        await page.reload();
        await waitForForm(page);
        await expectSwitch(page, 'is_required', false);
    });

    test('refuses a backend model of the wrong type', async function ({page}) {
        const code = uniqueCode();
        await openNewForm(page);
        await fillNewAttribute(page, {attribute_code: code, backend_model: 'Magento\\Framework\\DataObject'});

        await submitForm(page, 'Save & Close');

        await expect(page).not.toHaveURL(new RegExp(GRID_PATH));
        await expectMessage(page, 'error', /Value of "backend_model" is not a valid class/);
        expect(await attributeExists(page, code)).toBe(false);
    });

    test('refuses a foreign table as backend table', async function ({page}) {
        const code = uniqueCode();
        await openNewForm(page);
        await fillNewAttribute(page, {attribute_code: code, backend_table: 'admin_user'});

        await submitForm(page, 'Save & Close');

        await expectMessage(page, 'error', /Value of "backend_table" is not a valid value table/);
        expect(await attributeExists(page, code)).toBe(false);
    });

    test('accepts the value table of the entity type as backend table', async function ({page}) {
        const code = uniqueCode();
        createdCodes.push(code);

        await createAttribute(page, {attribute_code: code, backend_table: 'catalog_product_entity_varchar'});

        await openEditForm(page, code);
        await expect(getField(page, 'backend_table')).toHaveValue('catalog_product_entity_varchar');
    });

    test('changes the label with "Save & Continue"', async function ({page}) {
        const code = uniqueCode();
        createdCodes.push(code);
        await createAttribute(page, {attribute_code: code});
        await openEditForm(page, code);

        await fillField(page, 'frontend_label', 'Renamed by Playwright');
        await submitForm(page, 'Save & Continue');

        await page.reload();
        await waitForForm(page);
        await expect(getField(page, 'frontend_label')).toHaveValue('Renamed by Playwright');
    });

    test('deletes a user-defined attribute from the form', async function ({page}) {
        const code = uniqueCode();
        createdCodes.push(code);
        await createAttribute(page, {attribute_code: code});
        await openEditForm(page, code);

        await clickButton(page, 'Delete');

        await expect(page).toHaveURL(new RegExp(GRID_PATH));
        expect(await attributeExists(page, code)).toBe(false);
    });
});
