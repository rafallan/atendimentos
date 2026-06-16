<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Guiche extends Model
{
    /** @use HasFactory<\Database\Factories\GuicheFactory> */
    use HasFactory;

    protected $fillable = [
        'nome',
        'numero',
        'status',
        'grupo_atendimento_id',
        'user_id',
        'ativo',
    ];

    protected $attributes = [
        'status' => 'ativo',
        'ativo' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'numero' => 'integer',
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
