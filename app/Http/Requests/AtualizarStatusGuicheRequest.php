<?php

namespace App\Http\Requests;

use App\Enums\GuicheStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AtualizarStatusGuicheRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->ativo;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([GuicheStatus::Ativo->value, GuicheStatus::Pausado->value])],
            'motivo_pausa' => ['nullable', 'string', 'max:120'],
        ];
    }
}
