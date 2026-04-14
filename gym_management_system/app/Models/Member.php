<?php

namespace App\Models;

use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'email', 'phone', 'rfid_tag', 'plan', 'status', 'joined_at'])]
class Member extends Model
{
    /** @use HasFactory<MemberFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'joined_at' => 'date',
        ];
    }

    #[Scope]
    protected function search(Builder $query, string $term): void
    {
        $query->where(function (Builder $builder) use ($term): void {
            $builder
                ->where('name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('rfid_tag', 'like', "%{$term}%");
        });
    }

    public function rfidAttendanceLogs(): HasMany
    {
        return $this->hasMany(RfidAttendanceLog::class);
    }

    public function retentionPings(): HasMany
    {
        return $this->hasMany(MemberRetentionPing::class);
    }

    public function latestRetentionPing(): HasOne
    {
        return $this->hasOne(MemberRetentionPing::class)->latestOfMany();
    }
}
