<?php

namespace Tests\integration;

use App\Exceptions\ApiException;
use App\Libraries\CurrentUser;
use App\Modules\Administration\Enums\Setting;
use App\Modules\Administration\Services\ReferenceService;
use App\Modules\Administration\Services\SettingService;
use App\Modules\Customers\Services\AddressService;
use App\Modules\Payments\Enums\RefundStatus;
use App\Modules\Payments\Services\PaymentService;
use App\Modules\Payments\Services\RefundService;
use App\Modules\Quotations\Services\InquiryService;
use App\Modules\Quotations\Services\QuoteResponseService;
use App\Modules\Quotations\Services\QuoteService;
use App\Modules\Users\Enums\Role;
use App\Modules\Users\Services\AccountService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Frais de service prévus, et deux personnes pour chaque mouvement d'argent.
 * Nécessite une base MySQL de test migrée ; ignoré sinon. Chaque test est annulé à la fin.
 *
 * @internal
 */
final class FeeAndPaymentControlTest extends CIUnitTestCase
{
    private const TERMS = ['service_fee' => null, 'fee_reason' => null, 'other_fees' => null, 'shipping_estimate' => null, 'payment_terms' => null, 'terms' => null, 'estimated_delay_days' => null, 'valid_until' => null];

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
        $this->super    = $this->member(Role::SuperAdmin, '+243999300001');
        $this->admin    = $this->member(Role::Admin, '+243999300002');
        $this->customer = $this->member(Role::Customer, '+243999300003');
    }

    protected function tearDown(): void
    {
        if (config('Database')->tests['DBDriver'] === 'MySQLi') {
            db_connect()->transRollback();
        }

        parent::tearDown();
    }

    public function testFeeFollowsTheRuleUnlessTyped(): void
    {
        $this->rule('8', '10');
        $this->assertSame('80.00', $this->details($this->draft('100'))['service_fee']);
        $this->assertSame('10.00', $this->details($this->draft('5'))['service_fee']);
        $this->assertSame('95.00', $this->details($this->draft('100', '95'))['service_fee']);

        $this->rule('7.5', '0');
        $this->assertSame('75.00', $this->details($this->draft('100'))['service_fee']);

        // Sans règle, rien ne change : pas de frais, aucun motif exigé.
        $this->rule('0', '0');
        $id = $this->draft('100');
        $this->assertSame('0.00', $this->details($id)['service_fee']);
        QuoteService::create()->send($id);
    }

    public function testReducedFeeNeedsAReasonAndTheSuperAdmin(): void
    {
        $this->rule('8', '10');
        $error = $this->assertRefused(422, fn () => $this->draft('100', '0'));
        $this->assertArrayHasKey('fee_reason', $error->fields);

        $id = $this->draft('100', '20', 'Client fidèle');
        $this->assertSame(1, db_connect()->table('notifications')->where('user_id', $this->super->id)->like('title', 'réduction')->countAllResults());
        $this->assertFalse($this->admin->can('quotes.discount'));
        $this->assertTrue($this->super->can('quotes.discount'));

        $this->assertRefused(403, fn () => QuoteService::create()->send($id, $this->admin->can('quotes.discount')));
        QuoteService::create()->send($id, $this->super->can('quotes.discount'));
        $this->assertSame('sent', $this->details($id)['status']);

        // Le motif reste interne.
        $this->assertStringNotContainsString('fidèle', json_encode(QuoteResponseService::create()->details($id, $this->customer->id), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }

    public function testPriceBelowTheOneShownNeedsAReasonAndTheSuperAdmin(): void
    {
        $this->assertRefused(422, fn () => $this->draft('8', null, null, '8.50'));
        // Au prix vu ou au-dessus, rien à justifier.
        QuoteService::create()->send($this->draft('8.50', null, null, '8.50'));
        QuoteService::create()->send($this->draft('9', null, null, '8.50'));

        $id = $this->draft('8', null, 'Grosse quantité', '8.50');
        $this->assertSame('Grosse quantité', $this->details($id)['fee_reason']);
        $error = $this->assertRefused(403, fn () => QuoteService::create()->send($id));
        $this->assertStringContainsString('8.00 USD au lieu de 8.50 USD', $error->getMessage());

        // Enregistrer sans rien changer ne prévient pas une deuxième fois ; revenir au prix vu lève le contrôle.
        $save = fn (string $price) => QuoteService::create()->update($id, ['fee_reason' => 'Grosse quantité'] + self::TERMS, [
            ['inquiry_item_id' => $this->details($id)['items'][0]['inquiry_item_id'], 'supplier_quote_id' => null, 'description' => null, 'quantity' => 10, 'unit_price' => $price],
        ]);
        $save('8');
        $this->assertSame(1, db_connect()->table('notifications')->where('user_id', $this->super->id)->like('title', 'réduction')->countAllResults());
        $save('8.50');
        $this->assertNull($this->details($id)['fee_reason']);
        QuoteService::create()->send($id);
    }

    public function testSmallOrderNeedsAReasonAndTheSuperAdmin(): void
    {
        SettingService::create()->change(Setting::OrderMinimum, '100.00');
        $this->assertRefused(422, fn () => $this->draft('9.99'));
        QuoteService::create()->send($this->draft('10'));

        $id = $this->draft('9.99', null, 'Premier essai');
        $this->assertSame('100.00', $this->details($id)['order_minimum']);
        $error = $this->assertRefused(403, fn () => QuoteService::create()->send($id));
        $this->assertStringContainsString('99.90 USD, sous le minimum de 100.00 USD', $error->getMessage());
        QuoteService::create()->send($id, true);
        $this->assertSame('sent', $this->details($id)['status']);
    }

    public function testRuleIsCheckedAgainWhenSending(): void
    {
        $this->rule('0', '0');
        $id = $this->draft('100');
        $this->rule('8', '10');

        $this->assertRefused(403, fn () => QuoteService::create()->send($id, false));
        $this->assertRefused(409, fn () => QuoteService::create()->send($id, true));
    }

    public function testWhoRecordsAPaymentCannotConfirmIt(): void
    {
        $id = $this->recordedPayment();
        $this->assertSame($this->admin->id, PaymentService::create()->detailsForStaff($id)['recorded_by_id']);
        $this->assertRefused(403, fn () => PaymentService::create()->confirm($id, $this->admin->id));

        PaymentService::create()->confirm($id, $this->super->id);
        $this->assertSame('successful', PaymentService::create()->detailsForStaff($id)['status']);
    }

    public function testWhoRequestsARefundCannotApproveIt(): void
    {
        $paymentId = $this->recordedPayment();
        PaymentService::create()->confirm($paymentId, $this->super->id);
        $refunds = RefundService::create();
        $id      = $refunds->request($paymentId, '10', 'Doublon', $this->super->id);

        $this->assertRefused(403, fn () => $refunds->changeStatus($id, RefundStatus::Approved, null, $this->super->id));
        $refunds->changeStatus($id, RefundStatus::Approved, null, $this->admin->id);
        $this->assertSame('approved', $refunds->details($id)['status']);

        // Retirer sa propre demande reste possible.
        $other = $refunds->request($paymentId, '10', 'Erreur', $this->super->id);
        $refunds->changeStatus($other, RefundStatus::Rejected, null, $this->super->id);
        $this->assertSame('rejected', $refunds->details($other)['status']);
    }

    private function rule(string $percent, string $minimum): void
    {
        SettingService::create()->change(Setting::ServiceFee, ['percent' => $percent, 'minimum' => $minimum]);
    }

    /** Dix pièces à ce prix. */
    private function draft(string $unitPrice, ?string $fee = null, ?string $reason = null, ?string $shown = null): int
    {
        $inquiry = InquiryService::create()->submit($this->customer->id, ['title' => null, 'message' => null, 'preferred_currency' => null, 'destination_address_id' => null], [
            ['product_id' => null, 'variant_id' => null, 'product_name' => 'Sac', 'reference_url' => null, 'quantity' => 10, 'specifications' => null, 'note' => null],
        ]);
        $item = (int) db_connect()->table('inquiry_items')->where('inquiry_id', $inquiry)->get()->getRowArray()['id'];

        if ($shown !== null) {
            db_connect()->table('inquiry_items')->where('id', $item)->update(['unit_price_snapshot' => $shown]);
        }

        return QuoteService::create()->draft($inquiry, ['service_fee' => $fee, 'fee_reason' => $reason] + self::TERMS, [['inquiry_item_id' => $item, 'supplier_quote_id' => null, 'description' => null, 'quantity' => 10, 'unit_price' => $unitPrice]], $this->admin->id);
    }

    /** @return array<string, mixed> */
    private function details(int $id): array
    {
        return QuoteService::create()->details($id);
    }

    /** Commande acceptée, puis paiement de 50 USD saisi par l'administrateur. */
    private function recordedPayment(): int
    {
        $quote = $this->draft('10');
        QuoteService::create()->send($quote, true);
        $address = AddressService::create()->add($this->customer->id, [
            'recipient_name' => 'Client Secret', 'recipient_phone' => '+243999000003', 'address_line1' => 'Avenue du Port', 'address_line2' => null, 'landmark' => null,
            'label'          => null, 'postal_code' => null, 'country_id' => null, 'province_id' => null, 'city_id' => null, 'address_type' => null, 'is_default' => true,
        ]);
        $order = QuoteResponseService::create()->accept($quote, $this->customer->id, $address['id'], null);

        return PaymentService::create()->declare($order, [
            'purpose' => null, 'payment_method_id' => array_column(ReferenceService::create()->all()['payment_methods'], 'id', 'code')['MOBILE_MONEY'],
            'amount'  => '50', 'currency_code' => 'USD', 'transaction_reference' => bin2hex(random_bytes(8)), 'paid_at' => null,
        ], null, $this->admin->id, null);
    }

    private function assertRefused(int $status, callable $action): ApiException
    {
        try {
            $action();
        } catch (ApiException $e) {
            $this->assertSame($status, $e->status);

            return $e;
        }

        $this->fail("Refus {$status} attendu.");
    }

    private function member(Role $role, string $phone): CurrentUser
    {
        $id = AccountService::create()->open([
            'first_name'   => 'Test', 'last_name' => 'Controle', 'phone' => $phone, 'email' => null, 'password' => 'motdepasse',
            'account_type' => $role->isStaff() ? 'staff' : 'individual',
        ], [$role]);

        return AccountService::create()->access($id, 'session') ?? $this->fail('Compte inactif.');
    }
}
