<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Colonia extends Model
{
    use HasFactory;

    protected $table = 'cat_colonias_cdmx';

    public $timestamps = false;

    protected $fillable = [
        'cve_ent',
        'entidad',
        'cve_alc',
        'alc',
        'cve_col',
        'colonia',
        'clasif',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'cve_ent' => 'integer',
            'cve_alc' => 'integer',
        ];
    }
}
