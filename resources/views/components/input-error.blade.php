@props(['messages' => []])

@if ($messages)
    <ul {{ $attributes->merge(['class' => 'mt-1 space-y-1 text-sm text-red-700 dark:text-red-300']) }} role="alert">
        @foreach ((array) $messages as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>
@endif
