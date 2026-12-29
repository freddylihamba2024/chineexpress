<?php

namespace App\Modules\Orders\Services;

use App\Exceptions\ApiException;
use App\Libraries\Cast;
use App\Libraries\Money;
use App\Modules\Administration\Services\AuditService;
use App\Modules\Customers\Services\AddressService;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Orders\DTO\OrderData;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\OrderModel;

/** Commandes : consultation, création depuis un devis accepté, adresse et prix du transport. */
final class OrderService
{
    public function __construct(
        private readonly OrderModel $orders,
        private readonly AddressService $addresses,
        private readonly NotificationService $notifications,
        private readonly AuditService $audit,
    ) {
    }

    public static function create(): self
    {
        return new self(model(OrderModel::class), AddressService::create(), NotificationService::create(), AuditService::create());
    }

    /** @return array{rows: list<array<string, mixed>>, total: int} */
    public function pageForCustomer(int $customerId, ?string $status, ?string $paymentStatus, int $page, int $perPage): array
    {
        $result         = $this->orders->pageOfOrders(['customer_id' => $customerId, 'status' => $status, 'payment_status' => $paymentStatus], $page, $perPage);
        $deposits       = DepositService::create();
        $result['rows'] = array_map(static fn (array $row): array => OrderData::row($row, $deposits), $result['rows']);

        return $result;
    }

    /**
     * @param array{status: ?string, payment_status: ?string, search: ?string, customer_id: ?int} $filters
     *
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public function pageForStaff(array $filters, int $page, int $perPage): array
    {
        $result         = $this->orders->pageOfOrders($filters, $page, $perPage);
        $deposits       = DepositService::create();
        $result['rows'] = array_map(static fn (array $row): array => OrderData::staffRow($row, $deposits), $result['rows']);

        return $result;
    }

    /** @return array<string, mixed> */
    public function detailsForCustomer(int $id, int $customerId): array
    {
        $row = $this->owned($id, $customerId);

        return OrderData::row($row, DepositService::create()) + $this->content($row) + ['history' => array_map(OrderData::step(...), $this->orders->history($id))];
    }

    /** @return array<string, mixed> */
    public function detailsForStaff(int $id): array
    {
        $row = $this->find($id);

        return OrderData::staffRow($row, DepositService::create()) + $this->content($row) + [
            'inquiry_id'     => Cast::int($row['inquiry_id']),
            'inquiry_number' => $row['inquiry_number'],
            'internal_note'  => $row['internal_note'],
            'history'        => array_map(OrderData::staffStep(...), $this->orders->history($id)),
        ];
    }

    public function assertOwned(int $id, int $customerId): void
    {
        $this->owned($id, $customerId);
    }

    /**
     * Copie les montants et les articles du devis : la commande ne suit plus les changements de prix.
     * À appeler dans la transaction qui accepte le devis.
     *
     * @param array<string, mixed>       $quote
     * @param list<array<string, mixed>> $items
     */
    public function openFromQuote(array $quote, array $items, int $addressId, ?string $note): int
    {
        $amounts = array_intersect_key($quote, array_flip(['customer_id', 'currency_code', 'merchandise_subtotal', 'service_fee', 'other_fees', 'total_amount']));
        $id      = $this->orders->open(['quote_id' => $quote['id'], 'delivery_address_id' => $addressId, 'customer_note' => Cast::text($note)] + $amounts, array_map(static fn (array $item): array => [
            'product_id'              => $item['product_id'],
            'variant_id'              => $item['variant_id'],
            'product_name_snapshot'   => mb_substr($item['description'], 0, 250),
            'sku_snapshot'            => $item['sku'],
            'specifications_snapshot' => $item['requested_specifications'],
            'quantity'                => $item['quantity'],
            'unit_price'              => $item['unit_price'],
            'line_total'              => $item['line_total'],
            'currency_code'           => $item['currency_code'],
        ], $items));
        $this->orders->addHistory($id, null, OrderStatus::AwaitingPayment->value, null, (int) $quote['customer_id']);

        return $id;
    }

    /** @param array<string, mixed> $data internal_note, delivery_address_id */
    public function update(int $id, array $data): void
    {
        $order     = $this->find($id);
        $addressId = Cast::int($data['delivery_address_id']);

        if ($addressId !== null) {
            $this->addresses->owned($addressId, (int) $order['customer_id'], 'delivery_address_id');
        }

        $change = ['internal_note' => Cast::text($data['internal_note']), 'delivery_address_id' => $addressId ?? $order['delivery_address_id']];
        $this->orders->change($id, $change);
        $this->audit->record('order.updated', 'order', $id, array_intersect_key($order, $change), $change);
    }

    /** Prix réel du transport international, payé à part. */
    public function setShippingAmount(int $id, string $amount): void
    {
        $this->orders->atomic(function () use ($id, $amount): void {
            $order  = $this->orders->lock($id) ?? throw ApiException::notFound('Commande introuvable.');
            $status = OrderStatus::from($order['order_status']);
            $amount = Money::of($amount);

            if ($status->isFinal()) {
                throw ApiException::conflict('Cette commande est close.');
            }

            $engaged = Money::add($this->orders->received($id, 'shipping')['paid'], $this->orders->pendingAmount($id, 'shipping'));

            if (Money::compare($amount, $engaged) < 0) {
                throw ApiException::validation(['shipping_amount' => "Le client a déjà payé ou déclaré {$engaged} USD pour le transport."]);
            }

            $this->orders->change($id, ['shipping_amount' => $amount]);
            $this->audit->record('order.shipping_priced', 'order', $id, ['shipping_amount' => $order['shipping_amount']], ['shipping_amount' => $amount]);
            $this->notifications->notify((int) $order['customer_id'], "Transport de la commande {$order['order_number']}", "Prix du transport international : {$amount} USD.", 'order', $id);
        });
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private function content(array $row): array
    {
        return [
            'quote_id'         => Cast::int($row['quote_id']),
            'quote_number'     => $row['quote_number'],
            'customer_note'    => $row['customer_note'],
            'delivery_address' => $this->addresses->recorded(Cast::int($row['delivery_address_id'])),
            'items'            => array_map(OrderData::item(...), $this->orders->items((int) $row['id'])),
        ];
    }

    /** @return array<string, mixed> */
    private function owned(int $id, int $customerId): array
    {
        $row = $this->find($id);

        return (int) $row['customer_id'] === $customerId ? $row : throw ApiException::notFound('Commande introuvable.');
    }

    /** @return array<string, mixed> */
    private function find(int $id): array
    {
        return $this->orders->findOrder($id) ?? throw ApiException::notFound('Commande introuvable.');
    }
}
