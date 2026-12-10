<?php

namespace Tests\Feature;

use App\Events\UserAccessChanged;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_lists_users_with_status_counts(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->count(2)->create();
        User::factory()->inactive()->create();

        $this->actingAs($admin, 'api')
            ->getJson(route('api.users.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.is_active', false)
            ->assertJsonPath('counts.active', 3)
            ->assertJsonPath('counts.inactive', 1)
            ->assertJsonPath('counts.all', 4);
    }

    public function test_member_cannot_manage_users(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member, 'api')->getJson(route('api.users.index'))->assertForbidden();
        $this->actingAs($member, 'api')
            ->postJson(route('api.users.store'), ['name' => 'Nuevo', 'email' => 'nuevo@qvox.test', 'role' => 'member', 'password' => 'secreta123'])
            ->assertForbidden();
    }

    public function test_admin_creates_user_with_spanish_validation(): void
    {
        Event::fake([UserAccessChanged::class]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'api')
            ->postJson(route('api.users.store'), ['name' => 'X', 'email' => $admin->email, 'role' => 'jefe', 'password' => '123'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Ya existe un usuario con este correo electrónico.')
            ->assertJsonPath('errors.role.0', 'El rol debe ser "admin" o "member".');

        $this->actingAs($admin, 'api')
            ->postJson(route('api.users.store'), ['name' => 'Sofía Herrera', 'email' => 'sofia@qvox.test', 'role' => 'member', 'password' => 'secreta123'])
            ->assertCreated()
            ->assertJsonPath('data.is_active', true);

        Event::assertDispatched(UserAccessChanged::class, fn (UserAccessChanged $event): bool => $event->action === 'created');
    }

    public function test_deactivating_user_broadcasts_and_blocks_access(): void
    {
        Event::fake([UserAccessChanged::class]);
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();

        $this->actingAs($admin, 'api')
            ->patchJson(route('api.users.update', $member), ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        Event::assertDispatched(UserAccessChanged::class, fn (UserAccessChanged $event): bool => $event->user->is($member)
            && $event->action === 'deactivated');

        $this->actingAs($member->fresh(), 'api')
            ->getJson(route('api.dashboard'))
            ->assertForbidden()
            ->assertJsonPath('code', 'account_disabled');
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->inactive()->create();

        $this->postJson(route('api.auth.login'), ['email' => $user->email, 'password' => 'password'])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'account_disabled');
    }

    public function test_role_change_broadcasts_and_admin_cannot_demote_or_disable_self(): void
    {
        Event::fake([UserAccessChanged::class]);
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();

        $this->actingAs($admin, 'api')
            ->patchJson(route('api.users.update', $member), ['role' => 'admin'])
            ->assertOk()
            ->assertJsonPath('data.role', 'admin');

        Event::assertDispatched(UserAccessChanged::class, fn (UserAccessChanged $event): bool => $event->action === 'role_changed');

        $this->actingAs($admin, 'api')
            ->patchJson(route('api.users.update', $admin), ['role' => 'member', 'is_active' => false])
            ->assertUnprocessable()
            ->assertJsonPath('errors.role.0', 'No puedes quitarte tu propio rol de administrador.')
            ->assertJsonPath('errors.is_active.0', 'No puedes desactivar tu propia cuenta.');
    }
}
