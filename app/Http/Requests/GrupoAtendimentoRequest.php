<?php

namespace App\Http\Requests;

use App\Enums\NivelPrioridade;
use App\Models\GrupoAtendimento;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GrupoAtendimentoRequest extends FormRequest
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

        $grupo = $this->route('grupoAtendimento');

        return $grupo instanceof GrupoAtendimento
            ? $user->can('update', $grupo)
            : $user->can('create', GrupoAtendimento::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $grupoAtendimento = $this->route('grupoAtendimento');

        return [
            'nome' => ['required', 'string', 'max:100'],
            'prefixo' => [
                'required',
                'string',
                'max:5',
                Rule::unique('grupos_atendimento', 'prefixo')->ignore($grupoAtendimento),
            ],
            'descricao' => ['nullable', 'string', 'max:500'],
            'prioridade' => ['required', 'integer', 'min:1', 'max:100'],
            'peso_chamada' => ['required', 'integer', 'min:1', 'max:100'],
            'eh_prioritario' => ['nullable', 'boolean'],
            'nivel_prioridade' => ['required', Rule::enum(NivelPrioridade::class)],
            'ativo' => ['nullable', 'boolean'],
        ];
    }
}
