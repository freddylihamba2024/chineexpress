<?php

namespace App\Modules\Documents\Services;

use App\Exceptions\ApiException;
use App\Libraries\Dates;
use App\Libraries\Money;
use App\Libraries\Pdf;
use App\Modules\Administration\Enums\Setting;
use App\Modules\Administration\Services\SettingService;
use App\Modules\Customers\Services\CustomerProfileService;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Payments\Enums\PaymentPurpose;
use App\Modules\Payments\Enums\PaymentState;
use App\Modules\Quotations\Enums\QuoteStatus;
use App\Modules\Users\Services\AccountService;

/**
 * Devis, facture et reçu en PDF, composés à chaque téléchargement.
 * Les dossiers arrivent des services de chaque module, droits déjà vérifiés. Le client lit ces documents :
 * chaque champ est choisi ici un à un, jamais un coût, un fournisseur ou une note interne.
 */
final class DocumentService
{
    public function __construct(
        private readonly SettingService $settings,
        private readonly AccountService $accounts,
        private readonly CustomerProfileService $profiles,
    ) {
    }

    public static function create(): self
    {
        return new self(SettingService::create(), AccountService::create(), CustomerProfileService::create());
    }

    /** @param array<string, mixed> $quote */
    public function quote(array $quote, int $customerId): string
    {
        return Pdf::render($this->quoteHtml($quote, $customerId));
    }

    /** @param array<string, mixed> $order */
    public function invoice(array $order, int $customerId): string
    {
        return Pdf::render($this->invoiceHtml($order, $customerId));
    }

    /** @param array<string, mixed> $payment */
    public function receipt(array $payment, int $customerId): string
    {
        return Pdf::render($this->receiptHtml($payment, $customerId));
    }

    /** @param array<string, mixed> $quote */
    public function quoteHtml(array $quote, int $customerId): string
    {
        $status = QuoteStatus::from($quote['status']);

        // Un brouillon remis au client contournerait le contrôle des réductions fait à l'envoi.
        if ($status === QuoteStatus::Draft) {
            throw ApiException::conflict("Envoyez d'abord ce devis : un brouillon n'a pas de PDF.");
        }

        $currency = $quote['currency_code'];

        return $this->html([
            'title'  => 'Devis',
            'number' => $quote['quote_number'],
            'stamp'  => match ($status) {
                QuoteStatus::Accepted  => ['Accepté', 'good'],
                QuoteStatus::Rejected  => ['Refusé', 'bad'],
                QuoteStatus::Expired   => ['Expiré', 'bad'],
                QuoteStatus::Withdrawn => ['Retiré', 'bad'],
                default                => null,
            },
            'facts' => [
                'Date'             => self::day($quote['sent_at']),
                "Valable jusqu'au" => $quote['valid_until'] === null ? null : Dates::inKinshasa($quote['valid_until']),
                'Demande'          => $quote['inquiry_number'],
                'Délai estimé'     => $quote['estimated_delay_days'] === null ? null : "{$quote['estimated_delay_days']} jours",
            ],
            'items'  => array_map(static fn (array $item): array => self::line($item['description'], $item, $currency), $quote['items']),
            'totals' => self::fees($quote),
            'total'  => ['Total à payer', self::amount($quote['total_amount'], $currency)],
            'aside'  => ['Transport international, payé à part' => [
                'Estimation' => $quote['shipping_estimate'] === null ? 'À estimer' : 'environ ' . self::amount($quote['shipping_estimate'], $currency),
            ]],
            'asideNote' => 'Montant fixé après la pesée ou la mesure de la marchandise.',
            'notes'     => ['Paiement' => $quote['payment_terms'], 'Conditions' => $quote['terms']],
        ], $customerId);
    }

    /** @param array<string, mixed> $order */
    public function invoiceHtml(array $order, int $customerId): string
    {
        if ($order['status'] === OrderStatus::Cancelled->value) {
            throw ApiException::conflict("Cette commande est annulée : elle n'a pas de facture.");
        }

        $currency    = $order['currency_code'];
        $owes        = Money::isPositive($order['amount_due']);
        $owesFreight = Money::isPositive($order['shipping_due']);
        $address     = $order['delivery_address'];

        return $this->html([
            'title'  => 'Facture',
            'number' => $order['order_number'],
            'stamp'  => match (true) {
                ! $owes                                 => ['Payée', 'good'],
                Money::isPositive($order['amount_paid']) => ['Payée en partie', 'wait'],
                default                                 => ['À payer', 'wait'],
            },
            'facts' => [
                'Date'         => self::day($order['created_at']),
                'Devis'        => $order['quote_number'],
                'Situation au' => Dates::inKinshasa(Dates::now()),
            ],
            'delivery' => $address === null ? [] : array_filter([
                $address['recipient_name'],
                $address['recipient_phone'],
                implode(', ', array_filter([$address['address_line1'], $address['address_line2'], $address['landmark']])),
                implode(', ', array_unique(array_filter([$address['city'], $address['province']]))),
            ]),
            'items'  => array_map(static fn (array $item): array => self::line($item['product_name'], $item, $currency), $order['items']),
            'totals' => self::fees($order),
            'total'  => ['Total', self::amount($order['total_amount'], $currency)],
            'after'  => ['Déjà payé' => self::amount($order['amount_paid'], $currency), 'Reste à payer' => self::amount($order['amount_due'], $currency)],
            'aside'  => ['Transport international, payé à part' => $order['shipping_amount'] === null ? ['Prix' => 'Fixé après la pesée'] : [
                'Prix'          => self::amount($order['shipping_amount'], $currency),
                'Déjà payé'     => self::amount($order['shipping_paid'], $currency),
                'Reste à payer' => self::amount($order['shipping_due'], $currency),
            ]],
            'accounts' => $owes || $owesFreight ? $this->settings->get(Setting::PaymentInstructions) : [],
        ], $customerId);
    }

