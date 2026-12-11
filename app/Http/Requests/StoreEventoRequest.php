<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEventoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return $this->baseRules([
            'titulo' => [
                'required',
                'string',
                'max:250',
                Rule::unique('eventos', 'titulo')->where('activo', true),
            ],
            'descripcion' => ['required', 'string'],
            'fecha_inicio' => ['required', 'date'],
            'recinto' => ['required', 'string', 'max:250'],
            'id_colonia' => $this->activeColoniaRules(),
            'costo' => ['required', 'decimal:0,2', 'min:0'],
            'categorias' => ['required', 'array', 'min:1'],
        ]);
    }

    protected function baseRules(array $rules): array
    {
        return array_merge($rules, [
            'subtitulo' => ['nullable', 'string', 'max:250'],
            'fecha_fin' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
            'imagen' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'latitud' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitud'],
            'longitud' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitud'],
            'categorias.*' => $this->activeCategoriaRules(),
        ]);
    }

    protected function activeColoniaRules(): array
    {
        return [
            'required',
            'integer',
            Rule::exists('cat_colonias_cdmx', 'id')->where('activo', true),
        ];
    }

    public function messages(): array
    {
        return [
            'titulo.unique' => 'Ya existe un evento con ese título.',
        ];
    }

    protected function activeCategoriaRules(): array
    {
        return [
            'required',
            'integer',
            'distinct',
            Rule::exists('cat_categorias', 'id')->where('activo', true),
        ];
    }
}
