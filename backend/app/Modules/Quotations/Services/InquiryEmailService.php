<?php

namespace App\Modules\Quotations\Services;

use App\Exceptions\ApiException;
use App\Libraries\Cast;
use App\Libraries\FileStore;
use App\Libraries\ImageCleaner;
use App\Libraries\Messaging\EmailMessage;
use App\Libraries\Money;
use App\Modules\Attachments\Enums\AttachedTo;
use App\Modules\Attachments\Services\AttachmentService;
use App\Modules\Customers\Services\AddressService;
use App\Modules\Customers\Services\CustomerProfileService;
use App\Modules\Products\DTO\ProductData;
use App\Modules\Products\Services\ProductService;
use App\Modules\Quotations\DTO\InquiryData;
use App\Modules\Quotations\Models\InquiryModel;
use App\Modules\Users\Services\AccountService;
use Config\Storefront;
use DateTimeImmutable;
use DateTimeZone;

/** Compose les e-mails d'une nouvelle demande, pour l'équipe et pour le client, avec le détail de chaque produit. */
final class InquiryEmailService
{
    /** Au-delà, Gmail coupe le message : les produits suivants sont listés sans leur fiche. */
    private const MAX_DETAILED = 10;

    private const THUMBNAIL = 192;

    public function __construct(
        private readonly InquiryModel $inquiries,
        private readonly ProductService $products,
        private readonly AccountService $accounts,
        private readonly CustomerProfileService $companies,
        private readonly AddressService $addresses,
        private readonly AttachmentService $files,
        private readonly Storefront $site,
    ) {
    }

    public static function create(): self
    {
        return new self(
            model(InquiryModel::class),
            ProductService::create(),
            AccountService::create(),
            CustomerProfileService::create(),
            AddressService::create(),
            AttachmentService::create(),
            config(Storefront::class),
        );
    }

    /** Pour l'équipe */
    public function submitted(int $id): EmailMessage
    {
        return $this->compose($id, false);
    }

    /** Pour le client */
    public function received(int $id): EmailMessage
    {
        return $this->compose($id, true);
    }

    private function compose(int $id, bool $forCustomer): EmailMessage
    {
        $inquiry    = $this->inquiries->findInquiry($id) ?? throw ApiException::notFound('Demande introuvable.');
        $customerId = (int) $inquiry['customer_id'];
        $customer   = $this->accounts->profile($customerId);
        $items      = array_map($this->item(...), $this->inquiries->items($id));
        $priced     = array_filter(array_column($items, 'line_total'), static fn (?string $total): bool => $total !== null);
        $images     = ['logo.png' => (string) file_get_contents(APPPATH . 'Views/emails/logo.png')];

        foreach ($items as $index => $item) {
            $items[$index]['image'] = $index < self::MAX_DETAILED ? $this->picture($item, $images) : null;
        }

        $data = [
            'forCustomer'  => $forCustomer,
            'number'       => $inquiry['inquiry_number'],
            'title'        => $inquiry['title'],
            'message'      => $inquiry['message'],
            'currency'     => $inquiry['preferred_currency'],
            'submittedAt'  => (new DateTimeImmutable($inquiry['submitted_at'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Africa/Kinshasa'))->format('d/m/Y à H:i'),
            'customer'     => $customer,
            'customerName' => (string) Cast::name($customer['first_name'], $customer['last_name']),
            'company'      => $this->companies->company($customerId),
            'address'      => $this->addresses->recorded(Cast::int($inquiry['destination_address_id'])),
            'items'        => $items,
            'detailed'     => self::MAX_DETAILED,
            'units'        => array_sum(array_column($items, 'quantity')),
            'total'        => $priced === [] ? null : Money::add(...array_values($priced)),
            'unpriced'     => count($items) - count($priced),
            'files'        => array_column($this->files->forCustomer(AttachedTo::Inquiry, $id), 'name'),
            'url'          => $this->site->url(($forCustomer ? '/compte' : '/admin') . "/demandes/{$id}"),
        ];

        return new EmailMessage(
            $forCustomer ? "Votre demande de devis {$data['number']} est bien reçue" : "Nouvelle demande de devis {$data['number']} : {$data['customerName']}",
            view('emails/inquiry_submitted', $data, ['debug' => false, 'saveData' => false]),
            trim(view('emails/inquiry_submitted_text', $data, ['debug' => false, 'saveData' => false])),
            $images,
        );
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed> Ce que le client a demandé, puis la fiche du catalogue si le produit en vient
     */
    private function item(array $row): array
    {
        $item     = InquiryData::item($row);
        $product  = $item['product_id'] === null ? null : $this->products->sheet($item['product_id']);
        $variants = $product['variants'] ?? [];
        $variant  = array_values(array_filter($variants, static fn (array $v): bool => $v['id'] === $item['variant_id']))[0] ?? null;
        $price    = $variant === null ? null : self::unitPrice($variant, $item['quantity']);

        return $item + [
            'product'     => $product,
            'variant'     => $variant,
            'product_url' => $product !== null && $product['available'] ? $this->site->url('/produits/' . rawurlencode($product['slug'])) : null,
            'unit_price'  => $price,
            'line_total'  => $price === null ? null : Money::mul($price, $item['quantity']),
            'currency'    => $variant['currency_code'] ?? ProductData::CURRENCY,
            'weight'      => ($variant['weight_kg'] ?? null) === null ? null : bcmul($variant['weight_kg'], (string) $item['quantity'], 3),
        ];
    }

    /**
     * Prix indicatif du palier atteint par cette quantité.
     *
     * @param array<string, mixed> $variant
     */
    private static function unitPrice(array $variant, int $quantity): ?string
    {
        $price = $variant['indicative_price'];

        // Les paliers sont rangés par quantité croissante.
        foreach ($price === null ? [] : $variant['price_tiers'] as $tier) {
            if ($tier['min_quantity'] <= $quantity) {
                $price = $tier['unit_price'];
            }
        }

        return $price;
    }

    /**
     * @param array<string, mixed>  $item
     * @param array<string, string> $images Reçoit la vignette à joindre
     */
    private function picture(array $item, array &$images): ?string
    {
        if ($item['image_url'] === null) {
            return null;
        }

        $path = FileStore::publicImagePath($item['image_url']);

        if ($path === null) {
            return preg_match('#^https?://#', $item['image_url']) === 1 ? $item['image_url'] : $this->site->url($item['image_url']);
        }

        $name = "produit-{$item['product_id']}.jpg";
        $images[$name] ??= ImageCleaner::thumbnail($path, self::THUMBNAIL);

        if ($images[$name] === null) {
            unset($images[$name]);

            return null;
        }

        return "cid:{$name}";
    }
}
