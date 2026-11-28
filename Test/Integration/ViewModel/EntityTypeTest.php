<?php declare(strict_types=1);

namespace Yireo\EavAttributeManager\Test\Integration\ViewModel;

use Magento\Eav\Model\Config as EavConfig;
use Magento\Framework\App\ObjectManager;
use PHPUnit\Framework\TestCase;
use Yireo\EavAttributeManager\ViewModel\EntityType;

final class EntityTypeTest extends TestCase
{
    public function testCodeIsReturnedForEntityTypeId(): void
    {
        $objectManager = ObjectManager::getInstance();
        $entityTypeId = (int)$objectManager->get(EavConfig::class)->getEntityType('catalog_product')->getId();
        $viewModel = $objectManager->get(EntityType::class);

        $this->assertSame('catalog_product', $viewModel->getCodeById($entityTypeId));
        $this->assertSame('', $viewModel->getCodeById(999999));
    }
}
