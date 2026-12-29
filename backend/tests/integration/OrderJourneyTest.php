<?php

namespace Tests\integration;

use App\Exceptions\ApiException;
use App\Libraries\CurrentUser;
use App\Modules\Administration\Enums\Setting;
use App\Modules\Administration\Services\ReferenceService;
use App\Modules\Administration\Services\SettingService;
use App\Modules\Customers\Services\AddressService;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Services\OrderProgressService;
use App\Modules\Orders\Services\OrderService;
use App\Modules\Payments\Services\PaymentService;
use App\Modules\Procurement\Enums\PurchaseStatus;
use App\Modules\Procurement\Services\PartnerPurchaseService;
use App\Modules\Procurement\Services\PurchaseService;
use App\Modules\Quotations\Services\InquiryService;
use App\Modules\Quotations\Services\QuoteResponseService;
use App\Modules\Quotations\Services\QuoteService;
use App\Modules\Quotations\Services\SourcingService;
use App\Modules\Suppliers\Services\SupplierService;
use App\Modules\Users\Enums\Role;
use App\Modules\Users\Services\AccountService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Règles financières et confidentialité, de la demande à l'achat.
 * Nécessite une base MySQL de test migrée ; ignoré sinon. Chaque test est annulé à la fin.
 *
 * @internal
 */
final class OrderJourneyTest extends CIUnitTestCase
{
    private CurrentUser $admin;
    private CurrentUser $partner;
    private CurrentUser $customer;

    protected function setUp(): void
    {
        parent::setUp();

        if (config('Database')->tests['DBDriver'] !== 'MySQLi') {
            $this->markTestSkipped('Aucune base MySQL de test configurée.');
        }

        db_connect()->transBegin();
        $this->admin    = $this->member(Role::SuperAdmin, '+243999000001');
        $this->partner  = $this->member(Role::ChinaPartner, '+243999000002');
        $this->customer = $this->member(Role::Customer, '+243999000003');
    }

    protected function tearDown(): void
    {
        if (config('Database')->tests['DBDriver'] === 'MySQLi') {
            db_connect()->transRollback();
        }

        parent::tearDown();
    }

    public function testPurchaseIsBlockedUntilCustomerPaidInFull(): void
    {
        $orderId    = $this->acceptedOrder();
        $purchaseId = $this->purchase($orderId);
        $approve    = fn () => PurchaseService::create()->changeStatus($purchaseId, PurchaseStatus::Approved, null, $this->admin);

        $this->pay($orderId, '60.00');
        $this->assertRefused(409, $approve);
        $this->assertSame('partially_paid', OrderService::create()->detailsForStaff($orderId)['payment_status']);

        $this->pay($orderId, '50.00');
        $this->assertSame('confirmed', OrderService::create()->detailsForStaff($orderId)['status']);

        $approve();
        $this->assertSame('procurement', OrderService::create()->detailsForStaff($orderId)['status']);
    }

    public function testDepositStartsPurchaseButNotShipping(): void
    {
        $orderId    = $this->acceptedOrder();
        $purchaseId = $this->purchase($orderId);
        SettingService::create()->change(Setting::Deposit, ['enabled' => true, 'percent' => 50, 'message' => null]);
        $this->assertSame('55.00', OrderService::create()->detailsForCustomer($orderId, $this->customer->id)['deposit']['amount']);

        $this->pay($orderId, '55.00');
        // Une commande confirmée ne dépend plus du réglage.
        SettingService::create()->change(Setting::Deposit, ['enabled' => false, 'percent' => 50, 'message' => null]);
        PurchaseService::create()->changeStatus($purchaseId, PurchaseStatus::Approved, null, $this->admin);
        $this->assertSame('procurement', OrderService::create()->detailsForStaff($orderId)['status']);

        $ship = fn () => OrderProgressService::create()->changeStatus($orderId, OrderStatus::Shipping, null, true);
        $this->assertRefused(409, $ship);
        $this->pay($orderId, '55.00');
        $ship();
        $this->assertSame('shipping', OrderService::create()->detailsForStaff($orderId)['status']);
    }

    public function testDeclaredPaymentIsNeverConfirmedByItself(): void
    {
        $orderId = $this->acceptedOrder();
        PaymentService::create()->declare($orderId, $this->payment('110.00'), null, $this->customer->id, $this->customer->id);

        $order = OrderService::create()->detailsForStaff($orderId);
        $this->assertSame(['0.00', 'unpaid', 'awaiting_payment'], [$order['amount_paid'], $order['payment_status'], $order['status']]);
        // Le montant déclaré compte : on ne peut pas payer deux fois.
        $this->assertRefused(422, fn () => PaymentService::create()->declare($orderId, $this->payment('1.00'), null, $this->customer->id, $this->customer->id));
    }

