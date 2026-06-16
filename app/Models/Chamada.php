<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Chamada extends Model
{
    /** @use HasFactory<\Database\Factories\ChamadaFactory> */
    use HasFactory;

    protected $fillable = [
        'senha_id',
        'guiche_id',
        'user_id',
        'tipo',
        'chamada_em',
    ];

    protected $attributes = [
        'tipo' => 'chamada',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'chamada_em' => 'datetime',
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
