<x-app-layout title="Books">
    <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-3xl font-bold tracking-tight">Books</h1>
            <p class="mt-2 text-slate-600 dark:text-slate-300">Search the catalogue and check physical copy availability.</p>
        </div>
        @can('books.create')
            <a class="inline-flex items-center justify-center rounded-md bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600" href="{{ route('books.create') }}">
                Add a book
            </a>
        @endcan
    </div>

    <form action="{{ route('books.index') }}" class="mt-7 grid gap-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-5 dark:border-slate-800 dark:bg-slate-900" method="GET">
        <div class="sm:col-span-2 lg:col-span-2">
            <label class="block text-sm font-medium" for="search">Search</label>
            <input autocomplete="off" class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 shadow-sm focus:border-indigo-600 focus:ring-indigo-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="search" maxlength="100" name="search" placeholder="Title, ISBN, author, publisher, category or accession number" type="search" value="{{ request('search') }}">
        </div>
        <div>
            <label class="block text-sm font-medium" for="category_id">Category</label>
            <select class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 shadow-sm focus:border-indigo-600 focus:ring-indigo-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="category_id" name="category_id">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium" for="publication_year">Publication year</label>
            <input class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 shadow-sm focus:border-indigo-600 focus:ring-indigo-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="publication_year" max="65535" min="0" name="publication_year" type="number" value="{{ request('publication_year') }}">
        </div>
        <div class="flex items-end gap-3">
            <label class="flex items-center gap-2 pb-2 text-sm">
                <input class="rounded border-slate-300 text-indigo-700 focus:ring-indigo-600 dark:border-slate-700 dark:bg-slate-950" name="available_only" type="checkbox" value="1" @checked(request()->boolean('available_only'))>
                Available copies only
            </label>
        </div>
        <div class="flex flex-wrap gap-3 sm:col-span-2 lg:col-span-5">
            <button class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 dark:bg-indigo-700 dark:hover:bg-indigo-600" type="submit">Apply filters</button>
            <a class="rounded-md border border-slate-300 px-4 py-2 text-sm font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800" href="{{ route('books.index') }}">Clear</a>
        </div>
    </form>

    <div class="mt-6 flex items-center justify-between gap-4">
        <h2 class="text-lg font-semibold">Catalogue results</h2>
        <p class="text-sm text-slate-600 dark:text-slate-300">{{ $books->total() }} {{ \Illuminate\Support\Str::plural('book', $books->total()) }}</p>
    </div>

    @if ($books->isEmpty())
        <div class="mt-4 rounded-xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center dark:border-slate-700 dark:bg-slate-900">
            <h3 class="font-semibold">No books found</h3>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Try a different search or clear some filters.</p>
        </div>
    @else
        <ul class="mt-4 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($books as $book)
                <li class="flex flex-col rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <h3 class="text-lg font-semibold leading-snug">
                        <a class="hover:text-indigo-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 dark:hover:text-indigo-300" href="{{ route('books.show', $book) }}">{{ $book->title }}</a>
                    </h3>
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">
                        {{ $book->authors->pluck('name')->join(', ') ?: 'Author not listed' }}
                    </p>
                    <dl class="mt-4 grid gap-2 text-sm">
                        @if ($book->publisher)
                            <div class="flex gap-2"><dt class="font-medium">Publisher</dt><dd class="text-slate-600 dark:text-slate-300">{{ $book->publisher }}</dd></div>
                        @endif
                        @if ($book->publication_year)
                            <div class="flex gap-2"><dt class="font-medium">Year</dt><dd class="text-slate-600 dark:text-slate-300">{{ $book->publication_year }}</dd></div>
                        @endif
                        @if ($book->isbn)
                            <div class="flex gap-2"><dt class="font-medium">ISBN</dt><dd class="text-slate-600 dark:text-slate-300">{{ $book->isbn }}</dd></div>
                        @endif
                    </dl>
                    <div class="mt-4 flex flex-wrap gap-2">
                        @forelse ($book->categories as $category)
                            <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-800 dark:bg-indigo-950 dark:text-indigo-200">{{ $category->name }}</span>
                        @empty
                            <span class="text-xs text-slate-500">Uncategorised</span>
                        @endforelse
                    </div>
                    <p class="mt-auto pt-5 text-sm font-medium text-slate-700 dark:text-slate-200">
                        {{ $book->available_copies_count }} available of {{ $book->copies_count }} copies
                    </p>
                </li>
            @endforeach
        </ul>
        <div class="mt-6">{{ $books->links() }}</div>
    @endif
</x-app-layout>
