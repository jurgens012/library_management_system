<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAuthorRequest;
use App\Http\Requests\UpdateAuthorRequest;
use App\Models\Author;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AuthorController extends Controller
{
    public function index(): View
    {
        return view('authors.index', [
            'authors' => Author::query()
                ->withCount('books')
                ->orderBy('name')
                ->orderBy('id')
                ->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('authors.form', ['author' => Author::make()]);
    }

    public function store(StoreAuthorRequest $request): RedirectResponse
    {
        $author = Author::create($request->validated());

        return redirect()
            ->route('authors.show', $author)
            ->with('success', 'Author added to the catalogue.');
    }

    public function show(Author $author): View
    {
        return view('authors.show', [
            'author' => $author,
            'books' => $author->books()
                ->with('categories')
                ->orderBy('title')
                ->orderBy('books.id')
                ->paginate(12),
        ]);
    }

    public function edit(Author $author): View
    {
        return view('authors.form', compact('author'));
    }

    public function update(UpdateAuthorRequest $request, Author $author): RedirectResponse
    {
        $author->update($request->validated());

        return redirect()
            ->route('authors.show', $author)
            ->with('success', 'Author details updated.');
    }
}
