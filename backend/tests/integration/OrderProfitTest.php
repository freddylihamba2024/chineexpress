<?php

namespace Tests\integration;

use App\Exceptions\ApiException;
use App\Libraries\CurrentUser;
use App\Modules\Administration\Services\ReferenceService;
use App\Modules\Customers\Services\AddressService;
use App\Modules\Orders\Services\OrderProgressService;
use App\Modules\Orders\Services\OrderService;
use App\Modules\Orders\Services\ProfitService;
use App\Modules\Payments\Enums\RefundStatus;
use App\Modules\Payments\Services\PaymentService;
use App\Modules\Payments\Services\RefundService;
use App\Modules\Procurement\Enums\DisbursementStatus;
use App\Modules\Procurement\Enums\PurchaseStatus;
use App\Modules\Procurement\Services\DisbursementService;
use App\Modules\Procurement\Services\PurchaseService;
use App\Modules\Quotations\Services\InquiryService;
use App\Modules\Quotations\Services\QuoteResponseService;
use App\Modules\Quotations\Services\QuoteService;
use App\Modules\Suppliers\Services\SupplierService;
use App\Modules\Users\Enums\Role;
use App\Modules\Users\Services\AccountService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Gain réel d'une commande.
 * Nécessite une base MySQL de test migrée ; ignoré sinon. Chaque test est annulé à la fin.
 *
 * @internal
 */
final class OrderProfitTest extends CIUnitTestCase
{
    private CurrentUser $super;
    private CurrentUser $admin;
    private CurrentUser $customer;

    protected function setUp(): void
    {
        parent::setUp();

        if (config('Database')->tests['DBDriver'] !== 'MySQLi') {
            $this->markTestSkipped('Aucune base MySQL de test configurée.');
        }

        db_connect()->transBegin();
        db_connect()->table('exchange_rates')->where('quote_currency', 'CNY')->delete();
        $this->super    = $this->member(Role::SuperAdmin, '+243999400001');
        $this->admin    = $this->member(Role::Admin, '+243999400002');
        $this->customer = $this->member(Role::Customer, '+243999400003');
    }

    protected function tearDown(): void
    {
        if (config('Database')->tests['DBDriver'] === 'MySQLi') {
            db_connect()->transRollback();
        }

        parent::tearDown();
    }

    public function testOnlyTheSuperAdminSeesProfits(): void
    {
        $this->assertTrue($this->super->can('profits.view'));
        $this->assertFalse($this->admin->can('profits.view'));
    }

    public function testProfitCountsRealCostsAtTheRateOfTheirDay(): void
    {
        $this->rate('8', '-10 days');
        $orderId    = $this->order();
        $purchaseId = $this->purchase($orderId);
        $this->pay($orderId, '110.00');
        OrderService::create()->setShippingAmount($orderId, '30');
        $this->pay($orderId, '30.00', 'shipping');
        PurchaseService::create()->changeStatus($purchaseId, PurchaseStatus::Approved, null, $this->super);

        // Rien n'est versé : les 400 yuans dus comptent au taux actuel.
        $profit = $this->profit($orderId);
        $this->assertSame(['140.00', '50.00', '90.00', false], [$profit['received'], $profit['supplier_cost'], $profit['profit'], $profit['is_final']]);

        // 240 yuans versés il y a cinq jours à 8 ; les 160 restants suivent le nouveau taux.
        $disbursements = DisbursementService::create();
        $disbursements->record($purchaseId, ['amount' => '240', 'payment_method' => null, 'recipient_reference' => null, 'transaction_reference' => 'V1'], $this->super->id);
        $id = (int) PurchaseService::create()->details($purchaseId)['disbursements'][0]['id'];
        $disbursements->changeStatus($id, DisbursementStatus::Successful, null, $this->super->id);
        db_connect()->table('supplier_disbursements')->where('id', $id)->update(['paid_at' => gmdate('Y-m-d H:i:s', strtotime('-5 days'))]);
        $this->rate('10', '-1 day');
        $this->assertSame('46.00', $this->profit($orderId)['supplier_cost']);

        // Transport et autres coûts, dont une erreur corrigée.
        $this->shipment($orderId, '20.00');
        $profits = ProfitService::create();
        $profits->addCost($orderId, ['category' => 'payment_fee', 'amount' => '2.5', 'note' => ' Mobile Money '], $this->super->id);
        $profits->addCost($orderId, ['category' => 'loss', 'amount' => '99', 'note' => null], $this->super->id);
        $costs = $this->profit($orderId)['costs'];
        $this->assertSame(['2.50', 'Mobile Money'], [$costs[0]['amount'], $costs[0]['note']]);
        $profits->removeCost($orderId, $costs[1]['id']);

        $profit = $this->profit($orderId);
        $this->assertSame(['46.00', '20.00', '2.50', '68.50', '71.50'], [$profit['supplier_cost'], $profit['shipping_cost'], $profit['other_costs'], $profit['total_costs'], $profit['profit']]);
        $this->assertSame(['Fournisseur pas entièrement payé : reste compté au taux actuel'], $profit['missing']);
        $this->assertRefused(404, fn () => $profits->removeCost($orderId + 1, $costs[0]['id']));
    }

