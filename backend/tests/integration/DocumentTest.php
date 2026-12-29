<?php

namespace Tests\integration;

use App\Exceptions\ApiException;
use App\Modules\Administration\Enums\Setting;
use App\Modules\Administration\Services\ReferenceService;
use App\Modules\Administration\Services\SettingService;
use App\Modules\Authentication\Services\AuthService;
use App\Modules\Customers\Services\AddressService;
use App\Modules\Documents\Services\DocumentService;
use App\Modules\Orders\Services\OrderProgressService;
use App\Modules\Orders\Services\OrderService;
use App\Modules\Payments\Services\PaymentEmailService;
use App\Modules\Payments\Services\PaymentService;
use App\Modules\Quotations\Services\InquiryService;
use App\Modules\Quotations\Services\QuoteResponseService;
use App\Modules\Quotations\Services\QuoteService;
use App\Modules\Users\Enums\Role;
use App\Modules\Users\Services\AccountService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Auth;

/**
 * Devis, facture et reçu en PDF.
 * Nécessite une base MySQL de test migrée ; ignoré sinon. Chaque test est annulé à la fin.
 *
 * @internal
 */
final class DocumentTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private int $admin;
    private int $super;
    private int $customer;

    protected function setUp(): void
    {
        parent::setUp();

        if (config('Database')->tests['DBDriver'] !== 'MySQLi') {
            $this->markTestSkipped('Aucune base MySQL de test configurée.');
        }

        config(Auth::class)->jwtSecret = str_repeat('t', 32);
        db_connect()->transBegin();
        $this->admin    = $this->member(Role::Admin, '+243999400001');
        $this->super    = $this->member(Role::SuperAdmin, '+243999400002');
        $this->customer = $this->member(Role::Customer, '+243999400003');
        SettingService::create()->change(Setting::ServiceFee, ['percent' => '8', 'minimum' => '0']);
        SettingService::create()->change(Setting::PaymentInstructions, [['payment_method' => 'MOBILE_MONEY', 'label' => 'Compte officiel', 'details' => '+243 000 000 000']]);
        SettingService::create()->change(Setting::CompanyLegal, ['name' => 'Société Exemple', 'rccm' => 'CD/TEST/1', 'national_id' => null, 'tax_number' => 'T-1']);
    }

    protected function tearDown(): void
    {
        if (config('Database')->tests['DBDriver'] === 'MySQLi') {
            db_connect()->transRollback();
        }

        parent::tearDown();
    }

    public function testQuoteShowsOnlyWhatTheCustomerMayRead(): void
    {
        $id = $this->draft();
        $this->assertConflict(fn () => $this->documents()->quoteHtml(QuoteService::create()->details($id), $this->customer));

        QuoteService::create()->send($id, true);
        // Le devis complet de l'équipe, avec motif et coûts, donne le même document que celui du client.
        $staff    = $this->documents()->quoteHtml(QuoteService::create()->details($id), $this->customer);
        $customer = $this->documents()->quoteHtml(QuoteResponseService::create()->details($id, $this->customer), $this->customer);
        $this->assertSame($customer, $staff);

        $this->assertStringNotContainsString('Geste interne', $staff);
        $this->assertStringContainsString('Sac &lt;b&gt;cuir&lt;/b&gt;', $staff);
        $this->assertStringContainsString("1\u{00A0}050,00\u{00A0}USD", $staff);
        $this->assertStringContainsString('Société Exemple', $staff);
        $this->assertStringContainsString('RCCM : CD/TEST/1 · N° impôt : T-1', $staff);
        $this->assertStringNotContainsString('Id. Nat.', $staff);

        $this->assertStringStartsWith('%PDF-', $this->documents()->quote(QuoteService::create()->details($id), $this->customer));
    }

    public function testInvoiceFollowsThePayments(): void
    {
        $order = $this->order();
        $html  = $this->invoice($order);
        $this->assertStringContainsString('À payer', $html);
        $this->assertStringContainsString('Compte officiel', $html);
        $this->assertStringContainsString('Fixé après la pesée', $html);

        $this->pay($order, '1050');
        $html = $this->invoice($order);
        $this->assertStringContainsString('Payée</span>', $html);
        $this->assertStringNotContainsString('Compte officiel', $html);

        // Le transport reste hors du total, avec son propre solde.
        OrderService::create()->setShippingAmount($order, '120');
        $html = $this->invoice($order);
        $this->assertStringContainsString("1\u{00A0}050,00\u{00A0}USD", $html);
        $this->assertStringContainsString("120,00\u{00A0}USD", $html);
        $this->assertStringContainsString('Compte officiel', $html);
    }

    public function testCancelledOrderHasNoInvoice(): void
    {
        $order = $this->order();
        OrderProgressService::create()->cancelByCustomer($order, $this->customer);
        $this->assertConflict(fn () => $this->invoice($order));
    }

    public function testReceiptNeedsAConfirmedPayment(): void
    {
        $order   = $this->order();
        $payment = $this->declare($order, '50');
        $this->assertConflict(fn () => $this->receipt($payment));

        PaymentService::create()->confirm($payment, $this->super);
        $html = $this->receipt($payment);
        $this->assertStringContainsString("50,00\u{00A0}USD", $html);
        $this->assertStringContainsString('Paiement confirmé', $html);
        $this->assertStringNotContainsString('Prénom', $html);
    }

    public function testConfirmedPaymentIsEmailedWithItsReceipt(): void
    {
        db_connect()->table('users')->where('id', $this->customer)->update(['email' => 'client.recu@example.com']);
        $order   = $this->order();
        $payment = $this->declare($order, '50');
        $queued  = static fn (): int => db_connect()->table('notifications')->where('channel', 'email')->like('data', 'payment_receipt')
            ->where("JSON_EXTRACT(data, '$.id') = {$payment}", null, false)->countAllResults();
        $this->assertSame(0, $queued());

        PaymentService::create()->confirm($payment, $this->super);
        $this->assertSame(1, $queued());
        $email = PaymentEmailService::create()->receipt($payment);

        foreach ([$email->html, $email->text] as $content) {
            $content = str_replace("\u{00A0}", ' ', $content);

            foreach (['50,00 USD', '1 000,00 USD', "/compte/paiements/{$payment}"] as $expected) {
                $this->assertStringContainsString($expected, $content);
            }
        }

        $this->assertStringStartsWith('recu-PAY-', array_key_first($email->pdfs));
        $this->assertStringStartsWith('%PDF-', array_values($email->pdfs)[0]);

        // Le transport garde son propre solde.
        OrderService::create()->setShippingAmount($order, '120');
        $freight = $this->declare($order, '20', 'shipping');
        PaymentService::create()->confirm($freight, $this->super);
        $this->assertStringContainsString('Reste à payer, transport international : 100,00 USD', PaymentEmailService::create()->receipt($freight)->text);
    }

    public function testEachDocumentFollowsTheRightsOfItsRecord(): void
    {
        $order   = $this->order();
        $quote   = OrderService::create()->detailsForStaff($order)['quote_id'];
        $payment = $this->declare($order, '50');
        PaymentService::create()->confirm($payment, $this->super);
        $this->member(Role::Customer, '+243999400004');

        $token = static fn (string $phone): string => AuthService::create()->login($phone, 'motdepasse')->accessToken;
        $admin = $token('+243999400001');
        $owner = $token('+243999400003');
        $other = $token('+243999400004');

        foreach (["quotes/{$quote}", "orders/{$order}", "payments/{$payment}"] as $record) {
            $this->assertSame(200, $this->download("me/{$record}/pdf", $owner));
            $this->assertSame(200, $this->download("admin/{$record}/pdf", $admin));
            $this->assertSame(404, $this->download("me/{$record}/pdf", $other));
            $this->assertSame(403, $this->download("admin/{$record}/pdf", $owner));
            $this->assertSame(401, $this->download("me/{$record}/pdf", null));
        }
    }

    private function download(string $path, ?string $token): int
    {
        service('authContext')->set(null);
        $headers = $token === null ? [] : ['Authorization' => "Bearer {$token}"];

        try {
            $response = $this->withHeaders($headers)->get("api/v1/{$path}")->response();
        } catch (ApiException $e) {
            return $e->status;
        }

        $this->assertSame('application/pdf', $response->getHeaderLine('Content-Type'));
        $this->assertStringStartsWith('%PDF-', (string) $response->getBody());

        return $response->getStatusCode();
    }

    private function documents(): DocumentService
    {
        return DocumentService::create();
    }

    private function invoice(int $order): string
    {
        return $this->documents()->invoiceHtml(OrderService::create()->detailsForStaff($order), $this->customer);
    }

    private function receipt(int $payment): string
    {
        return $this->documents()->receiptHtml(PaymentService::create()->detailsForStaff($payment), $this->customer);
    }

    /** 100 sacs à 10 USD, 50 USD de frais au lieu de 80. */
    private function draft(): int
    {
        $inquiry = InquiryService::create()->submit($this->customer, ['title' => null, 'message' => null, 'preferred_currency' => null, 'destination_address_id' => null], [
            ['product_id' => null, 'variant_id' => null, 'product_name' => 'Sac', 'reference_url' => null, 'quantity' => 100, 'specifications' => null, 'note' => null],
        ]);
        $item = (int) db_connect()->table('inquiry_items')->where('inquiry_id', $inquiry)->get()->getRowArray()['id'];

        return QuoteService::create()->draft(
            $inquiry,
            ['service_fee' => '50', 'fee_reason' => 'Geste interne', 'other_fees' => null, 'shipping_estimate' => '120', 'payment_terms' => null, 'terms' => null, 'estimated_delay_days' => 30, 'valid_until' => null],
            [['inquiry_item_id' => $item, 'supplier_quote_id' => null, 'description' => 'Sac <b>cuir</b>', 'quantity' => 100, 'unit_price' => '10']],
            $this->admin,
        );
    }

    private function order(): int
    {
        $quote = $this->draft();
        QuoteService::create()->send($quote, true);
        $address = AddressService::create()->add($this->customer, [
            'recipient_name' => 'Destinataire', 'recipient_phone' => '+243999000003', 'address_line1' => 'Avenue du Port', 'address_line2' => null, 'landmark' => null,
            'label'          => null, 'postal_code' => null, 'country_id' => null, 'province_id' => null, 'city_id' => null, 'address_type' => null, 'is_default' => true,
        ]);

        return QuoteResponseService::create()->accept($quote, $this->customer, $address['id'], null);
    }

    private function pay(int $order, string $amount): void
    {
        PaymentService::create()->confirm($this->declare($order, $amount), $this->super);
    }

    private function declare(int $order, string $amount, ?string $purpose = null): int
    {
        return PaymentService::create()->declare($order, [
            'purpose' => $purpose, 'payment_method_id' => array_column(ReferenceService::create()->all()['payment_methods'], 'id', 'code')['MOBILE_MONEY'],
            'amount'  => $amount, 'currency_code' => 'USD', 'transaction_reference' => bin2hex(random_bytes(8)), 'paid_at' => null,
        ], null, $this->admin, null);
    }

    private function assertConflict(callable $action): void
    {
        try {
            $action();
        } catch (ApiException $e) {
            $this->assertSame(409, $e->status);

            return;
        }

        $this->fail('Refus 409 attendu.');
    }

    private function member(Role $role, string $phone): int
    {
        return AccountService::create()->open([
            'first_name'   => $role === Role::Customer ? 'Client' : 'Prénom', 'last_name' => 'Essai', 'phone' => $phone, 'email' => null, 'password' => 'motdepasse',
            'account_type' => $role->isStaff() ? 'staff' : 'individual',
        ], [$role]);
    }
}
