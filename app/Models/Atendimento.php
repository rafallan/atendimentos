<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Atendimento extends Model
{
    /** @use HasFactory<\Database\Factories\AtendimentoFactory> */
    use HasFactory;

    protected $fillable = [
        'senha_id',
        'guiche_id',
        'user_id',
        'iniciado_em',
        'finalizado_em',
        'status',
        'observacao',
    ];

    protected $attributes = [
        'status' => 'em_atendimento',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'iniciado_em' => 'datetime',
            'finalizado_em' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Senha, $this>
     */
    public function senha(): BelongsTo
    {
        return $this->belongsTo(Senha::class);
    }

    /**
     * @return BelongsTo<Guiche, $this>
     */
    public function guiche(): BelongsTo
    {
        return $this->belongsTo(Guiche::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
