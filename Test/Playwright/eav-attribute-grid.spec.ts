import {
    test,
    expect,
    resetGrid,
    searchGrid,
    updateGrid,
    waitForGrid,
    waitForForm,
    getField,
    getHeaders,
    getRows,
    getRowByCode,
    rewriteNextUpdate,
    gotoGrid,
    GRID_PATH,
    FORM_PATH,
} from '@yireo-eavattributemanager/eav-attribute-manager';

test.describe('EAV attribute grid', function () {
    test.beforeEach(async function ({page}) {
        await resetGrid(page);
    });

    test('is reachable via Stores > Attributes and shows the attribute columns', async function ({page}) {
        await expect(page).toHaveURL(new RegExp(GRID_PATH));
        await expect(page).toHaveTitle(/Yireo EAV Attribute Manager/);

        const headers = await getHeaders(page).evaluateAll(elements => elements.map(element => element.getAttribute('data-column')));
        for (const column of ['attribute_id', 'entity_type_id', 'attribute_code', 'backend_model', 'attribute_model']) {
            expect(headers, column).toContain(column);
        }

        await expect(getRows(page).first()).toBeVisible();
    });

    test('shows the entity type code and the backend model of the sku attribute', async function ({page}) {
        await searchGrid(page, 'sku');

        const row = getRowByCode(page, 'sku').filter({has: page.locator('td code', {hasText: /^\s*catalog_product\s*$/})});
        await expect(row).toHaveCount(1);
        await expect(row.locator('code', {hasText: 'Magento\\Catalog\\Model\\Product\\Attribute\\Backend\\Sku'})).toBeVisible();
    });

    test('searches attributes by backend model', async function ({page}) {
        await searchGrid(page, 'Attribute\\Backend\\Sku');

        await expect(getRowByCode(page, 'sku')).toHaveCount(1);
        for (const row of await getRows(page).all()) {
            await expect(row).toContainText('Backend\\Sku');
        }
    });

    test('searching for an unknown term shows no rows', async function ({page}) {
        await searchGrid(page, 'does_not_exist_' + Date.now());

        await expect(getRows(page)).toHaveCount(0);
    });

    test('sorts by attribute code', async function ({page}) {
        await updateGrid(page, async () => {
            await page.locator('th[data-column="attribute_code"]').click();
        });

        await expect(page.locator('th[data-column="attribute_code"]')).toHaveClass(/_(ascend|descend)/);
    });

    test('ignores an SQL expression as sort field', async function ({page}) {
        const getSortedColumns = () => page.locator('th._ascend, th._descend')
            .evaluateAll(elements => elements.map(element => element.getAttribute('data-column')));
        const sortedColumns = await getSortedColumns();

        await rewriteNextUpdate(page, update => ({
            ...update,
            sort: {sortBy: 'attribute_id,(SELECT SLEEP(5))', sortDirection: 'ASC'},
        }));

        const startedAt = Date.now();
        await updateGrid(page, async () => {
            await page.locator('th[data-column="attribute_code"]').click();
        });
        expect(Date.now() - startedAt, 'The injected SLEEP() did not run').toBeLessThan(4000);

        await gotoGrid(page);
        expect(await getSortedColumns()).toEqual(sortedColumns);
    });

    test('opens an empty form via the "Add EAV Attribute" button', async function ({page}) {
        await page.getByRole('button', {name: 'Add EAV Attribute'}).click();
        await waitForForm(page);

        await expect(page).toHaveURL(new RegExp(FORM_PATH));
        await expect(getField(page, 'attribute_code')).toHaveValue('');
    });

    test('opens the edit form from a row', async function ({page}) {
        await searchGrid(page, 'sku');
        await getRowByCode(page, 'sku').first().getByRole('link', {name: 'Edit'}).click();
        await waitForForm(page);

        await expect(getField(page, 'attribute_code')).toHaveValue('sku');
        await page.goBack();
        await waitForGrid(page);
    });
});
