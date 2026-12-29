<?php

namespace Tests\integration;

use App\Exceptions\ApiException;
use App\Libraries\CurrentUser;
use App\Modules\Administration\Enums\Setting;
use App\Modules\Administration\Services\SettingService;
use App\Modules\Notifications\Models\NotificationModel;
use App\Modules\Products\Services\ProductService;
use App\Modules\Products\Services\VariantService;
use App\Modules\Quotations\Services\InquiryEmailService;
use App\Modules\Quotations\Services\InquiryService;
use App\Modules\Quotations\Services\SourcingService;
use App\Modules\Users\Enums\Role;
use App\Modules\Users\Services\AccountService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * E-mail envoyé à l'équipe quand un client soumet une demande.
 * Nécessite une base MySQL de test migrée ; ignoré sinon. Chaque test est annulé à la fin.
 *
 * @internal
 */
final class InquiryEmailTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (config('Database')->tests['DBDriver'] !== 'MySQLi') {
            $this->markTestSkipped('Aucune base MySQL de test configurée.');
        }

        db_connect()->transBegin();
    }

    protected function tearDown(): void
    {
        if (config('Database')->tests['DBDriver'] === 'MySQLi') {
            db_connect()->transRollback();
        }

        parent::tearDown();
    }

    public function testOnlyTeamMembersWithAnAddressReceiveTheEmail(): void
    {
        $this->member(Role::SuperAdmin, '+243999000001', 'equipe@example.com');
        $this->member(Role::SuperAdmin, '+243999000002', null);
        $this->member(Role::ChinaPartner, '+243999000003', 'partenaire@example.com');
        $id = $this->submit([$this->line(['product_name' => 'Sac'])]);

        $queued = array_values(array_filter(
            model(NotificationModel::class)->queued(100),
            static fn (array $row): bool => str_contains((string) $row['data'], 'inquiry_submitted') && json_decode($row['data'], true)['id'] === $id,
        ));
        $emails = array_column($queued, 'email');
        $this->assertContains('equipe@example.com', $emails);
        $this->assertNotContains('partenaire@example.com', $emails);
        $this->assertNotContains('client@example.com', $emails);
        $this->assertNotContains(null, $emails);
    }

    public function testEmailShowsProductDetailsAndTierPrice(): void
    {
        $admin     = $this->member(Role::SuperAdmin, '+243999000001', null);
        $productId = ProductService::create()->add([
            'name' => 'Lampe solaire', 'sku' => 'LAMPE-1', 'brand' => 'Soleil', 'category_id' => null, 'short_description' => 'Lampe étanche', 'description' => null,
        ], $admin);
        $variantId = VariantService::create()->add($productId, [
            'name' => 'Noire', 'sku' => 'LAMPE-1-N', 'attributes' => ['Couleur' => 'Noir'], 'indicative_price' => '10', 'minimum_order_quantity' => 1, 'weight_kg' => '0.350', 'is_active' => true,
        ]);
        VariantService::create()->setPriceTiers($variantId, [['min_quantity' => 50, 'unit_price' => '8.50'], ['min_quantity' => 500, 'unit_price' => '7']]);
        db_connect()->table('products')->where('id', $productId)->update(['publication_status' => 'published']);

        $email = InquiryEmailService::create()->submitted($this->submit([
            $this->line(['product_id' => $productId, 'variant_id' => $variantId, 'quantity' => 100]),
            $this->line(['product_name' => 'Tissu', 'note' => 'Bleu <b>ciel</b>']),
        ]));

        // 100 unités : palier de 50 atteint, celui de 500 non.
        foreach (['8,50', '850,00', 'LAMPE-1-N', 'Soleil', 'Couleur', 'Noir', '35', 'Lampe étanche', '1 produit sans prix'] as $expected) {
            $this->assertStringContainsString($expected, str_replace("\u{00A0}", ' ', $email->html));
        }

        $this->assertStringContainsString('Bleu &lt;b&gt;ciel&lt;/b&gt;', $email->html);
        $this->assertStringNotContainsString('<b>ciel', $email->html);
        $this->assertStringContainsString("850,00 USD", $email->text);
    }

    public function testShownPriceIsKeptForTheTeamAndHiddenFromThePartner(): void
    {
        $adminId   = $this->member(Role::SuperAdmin, '+243999000001', null);
        $partnerId = $this->member(Role::ChinaPartner, '+243999000003', null);
        $productId = ProductService::create()->add([
            'name' => 'Lampe', 'sku' => 'LAMPE-2', 'brand' => null, 'category_id' => null, 'short_description' => null, 'description' => null,
        ], $adminId);
        $variant   = ['name' => 'Noire', 'sku' => 'LAMPE-2-N', 'attributes' => null, 'indicative_price' => '10', 'minimum_order_quantity' => 1, 'weight_kg' => null, 'is_active' => true];
        $variantId = VariantService::create()->add($productId, $variant);
        VariantService::create()->setPriceTiers($variantId, [['min_quantity' => 50, 'unit_price' => '8.50']]);
        db_connect()->table('products')->where('id', $productId)->update(['publication_status' => 'published']);

        $id = $this->submit([
            $this->line(['product_id' => $productId, 'variant_id' => $variantId, 'quantity' => 100]),
            $this->line(['product_name' => 'Tissu']),
        ]);

        // Le catalogue change après la demande.
        db_connect()->table('product_price_tiers')->where('variant_id', $variantId)->update(['unit_price' => '9.10']);

        $items = InquiryService::create()->detailsForStaff($id, new CurrentUser($adminId, [], [], 'session'))['items'];
        $this->assertSame(['8.50', null], array_column($items, 'shown_price'));
        $this->assertSame(['9.10', null], array_column($items, 'catalog_price'));
        $this->assertStringContainsString('850,00', str_replace("\u{00A0}", ' ', InquiryEmailService::create()->submitted($id)->html));

        InquiryService::create()->assign($id, null, $partnerId);
        $seen = json_encode(SourcingService::create()->detailsForPartner($id, $partnerId), JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString('8.50', $seen);
        $this->assertStringNotContainsString('shown_price', $seen);
        $this->assertStringNotContainsString('catalog_price', $seen);
    }

    public function testInquiryBelowTheMinimumIsRefusedUnlessAPriceIsUnknown(): void
    {
        SettingService::create()->change(Setting::OrderMinimum, '100.00');
        $productId = ProductService::create()->add([
            'name' => 'Lampe', 'sku' => 'LAMPE-3', 'brand' => null, 'category_id' => null, 'short_description' => null, 'description' => null,
        ], $this->member(Role::SuperAdmin, '+243999000001', null));
        $variantId = VariantService::create()->add($productId, ['name' => 'Noire', 'sku' => 'LAMPE-3-N', 'attributes' => null, 'indicative_price' => '10', 'minimum_order_quantity' => 1, 'weight_kg' => null, 'is_active' => true]);
        db_connect()->table('products')->where('id', $productId)->update(['publication_status' => 'published']);
        $customer = $this->member(Role::Customer, '+243999000009', null);
        $lamps    = fn (int $quantity): array => $this->line(['product_id' => $productId, 'variant_id' => $variantId, 'quantity' => $quantity]);
        $send     = static fn (array $items): int => InquiryService::create()->submit($customer, ['title' => null, 'message' => null, 'preferred_currency' => null, 'destination_address_id' => null], $items);

        $this->assertGreaterThan(0, $send([$lamps(10)]));
        $this->assertGreaterThan(0, $send([$lamps(1), $this->line(['product_name' => 'Tissu'])]));
        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('Votre demande est de 90.00 USD.');
        $send([$lamps(9)]);
    }

    public function testCustomerReceivesOneConfirmationWithoutTeamLink(): void
    {
        $id     = $this->submit([$this->line(['product_name' => 'Sac'])]);
        $queued = array_filter(
            model(NotificationModel::class)->queued(100),
            static fn (array $row): bool => str_contains((string) $row['data'], 'inquiry_received') && json_decode($row['data'], true)['id'] === $id,
        );
        $this->assertSame(['client@example.com'], array_values(array_column($queued, 'email')));

        $email = InquiryEmailService::create()->received($id);
        $this->assertStringContainsString("/compte/demandes/{$id}", $email->html);
        $this->assertStringContainsString('Votre demande est bien reçue', $email->html);

        foreach ([$email->html, $email->text] as $content) {
            $this->assertStringNotContainsString('/admin/', $content);
            $this->assertStringNotContainsString('non vérifié', $content);
        }
    }

    /** @param list<array<string, mixed>> $items */
    private function submit(array $items): int
    {
        $customer = $this->member(Role::Customer, '+243999000009', 'client@example.com');

        return InquiryService::create()->submit($customer, ['title' => null, 'message' => 'Bonjour', 'preferred_currency' => null, 'destination_address_id' => null], $items);
    }

    /**
     * @param array<string, mixed> $values
     *
     * @return array<string, mixed>
     */
    private function line(array $values): array
    {
        return $values + ['product_id' => null, 'variant_id' => null, 'product_name' => null, 'reference_url' => null, 'quantity' => 2, 'specifications' => null, 'note' => null];
    }

    private function member(Role $role, string $phone, ?string $email): int
    {
        return AccountService::create()->open([
            'first_name'   => 'Test', 'last_name' => 'Equipe', 'phone' => $phone, 'email' => $email, 'password' => 'motdepasse',
            'account_type' => $role->isStaff() ? 'staff' : 'individual',
        ], [$role]);
    }
}
