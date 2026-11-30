<?php declare(strict_types=1);

namespace Yireo\EavAttributeManager\Test\Integration\Controller\Adminhtml\Index;

use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

#[DbIsolation(true)]
#[AppIsolation(true)]
#[AppArea('adminhtml')]
final class GridTest extends AbstractBackendController
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->resource = 'Yireo_EavAttributeManager::grid';
        $this->uri = 'backend/yireo_eav_attribute_manager/index/grid';
    }

    public function testGridPageRenders(): void
    {
        $this->dispatch($this->uri);

        $this->assertSame(200, $this->getHttpResponse()->getHttpResponseCode());

        $body = (string)$this->getHttpResponse()->getBody();
        $this->assertStringContainsString('Yireo EAV Attribute Manager', $body);
        $this->assertStringContainsString('Add EAV Attribute', $body);
        $this->assertStringContainsString('data-role="grid"', $body);
        $this->assertMatchesRegularExpression('#<code>\s*[a-z_]+\s*</code>#', $body, 'Entity type code cell not rendered');
    }

    private function getHttpResponse(): HttpResponse
    {
        $response = $this->getResponse();
        $this->assertInstanceOf(HttpResponse::class, $response);

        return $response;
    }
}