    public function testCustomerRefundLowersTheProfit(): void
    {
        $orderId   = $this->order();
        $paymentId = $this->pay($orderId, '110.00');
        $refunds   = RefundService::create();
        $id        = $refunds->request($paymentId, '10', 'Défaut', $this->super->id);
        $refunds->changeStatus($id, RefundStatus::Approved, null, $this->admin->id);
        $refunds->changeStatus($id, RefundStatus::Processing, null, $this->admin->id);
        $this->assertSame('110.00', $this->profit($orderId)['received']);
        $refunds->changeStatus($id, RefundStatus::Completed, 'R1', $this->admin->id);
        $this->assertSame('100.00', $this->profit($orderId)['profit']);
    }

    public function testProfitIsUnknownWithoutAnyRate(): void
    {
        $orderId    = $this->order();
        $purchaseId = $this->purchase($orderId);
        $this->pay($orderId, '110.00');
        PurchaseService::create()->changeStatus($purchaseId, PurchaseStatus::Approved, null, $this->super);

        $profit = $this->profit($orderId);
        $this->assertNull($profit['profit']);
        $this->assertContains('Taux de change à saisir dans « Marge et taux »', $profit['missing']);
    }

    public function testReportCoversClosedOrdersOnly(): void
    {
        $before = ProfitService::create()->report(null, null);
        $done   = $this->order();
        $this->pay($done, '110.00');
        ProfitService::create()->addCost($done, ['category' => 'transport', 'amount' => '40', 'note' => null], $this->super->id);
        $this->order();
        // Annulée sans mouvement d'argent, puis annulée avec une perte.
        OrderProgressService::create()->cancel($this->order(), 'Test');
        $lost = $this->order();
        OrderProgressService::create()->cancel($lost, 'Test');
        ProfitService::create()->addCost($lost, ['category' => 'loss', 'amount' => '15', 'note' => null], $this->super->id);
        db_connect()->table('orders')->where('id', $done)->update(['order_status' => 'completed', 'completed_at' => gmdate('Y-m-d H:i:s')]);

        $report = ProfitService::create()->report(null, null);
        $this->assertSame($before['orders'] + 2, $report['orders']);
        $profits = array_column($report['rows'], 'profit', 'order_id');
        $this->assertSame(['70.00', '-15.00'], [$profits[$done], $profits[$lost]]);
        $this->assertSame('55.00', bcsub($report['profit'], $before['profit'], 2));

        if ($before['orders'] === 0) {
            $this->assertSame('27.50', $report['average']);
        }

        $this->assertRefused(422, fn () => ProfitService::create()->report('2027-02-01', '2027-01-01'));
    }

    /** @return array<string, mixed> */
    private function profit(int $orderId): array
    {
        return ProfitService::create()->details($orderId);
    }

    private function rate(string $yuan, string $when): void
    {
        db_connect()->table('exchange_rates')->insert(['base_currency' => 'USD', 'quote_currency' => 'CNY', 'rate' => $yuan, 'effective_at' => gmdate('Y-m-d H:i:s', strtotime($when))]);
    }

