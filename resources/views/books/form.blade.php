<x-app-layout :title="$book->exists ? 'Edit book' : 'Add book'">
    <div class="mx-auto max-w-3xl">
        <div class="mb-6">
            <a class="text-sm font-medium text-indigo-700 hover:underline dark:text-indigo-300" href="{{ $book->exists ? route('books.show', $book) : route('books.index') }}">&larr; Back to {{ $book->exists ? 'book' : 'catalogue' }}</a>
            <h1 class="mt-3 text-3xl font-bold tracking-tight">{{ $book->exists ? 'Edit book' : 'Add a book' }}</h1>
        </div>

        @php
            $selectedAuthorIds = old('author_ids', $book->exists ? $book->authors->modelKeys() : []);
            $selectedCategoryIds = old('category_ids', $book->exists ? $book->categories->modelKeys() : []);
        @endphp

        <form action="{{ $book->exists ? route('books.update', $book) : route('books.store') }}" class="space-y-6 rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900" method="POST">
            @csrf
            @if ($book->exists)
                @method('PUT')
            @endif

            <div>
                <label class="block text-sm font-medium" for="title">Title <span aria-hidden="true">*</span></label>
                <input class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 shadow-sm focus:border-indigo-600 focus:ring-indigo-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="title" maxlength="255" name="title" required value="{{ old('title', $book->title) }}">
                <x-input-error :messages="$errors->get('title')" />
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium" for="isbn">ISBN <span class="font-normal text-slate-500">(optional)</span></label>
                    <input class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 shadow-sm focus:border-indigo-600 focus:ring-indigo-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="isbn" maxlength="20" name="isbn" value="{{ old('isbn', $book->isbn) }}">
                    <x-input-error :messages="$errors->get('isbn')" />
                </div>
                <div>
                    <label class="block text-sm font-medium" for="publisher">Publisher</label>
                    <input class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 shadow-sm focus:border-indigo-600 focus:ring-indigo-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="publisher" maxlength="255" name="publisher" value="{{ old('publisher', $book->publisher) }}">
                    <x-input-error :messages="$errors->get('publisher')" />
                </div>
                <div>
                    <label class="block text-sm font-medium" for="publication_year">Publication year</label>
                    <input class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 shadow-sm focus:border-indigo-600 focus:ring-indigo-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="publication_year" max="65535" min="0" name="publication_year" type="number" value="{{ old('publication_year', $book->publication_year) }}">
                    <x-input-error :messages="$errors->get('publication_year')" />
                </div>
                <div>
                    <label class="block text-sm font-medium" for="edition">Edition</label>
                    <input class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 shadow-sm focus:border-indigo-600 focus:ring-indigo-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="edition" maxlength="255" name="edition" value="{{ old('edition', $book->edition) }}">
                    <x-input-error :messages="$errors->get('edition')" />
                </div>
                <div>
                    <label class="block text-sm font-medium" for="language">Language</label>
                    <input class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 shadow-sm focus:border-indigo-600 focus:ring-indigo-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="language" maxlength="50" name="language" value="{{ old('language', $book->language) }}">
                    <x-input-error :messages="$errors->get('language')" />
                </div>
                <div>
                    <label class="block text-sm font-medium" for="cover_image_path">Cover image path</label>
                    <input class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 shadow-sm focus:border-indigo-600 focus:ring-indigo-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="cover_image_path" maxlength="2048" name="cover_image_path" value="{{ old('cover_image_path', $book->cover_image_path) }}">
                    <x-input-error :messages="$errors->get('cover_image_path')" />
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium" for="description">Description</label>
                <textarea class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 shadow-sm focus:border-indigo-600 focus:ring-indigo-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="description" maxlength="20000" name="description" rows="5">{{ old('description', $book->description) }}</textarea>
                <x-input-error :messages="$errors->get('description')" />
            </div>

            <div>
                <input name="author_ids_selected" type="hidden" value="1">
                <label class="block text-sm font-medium" for="author_ids">Authors</label>
                <select class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 shadow-sm focus:border-indigo-600 focus:ring-indigo-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="author_ids" multiple name="author_ids[]" size="5">
                    @foreach ($authors as $author)
                        <option value="{{ $author->id }}" @selected(in_array((string) $author->id, array_map('strval', $selectedAuthorIds), true))>{{ $author->name }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-slate-500">Use Ctrl or Command to select multiple authors. Create an author from the Authors page if needed.</p>
                <x-input-error :messages="$errors->get('author_ids')" />
            </div>

            <div>
                <input name="category_ids_selected" type="hidden" value="1">
                <label class="block text-sm font-medium" for="category_ids">Categories</label>
                <select class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 shadow-sm focus:border-indigo-600 focus:ring-indigo-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="category_ids" multiple name="category_ids[]" size="5">
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(in_array((string) $category->id, array_map('strval', $selectedCategoryIds), true))>{{ $category->name }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-slate-500">Use Ctrl or Command to select multiple categories.</p>
                <x-input-error :messages="$errors->get('category_ids')" />
            </div>

            <div class="flex flex-wrap gap-3 border-t border-slate-200 pt-5 dark:border-slate-800">
                <button class="rounded-md bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600" type="submit">{{ $book->exists ? 'Save changes' : 'Add book' }}</button>
                <a class="rounded-md border border-slate-300 px-4 py-2.5 text-sm font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800" href="{{ $book->exists ? route('books.show', $book) : route('books.index') }}">Cancel</a>
            </div>
        </form>
    </div>
</x-app-layout>
