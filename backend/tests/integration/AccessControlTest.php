<?php

namespace Tests\integration;

use App\Exceptions\ApiException;
use App\Libraries\CurrentUser;
use App\Modules\Authentication\Services\AuthService;
use App\Modules\Authentication\Services\SessionService;
use App\Modules\Users\Enums\Role;
use App\Modules\Users\Services\AccountService;
use App\Modules\Users\Services\RoleService;
use App\Modules\Users\Services\StaffService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Auth;

/**
 * Nécessite une base MySQL de test migrée ; ignoré sinon. Chaque test est annulé à la fin.
 *
 * @internal
 */
final class AccessControlTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (config('Database')->tests['DBDriver'] !== 'MySQLi') {
            $this->markTestSkipped('Aucune base MySQL de test configurée.');
        }

        config(Auth::class)->jwtSecret = str_repeat('t', 32);
        db_connect()->transBegin();
    }

    protected function tearDown(): void
    {
        if (config('Database')->tests['DBDriver'] === 'MySQLi') {
            db_connect()->transRollback();
        }

        parent::tearDown();
    }

    private function member(Role $role, string $phone): CurrentUser
    {
        $id = AccountService::create()->open([
            'first_name'   => 'Test',
            'last_name'    => $role->name,
            'phone'        => $phone,
            'email'        => null,
            'password'     => 'motdepasse',
            'account_type' => $role->isStaff() ? 'staff' : 'individual',
        ], [$role]);

        return AccountService::create()->access($id, 'session') ?? $this->fail('Compte inactif.');
    }

    private function assertRefused(int $status, callable $action): void
    {
        try {
            $action();
            $this->fail('Un refus était attendu.');
        } catch (ApiException $e) {
            $this->assertSame($status, $e->status);
        }
    }

    public function testPartnerOnlyHasAssignedWork(): void
    {
        $this->assertSame(
            ['inquiries.view_assigned', 'purchases.update_assigned', 'purchases.view_assigned', 'supplier_quotes.create'],
            $this->member(Role::ChinaPartner, '+8613800000901')->permissions,
        );
        $this->assertSame([], $this->member(Role::Customer, '+243810000901')->permissions);
    }

    public function testAdminCannotReachSuperAdmin(): void
    {
        $admin   = $this->member(Role::Admin, '+243810000902');
        $super   = $this->member(Role::SuperAdmin, '+243810000903');
        $partner = $this->member(Role::ChinaPartner, '+8613800000902');
        $staff   = StaffService::create();

        $this->assertRefused(403, static fn () => $staff->changeStatus($super->id, 'suspended', $admin));
        $this->assertRefused(403, static fn () => $staff->changeRoles($partner->id, ['SUPER_ADMIN'], $admin));
        $this->assertRefused(409, static fn () => $staff->changeRoles($super->id, ['ADMIN'], $super));
        $this->assertRefused(422, static fn () => $staff->changeRoles($partner->id, ['CUSTOMER'], $super));
        $this->assertSame(['LOGISTICS_AGENT'], $staff->changeRoles($partner->id, ['LOGISTICS_AGENT'], $admin)['roles']);
    }

    public function testNobodyGrantsAPermissionTheyLack(): void
    {
        $admin   = $this->member(Role::Admin, '+243810000904');
        $service = RoleService::create();
        $partner = array_column($service->all(), null, 'code')['CHINA_PARTNER'];

        $this->assertRefused(403, static fn () => $service->changePermissions($partner['id'], ['settings.update'], $admin));
    }

    public function testOnlyThoseWhoAssignSeeTheCandidates(): void
    {
        $sales   = $this->member(Role::SalesAgent, '+243810000907');
        $partner = $this->member(Role::ChinaPartner, '+8613800000907');
        $staff   = StaffService::create();

        $partners = array_column($staff->candidates('supplier_quotes.create', $sales), 'id');
        $this->assertContains($partner->id, $partners);
        $this->assertNotContains($sales->id, $partners);

        $this->assertRefused(403, static fn () => $staff->candidates('supplier_quotes.create', $partner));
        $this->assertRefused(422, static fn () => $staff->candidates('users.update', $sales));
    }

    public function testSuspensionClosesTheSession(): void
    {
        $super    = $this->member(Role::SuperAdmin, '+243810000905');
        $partner  = $this->member(Role::ChinaPartner, '+8613800000905');
        $session  = AuthService::create()->login('+8613800000905', 'motdepasse');
        $sessions = SessionService::create();

        $this->assertSame($partner->id, $sessions->authenticate($session->accessToken)->id);

        StaffService::create()->changeStatus($partner->id, 'suspended', $super);

        $this->assertRefused(401, static fn () => $sessions->authenticate($session->accessToken));
        $this->assertRefused(401, static fn () => $sessions->refresh($session->refreshToken));
        $this->assertRefused(403, static fn () => AuthService::create()->login('+8613800000905', 'motdepasse'));
    }

    public function testStolenRefreshTokenClosesTheSession(): void
    {
        $this->member(Role::Customer, '+243810000906');
        $sessions = SessionService::create();
        $first    = AuthService::create()->login('+243810000906', 'motdepasse');
        $second   = $sessions->refresh($first->refreshToken);

        db_connect()->query('UPDATE refresh_tokens SET revoked_at = revoked_at - INTERVAL 5 MINUTE WHERE revoked_at IS NOT NULL');

        $this->assertRefused(401, static fn () => $sessions->refresh($first->refreshToken));
        $this->assertRefused(401, static fn () => $sessions->refresh($second->refreshToken));
    }
}
