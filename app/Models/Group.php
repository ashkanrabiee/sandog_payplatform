<?php

namespace App\Models;

use App\Enums\GroupStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Group extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'capacity',
        'monthly_contribution',
        'loan_amount',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'capacity'             => 'integer',
            'monthly_contribution' => 'decimal:2',
            'loan_amount'          => 'decimal:2',
            'status'               => GroupStatus::class,
        ];
    }

    public function members(): HasMany
    {
        return $this->hasMany(GroupMember::class);
    }

    public function approvedMembers(): HasMany
    {
        return $this->hasMany(GroupMember::class)
            ->where('status', \App\Enums\GroupMemberStatus::Approved->value);
    }

    public function cycles(): HasMany
    {
        return $this->hasMany(Cycle::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
