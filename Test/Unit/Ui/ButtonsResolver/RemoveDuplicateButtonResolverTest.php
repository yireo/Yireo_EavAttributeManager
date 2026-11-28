<?php declare(strict_types=1);

namespace Yireo\EavAttributeManager\Test\Unit\Ui\ButtonsResolver;

use Loki\AdminComponents\Component\Form\FormRepository;
use Loki\AdminComponents\Component\Form\FormViewModel;
use Loki\AdminComponents\Ui\Button\Button;
use Magento\Framework\View\Element\AbstractBlock;
use PHPUnit\Framework\TestCase;
use Yireo\EavAttributeManager\Ui\ButtonsResolver\RemoveDuplicateButtonResolver;

class RemoveDuplicateButtonResolverTest extends TestCase
{
    public function testDuplicateButtonIsRemovedFromAttributeForm(): void
    {
        $buttons = (new RemoveDuplicateButtonResolver())->resolve(
            $this->getRepository('yireo.eav-attribute-manager.form'),
            $this->getButtons()
        );

        $this->assertSame(['close', 'delete', 'saveAndContinue', 'saveAndClose'], $this->getButtonIds($buttons));
    }

    public function testButtonsOfOtherFormsAreKept(): void
    {
        $buttons = (new RemoveDuplicateButtonResolver())->resolve(
            $this->getRepository('other.form'),
            $this->getButtons()
        );

        $this->assertSame(
            ['close', 'delete', 'saveAndContinue', 'saveAndDuplicate', 'saveAndClose'],
            $this->getButtonIds($buttons)
        );
    }

    private function getRepository(string $blockName): FormRepository
    {
        $block = $this->createStub(AbstractBlock::class);
        $block->method('getNameInLayout')->willReturn($blockName);

        $viewModel = $this->createStub(FormViewModel::class);
        $viewModel->method('getBlock')->willReturn($block);

        $repository = $this->createStub(FormRepository::class);
        $repository->method('getViewModel')->willReturn($viewModel);

        return $repository;
    }

    private function getButtons(): array
    {
        $buttons = [];
        foreach (['close', 'delete', 'saveAndContinue', 'saveAndDuplicate', 'saveAndClose'] as $id) {
            $buttons[] = new Button($id, $id.'Action', $id);
        }

        return $buttons;
    }

    private function getButtonIds(array $buttons): array
    {
        return array_values(array_map(fn (Button $button) => $button->getId(), $buttons));
    }
}
