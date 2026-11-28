<?php declare(strict_types=1);

namespace Yireo\EavAttributeManager\Test\Unit\Form\ItemConvertor;

use Magento\Framework\DataObject;
use PHPUnit\Framework\TestCase;
use Yireo\EavAttributeManager\Form\ItemConvertor\UserDefinedItemConvertor;

class UserDefinedItemConvertorTest extends TestCase
{
    public function testNewAttributeIsAlwaysUserDefined(): void
    {
        foreach ([[], ['attribute_id' => ''], ['attribute_id' => 0]] as $data) {
            $item = new DataObject(array_merge($data, ['is_user_defined' => 0]));
            $this->assertSame(1, (new UserDefinedItemConvertor())->beforeSave($item)->getData('is_user_defined'));
        }
    }

    public function testExistingAttributeIsNotChanged(): void
    {
        $item = new DataObject(['attribute_id' => 73, 'is_user_defined' => 0]);

        $this->assertSame(0, (new UserDefinedItemConvertor())->beforeSave($item)->getData('is_user_defined'));
    }

    public function testLoadedItemIsNotChanged(): void
    {
        $item = new DataObject(['attribute_id' => 73, 'is_user_defined' => 0]);

        $this->assertSame(['attribute_id' => 73, 'is_user_defined' => 0], (new UserDefinedItemConvertor())->afterLoad($item)->getData());
    }
}
