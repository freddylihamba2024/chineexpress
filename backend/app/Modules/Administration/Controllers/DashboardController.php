<?php

namespace App\Modules\Administration\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Modules\Administration\Services\DashboardService;
use App\OpenApi\Reply;
use App\OpenApi\Shape;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

#[Shape('CustomerDashboard', [
    'open_inquiries' => 'int', 'quotes_to_answer' => 'int', 'active_orders' => 'int', 'amount_due' => 'money', 'unread_notifications' => 'int', 'recent_orders' => 'OrderRow[]',
])]
#[Shape('PartnerDashboard', [
    'inquiries_in_progress' => 'int', 'inquiries_without_quote' => 'int', 'purchases_in_progress' => 'int', 'purchases_with_issue' => 'int',
    'purchases_ready' => 'int', 'purchases_late' => 'int', 'unread_notifications' => 'int',
])]
#[Shape('StatusCounts', ['inquiries' => 'object?', 'quotes' => 'object?', 'orders' => 'object?', 'purchases' => 'object?', 'shipments' => 'object?', 'conversations' => 'object?'])]
#[Shape('AdminAlerts', ['unassigned_inquiries' => 'int?', 'purchases_with_issue' => 'int?', 'pending_payments' => 'int?', 'open_refunds' => 'int?'])]
#[Shape('PaymentFigures', ['pending_amount' => 'money', 'received_this_month' => 'money'])]
#[Shape('CustomerFigures', ['total' => 'int', 'new_this_month' => 'int'])]
#[Shape('AdminDashboard', [
    'by_status' => 'StatusCounts', 'alerts' => 'AdminAlerts', 'payments' => 'PaymentFigures?', 'customers' => 'CustomerFigures?', 'unread_notifications' => 'int',
])]
#[Shape('SalesPoint', ['period' => 'string', 'amount' => 'money', 'payments' => 'int'])]
#[Shape('ProductSales', ['product_name' => 'string', 'quantity' => 'int', 'amount' => 'money'])]
#[Shape('CurrencyAmount', ['currency_code' => 'string', 'amount' => 'money'])]
#[Shape('SalesReport', [
    'from' => 'string', 'to' => 'string', 'confirmed_orders' => 'int', 'merchandise' => 'money', 'service_fees' => 'money', 'other_fees' => 'money', 'total' => 'money',
    'received_merchandise' => 'money', 'received_shipping' => 'money', 'refunded' => 'money', 'net_received' => 'money', 'series' => 'SalesPoint[]',
    'top_products' => 'ProductSales[]', 'supplier_disbursements' => 'CurrencyAmount[]?',
])]
final class DashboardController extends ApiController
{
    #[OA\Get(path: '/me/dashboard', operationId: 'customerDashboard', summary: 'Mon tableau de bord', tags: ['Tableaux de bord'])]
    #[Reply('CustomerDashboard')]
    public function customer(): ResponseInterface
    {
        return $this->respond(DashboardService::create()->customer($this->user()->id));
    }

    #[OA\Get(path: '/partner/dashboard', operationId: 'partnerDashboard', summary: 'Tableau de bord du partenaire Chine', tags: ['Tableaux de bord'])]
    #[Reply('PartnerDashboard')]
    public function partner(): ResponseInterface
    {
        return $this->respond(DashboardService::create()->partner($this->user()->id));
    }

    #[OA\Get(path: '/admin/dashboard', operationId: 'adminDashboard', summary: "Vue d'ensemble, selon mes permissions", tags: ['Tableaux de bord'])]
    #[Reply('AdminDashboard')]
    public function admin(): ResponseInterface
    {
        return $this->respond(DashboardService::create()->admin($this->user()));
    }

    #[OA\Get(path: '/admin/reports/sales', operationId: 'salesReport', summary: 'Rapport des ventes et encaissements, en USD', tags: ['Tableaux de bord'])]
    #[OA\QueryParameter(name: 'from', description: '30 derniers jours par défaut', schema: new OA\Schema(type: 'string', example: '2027-01-01'))]
    #[OA\QueryParameter(name: 'to', schema: new OA\Schema(type: 'string', example: '2027-01-31'))]
    #[Reply('SalesReport')]
    public function sales(): ResponseInterface
    {
        return $this->respond(DashboardService::create()->sales($this->queryString('from'), $this->queryString('to'), $this->user()));
    }
}
