<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipoPrioridade extends Model
{
    /** @use HasFactory<\Database\Factories\TipoPrioridadeFactory> */
    use HasFactory;

    protected $table = 'tipos_prioridade';

    protected $fillable = [
        'nome',
        'descricao',
        'ativo',
    ];

    protected $attributes = [
        'ativo' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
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
