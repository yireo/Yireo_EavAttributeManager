<?php declare(strict_types=1);

namespace Yireo\EavAttributeManager\Test\Integration\Form\ItemValidator;

use Magento\Eav\Model\Config as EavConfig;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\DataObject;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;
use Yireo\EavAttributeManager\Form\ItemValidator\SystemAttributeValidator;
use Yireo\EavAttributeManager\Test\Integration\FixtureTrait\CreateEavAttribute;

#[DbIsolation(true)]
class SystemAttributeValidatorTest extends TestCase
{
    use CreateEavAttribute;

    public function testSkuCanNotBeDeletedOrRenamed(): void
    {
        $attribute = ObjectManager::getInstance()->get(EavConfig::class)->getAttribute('catalog_product', 'sku');
        $this->assertSame(0, (int)$attribute->getIsUserDefined());

        $validator = ObjectManager::getInstance()->get(SystemAttributeValidator::class);
        $item = new DataObject($attribute->getData());

        $this->assertIsArray($validator->validateDelete($item));
        $this->assertTrue($validator->validate($item));

        $item->setData('attribute_code', 'sku_renamed');
        $item->setData('is_user_defined', 1);
        $this->assertCount(2, $validator->validate($item));
    }

    public function testUnknownAttributeIsNotProtected(): void
    {
        $validator = ObjectManager::getInstance()->get(SystemAttributeValidator::class);
        $item = new DataObject(['attribute_id' => 999999999]);

        $this->assertTrue($validator->validateDelete($item));
        $this->assertTrue($validator->validate($item));
    }

    public function testUserDefinedAttributeCanBeChangedAndDeleted(): void
    {
        $attribute = $this->createEavAttribute();
        $validator = ObjectManager::getInstance()->get(SystemAttributeValidator::class);
        $item = new DataObject(array_merge($attribute->getData(), ['attribute_code' => 'yireo_renamed', 'backend_type' => 'int']));

        $this->assertTrue($validator->validate($item));
        $this->assertTrue($validator->validateDelete($item));
    }

    public function testCustomerEmailIsProtected(): void
    {
        $attribute = ObjectManager::getInstance()->get(EavConfig::class)->getAttribute('customer', 'email');
        $validator = ObjectManager::getInstance()->get(SystemAttributeValidator::class);
        $item = new DataObject(['attribute_id' => $attribute->getId(), 'backend_type' => 'varchar', 'is_user_defined' => true]);

        $this->assertCount(2, $validator->validate($item));
        $this->assertIsArray($validator->validateDelete($item));
    }
}
