<?php

namespace App\Modules\Administration\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Libraries\Cast;
use App\Libraries\Money;
use App\Modules\Administration\Enums\Setting;
use App\Modules\Administration\Services\ExchangeRateService;
use App\Modules\Administration\Services\ReferenceService;
use App\Modules\Administration\Services\SettingService;
use App\Modules\Administration\Validation\AdministrationRules;
use App\OpenApi\Body;
use App\OpenApi\Reply;
use App\OpenApi\Shape;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

#[Shape('Reference', ['countries' => 'Country[]', 'currencies' => 'Currency[]', 'platforms' => 'Platform[]', 'payment_methods' => 'PaymentMethod[]'])]
#[Shape('Country', ['id' => 'int', 'iso2' => 'string', 'name' => 'string', 'phone_code' => 'string?'])]
#[Shape('Currency', ['code' => 'string', 'name' => 'string', 'symbol' => 'string?', 'decimal_places' => 'int'])]
#[Shape('Platform', ['id' => 'int', 'code' => 'string', 'name' => 'string', 'base_url' => 'string?'])]
#[Shape('PaymentMethod', ['id' => 'int', 'code' => 'string', 'name' => 'string'])]
#[Shape('Province', ['id' => 'int', 'name' => 'string'])]
#[Shape('City', ['id' => 'int', 'name' => 'string', 'province_id' => 'int?'])]
#[Shape('ExchangeRate', ['base_currency' => 'string', 'quote_currency' => 'string', 'rate' => 'string', 'effective_at' => 'datetime'])]
#[Shape('CompanyContact', ['phone' => 'string?', 'whatsapp' => 'string?', 'email' => 'string?', 'address' => 'string?'])]
#[Shape('OrderMinimum', ['amount' => 'money'])]
final class ReferenceController extends ApiController
{
    #[OA\Get(path: '/reference', operationId: 'getReference', summary: 'Pays, devises, plateformes et moyens de paiement', tags: ['Référentiels'])]
    #[Reply('Reference')]
    public function index(): ResponseInterface
    {
        return $this->respond(ReferenceService::create()->all());
    }

    #[OA\Get(path: '/reference/provinces', operationId: 'listProvinces', summary: "Provinces d'un pays, la RDC par défaut", tags: ['Référentiels'])]
    #[OA\QueryParameter(name: 'country_id', schema: new OA\Schema(type: 'integer'))]
    #[Reply('Province[]')]
    public function provinces(): ResponseInterface
    {
        return $this->respond(ReferenceService::create()->provinces($this->queryId('country_id')));
    }

    #[OA\Get(path: '/reference/cities', operationId: 'listCities', summary: "Villes d'un pays ou d'une province", tags: ['Référentiels'])]
    #[OA\QueryParameter(name: 'country_id', schema: new OA\Schema(type: 'integer'))]
    #[OA\QueryParameter(name: 'province_id', schema: new OA\Schema(type: 'integer'))]
    #[Reply('City[]')]
    public function cities(): ResponseInterface
    {
        return $this->respond(ReferenceService::create()->cities($this->queryId('country_id'), $this->queryId('province_id')));
    }

    #[OA\Get(path: '/reference/exchange-rates', operationId: 'getCurrentRates', summary: 'Taux du jour pour 1 USD', tags: ['Référentiels'])]
    #[Reply('ExchangeRate[]')]
    public function exchangeRates(): ResponseInterface
    {
        return $this->respond(ExchangeRateService::create()->current());
    }

    #[OA\Get(path: '/reference/contact', operationId: 'getCompanyContact', summary: "Coordonnées de l'entreprise", tags: ['Référentiels'])]
    #[Reply('CompanyContact')]
    public function contact(): ResponseInterface
    {
        return $this->respond(SettingService::create()->get(Setting::CompanyContact));
    }

    #[OA\Get(path: '/reference/order-minimum', operationId: 'getOrderMinimum', summary: 'Montant minimum de marchandise par commande, en USD ; 0 : aucun', tags: ['Référentiels'])]
    #[Reply('OrderMinimum')]
    public function orderMinimum(): ResponseInterface
    {
        return $this->respond(['amount' => Money::of(SettingService::create()->get(Setting::OrderMinimum))]);
    }

    #[OA\Post(path: '/admin/provinces', operationId: 'addProvince', summary: 'Ajouter une province', tags: ['Référentiels'])]
    #[Body(AdministrationRules::PROVINCE)]
    #[Reply]
    public function addProvince(): ResponseInterface
    {
        $data = $this->validated(AdministrationRules::PROVINCE);
        ReferenceService::create()->addProvince((int) $data['country_id'], $data['name']);

        return $this->noContent();
    }

    #[OA\Post(path: '/admin/cities', operationId: 'addCity', summary: 'Ajouter une ville', tags: ['Référentiels'])]
    #[Body(AdministrationRules::CITY)]
    #[Reply]
    public function addCity(): ResponseInterface
    {
        $data = $this->validated(AdministrationRules::CITY);
        ReferenceService::create()->addCity((int) $data['country_id'], Cast::int($data['province_id']), $data['name']);

        return $this->noContent();
    }
}
