@php
    $menuItems = $menus instanceof \Illuminate\Pagination\AbstractPaginator
        ? collect($menus->items())
        : collect($menus);

    $placeholderSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 400" fill="none"><rect width="640" height="400" fill="#F5F5F4"/><circle cx="320" cy="185" r="56" fill="#E7E5E4"/><path d="M298 158v54M290 158v20c0 5 3.5 9 8 9s8-4 8-9v-20M344 158c-8 0-14 8-14 19v13h14v22" stroke="#A8A29E" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/><text x="320" y="275" text-anchor="middle" fill="#78716C" font-family="sans-serif" font-size="18" font-weight="600">RestoMenu</text></svg>';
    $placeholderImage = 'data:image/svg+xml;base64,' . base64_encode($placeholderSvg);

    $resolveImageUrl = function ($rawUrl) use ($placeholderImage) {
        $raw = trim((string) ($rawUrl ?? ''));
        if ($raw === '') {
            return $placeholderImage;
        }
        if (
            str_starts_with($raw, 'http://') ||
            str_starts_with($raw, 'https://') ||
            str_starts_with($raw, '//') ||
            str_starts_with($raw, 'data:')
        ) {
            return $raw;
        }
        if (str_starts_with($raw, '/')) {
            return asset(ltrim($raw, '/'));
        }
        if (str_starts_with($raw, 'storage/')) {
            return asset($raw);
        }

        return asset('storage/' . ltrim($raw, '/'));
    };

    $menuPayload = $menuItems->map(function ($menu) use ($resolveImageUrl) {
        $categoryLabel = filled($menu->category) ? $menu->category : 'Uncategorized';

        return [
            'id' => (int) $menu->id,
            'name' => (string) $menu->name,
            'description' => (string) ($menu->description ?? ''),
            'price' => (float) $menu->price,
            'category' => $categoryLabel,
            'categoryKey' => strtolower(trim($categoryLabel)),
            'is_available' => (bool) $menu->is_available,
            'image_url' => $resolveImageUrl($menu->image_url ?? null),
        ];
    })->values();
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? ($tableName ? "RestoMenu · Table {$tableName}" : 'RestoMenu · Menu') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-50 font-sans text-stone-900 antialiased">
    <div id="menu-app" class="flex min-h-screen flex-col" data-table-name="{{ $tableName ?? '' }}" data-table-token="{{ $tableToken ?? '' }}" data-placeholder-image="{{ $placeholderImage }}">
        <x-header />

        <div class="flex-1">
            {{ $slot }}
        </div>

        <x-footer />

        <script type="application/json" id="menu-app-data">@json($menuPayload)</script>
    </div>
</body>
</html>
