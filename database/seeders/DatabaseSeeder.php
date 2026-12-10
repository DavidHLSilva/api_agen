<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Categoria;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['correo' => 'admin@example.com'],
            [
                'nombre' => 'Usuario',
                'apellido' => 'Administrador',
                'contrasenia' => 'password',
                'tipo' => 'admin',
                'activo' => true,
            ],
        );

        $this->call(CatColoniasCdmxSeeder::class);

        Categoria::query()->updateOrCreate(
            ['categoria' => 'Música'],
            ['id_usuario_creador' => null],
        );
        Categoria::query()->updateOrCreate(
            ['categoria' => 'Teatro'],
            ['id_usuario_creador' => null],
        );
        Categoria::query()->updateOrCreate(
            ['categoria' => 'Cine'],
            ['id_usuario_creador' => null],
        );
        Categoria::query()->updateOrCreate(
            ['categoria' => 'Danza'],
            ['id_usuario_creador' => null],
        );
        Categoria::query()->updateOrCreate(
            ['categoria' => 'Deportes'],
            ['id_usuario_creador' => null],
        );
    }
}
