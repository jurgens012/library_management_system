<x-app-layout :title="$author->name">
    <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <a class="text-sm font-medium text-indigo-700 hover:underline dark:text-indigo-300" href="{{ route('authors.index') }}">&larr; Back to authors</a>
            <h1 class="mt-3 text-3xl font-bold tracking-tight">{{ $author->name }}</h1>
        </div>
        @can('authors.update')
            <a class="rounded-md border border-slate-300 px-4 py-2.5 text-sm font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800" href="{{ route('authors.edit', $author) }}">Edit author</a>
        @endcan
    </div>
    @if ($author->biography)
        <section class="mt-7 rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <h2 class="text-lg font-semibold">Biography</h2>
            <p class="mt-3 whitespace-pre-line text-slate-700 dark:text-slate-200">{{ $author->biography }}</p>
        </section>
    @endif
    <section aria-labelledby="author-books-heading" class="mt-8">
        <h2 class="text-xl font-bold" id="author-books-heading">Associated books</h2>
        @if ($books->isEmpty())
            <div class="mt-4 rounded-xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center dark:border-slate-700 dark:bg-slate-900">
                <p>No books are associated with this author yet.</p>
            </div>
        @else
            <ul class="mt-4 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($books as $book)
                    <li class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <h3 class="font-semibold"><a class="text-indigo-700 hover:underline dark:text-indigo-300" href="{{ route('books.show', $book) }}">{{ $book->title }}</a></h3>
                        <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ $book->categories->pluck('name')->join(', ') ?: 'Uncategorised' }}</p>
                    </li>
                @endforeach
            </ul>
            <div class="mt-5">{{ $books->links() }}</div>
        @endif
    </section>
</x-app-layout>