    public function testPartnerNeverSeesCustomerNorSellingPrice(): void
    {
        $orderId    = $this->acceptedOrder();
        $purchaseId = $this->purchase($orderId);
        $this->assertRefused(404, fn () => PartnerPurchaseService::create()->details($purchaseId, $this->partner->id));

        $this->pay($orderId, '110.00');
        PurchaseService::create()->changeStatus($purchaseId, PurchaseStatus::Approved, null, $this->admin);

        $seen = json_encode([
            PartnerPurchaseService::create()->details($purchaseId, $this->partner->id),
            SourcingService::create()->pageForPartner($this->partner->id, null, null, 1, 20),
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        foreach (['Secret', '999000003', 'Avenue', '50.00', '"order_number"', '"customer'] as $private) {
            $this->assertStringNotContainsString($private, $seen);
        }

        $this->assertRefused(404, fn () => PartnerPurchaseService::create()->details($purchaseId, $this->admin->id));
    }

    /** Commande de 110 USD : 2 × 50 et 10 de frais. */
    private function acceptedOrder(): int
    {
        $address = AddressService::create()->add($this->customer->id, [
            'recipient_name' => 'Client Secret', 'recipient_phone' => '+243999000003', 'address_line1' => 'Avenue du Port', 'address_line2' => null, 'landmark' => null,
            'label'          => null, 'postal_code' => null, 'country_id' => null, 'province_id' => null, 'city_id' => null, 'address_type' => null, 'is_default' => true,
        ]);
        $inquiryId = InquiryService::create()->submit(
            $this->customer->id,
            ['title' => 'Pour Secret', 'message' => null, 'preferred_currency' => null, 'destination_address_id' => null],
            [['product_id' => null, 'variant_id' => null, 'product_name' => 'Sac', 'reference_url' => null, 'quantity' => 2, 'specifications' => null, 'note' => null]],
        );
        InquiryService::create()->assign($inquiryId, null, $this->partner->id);
        $itemId = InquiryService::create()->detailsForCustomer($inquiryId, $this->customer->id)['items'][0]['id'];
        $fees   = ['service_fee' => '10', 'other_fees' => null, 'shipping_estimate' => '30', 'payment_terms' => null, 'terms' => null, 'estimated_delay_days' => null, 'valid_until' => null];
        $quoteId = QuoteService::create()->draft($inquiryId, $fees, [
            ['inquiry_item_id' => $itemId, 'supplier_quote_id' => null, 'description' => null, 'quantity' => 2, 'unit_price' => '50'],
        ], $this->admin->id);
        QuoteService::create()->send($quoteId);

        return QuoteResponseService::create()->accept($quoteId, $this->customer->id, $address['id'], null);
    }

    private function purchase(int $orderId): int
    {
        $supplierId = SupplierService::create()->add(['name' => 'Usine', 'city' => null, 'profile_url' => null, 'notes' => null, 'contacts' => []]);
        $itemId     = OrderService::create()->detailsForStaff($orderId)['items'][0]['id'];
        $id         = PurchaseService::create()->draft($orderId, [
            'supplier_id' => $supplierId, 'currency_code' => 'CNY', 'supplier_shipping_cost' => null, 'supplier_order_reference' => null, 'expected_ready_at' => null, 'partner_id' => $this->partner->id,
        ], [['order_item_id' => $itemId, 'description' => null, 'quantity' => 2, 'unit_cost' => '200']], $this->admin->id);
        PurchaseService::create()->changeStatus($id, PurchaseStatus::PendingApproval, null, $this->admin);

        return $id;
    }

    private function pay(int $orderId, string $amount): void
    {
        $id = PaymentService::create()->declare($orderId, $this->payment($amount), null, $this->customer->id, $this->customer->id);
        PaymentService::create()->confirm($id, $this->admin->id);
    }

    /** @return array<string, mixed> */
    private function payment(string $amount): array
    {
        return [
            'purpose' => null, 'payment_method_id' => array_column(ReferenceService::create()->all()['payment_methods'], 'id', 'code')['MOBILE_MONEY'],
            'amount'  => $amount, 'currency_code' => 'USD', 'transaction_reference' => bin2hex(random_bytes(8)), 'paid_at' => null,
        ];
    }

    private function member(Role $role, string $phone): CurrentUser
    {
        $id = AccountService::create()->open([
            'first_name'   => 'Test', 'last_name' => 'Secret', 'phone' => $phone, 'email' => null, 'password' => 'motdepasse',
            'account_type' => $role->isStaff() ? 'staff' : 'individual',
        ], [$role]);

        return AccountService::create()->access($id, 'session') ?? $this->fail('Compte inactif.');
    }

    private function assertRefused(int $status, callable $action): void
    {
        try {
            $action();
        } catch (ApiException $e) {
            $this->assertSame($status, $e->status, $e->getMessage() . json_encode($e->fields));

            return;
        }

        $this->fail('Un refus était attendu.');
    }
}
