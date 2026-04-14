<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'class_session_id', 'status', 'booked_at', 'waitlisted_at', 'waitlist_position', 'cancelled_at'])]
class ClassBooking extends Model
{
    protected function casts(): array
    {
        return [
            'booked_at' => 'datetime',
            'waitlisted_at' => 'datetime',
            'waitlist_position' => 'integer',
            'cancelled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function classSession(): BelongsTo
    {
        return $this->belongsTo(ClassSession::class);
    }
}
