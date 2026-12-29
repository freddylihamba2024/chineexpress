<?php

namespace App\Modules\Logistics\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Modules\Logistics\Services\FreightService;
use App\Modules\Logistics\Services\ShippingPartnerService;
use App\Modules\Logistics\Validation\LogisticsRules;
use App\OpenApi\Body;
use App\OpenApi\Reply;
use App\OpenApi\Shape;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

/** Calculateur public et transporteurs. */
#[Shape('FreightOption', [
    'transport_mode' => 'string', 'destination' => 'string', 'goods_category' => 'string', 'price' => 'money', 'currency_code' => 'string', 'days_min' => 'int', 'days_max' => 'int',
])]
#[Shape('FreightRate', [
    'transport_mode' => 'string', 'destination' => 'string', 'goods_category' => 'string', 'unit' => 'string', 'unit_price' => 'money', 'minimum_price' => 'money',
    'days_min' => 'int', 'days_max' => 'int',
])]
final class FreightController extends ApiController
{
    #[OA\Get(path: '/freight/rates', operationId: 'freightRates', summary: 'Tarifs indicatifs du fret', tags: ['Logistique'])]
    #[Reply('FreightRate[]')]
    public function rates(): ResponseInterface
    {
        return $this->respond(FreightService::create()->rates());
    }

    #[OA\Post(path: '/freight/estimate', operationId: 'estimateFreight', summary: 'Estimer le prix du transport', tags: ['Logistique'])]
    #[Body(LogisticsRules::ESTIMATE)]
    #[Reply('FreightOption[]')]
    public function estimate(): ResponseInterface
    {
        return $this->respond(FreightService::create()->estimate($this->validated(LogisticsRules::ESTIMATE)));
    }

    #[OA\Get(path: '/admin/shipping-partners', operationId: 'listShippingPartners', summary: 'Transporteurs', tags: ['Logistique'])]
    #[OA\QueryParameter(name: 'active', description: '1 : transporteurs actifs seulement', schema: new OA\Schema(type: 'integer', enum: [0, 1]))]
    #[Reply('ShippingPartner[]')]
    public function partners(): ResponseInterface
    {
        return $this->respond(ShippingPartnerService::create()->all($this->queryString('active') === '1'));
    }

    #[OA\Post(path: '/admin/shipping-partners', operationId: 'addShippingPartner', summary: 'Ajouter un transporteur', tags: ['Logistique'])]
    #[Body(LogisticsRules::SHIPPING_PARTNER)]
    #[Reply('ShippingPartner', 201)]
    public function addPartner(): ResponseInterface
    {
        return $this->respond(ShippingPartnerService::create()->add($this->validated(LogisticsRules::SHIPPING_PARTNER)), 201);
    }

    #[OA\Put(path: '/admin/shipping-partners/{id}', operationId: 'updateShippingPartner', summary: 'Modifier ou désactiver un transporteur', tags: ['Logistique'])]
    #[Body(LogisticsRules::SHIPPING_PARTNER)]
    #[Reply('ShippingPartner')]
    public function updatePartner(string $id): ResponseInterface
    {
        return $this->respond(ShippingPartnerService::create()->update((int) $id, $this->validated(LogisticsRules::SHIPPING_PARTNER)));
    }
}
