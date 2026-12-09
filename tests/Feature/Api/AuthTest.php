<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->admin()->create([
            'correo' => 'admin@example.com',
            'contrasenia' => 'secret123',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'correo' => 'admin@example.com',
            'contrasenia' => 'secret123',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('token_type', 'bearer')
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.tipo', 'admin')
            ->assertJsonMissingPath('user.contrasenia')
            ->assertJsonStructure(['access_token', 'expires_in']);
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->create([
            'correo' => 'inactive@example.com',
            'contrasenia' => 'secret123',
            'activo' => false,
        ]);

        $this->postJson('/api/auth/login', [
            'correo' => 'inactive@example.com',
            'contrasenia' => 'secret123',
        ])->assertUnauthorized();
    }

    public function test_token_can_authenticate_refresh_and_logout(): void
    {
        $user = User::factory()->create([
            'correo' => 'user@example.com',
            'contrasenia' => 'secret123',
        ]);

        $token = $this->postJson('/api/auth/login', [
            'correo' => $user->correo,
            'contrasenia' => 'secret123',
        ])->json('access_token');

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);

        $this->app['auth']->forgetGuards();

        $refreshedToken = $this->withToken($token)
            ->postJson('/api/auth/refresh')
            ->assertOk()
            ->json('access_token');

        $payload = fn (string $jwt): array => json_decode(
            base64_decode(strtr(explode('.', $jwt)[1], '-_', '+/')),
            true,
        );
        $this->assertNotSame($payload($token)['jti'], $payload($refreshedToken)['jti']);

        $this->app['auth']->forgetGuards();

        $this->withToken($refreshedToken)
            ->postJson('/api/auth/logout')
            ->assertNoContent();

        $this->app['auth']->forgetGuards();

        $this->withToken($refreshedToken)
            ->getJson('/api/auth/me')
            ->assertUnauthorized();
    }

    public function test_private_endpoints_require_authentication_and_role(): void
    {
        $this->getJson('/api/categorias')->assertUnauthorized();

        $this->actingAs(User::factory()->create(), 'api')
            ->getJson('/api/categorias')
            ->assertForbidden();

        $this->actingAs(User::factory()->admin()->create(), 'api')
            ->getJson('/api/eventos')
            ->assertForbidden();
    }
}
