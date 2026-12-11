<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:250'],
            'apellido' => ['required', 'string', 'max:250'],
            'correo' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'correo')->where('activo', true),
            ],
            'contrasenia' => ['required', 'string', 'min:8'],
            'tipo' => ['required', Rule::in(['admin', 'user'])],
        ];
    }

    public function messages(): array
    {
        return [
            'correo.unique' => 'Ya existe un usuario con ese correo.',
        ];
    }
}
