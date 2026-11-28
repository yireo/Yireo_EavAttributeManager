<?php declare(strict_types=1);

namespace Yireo\EavAttributeManager\Test\Unit\ViewModel;

use Magento\Eav\Model\Entity\Type;
use Magento\Eav\Model\Entity\TypeFactory;
use PHPUnit\Framework\TestCase;
use Yireo\EavAttributeManager\ViewModel\EntityType;

class EntityTypeTest extends TestCase
{
    public function testCodeOfLoadedEntityTypeIsReturned(): void
    {
        $entityType = $this->getMockBuilder(Type::class)->disableOriginalConstructor()->onlyMethods(['load'])->getMock();
        $entityType->expects($this->once())->method('load')->with(4)->willReturnCallback(
            fn () => $entityType->setData('entity_type_code', 'catalog_product')
        );

        $this->assertSame('catalog_product', $this->getViewModel($entityType)->getCodeById(4));
    }

    public function testUnknownEntityTypeReturnsEmptyString(): void
    {
        $entityType = $this->getMockBuilder(Type::class)->disableOriginalConstructor()->onlyMethods(['load'])->getMock();
        $entityType->method('load')->willReturnSelf();

        $this->assertSame('', $this->getViewModel($entityType)->getCodeById(999));
    }

    private function getViewModel(Type $entityType): EntityType
    {
        $typeFactory = $this->createStub(TypeFactory::class);
        $typeFactory->method('create')->willReturn($entityType);

        return new EntityType($typeFactory);
    }
}
