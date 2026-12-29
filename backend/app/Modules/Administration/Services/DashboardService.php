<?php

namespace App\Modules\Administration\Services;

use App\Exceptions\ApiException;
use App\Libraries\CurrentUser;
use App\Libraries\Dates;
use App\Libraries\Money;
use App\Modules\Administration\Models\DashboardModel;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Orders\Services\OrderService;

/** Tableaux de bord et rapports. Chaque section de l'administration suit les permissions du lecteur. */
final class DashboardService
{
    private const MAX_DAYS = 731;

    public function __construct(private readonly DashboardModel $figures)
    {
    }

    public static function create(): self
    {
        return new self(model(DashboardModel::class));
    }

    /** @return array<string, mixed> */
    public function customer(int $customerId): array
    {
        $row = $this->figures->customer($customerId);

        return [
            'open_inquiries'       => (int) $row['open_inquiries'],
            'quotes_to_answer'     => (int) $row['quotes_to_answer'],
            'active_orders'        => (int) $row['active_orders'],
            'amount_due'           => $row['amount_due'],
            'unread_notifications' => NotificationService::create()->unreadCount($customerId),
            'recent_orders'        => OrderService::create()->pageForCustomer($customerId, null, null, 1, 5)['rows'],
        ];
    }

    /** @return array<string, int> */
    public function partner(int $partnerId): array
    {
        return array_map(intval(...), $this->figures->partner($partnerId)) + ['unread_notifications' => NotificationService::create()->unreadCount($partnerId)];
    }

    /** @return array<string, mixed> Une section vaut null sans la permission de lecture */
    public function admin(CurrentUser $viewer): array
    {
        $alerts   = $this->figures->alerts();
        $sections = [];

        foreach (['inquiries', 'quotes', 'orders', 'purchases', 'shipments'] as $entity) {
            $sections[$entity] = $viewer->can("{$entity}.view") ? $this->figures->countByStatus($entity) : null;
        }

        $sections['conversations'] = $viewer->can('support.view') ? $this->figures->countByStatus('conversations') : null;

        return [
            'by_status' => array_map(static fn (?array $counts): ?object => $counts === null ? null : (object) $counts, $sections),
            'alerts'    => [
                'unassigned_inquiries' => $viewer->can('inquiries.view') ? (int) $alerts['unassigned_inquiries'] : null,
                'purchases_with_issue' => $viewer->can('purchases.view') ? (int) $alerts['purchases_with_issue'] : null,
                'pending_payments'     => $viewer->can('payments.view') ? (int) $alerts['pending_payments'] : null,
                'open_refunds'         => $viewer->can('payments.view') ? (int) $alerts['open_refunds'] : null,
            ],
            'payments' => $viewer->can('payments.view') ? [
                'pending_amount'      => $alerts['pending_amount'],
                'received_this_month' => Money::add(...array_values($this->figures->received(gmdate('Y-m-01 00:00:00'), Dates::now()))),
            ] : null,
            'customers' => $viewer->can('customers.view') ? ['total' => (int) $alerts['customers'], 'new_this_month' => (int) $alerts['new_customers']] : null,
            'unread_notifications' => NotificationService::create()->unreadCount($viewer->id),
        ];
    }

    /**
     * Rapport des ventes, en USD, sur la période demandée ou les 30 derniers jours.
     *
     * @return array<string, mixed>
     */
    public function sales(?string $from, ?string $to, CurrentUser $viewer): array
    {
        foreach (['from' => $from, 'to' => $to] as $field => $date) {
            if ($date !== null && (strlen($date) !== 10 || ! Dates::isValid($date))) {
                throw ApiException::validation([$field => 'Date invalide. Exemple : 2027-01-15.']);
            }
        }

        $to ??= gmdate('Y-m-d');
        $from ??= gmdate('Y-m-d', strtotime($to . ' -29 days'));
        $days   = intdiv(strtotime($to) - strtotime($from), 86400) + 1;

        if ($days < 1 || $days > self::MAX_DAYS) {
            throw ApiException::validation(['from' => 'La période doit aller de 1 jour à 2 ans.']);
        }

        $period   = [$from . ' 00:00:00', $to . ' 23:59:59'];
        $sales    = $this->figures->sales(...$period);
        $received = $this->figures->received(...$period);
        $refunded = $this->figures->refunded(...$period);

        return [
            'from'                 => $from,
            'to'                   => $to,
            'confirmed_orders'     => (int) $sales['orders'],
            'merchandise'          => $sales['merchandise'],
            'service_fees'         => $sales['service_fees'],
            'other_fees'           => $sales['other_fees'],
            'total'                => $sales['total'],
            'received_merchandise' => Money::of($received['merchandise']),
            'received_shipping'    => Money::of($received['shipping']),
            'refunded'             => Money::of($refunded),
            'net_received'         => Money::sub(Money::add(...array_values($received)), $refunded),
            'series'               => array_map(
                static fn (array $row): array => ['period' => $row['period'], 'amount' => $row['amount'], 'payments' => (int) $row['payments']],
                $this->figures->receivedSeries($period[0], $period[1], $days > 92),
            ),
            'top_products' => array_map(
                static fn (array $row): array => ['quantity' => (int) $row['quantity']] + $row,
                $this->figures->topProducts($period[0], $period[1], 10),
            ),
            'supplier_disbursements' => $viewer->can('purchases.view') ? $this->figures->disbursed(...$period) : null,
        ];
    }
}
