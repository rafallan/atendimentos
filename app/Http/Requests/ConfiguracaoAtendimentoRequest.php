<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ConfiguracaoAtendimentoRequest extends FormRequest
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
            'nome' => ['required', 'string', 'max:100'],
            'quantidade_comum' => ['required', 'integer', 'min:1', 'max:100'],
            'quantidade_prioritaria' => ['required', 'integer', 'min:1', 'max:100'],
            'tempo_rechamada_segundos' => ['nullable', 'integer', 'min:1', 'max:3600'],
            'quantidade_ultimas_chamadas' => ['required', 'integer', 'min:1', 'max:100'],
            'usar_audio' => ['nullable', 'boolean'],
            'ativo' => ['nullable', 'boolean'],
        ];
    }
}
