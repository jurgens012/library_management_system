<x-app-layout title="Reservations">
    <div>
        <h1 class="text-3xl font-bold tracking-tight">Reservations</h1>
        <p class="mt-2 text-slate-600 dark:text-slate-300">Title-level requests are ordered by request time, then reservation ID.</p>
    </div>

    @if ($errors->any())
        <div class="mt-5 rounded-md border border-red-300 bg-red-50 p-4 text-sm text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200" role="alert">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($reservations->isEmpty())
        <div class="mt-8 rounded-xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center dark:border-slate-700 dark:bg-slate-900">
            <p class="font-medium">No reservations found.</p>
            <a class="mt-3 inline-block text-sm font-semibold text-indigo-700 hover:underline dark:text-indigo-300" href="{{ route('books.index') }}">Browse the catalogue</a>
        </div>
    @else
        <div class="mt-6 grid gap-4">
            @foreach ($reservations as $reservation)
                <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <h2 class="text-lg font-semibold">{{ $reservation->book->title }}</h2>
                            @can('reservations.view')
                                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Member: {{ $reservation->member->name }} ({{ $reservation->member->email }})</p>
                            @endcan
                            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Requested {{ $reservation->requested_at->format('Y-m-d H:i') }} UTC</p>
                            <p class="mt-1 text-sm">Status: <span class="font-semibold">{{ ucfirst(str_replace('_', ' ', $reservation->status->value)) }}</span></p>
                            @if ($reservation->bookCopy)
                                <p class="mt-1 text-sm">Allocated copy: {{ $reservation->bookCopy->accession_number }}</p>
                            @endif
                        </div>
                        <div class="flex flex-col gap-3 sm:min-w-64">
                            @if ($reservation->status === \App\Enums\ReservationStatus::Waiting && auth()->user()->can('reservations.update'))
                                @php($bookCopies = $availableCopies->get($reservation->book_id, collect()))
                                @if ($bookCopies->isNotEmpty())
                                    <form action="{{ route('reservations.allocate', $reservation) }}" class="flex flex-col gap-2" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <label class="text-sm font-medium" for="copy-{{ $reservation->id }}">Allocate available copy</label>
                                        <select class="rounded-md border-slate-300 bg-white text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="copy-{{ $reservation->id }}" name="book_copy_id" required>
                                            @foreach ($bookCopies as $copy)
                                                <option value="{{ $copy->id }}">{{ $copy->accession_number }}</option>
                                            @endforeach
                                        </select>
                                        <button class="rounded-md bg-indigo-700 px-3 py-2 text-sm font-semibold text-white hover:bg-indigo-800" type="submit">Allocate copy</button>
                                    </form>
                                @else
                                    <p class="text-sm text-slate-500">No available copy can be allocated yet.</p>
                                @endif
                            @endif
                            @if (in_array($reservation->status, [\App\Enums\ReservationStatus::Waiting, \App\Enums\ReservationStatus::Allocated], true) && (auth()->user()->can('reservations.cancel') || ($reservation->member_id === auth()->id() && auth()->user()->can('reservations.cancel_own'))))
                                <form action="{{ route('reservations.cancel', $reservation) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button class="font-semibold text-red-700 hover:underline dark:text-red-300" type="submit">Cancel reservation</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="mt-5">{{ $reservations->links() }}</div>
    @endif
</x-app-layout>
