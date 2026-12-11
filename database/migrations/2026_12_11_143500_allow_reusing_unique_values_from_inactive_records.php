<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_email_unique');
        });

        Schema::table('cat_categorias', function (Blueprint $table) {
            $table->dropUnique('cat_categorias_categoria_unique');
        });

        Schema::table('eventos', function (Blueprint $table) {
            $table->dropUnique('eventos_titulo_unique');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unique('correo', 'users_email_unique');
        });

        Schema::table('cat_categorias', function (Blueprint $table) {
            $table->unique('categoria', 'cat_categorias_categoria_unique');
        });

        Schema::table('eventos', function (Blueprint $table) {
            $table->unique('titulo', 'eventos_titulo_unique');
        });
    }
};
