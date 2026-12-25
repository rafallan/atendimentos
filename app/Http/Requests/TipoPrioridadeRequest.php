<?php

namespace App\Http\Requests;

use App\Enums\NivelPrioridade;
use App\Models\TipoPrioridade;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TipoPrioridadeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        $tipo = $this->route('tipoPrioridade');

        return $tipo instanceof TipoPrioridade
            ? $user->can('update', $tipo)
            : $user->can('create', TipoPrioridade::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $tipoPrioridade = $this->route('tipoPrioridade');

        return [
            'nome' => [
                'required',
                'string',
                'max:100',
                Rule::unique('tipos_prioridade', 'nome')->ignore($tipoPrioridade),
            ],
            'descricao' => ['nullable', 'string', 'max:500'],
            'nivel_prioridade' => ['required', Rule::enum(NivelPrioridade::class)],
            'sigla' => ['nullable', 'string', 'max:5'],
            'cor' => ['required', Rule::in(['amber', 'sky', 'violet', 'emerald', 'neutral'])],
            'exige_comprovante' => ['nullable', 'boolean'],
            'exibir_no_painel' => ['nullable', 'boolean'],
            'base_legal' => ['nullable', 'string', 'max:120'],
            'ordem' => ['required', 'integer', 'min:0', 'max:999'],
            'ativo' => ['nullable', 'boolean'],
        ];
    }
}
