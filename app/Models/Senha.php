<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Senha extends Model
{
    /** @use HasFactory<\Database\Factories\SenhaFactory> */
    use HasFactory;

    protected $fillable = [
        'grupo_atendimento_id',
        'tipo_prioridade_id',
        'codigo',
        'numero',
        'data_referencia',
        'status',
        'emitida_em',
        'chamada_em',
        'guiche_id',
    ];

    protected $attributes = [
        'status' => 'aguardando',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'numero' => 'integer',
            'data_referencia' => 'date',
            'emitida_em' => 'datetime',
            'chamada_em' => 'datetime',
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
