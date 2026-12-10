<?php declare(strict_types=1);

namespace Yireo\EavAttributeManager\Test\Integration\Template;

use Magento\Eav\Model\Entity\Attribute\Backend\DefaultBackend;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Fixture\AppArea;
use PHPUnit\Framework\TestCase;

#[AppArea('adminhtml')]
final class GridCellTemplatesTest extends TestCase
{
    public function testExistingClassIsShownWithoutHighlight(): void
    {
        $html = $this->renderClassname(DefaultBackend::class);

        $this->assertStringContainsString('<code style="background-color: ">', $html);
        $this->assertStringContainsString('DefaultBackend', $html);
    }

    public function testMissingClassIsHighlighted(): void
    {
        $html = $this->renderClassname('Yireo\\EavAttributeManager\\DoesNotExist');

        $this->assertStringContainsString('#ffdad6', $html);
    }

    public function testValueIsEscaped(): void
    {
        $html = $this->renderClassname('<script>alert(1)</script>');

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function testEmptyValueRendersNothing(): void
    {
        $this->assertSame('', trim($this->renderClassname(''), " \f\n\r\t\v\x00"));
    }

    private function renderClassname(string $value): string
    {
        $block = ObjectManager::getInstance()->get(LayoutInterface::class)->createBlock(Template::class, '', [
            'data' => [
                'template' => 'Yireo_EavAttributeManager::grid/cell/classname.phtml',
                'value' => $value,
            ],
        ]);

        return $block->toHtml();
    }
}
