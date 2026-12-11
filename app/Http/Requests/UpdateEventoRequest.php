<?php

namespace App\Http\Requests;

use App\Models\Evento;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;

class UpdateEventoRequest extends StoreEventoRequest
{
    public function rules(): array
    {
        return $this->baseRules([
            'titulo' => [
                'sometimes',
                'required',
                'string',
                'max:250',
                Rule::unique('eventos', 'titulo')
                    ->where('activo', true)
                    ->ignore($this->route('evento')),
            ],
            'descripcion' => ['sometimes', 'required', 'string'],
            'fecha_inicio' => ['sometimes', 'required', 'date'],
            'recinto' => ['sometimes', 'required', 'string', 'max:250'],
            'id_colonia' => array_merge(['sometimes'], $this->activeColoniaRules()),
            'costo' => ['sometimes', 'required', 'decimal:0,2', 'min:0'],
            'categorias' => ['sometimes', 'required', 'array', 'min:1'],
            'remove_image' => ['sometimes', 'boolean'],
        ]);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->boolean('remove_image') && $this->hasFile('imagen')) {
                $validator->errors()->add(
                    'imagen',
                    'No se puede reemplazar y retirar la imagen en la misma solicitud.',
                );
            }

            if (
                $validator->errors()->has('fecha_inicio')
                || $validator->errors()->has('fecha_fin')
            ) {
                return;
            }

            $evento = Evento::query()
                ->where('activo', true)
                ->find($this->route('evento'));

            if (! $evento) {
                return;
            }

            $fechaInicio = $this->exists('fecha_inicio')
                ? Carbon::parse($this->input('fecha_inicio'))
                : $evento->fecha_inicio;
            $fechaFin = $this->exists('fecha_fin')
                ? ($this->input('fecha_fin') ? Carbon::parse($this->input('fecha_fin')) : null)
                : $evento->fecha_fin;

            if ($fechaFin?->lt($fechaInicio)) {
                $validator->errors()->add(
                    'fecha_fin',
                    'La fecha de fin debe ser igual o posterior a la fecha de inicio.',
                );
            }
        });
    }
}
