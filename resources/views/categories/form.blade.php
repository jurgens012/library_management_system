<x-app-layout :title="$category->exists ? 'Edit category' : 'Add category'">
    <div class="mx-auto max-w-2xl">
        <div class="mb-6">
            <a class="text-sm font-medium text-indigo-700 hover:underline dark:text-indigo-300" href="{{ $category->exists ? route('categories.show', $category) : route('categories.index') }}">&larr; Back to {{ $category->exists ? 'category' : 'categories' }}</a>
            <h1 class="mt-3 text-3xl font-bold tracking-tight">{{ $category->exists ? 'Edit category' : 'Add a category' }}</h1>
        </div>
        <form action="{{ $category->exists ? route('categories.update', $category) : route('categories.store') }}" class="space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900" method="POST">
            @csrf
            @if ($category->exists)
                @method('PUT')
            @endif
            <div>
                <label class="block text-sm font-medium" for="name">Name <span aria-hidden="true">*</span></label>
                <input class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 shadow-sm focus:border-indigo-600 focus:ring-indigo-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="name" maxlength="255" name="name" required value="{{ old('name', $category->name) }}">
                <x-input-error :messages="$errors->get('name')" />
            </div>
            <div>
                <label class="block text-sm font-medium" for="description">Description</label>
                <textarea class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 shadow-sm focus:border-indigo-600 focus:ring-indigo-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="description" maxlength="20000" name="description" rows="5">{{ old('description', $category->description) }}</textarea>
                <x-input-error :messages="$errors->get('description')" />
            </div>
            <div class="flex flex-wrap gap-3 border-t border-slate-200 pt-5 dark:border-slate-800">
                <button class="rounded-md bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600" type="submit">{{ $category->exists ? 'Save changes' : 'Add category' }}</button>
                <a class="rounded-md border border-slate-300 px-4 py-2.5 text-sm font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800" href="{{ $category->exists ? route('categories.show', $category) : route('categories.index') }}">Cancel</a>
            </div>
        </form>
    </div>
</x-app-layout>
