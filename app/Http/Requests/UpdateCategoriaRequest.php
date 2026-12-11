<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCategoriaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'categoria' => [
                'sometimes',
                'required',
                'string',
                'max:250',
                Rule::unique('cat_categorias', 'categoria')
                    ->where('activo', true)
                    ->ignore($this->route('categoria')),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'categoria.unique' => 'Ya existe una categoría con ese nombre.',
        ];
    }
}
