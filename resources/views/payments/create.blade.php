<x-app-layout title="Record verified payment">
    <div class="mx-auto max-w-3xl">
        <a class="text-sm font-medium text-indigo-700 hover:underline dark:text-indigo-300" href="{{ route('payments.index') }}">&larr; Back to charges and payments</a>
        <h1 class="mt-3 text-3xl font-bold tracking-tight">Record verified payment</h1>
        <p class="mt-2 text-slate-600 dark:text-slate-300">Use this form only after the receipt has been verified. No external payment provider is connected.</p>

        @if ($errors->any())
            <div class="mt-5 rounded-md border border-red-300 bg-red-50 p-4 text-sm text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200" role="alert">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('payments.create') }}" class="mt-6 flex flex-col gap-3 sm:flex-row" method="GET">
            <div class="grow">
                <label class="block text-sm font-medium" for="search">Find a Member by name or email</label>
                <input class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="search" name="search" value="{{ $search }}">
            </div>
            <button class="self-end rounded-md border border-slate-300 px-4 py-2.5 text-sm font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800" type="submit">Search</button>
        </form>

        <div class="mt-4 overflow-x-auto rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
            <table class="w-full min-w-[480px] text-left text-sm">
                <thead class="bg-slate-100 text-xs uppercase tracking-wide text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    <tr><th class="px-4 py-3" scope="col">Member</th><th class="px-4 py-3" scope="col">Email</th><th class="px-4 py-3" scope="col">Action</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                    @foreach ($members as $member)
                        <tr>
                            <td class="px-4 py-3">{{ $member->name }}</td>
                            <td class="px-4 py-3">{{ $member->email }}</td>
                            <td class="px-4 py-3"><a class="font-semibold text-indigo-700 hover:underline dark:text-indigo-300" href="{{ route('payments.create', ['member_id' => $member->id, 'search' => $search]) }}">Select</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $members->links() }}</div>

        @if ($selectedMember)
            <section aria-labelledby="selected-member-heading" class="mt-8">
                <h2 class="text-xl font-bold" id="selected-member-heading">Outstanding charges for {{ $selectedMember->name }}</h2>
                @if ($outstandingCharges->isEmpty())
                    <div class="mt-4 rounded-xl border border-dashed border-slate-300 bg-white px-6 py-8 text-center dark:border-slate-700 dark:bg-slate-900">
                        <p class="text-sm text-slate-600 dark:text-slate-300">This Member has no unpaid charges.</p>
                    </div>
                @else
                    <form action="{{ route('payments.store') }}" class="mt-4 space-y-5 rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900" method="POST">
                        @csrf
                        <input name="member_id" type="hidden" value="{{ $selectedMember->id }}">
                        <input name="idempotency_key" type="hidden" value="{{ old('idempotency_key', $idempotencyKey) }}">
                        @error('charge_ids')
                            <p class="text-sm text-red-700 dark:text-red-300">{{ $message }}</p>
                        @enderror
                        <div class="grid gap-4">
                            @foreach ($outstandingCharges as $charge)
                                <div class="grid gap-3 rounded-lg border border-slate-200 p-4 dark:border-slate-700 sm:grid-cols-[auto_1fr_12rem] sm:items-center">
                                    <input aria-label="Allocate payment to charge {{ $charge->id }}" class="rounded border-slate-300 text-indigo-700 focus:ring-indigo-600" name="charge_ids[]" type="checkbox" value="{{ $charge->id }}" @checked(in_array($charge->id, old('charge_ids', [])))>
                                    <label for="allocation-{{ $charge->id }}">
                                        <span class="block font-semibold">{{ $charge->loan->bookCopy->book->title }} — {{ ucfirst(str_replace('_', ' ', $charge->type->value)) }}</span>
                                        <span class="text-sm text-slate-600 dark:text-slate-300">Unpaid balance: KSh {{ $balances[$charge->id] }}</span>
                                    </label>
                                    <div>
                                        <label class="block text-sm font-medium" for="allocation-{{ $charge->id }}">Amount to allocate (KSh)</label>
                                        <input class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="allocation-{{ $charge->id }}" min="0.01" name="allocations[{{ $charge->id }}]" step="0.01" type="number" value="{{ old('allocations.'.$charge->id, $balances[$charge->id]) }}" required>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="block text-sm font-medium" for="reference">Receipt reference</label>
                                <input class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="reference" maxlength="100" name="reference" value="{{ old('reference') }}">
                                <x-input-error :messages="$errors->get('reference')" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium" for="notes">Notes</label>
                                <input class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="notes" maxlength="20000" name="notes" value="{{ old('notes') }}">
                                <x-input-error :messages="$errors->get('notes')" />
                            </div>
                        </div>
                        <button class="rounded-md bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800" type="submit">Record verified payment</button>
                    </form>
                @endif
            </section>
        @endif
    </div>
</x-app-layout>
