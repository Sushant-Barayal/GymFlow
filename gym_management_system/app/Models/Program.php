<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'slug', 'level_id', 'description', 'trainer', 'schedule', 'duration', 'capacity', 'is_active'])]
class Program extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function classSessions(): HasMany
    {
        return $this->hasMany(ClassSession::class);
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(ProgramLevel::class, 'level_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(ProgramTag::class, 'program_program_tag');
    }
}
