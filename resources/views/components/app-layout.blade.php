@props(['title' => 'Library catalogue'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $title }} | Library Management System</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
        <header class="border-b border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
            <nav aria-label="Main navigation" class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
                <a class="text-lg font-bold text-indigo-700 outline-offset-4 focus-visible:outline focus-visible:outline-2 focus-visible:outline-indigo-600 dark:text-indigo-300" href="{{ route('books.index') }}">
                    Library catalogue
                </a>
                <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm font-medium">
                    <a class="hover:text-indigo-700 dark:hover:text-indigo-300" href="{{ route('books.index') }}">Books</a>
                    <a class="hover:text-indigo-700 dark:hover:text-indigo-300" href="{{ route('authors.index') }}">Authors</a>
                    <a class="hover:text-indigo-700 dark:hover:text-indigo-300" href="{{ route('categories.index') }}">Categories</a>
                    @auth
                        @can('borrowings.view')
                            <a class="hover:text-indigo-700 dark:hover:text-indigo-300" href="{{ route('loans.index') }}">Loans</a>
                        @elsecan('borrowings.view_own')
                            <a class="hover:text-indigo-700 dark:hover:text-indigo-300" href="{{ route('loans.index') }}">My loans</a>
                        @endcan
                        @can('reservations.view')
                            <a class="hover:text-indigo-700 dark:hover:text-indigo-300" href="{{ route('reservations.index') }}">Reservations</a>
                        @elsecan('reservations.view_own')
                            <a class="hover:text-indigo-700 dark:hover:text-indigo-300" href="{{ route('reservations.index') }}">My reservations</a>
                        @endcan
                        @can('payments.view')
                            <a class="hover:text-indigo-700 dark:hover:text-indigo-300" href="{{ route('payments.index') }}">Payments</a>
                        @elsecan('payments.view_own')
                            <a class="hover:text-indigo-700 dark:hover:text-indigo-300" href="{{ route('payments.index') }}">My charges</a>
                        @endcan
                        @can('settings.view')
                            <a class="hover:text-indigo-700 dark:hover:text-indigo-300" href="{{ route('settings.edit') }}">Settings</a>
                        @endcan
                    @endauth
                </div>
                <div class="flex items-center gap-3">
                    @auth
                        <span class="hidden text-sm text-slate-600 sm:inline dark:text-slate-300">{{ auth()->user()->name }}</span>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button class="rounded-md border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 dark:border-slate-700 dark:hover:bg-slate-800" type="submit">
                                Sign out
                            </button>
                        </form>
                    @else
                        <a class="rounded-md bg-indigo-700 px-3 py-2 text-sm font-medium text-white hover:bg-indigo-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600" href="{{ route('login') }}">
                            Staff sign in
                        </a>
                    @endauth
                </div>
            </nav>
        </header>

        <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <x-flash-message />
            {{ $slot }}
        </main>
    </body>
</html>
