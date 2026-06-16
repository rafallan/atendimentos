<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuicheRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $guiche = $this->route('guiche');

        return [
            'nome' => ['required', 'string', 'max:100'],
            'numero' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('guiches', 'numero')->ignore($guiche),
            ],
            'status' => ['required', Rule::in(['ativo', 'inativo', 'pausado'])],
            'grupo_atendimento_id' => ['nullable', 'exists:grupos_atendimento,id'],
            'user_id' => ['nullable', 'exists:users,id'],
            'ativo' => ['nullable', 'boolean'],
        ];
    }
}
