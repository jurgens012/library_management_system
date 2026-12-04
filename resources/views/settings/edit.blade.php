<x-app-layout title="Library settings">
    <div>
        <h1 class="text-3xl font-bold tracking-tight">Library settings</h1>
        <p class="mt-2 text-slate-600 dark:text-slate-300">Operating schedules use the library timezone; the application remains configured for UTC.</p>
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

    <section aria-labelledby="general-settings-heading" class="mt-8">
        <h2 class="text-xl font-bold" id="general-settings-heading">General settings</h2>
        <form action="{{ route('settings.update') }}" class="mt-4 grid gap-5 rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:grid-cols-2" method="POST">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-sm font-medium" for="library_timezone">Library timezone</label>
                <input class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="library_timezone" maxlength="64" name="library_timezone" required value="{{ old('library_timezone', $settings->library_timezone) }}">
                <x-input-error :messages="$errors->get('library_timezone')" />
            </div>
            <div>
                <label class="block text-sm font-medium" for="fine_restriction_threshold">Unpaid balance restriction threshold (KSh)</label>
                <input class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="fine_restriction_threshold" min="0" name="fine_restriction_threshold" step="0.01" type="number" value="{{ old('fine_restriction_threshold', $settings->fine_restriction_threshold) }}">
                <x-input-error :messages="$errors->get('fine_restriction_threshold')" />
            </div>
            <div class="sm:col-span-2">
                <input name="fine_restriction_enabled" type="hidden" value="0">
                <label class="flex items-start gap-3 text-sm">
                    <input class="mt-1 rounded border-slate-300 text-indigo-700 focus:ring-indigo-600" name="fine_restriction_enabled" type="checkbox" value="1" @checked(old('fine_restriction_enabled', $settings->fine_restriction_enabled))>
                    <span>Restrict borrowing only when unpaid charges exceed the configured threshold. The threshold is unset by default; enabling restrictions requires a value.</span>
                </label>
            </div>
            <div class="sm:col-span-2">
                <button class="rounded-md bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800" type="submit">Save settings</button>
            </div>
        </form>
    </section>

    <section aria-labelledby="weekly-hours-heading" class="mt-10">
        <h2 class="text-xl font-bold" id="weekly-hours-heading">Weekly operating hours</h2>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Use 24-hour local time. Disable a period rather than removing its history.</p>
        <form action="{{ route('settings.operating-hours.update') }}" class="mt-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900" method="POST">
            @csrf
            @method('PUT')
            <div class="grid gap-4">
                @foreach ($hours as $index => $hour)
                    <div class="grid gap-3 border-b border-slate-200 pb-4 last:border-0 dark:border-slate-800 sm:grid-cols-[8rem_1fr_1fr_auto] sm:items-end">
                        <input name="hours[{{ $index }}][id]" type="hidden" value="{{ $hour['id'] }}">
                        <input name="hours[{{ $index }}][day_of_week]" type="hidden" value="{{ $hour['day_of_week'] }}">
                        <div class="font-medium">{{ [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'][$hour['day_of_week']] }} period {{ ($index % 2) + 1 }}</div>
                        <div>
                            <label class="block text-sm font-medium" for="opens-{{ $index }}">Opens</label>
                            <input class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="opens-{{ $index }}" name="hours[{{ $index }}][opens_at]" required type="time" value="{{ old('hours.'.$index.'.opens_at', $hour['opens_at']) }}">
                        </div>
                        <div>
                            <label class="block text-sm font-medium" for="closes-{{ $index }}">Closes</label>
                            <input class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="closes-{{ $index }}" name="hours[{{ $index }}][closes_at]" required type="time" value="{{ old('hours.'.$index.'.closes_at', $hour['closes_at']) }}">
                        </div>
                        <label class="flex items-center gap-2 text-sm">
                            <input name="hours[{{ $index }}][is_enabled]" type="hidden" value="0">
                            <input class="rounded border-slate-300 text-indigo-700 focus:ring-indigo-600" name="hours[{{ $index }}][is_enabled]" type="checkbox" value="1" @checked(old('hours.'.$index.'.is_enabled', $hour['is_enabled']))>
                            Open
                        </label>
                    </div>
                @endforeach
            </div>
            <x-input-error :messages="$errors->get('hours')" />
            <button class="mt-5 rounded-md bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800" type="submit">Save operating hours</button>
        </form>
    </section>

    <section aria-labelledby="exceptions-heading" class="mt-10">
        <h2 class="text-xl font-bold" id="exceptions-heading">Holidays and calendar exceptions</h2>
        <form action="{{ route('settings.calendar-exceptions.store') }}" class="mt-4 grid gap-4 rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:grid-cols-2" method="POST">
            @csrf
            <div>
                <label class="block text-sm font-medium" for="exception_date">Date</label>
                <input class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="exception_date" name="exception_date" required type="date" value="{{ old('exception_date') }}">
                <x-input-error :messages="$errors->get('exception_date')" />
            </div>
            <div>
                <label class="block text-sm font-medium" for="kind">Exception type</label>
                <select class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="kind" name="kind" required>
                    <option value="holiday" @selected(old('kind') === 'holiday')>Full-day holiday</option>
                    <option value="closure" @selected(old('kind') === 'closure')>Closed period</option>
                    <option value="opening_override" @selected(old('kind') === 'opening_override')>Additional opening period</option>
                </select>
                <x-input-error :messages="$errors->get('kind')" />
            </div>
            <div>
                <label class="block text-sm font-medium" for="opens_at">Opens / closure begins <span class="font-normal text-slate-500">(periods only)</span></label>
                <input class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="opens_at" name="opens_at" type="time" value="{{ old('opens_at') }}">
                <x-input-error :messages="$errors->get('opens_at')" />
            </div>
            <div>
                <label class="block text-sm font-medium" for="closes_at">Closes / closure ends <span class="font-normal text-slate-500">(periods only)</span></label>
                <input class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="closes_at" name="closes_at" type="time" value="{{ old('closes_at') }}">
                <x-input-error :messages="$errors->get('closes_at')" />
            </div>
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium" for="label">Description</label>
                <input class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="label" maxlength="255" name="label" value="{{ old('label') }}">
                <x-input-error :messages="$errors->get('label')" />
            </div>
            <div class="sm:col-span-2"><button class="rounded-md bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800" type="submit">Add calendar exception</button></div>
        </form>

        <div class="mt-5 grid gap-3">
            @forelse ($exceptions as $exception)
                <article class="flex flex-col gap-3 rounded-lg border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="font-semibold">{{ $exception->exception_date->format('Y-m-d') }} — {{ ucfirst(str_replace('_', ' ', $exception->kind->value)) }}</h3>
                        <p class="text-sm text-slate-600 dark:text-slate-300">
                            {{ $exception->label ?: 'No description' }}
                            @if ($exception->opens_at)
                                ({{ substr($exception->opens_at, 0, 5) }}–{{ substr($exception->closes_at, 0, 5) }})
                            @endif
                            · {{ $exception->is_active ? 'Active' : 'Inactive' }}
                        </p>
                    </div>
                    @if ($exception->is_active)
                        <form action="{{ route('settings.calendar-exceptions.deactivate', $exception) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <button class="font-semibold text-red-700 hover:underline dark:text-red-300" type="submit">Deactivate</button>
                        </form>
                    @endif
                </article>
            @empty
                <p class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-8 text-center text-sm text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">No calendar exceptions recorded.</p>
            @endforelse
        </div>
        <div class="mt-5">{{ $exceptions->links() }}</div>
    </section>
</x-app-layout>
