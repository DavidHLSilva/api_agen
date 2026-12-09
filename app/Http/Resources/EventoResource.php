<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EventoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'titulo' => $this->titulo,
            'subtitulo' => $this->subtitulo,
            'descripcion' => $this->descripcion,
            'fecha_inicio' => $this->fecha_inicio?->toIso8601String(),
            'fecha_fin' => $this->fecha_fin?->toIso8601String(),
            'recinto' => $this->recinto,
            'costo' => $this->costo,
            'img_url' => $this->img_url
                ? asset('storage/'.$this->img_url)
                : null,
            'latitud' => $this->latitud,
            'longitud' => $this->longitud,
            'activo' => $this->activo,
            'colonia' => new ColoniaResource($this->whenLoaded('colonia')),
            'categorias' => CategoriaResource::collection($this->whenLoaded('categorias')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'id_usuario_creador' => $this->id_usuario_creador,
            'id_usuario_editor' => $this->id_usuario_editor,
        ];
    }
}
