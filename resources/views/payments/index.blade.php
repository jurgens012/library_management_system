<x-app-layout title="Charges and payments">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-3xl font-bold tracking-tight">Charges and payments</h1>
            <p class="mt-2 text-slate-600 dark:text-slate-300">Only verified receipts are recorded as payments.</p>
        </div>
        @can('payments.create')
            <a class="rounded-md bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800" href="{{ route('payments.create') }}">Record verified payment</a>
        @endcan
    </div>

    @if ($charges->isEmpty())
        <div class="mt-8 rounded-xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center dark:border-slate-700 dark:bg-slate-900">
            <p class="font-medium">No charges found.</p>
        </div>
    @else
        <section aria-labelledby="charges-heading" class="mt-8">
            <h2 class="text-xl font-bold" id="charges-heading">Charges</h2>
            <div class="mt-4 grid gap-4">
                @foreach ($charges as $charge)
                    <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <h3 class="font-semibold">{{ $charge->loan->bookCopy->book->title }} — {{ ucfirst(str_replace('_', ' ', $charge->type->value)) }}</h3>
                                @can('payments.view')
                                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Member: {{ $charge->member->name }}</p>
                                @endcan
                                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Issued {{ $charge->issued_at->format('Y-m-d H:i') }} UTC</p>
                            </div>
                            <dl class="grid grid-cols-2 gap-x-6 gap-y-1 text-sm sm:text-right">
                                <dt class="text-slate-500">Charge</dt><dd class="font-semibold">KSh {{ $charge->amount }}</dd>
                                <dt class="text-slate-500">Unpaid</dt><dd class="font-semibold">KSh {{ $balances[$charge->id] }}</dd>
                            </dl>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="mt-5">{{ $charges->links() }}</div>
        </section>
    @endif

    <section aria-labelledby="payments-heading" class="mt-10">
        <h2 class="text-xl font-bold" id="payments-heading">Verified payments</h2>
        @if ($payments->isEmpty())
            <div class="mt-4 rounded-xl border border-dashed border-slate-300 bg-white px-6 py-8 text-center dark:border-slate-700 dark:bg-slate-900">
                <p class="text-sm text-slate-600 dark:text-slate-300">No verified payments recorded.</p>
            </div>
        @else
            <div class="mt-4 overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <table class="w-full min-w-[700px] text-left text-sm">
                    <thead class="bg-slate-100 text-xs uppercase tracking-wide text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                        <tr>
                            <th class="px-4 py-3" scope="col">Verified at</th>
                            @can('payments.view')
                                <th class="px-4 py-3" scope="col">Member</th>
                            @endcan
                            <th class="px-4 py-3" scope="col">Reference</th>
                            <th class="px-4 py-3" scope="col">Amount</th>
                            <th class="px-4 py-3" scope="col">Allocations</th>
                            <th class="px-4 py-3" scope="col">Verified by</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @foreach ($payments as $payment)
                            <tr>
                                <td class="px-4 py-3">{{ $payment->verified_at->format('Y-m-d H:i') }} UTC</td>
                                @can('payments.view')
                                    <td class="px-4 py-3">{{ $payment->member->name }}</td>
                                @endcan
                                <td class="px-4 py-3">{{ $payment->reference ?: '—' }}</td>
                                <td class="px-4 py-3 font-semibold">KSh {{ $payment->amount }}</td>
                                <td class="px-4 py-3">
                                    <ul class="space-y-1">
                                        @foreach ($payment->allocations as $allocation)
                                            <li>{{ $allocation->charge->loan->bookCopy->book->title }}: KSh {{ $allocation->amount }}</li>
                                        @endforeach
                                    </ul>
                                </td>
                                <td class="px-4 py-3">{{ $payment->verifiedBy?->name ?? 'Account removed' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-5">{{ $payments->links() }}</div>
        @endif
    </section>
</x-app-layout>