    /** @param array<string, mixed> $payment */
    public function receiptHtml(array $payment, int $customerId): string
    {
        $refunded = Money::isPositive($payment['refunded_amount']);

        // Un reçu prouve que l'argent est arrivé : une simple déclaration n'y donne pas droit.
        if (! in_array(PaymentState::from($payment['status']), [PaymentState::Successful, PaymentState::Refunded], true)) {
            throw ApiException::conflict("Le reçu sera disponible quand l'équipe aura confirmé ce paiement.");
        }

        $currency = $payment['currency_code'];
        $foreign  = $payment['exchange_rate'] !== null && $payment['order_currency_amount'] !== null && $currency !== 'USD';

        return $this->html([
            'title'  => 'Reçu de paiement',
            'number' => $payment['payment_number'],
            'stamp'  => match (true) {
                $payment['status'] === PaymentState::Refunded->value => ['Remboursé', 'bad'],
                $refunded                                          => ['Remboursé en partie', 'wait'],
                default                                            => ['Paiement confirmé', 'good'],
            },
            'facts'  => ['Date' => self::day($payment['paid_at'] ?? $payment['created_at']), 'Commande' => $payment['order_number']],
            'amount' => self::amount($payment['amount'], $currency),
            'detail' => [
                'Pour'               => $payment['purpose'] === PaymentPurpose::Shipping->value ? 'Transport international' : 'Marchandise et frais',
                'Moyen de paiement'  => $payment['method'],
                'Référence'          => $payment['transaction_reference'],
                'Valeur en dollars'  => $foreign ? self::amount($payment['order_currency_amount'], 'USD') : null,
                'Taux appliqué'      => $foreign ? '1 USD = ' . self::amount($payment['exchange_rate'], $currency) : null,
                'Confirmé le'        => $payment['verified_at'] === null ? null : Dates::inKinshasa($payment['verified_at']),
                'Montant remboursé'  => $refunded ? self::amount($payment['refunded_amount'], $currency) : null,
            ],
        ], $customerId);
    }

    /** @param array<string, mixed> $document */
    private function html(array $document, int $customerId): string
    {
        $customer = $this->accounts->profile($customerId);
        $company  = $this->profiles->company($customerId);

        return view('pdf/document', $document + [
            'delivery' => [], 'items' => [], 'totals' => [], 'total' => null, 'after' => [], 'aside' => [], 'asideNote' => null,
            'notes'    => [], 'accounts' => [], 'amount' => null, 'detail' => [],
            'customer' => array_filter([
                $company['company_name'],
                trim("{$customer['first_name']} {$customer['last_name']}"),
                $customer['phone'],
                $customer['email'],
                $company['rccm_number'] ? "RCCM : {$company['rccm_number']}" : null,
                $company['tax_number'] ? "N° impôt : {$company['tax_number']}" : null,
            ]),
            'contact' => $this->settings->get(Setting::CompanyContact),
            'legal'   => $this->settings->get(Setting::CompanyLegal),
            'logo'    => 'data:image/png;base64,' . base64_encode((string) file_get_contents(APPPATH . 'Views/emails/logo.png')),
        ], ['debug' => false, 'saveData' => false]);
    }

    /**
     * @param array<string, mixed> $record
     *
     * @return array<string, string>
     */
    private static function fees(array $record): array
    {
        $fees = ['Marchandise' => $record['merchandise_subtotal'], 'Frais de service' => $record['service_fee']];

        if (Money::isPositive($record['other_fees'])) {
            $fees['Autres frais'] = $record['other_fees'];
        }

        return array_map(static fn (string $amount): string => self::amount($amount, $record['currency_code']), $fees);
    }

    /**
     * @param array<string, mixed> $item
     *
     * @return array{name: string, quantity: string, price: string, total: string}
     */
    private static function line(string $name, array $item, string $currency): array
    {
        return [
            'name'     => $name,
            'quantity' => number_format((int) $item['quantity'], 0, ',', "\u{00A0}"),
            'price'    => self::amount($item['unit_price'], $currency),
            'total'    => self::amount($item['line_total'], $currency),
        ];
    }

    private static function amount(string $amount, string $currency): string
    {
        return number_format((float) $amount, 2, ',', "\u{00A0}") . "\u{00A0}" . $currency;
    }

    private static function day(?string $sql): ?string
    {
        return $sql === null ? null : substr(Dates::inKinshasa($sql), 0, 10);
    }
}
