<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmitirSenhaRequest extends FormRequest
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
        return [
            'grupo_atendimento_id' => [
                'required',
                Rule::exists('grupos_atendimento', 'id')->where('ativo', true),
            ],
            'tipo_prioridade_id' => [
                'nullable',
                Rule::exists('tipos_prioridade', 'id')->where('ativo', true),
            ],
            'observacao_triagem' => ['nullable', 'string', 'max:255'],
        ];
    }
}
