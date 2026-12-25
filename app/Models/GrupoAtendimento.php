<?php

namespace App\Models;

use App\Enums\NivelPrioridade;
use Carbon\CarbonImmutable;
use Database\Factories\GrupoAtendimentoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $nome
 * @property string $prefixo
 * @property string|null $descricao
 * @property int $prioridade
 * @property int $peso_chamada
 * @property bool $eh_prioritario
 * @property NivelPrioridade $nivel_prioridade
 * @property bool $ativo
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class GrupoAtendimento extends Model
{
    /** @use HasFactory<GrupoAtendimentoFactory> */
    use HasFactory;

    protected $table = 'grupos_atendimento';

    protected $fillable = [
        'nome',
        'prefixo',
        'descricao',
        'prioridade',
        'peso_chamada',
        'eh_prioritario',
        'nivel_prioridade',
        'ativo',
    ];

    protected $attributes = [
        'prioridade' => 1,
        'peso_chamada' => 1,
        'eh_prioritario' => false,
        'nivel_prioridade' => NivelPrioridade::Geral->value,
        'ativo' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ativo' => 'boolean',
            'eh_prioritario' => 'boolean',
            'nivel_prioridade' => NivelPrioridade::class,
            'prioridade' => 'integer',
            'peso_chamada' => 'integer',
        ];
    }

    /**
     * @return HasMany<Guiche, $this>
     */
    public function guiches(): HasMany
    {
        return $this->hasMany(Guiche::class);
    }

    /**
     * @return HasMany<Senha, $this>
     */
    public function senhas(): HasMany
    {
        return $this->hasMany(Senha::class);
    }
}
