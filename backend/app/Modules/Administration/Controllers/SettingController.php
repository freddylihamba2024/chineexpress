<?php

namespace App\Modules\Administration\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Exceptions\ApiException;
use App\Libraries\Cast;
use App\Libraries\Money;
use App\Modules\Administration\Enums\Setting;
use App\Modules\Administration\Services\ExchangeRateService;
use App\Modules\Administration\Services\SettingService;
use App\Modules\Administration\Validation\AdministrationRules;
use App\OpenApi\Body;
use App\OpenApi\Reply;
use App\OpenApi\Shape;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

#[OA\Schema(schema: 'Setting', required: ['key', 'description', 'value', 'updated_at'], properties: [
    new OA\Property(property: 'key', type: 'string'),
    new OA\Property(property: 'description', type: 'string'),
    new OA\Property(property: 'value', description: 'Forme propre à chaque clé'),
    new OA\Property(property: 'updated_at', type: 'string', nullable: true),
], type: 'object')]
#[Shape('ExchangeRateEntry', ['id' => 'int', 'base_currency' => 'string', 'quote_currency' => 'string', 'rate' => 'string', 'effective_at' => 'datetime', 'source' => 'string?', 'created_by' => 'string?', 'created_at' => 'datetime'])]
final class SettingController extends ApiController
{
    #[OA\Get(path: '/admin/settings', operationId: 'listSettings', summary: "Paramètres de l'application", tags: ['Paramètres'])]
    #[Reply('Setting[]')]
    public function index(): ResponseInterface
    {
        return $this->respond(SettingService::create()->all());
    }

    #[OA\Put(path: '/admin/settings/contact', operationId: 'setCompanyContact', summary: "Coordonnées de l'entreprise", tags: ['Paramètres'])]
    #[Body(AdministrationRules::CONTACT)]
    #[Reply('Setting[]')]
    public function contact(): ResponseInterface
    {
        return $this->change(Setting::CompanyContact, $this->validated(AdministrationRules::CONTACT));
    }

    #[OA\Put(path: '/admin/settings/legal', operationId: 'setCompanyLegal', summary: "Mentions légales des devis, factures et reçus", tags: ['Paramètres'])]
    #[Body(AdministrationRules::LEGAL)]
    #[Reply('Setting[]')]
    public function legal(): ResponseInterface
    {
        return $this->change(Setting::CompanyLegal, $this->validated(AdministrationRules::LEGAL));
    }

    #[OA\Put(path: '/admin/settings/payment-instructions', operationId: 'setPaymentInstructions', summary: 'Où envoyer les paiements', tags: ['Paramètres'])]
    #[Body(lists: ['instructions?' => AdministrationRules::PAYMENT_INSTRUCTION])]
    #[Reply('Setting[]')]
    public function paymentInstructions(): ResponseInterface
    {
        return $this->change(Setting::PaymentInstructions, $this->validated([], ['instructions?' => AdministrationRules::PAYMENT_INSTRUCTION])['instructions']);
    }

    #[OA\Put(path: '/admin/settings/deposit', operationId: 'setDeposit', summary: "Acompte minimum avant l'achat en Chine", tags: ['Paramètres'])]
    #[Body(AdministrationRules::DEPOSIT)]
    #[Reply('Setting[]')]
    public function deposit(): ResponseInterface
    {
        $data = $this->validated(AdministrationRules::DEPOSIT);

        return $this->change(Setting::Deposit, ['enabled' => (bool) $data['enabled'], 'percent' => (int) $data['percent'], 'message' => Cast::text($data['message'])]);
    }

    #[OA\Put(path: '/admin/settings/quote-validity', operationId: 'setQuoteValidity', summary: "Durée de validité d'un devis", tags: ['Paramètres'])]
    #[Body(AdministrationRules::VALIDITY_DAYS)]
    #[Reply('Setting[]')]
    public function quoteValidity(): ResponseInterface
    {
        return $this->change(Setting::QuoteValidityDays, (int) $this->validated(AdministrationRules::VALIDITY_DAYS)['days']);
    }

    #[OA\Put(path: '/admin/settings/service-fee', operationId: 'setServiceFee', summary: 'Frais de service prévus dans un devis', tags: ['Paramètres'])]
    #[Body(AdministrationRules::SERVICE_FEE)]
    #[Reply('Setting[]')]
    public function serviceFee(): ResponseInterface
    {
        return $this->change(Setting::ServiceFee, array_map(strval(...), $this->validated(AdministrationRules::SERVICE_FEE)));
    }

