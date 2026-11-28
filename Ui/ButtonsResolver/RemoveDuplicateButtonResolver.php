<?php
declare(strict_types=1);

namespace Yireo\EavAttributeManager\Ui\ButtonsResolver;

use Loki\AdminComponents\Ui\Button\ButtonInterface;
use Loki\AdminComponents\Ui\Button\ButtonsResolver\ButtonsResolverInterface;
use Loki\Components\Component\ComponentRepository;

class RemoveDuplicateButtonResolver implements ButtonsResolverInterface
{
    public const BLOCK_NAME = 'yireo.eav-attribute-manager.form';

    public const BUTTON_ID = 'saveAndDuplicate';

    public function resolve(ComponentRepository $repository, array $buttons = []): array
    {
        $block = $repository->getViewModel()->getBlock();
        if (null === $block || $block->getNameInLayout() !== self::BLOCK_NAME) {
            return $buttons;
        }

        return array_filter(
            $buttons,
            fn ($button) => false === $button instanceof ButtonInterface || $button->getId() !== self::BUTTON_ID
        );
    }
}
