<?php

namespace App\Services;

use App\Enums\CopyStatus;
use App\Models\Book;
use App\Models\BookCopy;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookCopyService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function register(Book $book, array $data): BookCopy
    {
        return DB::transaction(fn (): BookCopy => $book->copies()->create([
            ...$data,
            'status' => CopyStatus::Available,
        ]));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(BookCopy $copy, array $data): BookCopy
    {
        $copy->update($data);

        return $copy->refresh();
    }

    public function withdraw(BookCopy $copy): BookCopy
    {
        return DB::transaction(function () use ($copy): BookCopy {
            $copy = BookCopy::query()
                ->whereKey($copy->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($copy->status !== CopyStatus::Available) {
                throw ValidationException::withMessages([
                    'copy' => 'Only available copies can be withdrawn.',
                ]);
            }

            if ($copy->loans()->exists()) {
                throw ValidationException::withMessages([
                    'copy' => 'A copy with circulation history cannot be withdrawn.',
                ]);
            }

            $copy->status = CopyStatus::Withdrawn;
            $copy->save();

            return $copy;
        });
    }
}
