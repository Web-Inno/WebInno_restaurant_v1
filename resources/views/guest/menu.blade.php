<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Menu · Table {{ $table->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 text-gray-900">
    <main class="mx-auto max-w-3xl px-4 py-10">
        <header class="mb-8">
            <p class="text-sm font-semibold uppercase tracking-wide text-indigo-600">Table {{ $table->name }}</p>
            <h1 class="mt-2 text-3xl font-bold">Our Menu</h1>
        </header>

        <section class="space-y-4">
            @forelse ($menus as $menu)
                <article class="rounded-lg bg-white p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h2 class="font-semibold">{{ $menu->name }}</h2>
                            @if ($menu->description)
                                <p class="mt-1 text-sm text-gray-600">{{ $menu->description }}</p>
                            @endif
                            @if ($menu->category)
                                <p class="mt-2 text-xs uppercase tracking-wide text-gray-500">{{ $menu->category }}</p>
                            @endif
                        </div>
                        <p class="whitespace-nowrap font-semibold">{{ number_format((float) $menu->price, 2) }}</p>
                    </div>
                </article>
            @empty
                <p class="rounded-lg bg-white p-5 text-gray-600">The menu is currently empty.</p>
            @endforelse
        </section>
    </main>
</body>
</html>
