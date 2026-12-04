<?php

namespace App\Models;

use App\Enums\CopyCondition;
use App\Enums\CopyStatus;
use Database\Factories\BookCopyFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BookCopy extends Model
{
    /** @use HasFactory<BookCopyFactory> */
    use HasFactory;

    protected $fillable = [
        'accession_number',
        'barcode',
        'acquisition_date',
        'acquisition_cost',
        'condition',
        'status',
        'shelf_location',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'acquisition_date' => 'date',
            'acquisition_cost' => 'decimal:2',
            'condition' => CopyCondition::class,
            'status' => CopyStatus::class,
        ];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', CopyStatus::Available->value);
    }
}
