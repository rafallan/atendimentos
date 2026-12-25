<?php

namespace App\Models;

use App\Enums\NivelPrioridade;
use Carbon\CarbonImmutable;
use Database\Factories\TipoPrioridadeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $nome
 * @property string|null $descricao
 * @property NivelPrioridade $nivel_prioridade
 * @property string|null $sigla
 * @property string $cor
 * @property bool $exige_comprovante
 * @property bool $exibir_no_painel
 * @property string|null $base_legal
 * @property int $ordem
 * @property bool $ativo
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class TipoPrioridade extends Model
{
    /** @use HasFactory<TipoPrioridadeFactory> */
    use HasFactory;

    protected $table = 'tipos_prioridade';

    protected $fillable = [
        'nome',
        'descricao',
        'nivel_prioridade',
        'sigla',
        'cor',
        'exige_comprovante',
        'exibir_no_painel',
        'base_legal',
        'ordem',
        'ativo',
    ];

    protected $attributes = [
        'nivel_prioridade' => NivelPrioridade::Legal->value,
        'cor' => 'sky',
        'exige_comprovante' => false,
        'exibir_no_painel' => false,
        'ordem' => 10,
        'ativo' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nivel_prioridade' => NivelPrioridade::class,
            'exige_comprovante' => 'boolean',
            'exibir_no_painel' => 'boolean',
            'ordem' => 'integer',
            'ativo' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Senha, $this>
     */
    public function senhas(): HasMany
    {
        return $this->hasMany(Senha::class);
    }
}
