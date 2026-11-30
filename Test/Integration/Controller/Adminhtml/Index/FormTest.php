<?php declare(strict_types=1);

namespace Yireo\EavAttributeManager\Test\Integration\Controller\Adminhtml\Index;

use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;
use Yireo\EavAttributeManager\Test\Integration\FixtureTrait\CreateEavAttribute;

#[DbIsolation(true)]
#[AppIsolation(true)]
#[AppArea('adminhtml')]
final class FormTest extends AbstractBackendController
{
    use CreateEavAttribute;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resource = 'Yireo_EavAttributeManager::save';
        $this->uri = 'backend/yireo_eav_attribute_manager/index/form';
    }

    public function testNewFormRenders(): void
    {
        $this->dispatch($this->uri);

        $this->assertSame(200, $this->getHttpResponse()->getHttpResponseCode());

        $body = (string)$this->getHttpResponse()->getBody();
        $this->assertStringContainsString('Yireo EAV Attribute Manager', $body);
        $this->assertStringContainsString('data-name="attribute_code"', $body);
        $this->assertStringContainsString($this->button('saveAndCloseAction'), $body);
        $this->assertStringNotContainsString($this->button('saveAndDuplicateAction'), $body);
    }

    public function testEditFormOfSkuRendersWithoutDuplicateButton(): void
    {
        $this->dispatch($this->uri.'/id/'.$this->getSkuAttribute()->getId());

        $this->assertSame(200, $this->getHttpResponse()->getHttpResponseCode());

        $body = (string)$this->getHttpResponse()->getBody();
        $this->assertStringContainsString('sku', $body);
        $this->assertStringContainsString($this->button('saveAndContinueAction'), $body);
        $this->assertStringContainsString($this->button('deleteAction'), $body);
        $this->assertStringNotContainsString($this->button('saveAndDuplicateAction'), $body);

        foreach (['static', 'varchar', 'int', 'text', 'datetime', 'decimal'] as $backendType) {
            $this->assertStringContainsString('value="'.$backendType.'"', $body, $backendType);
        }
    }

    private function button(string $method): string
    {
        return '@click.prevent="'.$method.'"';
    }

    private function getHttpResponse(): HttpResponse
    {
        $response = $this->getResponse();
        $this->assertInstanceOf(HttpResponse::class, $response);

        return $response;
    }
}
