<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GrupoAtendimento extends Model
{
    /** @use HasFactory<\Database\Factories\GrupoAtendimentoFactory> */
    use HasFactory;

    protected $table = 'grupos_atendimento';

    protected $fillable = [
        'nome',
        'prefixo',
        'descricao',
        'prioridade',
        'peso_chamada',
        'ativo',
    ];

    protected $attributes = [
        'prioridade' => 1,
        'peso_chamada' => 1,
        'ativo' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ativo' => 'boolean',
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
