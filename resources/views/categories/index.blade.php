<x-app-layout title="Categories">
    <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-3xl font-bold tracking-tight">Categories</h1>
            <p class="mt-2 text-slate-600 dark:text-slate-300">Browse the catalogue by subject and topic.</p>
        </div>
        @can('categories.create')
            <a class="inline-flex items-center justify-center rounded-md bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600" href="{{ route('categories.create') }}">Add a category</a>
        @endcan
    </div>

    @if ($categories->isEmpty())
        <div class="mt-6 rounded-xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center dark:border-slate-700 dark:bg-slate-900">
            <h2 class="font-semibold">No categories have been added</h2>
            @can('categories.create')
                <a class="mt-3 inline-block text-sm font-semibold text-indigo-700 hover:underline dark:text-indigo-300" href="{{ route('categories.create') }}">Add the first category</a>
            @endcan
        </div>
    @else
        <div class="mt-6 overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <table class="w-full min-w-[600px] text-left text-sm">
                <thead class="bg-slate-100 text-xs uppercase tracking-wide text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    <tr><th class="px-4 py-3" scope="col">Category</th><th class="px-4 py-3" scope="col">Books</th><th class="px-4 py-3" scope="col"><span class="sr-only">Actions</span></th></tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                    @foreach ($categories as $category)
                        <tr>
                            <th class="px-4 py-4 font-semibold" scope="row"><a class="text-indigo-700 hover:underline dark:text-indigo-300" href="{{ route('categories.show', $category) }}">{{ $category->name }}</a></th>
                            <td class="px-4 py-4">{{ $category->books_count }}</td>
                            <td class="px-4 py-4 text-right">
                                @can('categories.update')
                                    <a class="font-medium text-indigo-700 hover:underline dark:text-indigo-300" href="{{ route('categories.edit', $category) }}">Edit</a>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-5">{{ $categories->links() }}</div>
    @endif
</x-app-layout>
