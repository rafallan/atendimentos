<?php

namespace App\Http\Requests;

use App\Enums\EstrategiaFila;
use App\Models\ConfiguracaoAtendimento;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConfiguracaoAtendimentoRequest extends FormRequest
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

        $configuracao = $this->route('configuracaoAtendimento');

        return $configuracao instanceof ConfiguracaoAtendimento
            ? $user->can('update', $configuracao)
            : $user->can('create', ConfiguracaoAtendimento::class);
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
            'estrategia' => ['required', Rule::enum(EstrategiaFila::class)],
            'quantidade_comum' => ['required', 'integer', 'min:0', 'max:100'],
            'quantidade_prioritaria' => ['required', 'integer', 'min:0', 'max:100'],
            'tempo_maximo_espera_comum_minutos' => ['required', 'integer', 'min:0', 'max:600'],
            'tempo_maximo_espera_prioritario_minutos' => ['required', 'integer', 'min:0', 'max:600'],
            'tempo_rechamada_segundos' => ['nullable', 'integer', 'min:1', 'max:3600'],
            'maximo_rechamadas' => ['required', 'integer', 'min:1', 'max:20'],
            'permitir_rechamada_ausente' => ['nullable', 'boolean'],
            'quantidade_ultimas_chamadas' => ['required', 'integer', 'min:1', 'max:50'],
            'usar_audio' => ['nullable', 'boolean'],
            'nome_unidade' => ['required', 'string', 'max:120'],
            'mensagem_painel' => ['nullable', 'string', 'max:255'],
            'tema_painel' => ['required', Rule::in(['escuro', 'claro'])],
            'exibir_fila_painel' => ['nullable', 'boolean'],
            'exibir_tempo_estimado_painel' => ['nullable', 'boolean'],
            'intervalo_atualizacao_segundos' => ['required', 'integer', 'min:2', 'max:60'],
            'ativo' => ['nullable', 'boolean'],
        ];
    }
}
