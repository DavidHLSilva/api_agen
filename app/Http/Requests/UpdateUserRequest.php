<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['sometimes', 'required', 'string', 'max:250'],
            'apellido' => ['sometimes', 'required', 'string', 'max:250'],
            'correo' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'correo')
                    ->where('activo', true)
                    ->ignore($this->route('usuario')),
            ],
            'contrasenia' => ['sometimes', 'required', 'string', 'min:8'],
            'tipo' => ['sometimes', 'required', Rule::in(['admin', 'user'])],
            'activo' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'correo.unique' => 'Ya existe un usuario con ese correo.',
        ];
    }
}
