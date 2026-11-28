<?php declare(strict_types=1);

namespace Yireo\EavAttributeManager\Test\Integration\Component;

use Laminas\Http\Header\GenericHeader;
use Laminas\Http\Headers;
use Loki\Components\Util\Security\AjaxSignature;
use Magento\Eav\Model\ResourceModel\Entity\Attribute\CollectionFactory as AttributeCollectionFactory;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;
use Yireo\EavAttributeManager\Test\Integration\FixtureTrait\CreateEavAttribute;

#[DbIsolation(true)]
#[AppIsolation(true)]
#[AppArea('adminhtml')]
final class FormActionsTest extends AbstractBackendController
{
    use CreateEavAttribute;

    private const FORM_BLOCK = 'yireo.eav-attribute-manager.form';

    protected $uri = 'backend/loki_components/index/html';

    public function testAclHasAccess(): void
    {
        $this->markTestSkipped('Access is covered by the controller tests');
    }

    public function testAclNoAccess(): void
    {
        $this->markTestSkipped('Access is covered by the controller tests');
    }

    public function testSystemAttributeCanNotBeRenamed(): void
    {
        $sku = $this->getSkuAttribute();
        $attributeId = (int)$sku->getId();

        $this->dispatchFormAction($attributeId, [
            'actions' => ['save'],
            'item' => array_merge($this->getItemData($sku), ['attribute_code' => 'sku_renamed']),
        ]);

        $this->assertSame('sku', $this->loadEavAttribute($attributeId)->getAttributeCode());
    }

    public function testLabelOfSystemAttributeCanBeChanged(): void
    {
        $sku = $this->getSkuAttribute();
        $attributeId = (int)$sku->getId();

        $this->dispatchFormAction($attributeId, [
            'actions' => ['save'],
            'item' => array_merge($this->getItemData($sku), ['frontend_label' => 'Article number', 'is_user_defined' => false]),
        ]);

        $attribute = $this->loadEavAttribute($attributeId);
        $this->assertSame('Article number', $attribute->getFrontendLabel());
        $this->assertSame('sku', $attribute->getAttributeCode());
    }

    public function testSystemAttributeCanNotBeDeleted(): void
    {
        $attributeId = (int)$this->getSkuAttribute()->getId();

        $this->dispatchFormAction($attributeId, ['actions' => ['delete'], 'item' => ['attribute_id' => $attributeId]]);

        $this->assertSame($attributeId, (int)$this->loadEavAttribute($attributeId)->getId());
    }

    public function testUserDefinedAttributeCanBeDeleted(): void
    {
        $attributeId = (int)$this->createEavAttribute()->getId();

        $this->dispatchFormAction($attributeId, ['actions' => ['delete'], 'item' => ['attribute_id' => $attributeId]]);

        $this->assertNull($this->loadEavAttribute($attributeId)->getId());
    }

    public function testInvalidBackendModelIsNotSaved(): void
    {
        $attribute = $this->createEavAttribute();
        $attributeId = (int)$attribute->getId();

        $this->dispatchFormAction($attributeId, [
            'actions' => ['save'],
            'item' => array_merge($this->getItemData($attribute), ['backend_model' => 'Magento\\Framework\\DataObject']),
        ]);

        $this->assertEmpty($this->loadEavAttribute($attributeId)->getBackendModel());
    }

    public function testNewAttributeIsAlwaysUserDefined(): void
    {
        $attribute = $this->createEavAttribute();
        $attributeCode = 'yireo_new_'.substr(uniqid(), -8);

        $this->dispatchFormAction(0, [
            'actions' => ['save'],
            'item' => [
                'entity_type_id' => $attribute->getEntityTypeId(),
                'attribute_code' => $attributeCode,
                'backend_type' => 'varchar',
                'frontend_input' => 'text',
                'is_user_defined' => false,
            ],
        ]);

        $collection = $this->_objectManager->get(AttributeCollectionFactory::class)->create();
        $collection->addFieldToFilter('attribute_code', $attributeCode);
        $this->assertCount(1, $collection, 'New attribute was not saved');
        $this->assertSame(1, (int)$collection->getFirstItem()->getIsUserDefined());
    }

    public function testDuplicateActionCreatesNoCopy(): void
    {
        $attribute = $this->createEavAttribute();
        $attributeId = (int)$attribute->getId();

        $this->dispatchFormAction($attributeId, ['actions' => ['duplicate'], 'item' => ['attribute_id' => $attributeId]]);

        $collection = $this->_objectManager->get(AttributeCollectionFactory::class)->create();
        $collection->addFieldToFilter('attribute_code', $attribute->getAttributeCode());
        $this->assertCount(1, $collection);
    }

    private function getItemData(\Magento\Eav\Model\Entity\Attribute $attribute): array
    {
        return array_intersect_key($attribute->getData(), array_flip([
            'attribute_id',
            'entity_type_id',
            'attribute_code',
            'backend_type',
            'backend_table',
            'frontend_input',
            'frontend_label',
            'is_required',
            'is_user_defined',
            'is_unique',
        ]));
    }

    private function dispatchFormAction(int $attributeId, array $update): void
    {
        $payload = [
            'targets' => [],
            'handles' => ['default', 'yireo_eav_attribute_manager_form'],
            'pageHandles' => [],
            'updates' => [['blockName' => self::FORM_BLOCK, 'update' => $update]],
            'request' => ['params' => $attributeId > 0 ? ['id' => $attributeId] : []],
        ];

        $payload['signature'] = $this->_objectManager->get(AjaxSignature::class)->sign([
            'handles' => $payload['handles'],
            'pageHandles' => $payload['pageHandles'],
            'request' => $payload['request'],
        ]);

        $headers = new Headers();
        $headers->addHeader(GenericHeader::fromString('X-Alpine-Request: 1'));

        /** @var HttpRequest $request */
        $request = $this->getRequest();
        $request->setHeaders($headers);
        $request->setMethod(HttpRequest::METHOD_POST);
        $request->setContent((string)json_encode($payload));

        $this->dispatch($this->uri);
    }
}
