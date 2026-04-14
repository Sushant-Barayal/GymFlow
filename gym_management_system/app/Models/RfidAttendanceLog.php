<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'member_id',
    'rfid_tag',
    'access_status',
    'denial_reason',
    'device_id',
    'source_ip',
    'scanned_at',
    'meta',
])]
class RfidAttendanceLog extends Model
{
    protected function casts(): array
    {
        return [
            'scanned_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }
}
