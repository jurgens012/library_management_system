<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LibrarySetting extends Model
{
    protected $fillable = [
        'library_timezone',
        'fine_restriction_enabled',
        'fine_restriction_threshold',
        'version',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'fine_restriction_enabled' => 'boolean',
            'fine_restriction_threshold' => 'decimal:2',
            'version' => 'integer',
        ];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
