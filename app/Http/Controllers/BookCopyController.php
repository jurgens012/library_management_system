<?php

namespace App\Http\Controllers;

use App\Enums\CopyCondition;
use App\Http\Requests\StoreBookCopyRequest;
use App\Http\Requests\UpdateBookCopyRequest;
use App\Http\Requests\WithdrawBookCopyRequest;
use App\Models\Book;
use App\Models\BookCopy;
use App\Services\BookCopyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BookCopyController extends Controller
{
    public function create(Book $book): View
    {
        return view('book-copies.form', [
            'book' => $book,
            'copy' => BookCopy::make(),
            'conditions' => CopyCondition::cases(),
        ]);
    }

    public function store(StoreBookCopyRequest $request, Book $book, BookCopyService $copies): RedirectResponse
    {
        $copies->register($book, $request->validated());

        return redirect()
            ->route('books.show', $book)
            ->with('success', 'Physical copy registered.');
    }

    public function edit(Book $book, BookCopy $copy): View
    {
        return view('book-copies.form', [
            'book' => $book,
            'copy' => $copy,
            'conditions' => CopyCondition::cases(),
        ]);
    }

    public function update(
        UpdateBookCopyRequest $request,
        Book $book,
        BookCopy $copy,
        BookCopyService $copies,
    ): RedirectResponse {
        $copies->update($copy, $request->validated());

        return redirect()
            ->route('books.show', $book)
            ->with('success', 'Physical copy details updated.');
    }

    public function withdraw(
        WithdrawBookCopyRequest $request,
        Book $book,
        BookCopy $copy,
        BookCopyService $copies,
    ): RedirectResponse {
        $copies->withdraw($copy);

        return redirect()
            ->route('books.show', $book)
            ->with('success', 'Physical copy withdrawn from circulation.');
    }
}
