<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['program_id', 'title', 'trainer', 'starts_at', 'ends_at', 'capacity', 'status'])]
class ClassSession extends Model
{
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(ClassBooking::class);
    }

    public function getAvailableSlotsAttribute(): int
    {
        $bookedCount = $this->bookings()->where('status', 'booked')->count();

        return max(0, $this->capacity - $bookedCount);
    }
}
