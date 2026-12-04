<?php

namespace App\Http\Controllers;

use App\Http\Requests\BookIndexRequest;
use App\Http\Requests\SaveBookRequest;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Services\BookCatalogService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BookController extends Controller
{
    public function index(BookIndexRequest $request, BookCatalogService $catalog): View
    {
        return view('books.index', [
            'books' => $catalog->paginate($request->validated()),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(): View
    {
        return $this->form(Book::make());
    }

    public function store(SaveBookRequest $request, BookCatalogService $catalog): RedirectResponse
    {
        $book = $catalog->create($request->validated());

        return redirect()
            ->route('books.show', $book)
            ->with('success', 'Book added to the catalogue.');
    }

    public function show(Book $book): View
    {
        $book->load(['authors:id,name', 'categories:id,name'])
            ->loadCount([
                'copies',
                'copies as available_copies_count' => static fn (Builder $query): Builder => $query->available(),
            ]);

        return view('books.show', [
            'book' => $book,
            'copies' => $book->copies()->orderBy('accession_number')->paginate(12),
        ]);
    }

    public function edit(Book $book): View
    {
        $book->load(['authors:id,name', 'categories:id,name']);

        return $this->form($book);
    }

    public function update(SaveBookRequest $request, Book $book, BookCatalogService $catalog): RedirectResponse
    {
        $catalog->update($book, $request->validated());

        return redirect()
            ->route('books.show', $book)
            ->with('success', 'Book details updated.');
    }

    private function form(Book $book): View
    {
        return view('books.form', [
            'book' => $book,
            'authors' => Author::query()->orderBy('name')->get(['id', 'name']),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
