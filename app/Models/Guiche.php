<?php

namespace App\Models;

use App\Enums\GuicheStatus;
use Carbon\CarbonImmutable;
use Database\Factories\GuicheFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $nome
 * @property int $numero
 * @property GuicheStatus $status
 * @property string|null $motivo_pausa
 * @property CarbonImmutable|null $pausado_em
 * @property int|null $grupo_atendimento_id
 * @property bool $exclusivo_grupo
 * @property int|null $user_id
 * @property bool $ativo
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class Guiche extends Model
{
    /** @use HasFactory<GuicheFactory> */
    use HasFactory;

    protected $fillable = [
        'nome',
        'numero',
        'status',
        'motivo_pausa',
        'pausado_em',
        'grupo_atendimento_id',
        'exclusivo_grupo',
        'user_id',
        'ativo',
    ];

    protected $attributes = [
        'status' => GuicheStatus::Ativo->value,
        'exclusivo_grupo' => false,
        'ativo' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'numero' => 'integer',
            'status' => GuicheStatus::class,
            'exclusivo_grupo' => 'boolean',
            'pausado_em' => 'datetime',
            'ativo' => 'boolean',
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
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Chamada, $this>
     */
    public function chamadas(): HasMany
    {
        return $this->hasMany(Chamada::class);
    }

    /**
     * @return HasMany<Atendimento, $this>
     */
    public function atendimentos(): HasMany
    {
        return $this->hasMany(Atendimento::class);
    }
}
