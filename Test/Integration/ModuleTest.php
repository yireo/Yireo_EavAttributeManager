<?php declare(strict_types=1);

namespace Yireo\EavAttributeManager\Test\Integration;

use Magento\Backend\Model\Menu\Config as MenuConfig;
use Magento\Framework\App\Route\ConfigInterface as RouteConfig;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertModuleIsEnabled;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertModuleIsRegistered;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertModuleIsRegisteredForReal;

final class ModuleTest extends TestCase
{
    use AssertModuleIsEnabled;
    use AssertModuleIsRegistered;
    use AssertModuleIsRegisteredForReal;

    public function testIfModuleIsEnabled(): void
    {
        foreach (['Magento_Backend', 'Magento_Eav', 'Loki_Components', 'Loki_AdminComponents', 'Yireo_EavAttributeManager'] as $moduleName) {
            $this->assertModuleIsRegistered($moduleName);
            $this->assertModuleIsEnabled($moduleName);
        }

        $this->assertModuleIsRegisteredForReal('Yireo_EavAttributeManager');
    }

    public function testAdminRouteIsRegistered(): void
    {
        $routeConfig = Bootstrap::getObjectManager()->get(RouteConfig::class);

        $this->assertSame(
            'yireo_eav_attribute_manager',
            $routeConfig->getRouteFrontName('yireo_eav_attribute_manager', 'adminhtml')
        );
        $this->assertContains(
            'Yireo_EavAttributeManager',
            $routeConfig->getModulesByFrontName('yireo_eav_attribute_manager', 'adminhtml')
        );
    }

    #[AppArea('adminhtml')]
    public function testMenuItemIsAddedBelowStoresAttributes(): void
    {
        $menu = Bootstrap::getObjectManager()->get(MenuConfig::class)->getMenu();

        $parentMenu = $menu->get('Magento_Backend::stores_attributes');
        $this->assertNotNull($parentMenu, 'Menu item "Magento_Backend::stores_attributes" not found');

        $menuItem = $parentMenu->getChildren()->get('Yireo_EavAttributeManager::index');
        $this->assertNotNull($menuItem, 'Menu item "Yireo_EavAttributeManager::index" not found');

        $menuItemData = $menuItem->toArray();
        $this->assertSame('yireo_eav_attribute_manager/index/grid', $menuItemData['action']);
        $this->assertSame('Yireo_EavAttributeManager::index', $menuItemData['resource']);
    }
}
