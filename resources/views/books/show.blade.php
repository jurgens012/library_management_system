<x-app-layout :title="$book->title">
    <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <a class="text-sm font-medium text-indigo-700 hover:underline dark:text-indigo-300" href="{{ route('books.index') }}">&larr; Back to catalogue</a>
            <h1 class="mt-3 text-3xl font-bold tracking-tight">{{ $book->title }}</h1>
            <p class="mt-2 text-lg text-slate-600 dark:text-slate-300">{{ $book->authors->pluck('name')->join(', ') ?: 'Author not listed' }}</p>
        </div>
        <div class="flex flex-wrap gap-3">
            @can('books.update')
                <a class="rounded-md border border-slate-300 px-4 py-2.5 text-sm font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800" href="{{ route('books.edit', $book) }}">Edit book</a>
            @endcan
            @can('copies.create')
                <a class="rounded-md bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600" href="{{ route('books.copies.create', $book) }}">Register a copy</a>
            @endcan
            @can('reservations.create')
                <form action="{{ route('books.reservations.store', $book) }}" method="POST">
                    @csrf
                    <button class="rounded-md border border-indigo-700 px-4 py-2.5 text-sm font-semibold text-indigo-700 hover:bg-indigo-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 dark:border-indigo-300 dark:text-indigo-300 dark:hover:bg-slate-800" type="submit">Reserve this title</button>
                </form>
            @endcan
        </div>
    </div>

    <section aria-labelledby="book-details-heading" class="mt-8 rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <h2 class="text-lg font-semibold" id="book-details-heading">Book details</h2>
        <dl class="mt-4 grid gap-x-8 gap-y-4 sm:grid-cols-2">
            @foreach ([
                'ISBN' => $book->isbn,
                'Publisher' => $book->publisher,
                'Publication year' => $book->publication_year,
                'Edition' => $book->edition,
                'Language' => $book->language,
            ] as $label => $value)
                @if ($value)
                    <div><dt class="text-sm font-medium text-slate-500">{{ $label }}</dt><dd class="mt-1">{{ $value }}</dd></div>
                @endif
            @endforeach
            <div>
                <dt class="text-sm font-medium text-slate-500">Categories</dt>
                <dd class="mt-1">{{ $book->categories->pluck('name')->join(', ') ?: 'None' }}</dd>
            </div>
        </dl>
        @if ($book->description)
            <div class="mt-5 border-t border-slate-200 pt-5 dark:border-slate-800">
                <h3 class="text-sm font-medium text-slate-500">Description</h3>
                <p class="mt-2 whitespace-pre-line">{{ $book->description }}</p>
            </div>
        @endif
    </section>

    <section aria-labelledby="copies-heading" class="mt-8">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="text-xl font-bold" id="copies-heading">Physical copies</h2>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ $book->available_copies_count }} available of {{ $book->copies_count }} total</p>
            </div>
        </div>

        @if ($copies->isEmpty())
            <div class="mt-4 rounded-xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center dark:border-slate-700 dark:bg-slate-900">
                <p class="font-medium">No physical copies registered.</p>
                @can('copies.create')
                    <a class="mt-3 inline-block text-sm font-semibold text-indigo-700 hover:underline dark:text-indigo-300" href="{{ route('books.copies.create', $book) }}">Register the first copy</a>
                @endcan
            </div>
        @else
            <div class="mt-4 overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <table class="w-full min-w-[920px] text-left text-sm">
                    <thead class="bg-slate-100 text-xs uppercase tracking-wide text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                        <tr>
                            <th class="px-4 py-3" scope="col">Accession number</th>
                            <th class="px-4 py-3" scope="col">Barcode</th>
                            <th class="px-4 py-3" scope="col">Condition</th>
                            <th class="px-4 py-3" scope="col">Status</th>
                            <th class="px-4 py-3" scope="col">Shelf location</th>
                            <th class="px-4 py-3" scope="col">Acquisition date</th>
                            <th class="px-4 py-3" scope="col">Acquisition cost</th>
                            <th class="px-4 py-3" scope="col"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @foreach ($copies as $copy)
                            <tr>
                                <th class="px-4 py-3 font-semibold" scope="row">{{ $copy->accession_number }}</th>
                                <td class="px-4 py-3">{{ $copy->barcode ?: '—' }}</td>
                                <td class="px-4 py-3">{{ $copy->condition->label() }}</td>
                                <td class="px-4 py-3">{{ $copy->status->label() }}</td>
                                <td class="px-4 py-3">{{ $copy->shelf_location ?: '—' }}</td>
                                <td class="px-4 py-3">{{ $copy->acquisition_date?->format('Y-m-d') ?? '—' }}</td>
                                <td class="px-4 py-3">{{ $copy->acquisition_cost ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-3">
                                        @can('copies.update')
                                            <a class="font-medium text-indigo-700 hover:underline dark:text-indigo-300" href="{{ route('books.copies.edit', [$book, $copy]) }}">Edit</a>
                                            @if ($copy->status === \App\Enums\CopyStatus::Available)
                                                <form action="{{ route('books.copies.withdraw', [$book, $copy]) }}" method="POST" onsubmit="return confirm('Withdraw this available copy?')">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button class="font-medium text-red-700 hover:underline dark:text-red-300" type="submit">Withdraw</button>
                                                </form>
                                            @endif
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-5">{{ $copies->links() }}</div>
        @endif
    </section>
</x-app-layout>
