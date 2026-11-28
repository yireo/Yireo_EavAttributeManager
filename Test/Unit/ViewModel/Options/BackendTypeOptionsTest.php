<?php declare(strict_types=1);

namespace Yireo\EavAttributeManager\Test\Unit\ViewModel\Options;

use Magento\Framework\Data\OptionSourceInterface;
use PHPUnit\Framework\TestCase;
use Yireo\EavAttributeManager\ViewModel\Options\BackendTypeOptions;

class BackendTypeOptionsTest extends TestCase
{
    public function testOptionsContainAllBackendTypes(): void
    {
        $options = (new BackendTypeOptions())->toOptionArray();

        $this->assertSame(
            ['static', 'varchar', 'int', 'text', 'datetime', 'decimal'],
            array_column($options, 'value')
        );

        foreach ($options as $option) {
            $this->assertSame($option['value'], (string)$option['label']);
        }
    }

    public function testIsOptionSource(): void
    {
        $this->assertInstanceOf(OptionSourceInterface::class, new BackendTypeOptions());
    }
}
