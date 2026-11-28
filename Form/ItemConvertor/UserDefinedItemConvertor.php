<?php
declare(strict_types=1);

namespace Yireo\EavAttributeManager\Form\ItemConvertor;

use Loki\AdminComponents\Form\Item\ItemConvertorInterface;
use Magento\Framework\DataObject;

class UserDefinedItemConvertor implements ItemConvertorInterface
{
    public function afterLoad(DataObject $item): DataObject
    {
        return $item;
    }

    public function beforeSave(DataObject $item): DataObject
    {
        if ((int)$item->getData('attribute_id') < 1) {
            $item->setData('is_user_defined', 1);
        }

        return $item;
    }
}
