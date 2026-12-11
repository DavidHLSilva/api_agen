<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserAndCategoriaTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_audit_a_user_without_exposing_password(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin, 'api')->postJson('/api/usuarios', [
            'nombre' => 'Ana',
            'apellido' => 'López',
            'correo' => 'ana@example.com',
            'contrasenia' => 'secret123',
            'tipo' => 'user',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.nombre', 'Ana')
            ->assertJsonPath('data.id_usuario_creador', $admin->id)
            ->assertJsonMissingPath('data.contrasenia');

        $this->assertDatabaseHas('users', [
            'correo' => 'ana@example.com',
            'tipo' => 'user',
            'activo' => true,
            'id_usuario_creador' => $admin->id,
        ]);
    }

    public function test_admin_can_update_and_logically_delete_a_category(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin, 'api');

        $created = $this->postJson('/api/categorias', [
            'categoria' => 'Música',
        ])->assertCreated();

        $id = $created->json('data.id');

        $this->putJson("/api/categorias/{$id}", [
            'categoria' => 'Música y danza',
        ])
            ->assertOk()
            ->assertJsonPath('data.categoria', 'Música y danza')
            ->assertJsonPath('data.id_usuario_editor', $admin->id);

        $this->deleteJson("/api/categorias/{$id}")
            ->assertNoContent();

        $this->assertDatabaseHas('cat_categorias', [
            'id' => $id,
            'activo' => false,
        ]);
        $this->getJson("/api/categorias/{$id}")->assertNotFound();
    }

    public function test_duplicate_email_and_invalid_role_are_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['correo' => 'existing@example.com']);

        $this->actingAs($admin, 'api')->postJson('/api/usuarios', [
            'nombre' => 'Ana',
            'apellido' => 'López',
            'correo' => 'existing@example.com',
            'contrasenia' => 'secret123',
            'tipo' => 'owner',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['correo', 'tipo']);
    }

    public function test_inactive_unique_values_can_be_reused(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create([
            'correo' => 'reactivar@example.com',
            'activo' => false,
        ]);

        $this->actingAs($admin, 'api')
            ->postJson('/api/usuarios', [
                'nombre' => 'Usuario',
                'apellido' => 'Nuevo',
                'correo' => 'reactivar@example.com',
                'contrasenia' => 'secret123',
                'tipo' => 'user',
            ])
            ->assertCreated();

        $categoria = \App\Models\Categoria::query()->create([
            'categoria' => 'Reciclable',
            'activo' => false,
        ]);

        $this->postJson('/api/categorias', [
            'categoria' => $categoria->categoria,
        ])->assertCreated();
    }
}
