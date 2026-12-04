<x-app-layout :title="$author->exists ? 'Edit author' : 'Add author'">
    <div class="mx-auto max-w-2xl">
        <div class="mb-6">
            <a class="text-sm font-medium text-indigo-700 hover:underline dark:text-indigo-300" href="{{ $author->exists ? route('authors.show', $author) : route('authors.index') }}">&larr; Back to {{ $author->exists ? 'author' : 'authors' }}</a>
            <h1 class="mt-3 text-3xl font-bold tracking-tight">{{ $author->exists ? 'Edit author' : 'Add an author' }}</h1>
        </div>
        <form action="{{ $author->exists ? route('authors.update', $author) : route('authors.store') }}" class="space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900" method="POST">
            @csrf
            @if ($author->exists)
                @method('PUT')
            @endif
            <div>
                <label class="block text-sm font-medium" for="name">Name <span aria-hidden="true">*</span></label>
                <input class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 shadow-sm focus:border-indigo-600 focus:ring-indigo-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="name" maxlength="255" name="name" required value="{{ old('name', $author->name) }}">
                <x-input-error :messages="$errors->get('name')" />
            </div>
            <div>
                <label class="block text-sm font-medium" for="biography">Biography</label>
                <textarea class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 shadow-sm focus:border-indigo-600 focus:ring-indigo-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="biography" maxlength="20000" name="biography" rows="6">{{ old('biography', $author->biography) }}</textarea>
                <x-input-error :messages="$errors->get('biography')" />
            </div>
            <div class="flex flex-wrap gap-3 border-t border-slate-200 pt-5 dark:border-slate-800">
                <button class="rounded-md bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600" type="submit">{{ $author->exists ? 'Save changes' : 'Add author' }}</button>
                <a class="rounded-md border border-slate-300 px-4 py-2.5 text-sm font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800" href="{{ $author->exists ? route('authors.show', $author) : route('authors.index') }}">Cancel</a>
            </div>
        </form>
    </div>
</x-app-layout>
