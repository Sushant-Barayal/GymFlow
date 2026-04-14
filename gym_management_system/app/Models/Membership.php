<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'plan', 'status', 'started_at', 'expires_at', 'auto_renew'])]
class Membership extends Model
{
    protected function casts(): array
    {
        return [
            'started_at' => 'date',
            'expires_at' => 'date',
            'auto_renew' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function renewalReminders(): HasMany
    {
        return $this->hasMany(MembershipRenewalReminder::class);
    }
}
