<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('categories.index', [
            'categories' => Category::query()
                ->withCount('books')
                ->orderBy('name')
                ->orderBy('id')
                ->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('categories.form', ['category' => Category::make()]);
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $category = Category::create($request->validated());

        return redirect()
            ->route('categories.show', $category)
            ->with('success', 'Category added to the catalogue.');
    }

    public function show(Category $category): View
    {
        return view('categories.show', [
            'category' => $category,
            'books' => $category->books()
                ->with('authors')
                ->orderBy('title')
                ->orderBy('books.id')
                ->paginate(12),
        ]);
    }

    public function edit(Category $category): View
    {
        return view('categories.form', compact('category'));
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());

        return redirect()
            ->route('categories.show', $category)
            ->with('success', 'Category details updated.');
    }
}
