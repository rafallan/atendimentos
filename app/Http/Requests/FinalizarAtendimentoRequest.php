<?php

namespace App\Http\Requests;

use App\Enums\AtendimentoStatus;
use App\Models\Atendimento;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FinalizarAtendimentoRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $atendimento = $this->route('atendimento');

        if (! $user || ! $atendimento instanceof Atendimento) {
            return false;
        }

        $guicheId = $this->session()->get('guiche_id');

        return $user->can('finalizar', [$atendimento, is_numeric($guicheId) ? (int) $guicheId : null]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => [
                'required',
                Rule::in([
                    AtendimentoStatus::Finalizado->value,
                    AtendimentoStatus::Ausente->value,
                    AtendimentoStatus::Cancelado->value,
                ]),
            ],
            'observacao' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
