<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ColoniaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'cve_ent' => $this->cve_ent,
            'entidad' => $this->entidad,
            'cve_alc' => $this->cve_alc,
            'alc' => $this->alc,
            'cve_col' => $this->cve_col,
            'colonia' => $this->colonia,
            'clasif' => $this->clasif,
        ];
    }
}
