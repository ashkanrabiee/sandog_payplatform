<?php

namespace App\Models;

use App\Enums\CycleStatus;
use App\Enums\WinnerSelectionMethod;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cycle extends Model
{
    use HasFactory;

    protected $fillable = [
        'group_id',
        'cycle_number',
        'status',
        'started_at',
        'ended_at',
        'winner_user_id',
        'winner_selected_at',
        'winner_selection_method',
    ];

    protected function casts(): array
    {
        return [
            'cycle_number'            => 'integer',
            'status'                  => CycleStatus::class,
            'started_at'              => 'datetime',
            'ended_at'                => 'datetime',
            'winner_selected_at'      => 'datetime',
            'winner_selection_method' => WinnerSelectionMethod::class,
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function winner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'winner_user_id');
    }
}
