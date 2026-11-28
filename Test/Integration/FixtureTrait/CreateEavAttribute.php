<?php declare(strict_types=1);

namespace Yireo\EavAttributeManager\Test\Integration\FixtureTrait;

use Magento\Eav\Model\Config as EavConfig;
use Magento\Eav\Model\Entity\Attribute;
use Magento\Eav\Model\ResourceModel\Entity\Attribute as AttributeResource;
use Magento\Framework\App\ObjectManager;

trait CreateEavAttribute
{
    private function createEavAttribute(array $data = []): Attribute
    {
        $objectManager = ObjectManager::getInstance();
        $entityTypeId = (int)$objectManager->get(EavConfig::class)->getEntityType('catalog_product')->getId();

        $attribute = $objectManager->create(Attribute::class);
        $attribute->setData(array_merge([
            'entity_type_id' => $entityTypeId,
            'attribute_code' => 'yireo_test_'.substr(uniqid(), -8),
            'backend_type' => 'varchar',
            'frontend_input' => 'text',
            'frontend_label' => 'Yireo Test',
            'is_user_defined' => 1,
        ], $data));

        $objectManager->get(AttributeResource::class)->save($attribute);

        return $attribute;
    }

    private function loadEavAttribute(int $attributeId): Attribute
    {
        $objectManager = ObjectManager::getInstance();
        $attribute = $objectManager->create(Attribute::class);
        $objectManager->get(AttributeResource::class)->load($attribute, $attributeId);

        return $attribute;
    }

    private function getSkuAttribute(): Attribute
    {
        $attribute = ObjectManager::getInstance()->get(EavConfig::class)->getAttribute('catalog_product', 'sku');

        return $this->loadEavAttribute((int)$attribute->getId());
    }
}