    private function shipment(int $orderId, string $cost): void
    {
        $countries = array_column(db_connect()->table('countries')->get()->getResultArray(), 'id', 'iso2');
        db_connect()->table('shipments')->insert([
            'shipment_number' => 'EXP-TEST-' . $orderId, 'order_id' => $orderId, 'origin_country_id' => $countries['CN'], 'destination_country_id' => $countries['CD'],
            'shipping_cost'   => $cost, 'currency_code' => 'USD',
        ]);
    }

    /** Commande de 110 USD : 2 × 50 et 10 de frais. */
    private function order(): int
    {
        $address = AddressService::create()->add($this->customer->id, [
            'recipient_name' => 'Client', 'recipient_phone' => '+243999400003', 'address_line1' => 'Avenue du Port', 'address_line2' => null, 'landmark' => null,
            'label'          => null, 'postal_code' => null, 'country_id' => null, 'province_id' => null, 'city_id' => null, 'address_type' => null, 'is_default' => true,
        ]);
        $inquiry = InquiryService::create()->submit($this->customer->id, ['title' => null, 'message' => null, 'preferred_currency' => null, 'destination_address_id' => null], [
            ['product_id' => null, 'variant_id' => null, 'product_name' => 'Sac', 'reference_url' => null, 'quantity' => 2, 'specifications' => null, 'note' => null],
        ]);
        $item  = InquiryService::create()->detailsForCustomer($inquiry, $this->customer->id)['items'][0]['id'];
        $terms = ['service_fee' => '10', 'fee_reason' => 'Test', 'other_fees' => null, 'shipping_estimate' => null, 'payment_terms' => null, 'terms' => null, 'estimated_delay_days' => null, 'valid_until' => null];
        $quote = QuoteService::create()->draft($inquiry, $terms, [['inquiry_item_id' => $item, 'supplier_quote_id' => null, 'description' => null, 'quantity' => 2, 'unit_price' => '50']], $this->super->id);
        QuoteService::create()->send($quote, true);

        return QuoteResponseService::create()->accept($quote, $this->customer->id, $address['id'], null);
    }

    /** Achat de 400 yuans. */
    private function purchase(int $orderId): int
    {
        $supplier = SupplierService::create()->add(['name' => 'Usine', 'city' => null, 'profile_url' => null, 'notes' => null, 'contacts' => []]);
        $item     = OrderService::create()->detailsForStaff($orderId)['items'][0]['id'];
        $id       = PurchaseService::create()->draft($orderId, [
            'supplier_id' => $supplier, 'currency_code' => 'CNY', 'supplier_shipping_cost' => null, 'supplier_order_reference' => null, 'expected_ready_at' => null, 'partner_id' => null,
        ], [['order_item_id' => $item, 'description' => null, 'quantity' => 2, 'unit_cost' => '200']], $this->super->id);
        PurchaseService::create()->changeStatus($id, PurchaseStatus::PendingApproval, null, $this->super);

        return $id;
    }

    private function pay(int $orderId, string $amount, ?string $purpose = null): int
    {
        $id = PaymentService::create()->declare($orderId, [
            'purpose' => $purpose, 'payment_method_id' => array_column(ReferenceService::create()->all()['payment_methods'], 'id', 'code')['MOBILE_MONEY'],
            'amount'  => $amount, 'currency_code' => 'USD', 'transaction_reference' => bin2hex(random_bytes(8)), 'paid_at' => null,
        ], null, $this->customer->id, $this->customer->id);
        PaymentService::create()->confirm($id, $this->super->id);

        return $id;
    }

    private function assertRefused(int $status, callable $action): void
    {
        try {
            $action();
        } catch (ApiException $e) {
            $this->assertSame($status, $e->status, $e->getMessage());

            return;
        }

        $this->fail("Refus {$status} attendu.");
    }

    private function member(Role $role, string $phone): CurrentUser
    {
        $id = AccountService::create()->open([
            'first_name'   => 'Test', 'last_name' => 'Gain', 'phone' => $phone, 'email' => null, 'password' => 'motdepasse',
            'account_type' => $role->isStaff() ? 'staff' : 'individual',
        ], [$role]);

        return AccountService::create()->access($id, 'session') ?? $this->fail('Compte inactif.');
    }
}
