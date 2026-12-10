<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_and_receive_jwt(): void
    {
        $user = User::factory()->create(['email' => 'ana@qvox.test']);

        $response = $this->postJson(route('api.auth.login'), [
            'email' => 'ana@qvox.test',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['access_token', 'token_type', 'expires_in', 'user' => ['id', 'name', 'role']])
            ->assertJsonPath('user.id', $user->id);

        $this->withToken($response->json('access_token'))
            ->getJson(route('api.auth.me'))
            ->assertOk()
            ->assertJsonPath('data.email', 'ana@qvox.test');
    }

    public function test_login_fails_with_spanish_messages(): void
    {
        $this->postJson(route('api.auth.login'), ['email' => 'no-es-correo'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Ingresa un correo electrónico válido.')
            ->assertJsonPath('errors.password.0', 'La contraseña es obligatoria.');
    }

    public function test_guest_cannot_access_protected_routes(): void
    {
        $this->getJson(route('api.tasks.index'))->assertUnauthorized();
    }
}
