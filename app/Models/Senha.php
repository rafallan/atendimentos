<?php

namespace App\Models;

use App\Enums\NivelPrioridade;
use App\Enums\SenhaStatus;
use Carbon\CarbonImmutable;
use Database\Factories\SenhaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $grupo_atendimento_id
 * @property int|null $tipo_prioridade_id
 * @property NivelPrioridade $nivel_prioridade
 * @property string $codigo
 * @property string|null $token
 * @property int $numero
 * @property CarbonImmutable $data_referencia
 * @property SenhaStatus $status
 * @property CarbonImmutable $emitida_em
 * @property CarbonImmutable|null $chamada_em
 * @property int|null $guiche_id
 * @property int|null $origem_guiche_id
 * @property int $rechamadas_count
 * @property CarbonImmutable|null $transferida_em
 * @property string|null $observacao_triagem
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class Senha extends Model
{
    /** @use HasFactory<SenhaFactory> */
    use HasFactory;

    protected $fillable = [
        'grupo_atendimento_id',
        'tipo_prioridade_id',
        'nivel_prioridade',
        'codigo',
        'token',
        'numero',
        'data_referencia',
        'status',
        'emitida_em',
        'chamada_em',
        'guiche_id',
        'origem_guiche_id',
        'rechamadas_count',
        'transferida_em',
        'observacao_triagem',
    ];

    protected $attributes = [
        'status' => SenhaStatus::Aguardando->value,
        'nivel_prioridade' => NivelPrioridade::Geral->value,
        'rechamadas_count' => 0,
    ];

    protected static function booted(): void
    {
        static::creating(function (Senha $senha): void {
            if (blank($senha->token)) {
                $senha->token = Str::random(32);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'numero' => 'integer',
            'nivel_prioridade' => NivelPrioridade::class,
            'status' => SenhaStatus::class,
            'rechamadas_count' => 'integer',
            'data_referencia' => 'date',
            'emitida_em' => 'datetime',
            'chamada_em' => 'datetime',
            'transferida_em' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<GrupoAtendimento, $this>
     */
    public function grupoAtendimento(): BelongsTo
    {
        return $this->belongsTo(GrupoAtendimento::class);
    }

    /**
     * @return BelongsTo<TipoPrioridade, $this>
     */
    public function tipoPrioridade(): BelongsTo
    {
        return $this->belongsTo(TipoPrioridade::class);
    }

    /**
     * @return BelongsTo<Guiche, $this>
     */
    public function guiche(): BelongsTo
    {
        return $this->belongsTo(Guiche::class);
    }

    /**
     * @return BelongsTo<Guiche, $this>
     */
    public function origemGuiche(): BelongsTo
    {
        return $this->belongsTo(Guiche::class, 'origem_guiche_id');
    }

    /**
     * @return HasMany<Chamada, $this>
     */
    public function chamadas(): HasMany
    {
        return $this->hasMany(Chamada::class);
    }

    /**
     * @return HasOne<Atendimento, $this>
     */
    public function atendimento(): HasOne
    {
        return $this->hasOne(Atendimento::class);
    }
}
