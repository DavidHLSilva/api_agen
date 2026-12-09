<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Categoria extends Model
{
    use HasFactory;

    protected $table = 'cat_categorias';

    protected $fillable = [
        'categoria',
        'activo',
        'id_usuario_creador',
        'id_usuario_editor',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function eventos(): BelongsToMany
    {
        return $this->belongsToMany(
            Evento::class,
            'categorias_eventos',
            'id_categoria',
            'id_evento',
        )->withTimestamps();
    }
}
