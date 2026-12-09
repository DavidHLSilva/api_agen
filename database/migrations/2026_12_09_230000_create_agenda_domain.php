<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('name', 'nombre');
            $table->renameColumn('email', 'correo');
            $table->renameColumn('password', 'contrasenia');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('nombre', 250)->change();
            $table->string('apellido', 250)->after('nombre');
            $table->enum('tipo', ['admin', 'user'])->default('user')->after('contrasenia');
            $table->foreignId('id_usuario_creador')->nullable()->after('created_at')
                ->constrained('users')->nullOnDelete();
            $table->foreignId('id_usuario_editor')->nullable()->after('updated_at')
                ->constrained('users')->nullOnDelete();
            $table->boolean('activo')->default(true);
            $table->dropColumn(['email_verified_at', 'remember_token']);
        });

        Schema::create('cat_categorias', function (Blueprint $table) {
            $table->id();
            $table->string('categoria', 250);
            $table->timestamps();
            $table->foreignId('id_usuario_creador')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->foreignId('id_usuario_editor')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->boolean('activo')->default(true);
        });

        Schema::create('cat_colonias_cdmx', function (Blueprint $table) {
            $table->id();
            $table->integer('cve_ent');
            $table->string('entidad', 255);
            $table->integer('cve_alc');
            $table->string('alc', 255);
            $table->string('cve_col', 255);
            $table->string('colonia', 255);
            $table->string('clasif', 255);
            $table->boolean('activo')->default(true);
        });

        Schema::create('eventos', function (Blueprint $table) {
            $table->id();
            $table->string('titulo', 250);
            $table->string('subtitulo', 250)->nullable();
            $table->text('descripcion');
            $table->dateTime('fecha_inicio');
            $table->dateTime('fecha_fin')->nullable();
            $table->string('recinto', 250);
            $table->foreignId('id_colonia')->constrained('cat_colonias_cdmx')->restrictOnDelete();
            $table->decimal('costo', 12, 2);
            $table->string('img_url', 255)->nullable();
            $table->decimal('latitud', 10, 7)->nullable();
            $table->decimal('longitud', 11, 7)->nullable();
            $table->timestamps();
            $table->foreignId('id_usuario_creador')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->foreignId('id_usuario_editor')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->boolean('activo')->default(true);
        });

        Schema::create('categorias_eventos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_evento')->constrained('eventos')->cascadeOnDelete();
            $table->foreignId('id_categoria')->constrained('cat_categorias')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['id_evento', 'id_categoria']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categorias_eventos');
        Schema::dropIfExists('eventos');
        Schema::dropIfExists('cat_colonias_cdmx');
        Schema::dropIfExists('cat_categorias');

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_usuario_editor');
            $table->dropConstrainedForeignId('id_usuario_creador');
            $table->dropColumn(['apellido', 'tipo', 'activo']);
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('nombre', 'name');
            $table->renameColumn('correo', 'email');
            $table->renameColumn('contrasenia', 'password');
        });
    }
};
