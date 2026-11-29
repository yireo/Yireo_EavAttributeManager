import {
    test,
    expect,
    ADMIN_USERS,
    loginAsAdmin,
    gotoGrid,
    openEditForm,
    fillField,
    getButton,
    getMenuLink,
    getField,
    waitForLokiPost,
    rewriteNextUpdate,
    adminPath,
    expectMessage,
    FORM_PATH,
} from '@yireo-eavattributemanager/eav-attribute-manager';

test.describe('EAV Attribute Manager ACL', function () {
    test('a viewer sees the grid but can not open the form', async function ({page}) {
        await loginAsAdmin(page, ADMIN_USERS.viewer);
        await gotoGrid(page);

        await expect(page.getByRole('link', {name: 'Edit'}).first()).toBeAttached();
        const editUrl = await page.getByRole('link', {name: 'Edit'}).first().getAttribute('href');
        expect(editUrl).toContain(FORM_PATH);

        await page.goto(editUrl!);
        await expect(page.locator('input[data-name="attribute_code"]')).toHaveCount(0);
        await expect(page.locator('body')).toContainText(/Sorry, you need permissions to view this content|Access denied/i);
    });

    test('an editor without the delete permission can not delete', async function ({page}) {
        await loginAsAdmin(page, ADMIN_USERS.noDelete);
        await openEditForm(page, 'sku');

        await expect(getButton(page, 'Delete')).toHaveCount(0);

        await rewriteNextUpdate(page, update => ({...update, actions: ['delete']}));
        const response = waitForLokiPost(page);
        await fillField(page, 'frontend_label', await getField(page, 'frontend_label').inputValue());
        await getButton(page, 'Save & Continue').click();
        await response;

        await expectMessage(page, 'error', 'You are not allowed to perform the action "delete".');
    });

    test('a user without any module permission gets no menu item and no access', async function ({page}) {
        await loginAsAdmin(page, ADMIN_USERS.none);

        await expect(getMenuLink(page)).toHaveCount(0);

        await page.goto('/' + adminPath() + '/yireo_eav_attribute_manager/index/grid/');
        await expect(page.locator('table[data-role="grid"]')).toHaveCount(0);
    });
});
