<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'cycle_id',
        'user_id',
        'group_id',
        'amount',
        'due_date',
        'paid_at',
        'status',
        'payment_method',
        'confirmed_by',
        'confirmed_at',
        'idempotency_key',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount'         => 'decimal:2',
            'due_date'       => 'date',
            'paid_at'        => 'datetime',
            'confirmed_at'   => 'datetime',
            'status'         => PaymentStatus::class,
            'payment_method' => PaymentMethod::class,
        ];
    }

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(Cycle::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }
}
