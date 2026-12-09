<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Evento extends Model
{
    use HasFactory;

    protected $table = 'eventos';

    protected $fillable = [
        'titulo',
        'subtitulo',
        'descripcion',
        'fecha_inicio',
        'fecha_fin',
        'recinto',
        'id_colonia',
        'costo',
        'img_url',
        'latitud',
        'longitud',
        'activo',
        'id_usuario_creador',
        'id_usuario_editor',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'datetime',
            'fecha_fin' => 'datetime',
            'costo' => 'decimal:2',
            'latitud' => 'decimal:7',
            'longitud' => 'decimal:7',
            'activo' => 'boolean',
        ];
    }

    public function colonia(): BelongsTo
    {
        return $this->belongsTo(Colonia::class, 'id_colonia');
    }

    public function categorias(): BelongsToMany
    {
        return $this->belongsToMany(
            Categoria::class,
            'categorias_eventos',
            'id_evento',
            'id_categoria',
        )->withTimestamps();
    }
}
