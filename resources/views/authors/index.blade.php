<x-app-layout title="Authors">
    <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-3xl font-bold tracking-tight">Authors</h1>
            <p class="mt-2 text-slate-600 dark:text-slate-300">Browse authors and the books associated with them.</p>
        </div>
        @can('authors.create')
            <a class="inline-flex items-center justify-center rounded-md bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600" href="{{ route('authors.create') }}">Add an author</a>
        @endcan
    </div>

    @if ($authors->isEmpty())
        <div class="mt-6 rounded-xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center dark:border-slate-700 dark:bg-slate-900">
            <h2 class="font-semibold">No authors have been added</h2>
            @can('authors.create')
                <a class="mt-3 inline-block text-sm font-semibold text-indigo-700 hover:underline dark:text-indigo-300" href="{{ route('authors.create') }}">Add the first author</a>
            @endcan
        </div>
    @else
        <div class="mt-6 overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <table class="w-full min-w-[560px] text-left text-sm">
                <thead class="bg-slate-100 text-xs uppercase tracking-wide text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    <tr><th class="px-4 py-3" scope="col">Author</th><th class="px-4 py-3" scope="col">Books</th><th class="px-4 py-3" scope="col"><span class="sr-only">Actions</span></th></tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                    @foreach ($authors as $author)
                        <tr>
                            <th class="px-4 py-4 font-semibold" scope="row"><a class="text-indigo-700 hover:underline dark:text-indigo-300" href="{{ route('authors.show', $author) }}">{{ $author->name }}</a></th>
                            <td class="px-4 py-4">{{ $author->books_count }}</td>
                            <td class="px-4 py-4 text-right">
                                @can('authors.update')
                                    <a class="font-medium text-indigo-700 hover:underline dark:text-indigo-300" href="{{ route('authors.edit', $author) }}">Edit</a>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-5">{{ $authors->links() }}</div>
    @endif
</x-app-layout>
