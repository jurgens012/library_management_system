<?php

namespace App\Models;

use Database\Factories\BookFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    /** @use HasFactory<BookFactory> */
    use HasFactory;

    protected $fillable = [
        'title',
        'isbn',
        'description',
        'publisher',
        'publication_year',
        'edition',
        'language',
        'cover_image_path',
    ];

    protected function casts(): array
    {
        return [
            'publication_year' => 'integer',
        ];
    }

    public function authors(): BelongsToMany
    {
        return $this->belongsToMany(Author::class, 'book_author')
            ->withTimestamps();
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class)
            ->withTimestamps();
    }

    public function copies(): HasMany
    {
        return $this->hasMany(BookCopy::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function scopeSearch(Builder $query, string $search): Builder
    {
        $term = '%'.$search.'%';

        return $query->where(function (Builder $query) use ($term): void {
            $query->where('title', 'like', $term)
                ->orWhere('isbn', 'like', $term)
                ->orWhere('publisher', 'like', $term)
                ->orWhereHas('authors', static fn (Builder $authors): Builder => $authors->where('name', 'like', $term))
                ->orWhereHas('categories', static fn (Builder $categories): Builder => $categories->where('name', 'like', $term))
                ->orWhereHas('copies', static fn (Builder $copies): Builder => $copies
                    ->where('accession_number', 'like', $term)
                    ->orWhere('barcode', 'like', $term));
        });
    }

    public function scopeInCategory(Builder $query, int $categoryId): Builder
    {
        return $query->whereHas('categories', static fn (Builder $categories): Builder => $categories->whereKey($categoryId));
    }

    public function scopeByAuthor(Builder $query, int $authorId): Builder
    {
        return $query->whereHas('authors', static fn (Builder $authors): Builder => $authors->whereKey($authorId));
    }
}
