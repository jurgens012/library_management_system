<x-app-layout title="Loans">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-3xl font-bold tracking-tight">Loans</h1>
            <p class="mt-2 text-slate-600 dark:text-slate-300">Current and historical borrowing records.</p>
        </div>
        @can('borrowings.create')
            <a class="rounded-md bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800" href="{{ route('loans.create') }}">Record a loan</a>
        @endcan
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

    @if ($loans->isEmpty())
        <div class="mt-8 rounded-xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center dark:border-slate-700 dark:bg-slate-900">
            <p class="font-medium">No loan records yet.</p>
        </div>
    @else
        <div class="mt-6 overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <table class="w-full min-w-[900px] text-left text-sm">
                <thead class="bg-slate-100 text-xs uppercase tracking-wide text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    <tr>
                        @can('borrowings.view')
                            <th class="px-4 py-3" scope="col">Member</th>
                        @endcan
                        <th class="px-4 py-3" scope="col">Book</th>
                        <th class="px-4 py-3" scope="col">Accession number</th>
                        <th class="px-4 py-3" scope="col">Checked out</th>
                        <th class="px-4 py-3" scope="col">Due</th>
                        <th class="px-4 py-3" scope="col">Returned</th>
                        <th class="px-4 py-3" scope="col">Renewals</th>
                        <th class="px-4 py-3" scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                    @foreach ($loans as $loan)
                        <tr>
                            @can('borrowings.view')
                                <td class="px-4 py-3">{{ $loan->member->name }}<span class="block text-xs text-slate-500">{{ $loan->member->email }}</span></td>
                            @endcan
                            <td class="px-4 py-3">{{ $loan->bookCopy->book->title }}</td>
                            <td class="px-4 py-3">{{ $loan->bookCopy->accession_number }}</td>
                            <td class="px-4 py-3">{{ $loan->checked_out_at->setTimezone($libraryTimezone)->format('Y-m-d H:i T') }}</td>
                            <td class="px-4 py-3">{{ $loan->due_at->setTimezone($libraryTimezone)->format('Y-m-d H:i T') }}</td>
                            <td class="px-4 py-3">{{ $loan->returned_at?->setTimezone($libraryTimezone)->format('Y-m-d H:i T') ?? 'Active' }}</td>
                            <td class="px-4 py-3">{{ $loan->renewal_count }} / 2</td>
                            <td class="px-4 py-3">
                                @if ($loan->returned_at === null)
                                    <div class="flex flex-col gap-3">
                                        @if (auth()->user()->can('borrowings.renew') || ($loan->member_id === auth()->id() && auth()->user()->can('borrowings.renew_own')))
                                            <form action="{{ route('loans.renew', $loan) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <button class="font-semibold text-indigo-700 hover:underline dark:text-indigo-300" type="submit">Renew</button>
                                            </form>
                                        @endif
                                        @can('borrowings.return')
                                            <form action="{{ route('loans.return', $loan) }}" class="flex flex-col gap-2" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <label class="flex items-center gap-2 text-xs">
                                                    <input name="damage_confirmed" type="hidden" value="0">
                                                    <input class="rounded border-slate-300 text-indigo-700 focus:ring-indigo-600" name="damage_confirmed" type="checkbox" value="1">
                                                    Confirm physical damage
                                                </label>
                                                <button class="font-semibold text-red-700 hover:underline dark:text-red-300" type="submit">Record return</button>
                                            </form>
                                        @endcan
                                    </div>
                                @else
                                    <span class="text-slate-500">Closed</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-5">{{ $loans->links() }}</div>
    @endif
</x-app-layout>
