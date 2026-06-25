<?php

namespace App\Models;

use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class WalletTransaction extends Model
{
    use HasFactory;

    /**
     * Ledger entries are IMMUTABLE — only created_at exists, never updated_at.
     */
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'group_id',
        'type',
        'amount',
        'direction',
        'balance_after',
        'reference_id',
        'reference_type',
        'description',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount'        => 'decimal:2',
            'balance_after' => 'decimal:2',
            'type'          => TransactionType::class,
            'direction'     => TransactionDirection::class,
        ];
    }

    protected static function booted(): void
    {
        // Enforce immutability: ledger rows can never be updated or deleted.
        static::updating(function (): bool {
            return false;
        });

        static::deleting(function (): bool {
            return false;
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }
}
