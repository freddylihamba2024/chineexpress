<?php

namespace Tests\unit;

use App\Exceptions\ApiException;
use App\Libraries\Dates;
use App\Libraries\Money;
use App\Modules\Logistics\Services\GroupageService;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Enums\PaymentStatus;
use App\Modules\Orders\Services\DepositService;
use App\Modules\Payments\Enums\RefundStatus;
use App\Modules\Procurement\Enums\ProcurementStep;
use App\Modules\Procurement\Enums\PurchaseStatus;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Calculs et transitions qui ne demandent pas de base.
 *
 * @internal
 */
final class BusinessRulesTest extends CIUnitTestCase
{
    public function testMoneyIsExactAndRoundsHalfUp(): void
    {
        $this->assertSame('0.30', Money::add('0.10', '0.20'));
        $this->assertSame('1.01', Money::of('1.005'));
        $this->assertSame('-1.01', Money::of('-1.005'));
        $this->assertSame('0.00', Money::of('-0.001'));
        $this->assertSame('150.20', Money::div('428070', '2850'));
        $this->assertSame('59.97', Money::mul('19.99', 3));
    }

    public function testDatesRejectImpossibleDays(): void
    {
        $this->assertTrue(Dates::isValid('2028-02-29'));
        $this->assertFalse(Dates::isValid('2027-02-31'));
        $this->assertSame('2027-01-15 13:00:00', Dates::toSql('2027-01-15T14:00:00+01:00'));
        $this->assertSame('2027-01-15 23:59:59', Dates::deadline('2027-01-15'));
    }

    public function testPaymentStatusFollowsNetAmount(): void
    {
        $this->assertSame(PaymentStatus::Unpaid, PaymentStatus::of('100.00', '0.00', false));
        $this->assertSame(PaymentStatus::PartiallyPaid, PaymentStatus::of('100.00', '99.99', false));
        $this->assertSame(PaymentStatus::Paid, PaymentStatus::of('100.00', '100.00', false));
        $this->assertSame(PaymentStatus::PartiallyRefunded, PaymentStatus::of('100.00', '40.00', true));
        $this->assertSame(PaymentStatus::Refunded, PaymentStatus::of('100.00', '0.00', true));
    }

    public function testDepositIsOfferedOnlyWhenAccepted(): void
    {
        $order = ['total_amount' => '1280.00', 'amount_paid' => '0.00', 'payment_status' => 'unpaid', 'order_status' => 'awaiting_payment', 'confirmed_at' => null];
        $on    = new DepositService(['enabled' => true, 'percent' => 50, 'message' => null]);
        $off   = new DepositService(['enabled' => false, 'percent' => 50, 'message' => null]);

        $this->assertNull($off->offer($order));
        $this->assertSame(['percent' => 50, 'amount' => '640.00', 'message' => null], $on->offer($order));
        $this->assertNull($on->offer(['payment_status' => 'partially_refunded'] + $order));

        $short   = ['amount_paid' => '639.99', 'payment_status' => 'partially_paid'] + $order;
        $reached = ['amount_paid' => '640.00'] + $short;
        $this->assertFalse($on->isReached($short));
        $this->assertTrue($on->isReached($reached));
        $this->assertFalse($off->isReached($reached));

        // L'achat suit la confirmation de la commande, pas le réglage du moment.
        $this->assertFalse(DepositService::allowsPurchase($reached));
        $this->assertTrue(DepositService::allowsPurchase(['confirmed_at' => '2026-12-29 10:00:00'] + $reached));
        $this->assertFalse(DepositService::allowsPurchase(['confirmed_at' => '2026-12-29 10:00:00', 'payment_status' => 'partially_refunded'] + $reached));
        $this->assertTrue(DepositService::allowsPurchase(['payment_status' => 'paid'] + $order));
    }

    public function testStatusesOnlyMoveAsAllowed(): void
    {
        $this->assertTrue(OrderStatus::Confirmed->isBefore(OrderStatus::Shipping));
        $this->assertFalse(PurchaseStatus::Draft->canBecome(PurchaseStatus::Approved));
        $this->assertTrue(PurchaseStatus::PendingApproval->requiresValidation(PurchaseStatus::Approved));
        $this->assertTrue(PurchaseStatus::Sent->requiresValidation(PurchaseStatus::Cancelled));
        $this->assertTrue(ProcurementStep::InPreparation->isBefore(ProcurementStep::GoodsReady));
        $this->assertFalse(RefundStatus::Requested->canBecome(RefundStatus::Completed));
    }

    public function testGroupageCostIsFullyShared(): void
    {
        $member = static fn (int $id, string $volume): array => ['shipment_id' => $id, 'shipment_number' => "EXP-{$id}", 'volume_m3' => $volume, 'missing_volume' => 0];

        $this->assertSame([1 => '33.33', 2 => '33.33', 3 => '33.34'], GroupageService::split('100', [$member(1, '1'), $member(2, '1'), $member(3, '1')], false));
        $this->assertSame([1 => '75.00', 2 => '25.00'], GroupageService::split('100', [$member(1, '3'), $member(2, '1')], false));

        $this->expectException(ApiException::class);
        GroupageService::split('100', [['missing_volume' => 1] + $member(1, '0')], false);
    }
}
