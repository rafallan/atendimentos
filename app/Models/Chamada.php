<?php

namespace App\Models;

use App\Enums\ChamadaTipo;
use Carbon\CarbonImmutable;
use Database\Factories\ChamadaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $senha_id
 * @property int $guiche_id
 * @property int $user_id
 * @property ChamadaTipo $tipo
 * @property CarbonImmutable $chamada_em
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class Chamada extends Model
{
    /** @use HasFactory<ChamadaFactory> */
    use HasFactory;

    protected $fillable = [
        'senha_id',
        'guiche_id',
        'user_id',
        'tipo',
        'chamada_em',
    ];

    protected $attributes = [
        'tipo' => ChamadaTipo::Chamada->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => ChamadaTipo::class,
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
