<?php declare(strict_types=1);

namespace Yireo\EavAttributeManager\Test\Integration\Form\ItemValidator;

use Loki\AdminComponents\ProviderHandler\CollectionHandler;
use Magento\Eav\Model\Config as EavConfig;
use Magento\Eav\Model\ResourceModel\Entity\Attribute\Collection as AttributeCollection;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\DataObject;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;
use Yireo\EavAttributeManager\Form\ItemValidator\EavAttributeValidator;
use Yireo\EavAttributeManager\Test\Integration\FixtureTrait\CreateEavAttribute;

#[DbIsolation(true)]
final class EavAttributeValidatorTest extends TestCase
{
    use CreateEavAttribute;

    public function testValueTablesOfEntityTypesAreValid(): void
    {
        foreach (['catalog_product' => 'catalog_product_entity', 'customer' => 'customer_entity'] as $code => $prefix) {
            $item = new DataObject([
                'entity_type_id' => $this->getEntityTypeId($code),
                'backend_type' => 'int',
                'backend_table' => $prefix.'_int',
            ]);

            $this->assertTrue($this->getValidator()->validate($item), $code);
        }
    }

    public function testValueTableOfOtherEntityTypeIsInvalid(): void
    {
        $item = new DataObject([
            'entity_type_id' => $this->getEntityTypeId('customer'),
            'backend_type' => 'int',
            'backend_table' => 'catalog_product_entity_int',
        ]);

        $this->assertCount(1, $this->getValidator()->validate($item));
    }

    public function testLoadedAttributeKeepsItsUnchangedBackendTable(): void
    {
        $attribute = $this->createEavAttribute(['backend_table' => 'catalog_product_entity_varchar']);
        $objectManager = ObjectManager::getInstance();
        $objectManager->get(\Magento\Framework\App\ResourceConnection::class)->getConnection()->update(
            $objectManager->get(\Magento\Framework\App\ResourceConnection::class)->getTableName('eav_attribute'),
            ['backend_table' => 'custom_legacy_table'],
            ['attribute_id = ?' => $attribute->getId()]
        );

        $provider = $objectManager->create(AttributeCollection::class);
        $item = $objectManager->get(CollectionHandler::class)->getItem($provider, (int)$attribute->getId());
        $this->assertSame('custom_legacy_table', $item->getData('backend_table'));

        $this->assertTrue($this->getValidator()->validate($item));
    }

    private function getEntityTypeId(string $code): int
    {
        return (int)ObjectManager::getInstance()->get(EavConfig::class)->getEntityType($code)->getId();
    }

    private function getValidator(): EavAttributeValidator
    {
        return ObjectManager::getInstance()->get(EavAttributeValidator::class);
    }
}
