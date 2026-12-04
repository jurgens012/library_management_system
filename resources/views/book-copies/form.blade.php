<x-app-layout :title="$copy->exists ? 'Edit physical copy' : 'Register physical copy'">
    <div class="mx-auto max-w-2xl">
        <div class="mb-6">
            <a class="text-sm font-medium text-indigo-700 hover:underline dark:text-indigo-300" href="{{ route('books.show', $book) }}">&larr; Back to {{ $book->title }}</a>
            <h1 class="mt-3 text-3xl font-bold tracking-tight">{{ $copy->exists ? 'Edit physical copy' : 'Register physical copy' }}</h1>
            <p class="mt-2 text-slate-600 dark:text-slate-300">{{ $book->title }}</p>
        </div>
        <form action="{{ $copy->exists ? route('books.copies.update', [$book, $copy]) : route('books.copies.store', $book) }}" class="space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900" method="POST">
            @csrf
            @if ($copy->exists)
                @method('PUT')
            @endif
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium" for="accession_number">Accession number <span aria-hidden="true">*</span></label>
                    <input class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 shadow-sm focus:border-indigo-600 focus:ring-indigo-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="accession_number" maxlength="255" name="accession_number" required value="{{ old('accession_number', $copy->accession_number) }}">
                    <x-input-error :messages="$errors->get('accession_number')" />
                </div>
                <div>
                    <label class="block text-sm font-medium" for="barcode">Barcode <span class="font-normal text-slate-500">(optional)</span></label>
                    <input class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 shadow-sm focus:border-indigo-600 focus:ring-indigo-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="barcode" maxlength="255" name="barcode" value="{{ old('barcode', $copy->barcode) }}">
                    <x-input-error :messages="$errors->get('barcode')" />
                </div>
                <div>
                    <label class="block text-sm font-medium" for="condition">Physical condition <span aria-hidden="true">*</span></label>
                    <select class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 shadow-sm focus:border-indigo-600 focus:ring-indigo-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="condition" name="condition" required>
                        @foreach ($conditions as $condition)
                            <option value="{{ $condition->value }}" @selected(old('condition', $copy->condition?->value ?? 'good') === $condition->value)>{{ $condition->label() }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('condition')" />
                </div>
                <div>
                    <label class="block text-sm font-medium" for="shelf_location">Shelf location</label>
                    <input class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 shadow-sm focus:border-indigo-600 focus:ring-indigo-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="shelf_location" maxlength="255" name="shelf_location" value="{{ old('shelf_location', $copy->shelf_location) }}">
                    <x-input-error :messages="$errors->get('shelf_location')" />
                </div>
                <div>
                    <label class="block text-sm font-medium" for="acquisition_date">Acquisition date</label>
                    <input class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 shadow-sm focus:border-indigo-600 focus:ring-indigo-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="acquisition_date" name="acquisition_date" type="date" value="{{ old('acquisition_date', $copy->acquisition_date?->format('Y-m-d')) }}">
                    <x-input-error :messages="$errors->get('acquisition_date')" />
                </div>
                <div>
                    <label class="block text-sm font-medium" for="acquisition_cost">Acquisition cost</label>
                    <input class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 shadow-sm focus:border-indigo-600 focus:ring-indigo-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="acquisition_cost" min="0" name="acquisition_cost" step="0.01" type="number" value="{{ old('acquisition_cost', $copy->acquisition_cost) }}">
                    <x-input-error :messages="$errors->get('acquisition_cost')" />
                </div>
            </div>
            @if ($copy->exists)
                <p class="rounded-md bg-slate-100 px-4 py-3 text-sm text-slate-700 dark:bg-slate-800 dark:text-slate-200">Inventory status: <span class="font-semibold">{{ $copy->status->label() }}</span>. Circulation status is not changed here.</p>
            @else
                <p class="rounded-md bg-slate-100 px-4 py-3 text-sm text-slate-700 dark:bg-slate-800 dark:text-slate-200">New copies are registered as available. Borrowing and reservation status changes are managed by circulation workflows.</p>
            @endif
            <div>
                <label class="block text-sm font-medium" for="notes">Notes</label>
                <textarea class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 shadow-sm focus:border-indigo-600 focus:ring-indigo-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="notes" maxlength="20000" name="notes" rows="4">{{ old('notes', $copy->notes) }}</textarea>
                <x-input-error :messages="$errors->get('notes')" />
            </div>
            <div class="flex flex-wrap gap-3 border-t border-slate-200 pt-5 dark:border-slate-800">
                <button class="rounded-md bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600" type="submit">{{ $copy->exists ? 'Save changes' : 'Register copy' }}</button>
                <a class="rounded-md border border-slate-300 px-4 py-2.5 text-sm font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800" href="{{ route('books.show', $book) }}">Cancel</a>
            </div>
        </form>
    </div>
</x-app-layout>