    #[OA\Put(path: '/admin/settings/order-minimum', operationId: 'setOrderMinimum', summary: 'Montant minimum de marchandise par commande ; 0 : aucun', tags: ['Paramètres'])]
    #[Body(AdministrationRules::ORDER_MINIMUM)]
    #[Reply('Setting[]')]
    public function orderMinimum(): ResponseInterface
    {
        return $this->change(Setting::OrderMinimum, Money::of($this->validated(AdministrationRules::ORDER_MINIMUM)['amount']));
    }

    #[OA\Put(path: '/admin/settings/transport-payment', operationId: 'setTransportPayment', summary: 'Exiger ou non le paiement du transport avant la remise', tags: ['Paramètres'])]
    #[Body(AdministrationRules::TRANSPORT_FIRST)]
    #[Reply('Setting[]')]
    public function transportPayment(): ResponseInterface
    {
        return $this->change(Setting::TransportPaidBeforeHandover, (bool) $this->validated(AdministrationRules::TRANSPORT_FIRST)['required']);
    }

    #[OA\Put(path: '/admin/settings/freight-rates', operationId: 'setFreightRates', summary: 'Tarifs du calculateur de fret', tags: ['Paramètres'])]
    #[Body(lists: ['rates?' => AdministrationRules::FREIGHT_RATE])]
    #[Reply('Setting[]')]
    public function freightRates(): ResponseInterface
    {
        $rates = $this->validated([], ['rates?' => AdministrationRules::FREIGHT_RATE])['rates'];

        foreach ($rates as $index => $rate) {
            if ((int) $rate['days_max'] < (int) $rate['days_min']) {
                throw ApiException::validation(["rates.{$index}.days_max" => 'Le délai maximum doit être supérieur au délai minimum.']);
            }

            $rates[$index] = [
                'unit_price'    => Money::of($rate['unit_price']),
                'minimum_price' => Money::of($rate['minimum_price']),
                'days_min'      => (int) $rate['days_min'],
                'days_max'      => (int) $rate['days_max'],
            ] + $rate;
        }

        return $this->change(Setting::FreightRates, $rates);
    }

    #[OA\Put(path: '/admin/settings/import-pricing', operationId: 'setImportPricing', summary: 'Marges, arrondi des prix proposés et suivi du taux du jour', tags: ['Paramètres'])]
    #[Body(AdministrationRules::IMPORT_PRICING, ['categories?' => AdministrationRules::CATEGORY_MARGIN])]
    #[Reply('Setting[]')]
    public function importPricing(): ResponseInterface
    {
        $data = $this->validated(AdministrationRules::IMPORT_PRICING, ['categories?' => AdministrationRules::CATEGORY_MARGIN]);
        // Une seule marge par catégorie : la dernière envoyée.
        $margins = array_column($data['categories'], 'margin_percent', 'category_id');

        return $this->change(Setting::ImportPricing, [
            'margin_percent' => (string) $data['margin_percent'],
            'rounding'       => $data['rounding'],
            'auto_rate'      => (bool) $data['auto_rate'],
            'categories'     => array_map(static fn (int $id, mixed $margin): array => ['category_id' => $id, 'margin_percent' => (string) $margin], array_keys($margins), $margins),
        ]);
    }

    #[OA\Get(path: '/admin/exchange-rates', operationId: 'listExchangeRates', summary: 'Historique des taux', tags: ['Paramètres'])]
    #[OA\QueryParameter(name: 'currency', schema: new OA\Schema(type: 'string', enum: ['CDF', 'CNY']))]
    #[Reply('ExchangeRateEntry', page: true)]
    public function exchangeRates(): ResponseInterface
    {
        ['page' => $page, 'per_page' => $perPage] = $this->pagination();

        return $this->respondPage(ExchangeRateService::create()->history($this->queryString('currency'), $page, $perPage));
    }

    #[OA\Post(path: '/admin/exchange-rates', operationId: 'addExchangeRate', summary: 'Enregistrer un nouveau taux', tags: ['Paramètres'])]
    #[Body(AdministrationRules::EXCHANGE_RATE)]
    #[Reply('ExchangeRate[]', 201)]
    public function addExchangeRate(): ResponseInterface
    {
        ExchangeRateService::create()->record($this->validated(AdministrationRules::EXCHANGE_RATE), $this->user()->id);

        return $this->respond(ExchangeRateService::create()->current(), 201);
    }

    #[OA\Post(path: '/admin/exchange-rates/refresh', operationId: 'refreshYuanRate', summary: 'Prendre le taux du yuan du jour', tags: ['Paramètres'])]
    #[Reply('ExchangeRate[]')]
    public function refreshYuan(): ResponseInterface
    {
        ExchangeRateService::create()->refreshYuan();

        return $this->respond(ExchangeRateService::create()->current());
    }

    private function change(Setting $setting, mixed $value): ResponseInterface
    {
        SettingService::create()->change($setting, $value);

        return $this->index();
    }
}
