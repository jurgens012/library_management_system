<x-app-layout title="Record a loan">
    <div class="mx-auto max-w-2xl">
        <a class="text-sm font-medium text-indigo-700 hover:underline dark:text-indigo-300" href="{{ route('loans.index') }}">&larr; Back to loans</a>
        <h1 class="mt-3 text-3xl font-bold tracking-tight">Record a loan</h1>
        <p class="mt-2 text-slate-600 dark:text-slate-300">Loan duration is calculated in library operating minutes.</p>

        @if ($errors->any())
            <div class="mt-5 rounded-md border border-red-300 bg-red-50 p-4 text-sm text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200" role="alert">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('loans.store') }}" class="mt-6 space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900" method="POST">
            @csrf
            <div>
                <label class="block text-sm font-medium" for="member_id">Member <span aria-hidden="true">*</span></label>
                <select class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="member_id" name="member_id" required>
                    <option value="">Select a member</option>
                    @foreach ($members as $member)
                        <option value="{{ $member->id }}" @selected(old('member_id') == $member->id)>{{ $member->name }} ({{ $member->email }})</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('member_id')" />
            </div>
            <div>
                <label class="block text-sm font-medium" for="book_copy_id">Physical copy <span aria-hidden="true">*</span></label>
                <select class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="book_copy_id" name="book_copy_id" required>
                    <option value="">Select a copy</option>
                    @foreach ($copies as $copy)
                        <option value="{{ $copy->id }}" @selected(old('book_copy_id') == $copy->id)>{{ $copy->book->title }} — {{ $copy->accession_number }} ({{ $copy->status->label() }})</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('book_copy_id')" />
            </div>
            <div>
                <label class="block text-sm font-medium" for="reservation_id">Allocated reservation <span class="font-normal text-slate-500">(required for a reserved copy)</span></label>
                <select class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="reservation_id" name="reservation_id">
                    <option value="">No reservation</option>
                    @foreach ($reservations as $reservation)
                        <option value="{{ $reservation->id }}" @selected(old('reservation_id') == $reservation->id)>{{ $reservation->member->name }} — {{ $reservation->book->title }} — {{ $reservation->bookCopy->accession_number }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('reservation_id')" />
            </div>
            <div class="flex flex-wrap gap-3 border-t border-slate-200 pt-5 dark:border-slate-800">
                <button class="rounded-md bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800" type="submit">Check out copy</button>
                <a class="rounded-md border border-slate-300 px-4 py-2.5 text-sm font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800" href="{{ route('loans.index') }}">Cancel</a>
            </div>
        </form>
    </div>
</x-app-layout>
