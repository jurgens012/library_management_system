<?php

namespace App\Services;

use App\Enums\CopyStatus;
use App\Models\Book;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class BookCatalogService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $books = Book::query()
            ->with(['authors:id,name', 'categories:id,name'])
            ->withCount([
                'copies',
                'copies as available_copies_count' => static fn (Builder $query): Builder => $query
                    ->where('status', CopyStatus::Available->value),
            ]);

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $books->search($search);
        }

        if (isset($filters['category_id'])) {
            $books->inCategory((int) $filters['category_id']);
        }

        if (isset($filters['publication_year'])) {
            $books->where('publication_year', (int) $filters['publication_year']);
        }

        if (! empty($filters['available_only'])) {
            $books->whereHas('copies', static fn (Builder $query): Builder => $query
                ->where('status', CopyStatus::Available->value));
        }

        return $books
            ->orderBy('title')
            ->orderBy('id')
            ->paginate(12)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Book
    {
        return DB::transaction(function () use ($data): Book {
            $book = Book::create(Arr::except($data, ['author_ids', 'category_ids']));

            $this->syncRelationships($book, $data);

            return $book;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Book $book, array $data): Book
    {
        return DB::transaction(function () use ($book, $data): Book {
            $book->fill(Arr::except($data, ['author_ids', 'category_ids']))->save();
            $this->syncRelationships($book, $data);

            return $book->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncRelationships(Book $book, array $data): void
    {
        $book->authors()->sync($data['author_ids'] ?? []);
        $book->categories()->sync($data['category_ids'] ?? []);
    }
}
