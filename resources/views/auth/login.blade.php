<x-app-layout title="Staff sign in">
    <div class="mx-auto max-w-md">
        <div class="mb-6 text-center">
            <h1 class="text-3xl font-bold tracking-tight">Staff sign in</h1>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Sign in with an authorized library account.</p>
        </div>
        <form action="{{ route('login.store') }}" class="space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900" method="POST">
            @csrf
            <div>
                <label class="block text-sm font-medium" for="email">Email address</label>
                <input autocomplete="username" class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 shadow-sm focus:border-indigo-600 focus:ring-indigo-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="email" name="email" required type="email" value="{{ old('email') }}">
                <x-input-error :messages="$errors->get('email')" />
            </div>
            <div>
                <label class="block text-sm font-medium" for="password">Password</label>
                <input autocomplete="current-password" class="mt-1 w-full rounded-md border-slate-300 bg-white text-slate-900 shadow-sm focus:border-indigo-600 focus:ring-indigo-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" id="password" name="password" required type="password">
                <x-input-error :messages="$errors->get('password')" />
            </div>
            <label class="flex items-center gap-2 text-sm">
                <input class="rounded border-slate-300 text-indigo-700 focus:ring-indigo-600 dark:border-slate-700 dark:bg-slate-950" name="remember" type="checkbox" value="1">
                Remember me
            </label>
            <button class="w-full rounded-md bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600" type="submit">Sign in</button>
        </form>
    </div>
</x-app-layout>
