<?php

namespace App\Models;

use App\Enums\AtendimentoStatus;
use Carbon\CarbonImmutable;
use Database\Factories\AtendimentoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $senha_id
 * @property int $guiche_id
 * @property int $user_id
 * @property CarbonImmutable $iniciado_em
 * @property CarbonImmutable|null $finalizado_em
 * @property AtendimentoStatus $status
 * @property string|null $observacao
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class Atendimento extends Model
{
    /** @use HasFactory<AtendimentoFactory> */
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
        'status' => AtendimentoStatus::EmAtendimento->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AtendimentoStatus::class,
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
