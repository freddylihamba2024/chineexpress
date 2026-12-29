<?php

namespace App\Modules\Payments\Services;

use App\Exceptions\ApiException;
use App\Libraries\Dates;
use App\Libraries\Messaging\EmailMessage;
use App\Modules\Documents\Services\DocumentService;
use App\Modules\Orders\Services\OrderService;
use App\Modules\Payments\DTO\PaymentData;
use App\Modules\Payments\Enums\PaymentPurpose;
use App\Modules\Payments\Models\PaymentModel;
use Config\Storefront;

/** Compose l'e-mail d'un paiement confirmé. */
final class PaymentEmailService
{
    public function __construct(private readonly PaymentModel $payments, private readonly Storefront $site)
    {
    }

    public static function create(): self
    {
        return new self(model(PaymentModel::class), config(Storefront::class));
    }

    /** Paiement confirmé, avec son reçu en PDF */
    public function receipt(int $id): EmailMessage
    {
        $row        = $this->payments->findPayment($id) ?? throw ApiException::notFound('Paiement introuvable.');
        $customerId = (int) $row['customer_id'];
        $payment    = PaymentData::row($row);
        $order      = OrderService::create()->detailsForCustomer($payment['order_id'], $customerId);
        $isShipping = $payment['purpose'] === PaymentPurpose::Shipping->value;

        $data = [
            'payment'   => $payment,
            'firstName' => $row['first_name'],
            'purpose'   => $isShipping ? 'Transport international' : 'Marchandise et frais',
            'paidOn'    => substr(Dates::inKinshasa($payment['paid_at'] ?? $payment['created_at']), 0, 10),
            // Le transport se paie à part : chaque solde reste séparé.
            'due'       => $isShipping ? $order['shipping_due'] : $order['amount_due'],
            'currency'  => $order['currency_code'],
            'url'       => $this->site->url("/compte/paiements/{$id}"),
        ];

        return new EmailMessage(
            "Paiement reçu : commande {$payment['order_number']}",
            view('emails/payment_receipt', $data, ['debug' => false, 'saveData' => false]),
            trim(view('emails/payment_receipt_text', $data, ['debug' => false, 'saveData' => false])),
            ['logo.png' => (string) file_get_contents(APPPATH . 'Views/emails/logo.png')],
            ["recu-{$payment['payment_number']}.pdf" => DocumentService::create()->receipt($payment, $customerId)],
        );
    }
}
