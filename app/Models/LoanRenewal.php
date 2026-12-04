<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoanRenewal extends Model
{
    protected $fillable = [
        'loan_id',
        'processed_by',
        'sequence_number',
        'renewed_at',
        'previous_due_at',
        'new_due_at',
        'operating_minutes_added',
    ];

    protected function casts(): array
    {
        return [
            'sequence_number' => 'integer',
            'renewed_at' => 'immutable_datetime',
            'previous_due_at' => 'immutable_datetime',
            'new_due_at' => 'immutable_datetime',
            'operating_minutes_added' => 'integer',
        ];
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
