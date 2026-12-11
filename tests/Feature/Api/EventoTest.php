<?php

namespace Tests\Feature\Api;

use App\Models\Categoria;
use App\Models\Colonia;
use App\Models\Evento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EventoTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_and_update_event_categories_atomically(): void
    {
        $user = User::factory()->create();
        [$colonia, $musica, $teatro] = $this->domainFixtures();
        $this->actingAs($user, 'api');

        $created = $this->postJson('/api/eventos', [
            'titulo' => 'Festival cultural',
            'descripcion' => 'Un festival para la ciudad.',
            'fecha_inicio' => '2027-01-10 18:00:00',
            'fecha_fin' => '2027-01-10 21:00:00',
            'recinto' => 'Foro central',
            'id_colonia' => $colonia->id,
            'costo' => '100.50',
            'categorias' => [$musica->id],
        ])->assertCreated();

        $eventoId = $created->json('data.id');
        $created
            ->assertJsonPath('data.id_usuario_creador', $user->id)
            ->assertJsonPath('data.categorias.0.id', $musica->id);

        $this->putJson("/api/eventos/{$eventoId}", [
            'titulo' => 'Festival actualizado',
            'costo' => '0',
            'categorias' => [$teatro->id],
        ])
            ->assertOk()
            ->assertJsonPath('data.titulo', 'Festival actualizado')
            ->assertJsonPath('data.costo', '0.00')
            ->assertJsonPath('data.categorias.0.id', $teatro->id)
            ->assertJsonPath('data.id_usuario_editor', $user->id);

        $this->assertDatabaseMissing('categorias_eventos', [
            'id_evento' => $eventoId,
            'id_categoria' => $musica->id,
        ]);
        $this->assertDatabaseHas('categorias_eventos', [
            'id_evento' => $eventoId,
            'id_categoria' => $teatro->id,
        ]);
    }

    public function test_event_rejects_inactive_relations_and_invalid_dates(): void
    {
        $user = User::factory()->create();
        [$colonia, $categoria] = $this->domainFixtures();
        $colonia->update(['activo' => false]);
        $categoria->update(['activo' => false]);
        $this->actingAs($user, 'api');

        $this->postJson('/api/eventos', [
            'titulo' => 'Evento inválido',
            'descripcion' => 'Descripción.',
            'fecha_inicio' => '2027-01-10 20:00:00',
            'fecha_fin' => '2027-01-09 20:00:00',
            'recinto' => 'Foro',
            'id_colonia' => $colonia->id,
            'costo' => '-1',
            'categorias' => [$categoria->id],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'fecha_fin',
                'id_colonia',
                'costo',
                'categorias.0',
            ]);

        $this->assertDatabaseCount('eventos', 0);
    }

    public function test_partial_date_update_is_validated_against_existing_dates(): void
    {
        $user = User::factory()->create();
        [$colonia, $categoria] = $this->domainFixtures();
        $evento = Evento::query()->create([
            'titulo' => 'Evento',
            'descripcion' => 'Descripción.',
            'fecha_inicio' => '2027-01-10 18:00:00',
            'fecha_fin' => '2027-01-10 21:00:00',
            'recinto' => 'Foro',
            'id_colonia' => $colonia->id,
            'costo' => '0.00',
            'id_usuario_creador' => $user->id,
        ]);
        $evento->categorias()->sync([$categoria->id]);

        $this->actingAs($user, 'api')
            ->putJson("/api/eventos/{$evento->id}", [
                'fecha_inicio' => '2027-01-10 22:00:00',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['fecha_fin']);
    }

    public function test_event_image_is_stored_replaced_and_removed(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        [$colonia, $categoria] = $this->domainFixtures();
        $this->actingAs($user, 'api');

        $created = $this->post('/api/eventos', [
            'titulo' => 'Evento con imagen',
            'descripcion' => 'Descripción.',
            'fecha_inicio' => '2027-01-10 18:00:00',
            'recinto' => 'Foro',
            'id_colonia' => $colonia->id,
            'costo' => '0.00',
            'categorias' => [$categoria->id],
            'imagen' => UploadedFile::fake()->image('evento.jpg', 320, 180),
        ], ['Accept' => 'application/json'])->assertCreated();

        $evento = Evento::query()->findOrFail($created->json('data.id'));
        $originalPath = $evento->img_url;
        $this->assertMatchesRegularExpression('/\.(jpg|jpeg|png|webp)$/', $originalPath);
        $this->assertTrue(Storage::disk('public')->exists($originalPath));

        $this->post("/api/eventos/{$evento->id}", [
            '_method' => 'PUT',
            'imagen' => UploadedFile::fake()->image('nueva.png', 200, 200),
        ], ['Accept' => 'application/json'])->assertOk();

        $replacementPath = $evento->refresh()->img_url;
        $this->assertNotSame($originalPath, $replacementPath);
        $this->assertFalse(Storage::disk('public')->exists($originalPath));
        $this->assertTrue(Storage::disk('public')->exists($replacementPath));

        $this->putJson("/api/eventos/{$evento->id}", [
            'remove_image' => true,
        ])->assertOk()->assertJsonPath('data.img_url', null);

        $this->assertFalse(Storage::disk('public')->exists($replacementPath));
    }

    public function test_inactive_event_title_can_be_reused(): void
    {
        $user = User::factory()->create();
        [$colonia, $categoria] = $this->domainFixtures();

        Evento::query()->create([
            'titulo' => 'Título reutilizable',
            'descripcion' => 'Evento inactivo.',
            'fecha_inicio' => '2027-01-10 18:00:00',
            'recinto' => 'Foro',
            'id_colonia' => $colonia->id,
            'costo' => '0.00',
            'activo' => false,
            'id_usuario_creador' => $user->id,
        ]);

        $this->actingAs($user, 'api')->postJson('/api/eventos', [
            'titulo' => 'Título reutilizable',
            'descripcion' => 'Evento activo.',
            'fecha_inicio' => '2027-02-10 18:00:00',
            'recinto' => 'Foro',
            'id_colonia' => $colonia->id,
            'costo' => '0.00',
            'categorias' => [$categoria->id],
        ])->assertCreated();
    }

    private function domainFixtures(): array
    {
        $colonia = Colonia::query()->create([
            'cve_ent' => 9,
            'entidad' => 'Ciudad de México',
            'cve_alc' => 2,
            'alc' => 'Azcapotzalco',
            'cve_col' => '02-001',
            'colonia' => 'Centro',
            'clasif' => 'urbana',
        ]);
        $musica = Categoria::query()->create([
            'categoria' => 'Música',
            'id_usuario_creador' => null,
        ]);
        $teatro = Categoria::query()->create([
            'categoria' => 'Teatro',
            'id_usuario_creador' => null,
        ]);

        return [$colonia, $musica, $teatro];
    }
}
