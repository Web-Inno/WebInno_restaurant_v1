@props([
    'menus',
    'categories' => null,
    'activeCategory' => 'all',
    'table' => null,
])

@php
    $menuItems = $menus instanceof \Illuminate\Pagination\AbstractPaginator
        ? collect($menus->items())
        : collect($menus);

    $resolvedCategories = collect($categories ?? [])->filter(fn ($cat) => filled($cat))->values();
    if ($resolvedCategories->isEmpty()) {
        $resolvedCategories = $menuItems
            ->pluck('category')
            ->filter(fn ($cat) => filled($cat))
            ->unique()
            ->sort()
            ->values();
    }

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
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $table ? "RestoMenu · Table {$table->name}" : 'RestoMenu · Menu' }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-50 font-sans text-stone-900 antialiased">
    <div id="menu-app" data-table-name="{{ $table?->name ?? '' }}" data-table-token="{{ $table?->public_token ?? '' }}" data-placeholder-image="{{ $placeholderImage }}">
        {{-- Minimal sticky header --}}
        <header class="sticky top-0 z-30 border-b border-stone-200 bg-white/95 backdrop-blur">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        id="mobile-category-trigger"
                        class="inline-flex items-center justify-center rounded-xl border border-stone-200 p-2 text-stone-700 transition hover:bg-stone-100 focus:outline-none focus:ring-2 focus:ring-orange-500 lg:hidden"
                        aria-label="Open menu categories"
                        aria-controls="mobile-category-sidebar"
                        aria-expanded="false"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <a href="{{ url('/') }}" class="flex items-center gap-2.5 focus:outline-none focus:ring-2 focus:ring-orange-500 rounded-lg">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-orange-500 text-white shadow-sm">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 3v7a4 4 0 004 4v7M8 3v7M16 3v18M16 3c2.5 0 4 2.5 4 6s-1.5 5-4 5" />
                            </svg>
                        </span>
                        <span class="text-lg font-bold tracking-tight text-stone-900">RestoMenu</span>
                    </a>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
            {{-- Intro & Category Filters --}}
            <section class="mb-6 space-y-4">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        @if ($table)
                            <span class="mb-2 inline-flex items-center gap-1.5 rounded-full bg-orange-100 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-orange-700">
                                <span class="h-1.5 w-1.5 rounded-full bg-orange-500"></span>
                                Table {{ $table->name }}
                            </span>
                        @endif
                        <h1 class="text-2xl font-bold tracking-tight text-stone-900 sm:text-3xl">
                            Our Menu
                        </h1>
                        <p class="mt-1 text-sm text-stone-600">
                            Browse dishes, inspect details, and build your order.
                        </p>
                    </div>
                </div>

                @include('client.partials.category-buttons', [
                    'categories' => $resolvedCategories,
                    'activeCategory' => $activeCategory,
                ])
            </section>

            {{-- Main Content + Desktop Cart Sidebar --}}
            <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
                <section id="menu-grid-column" class="lg:col-span-12" aria-label="Menu items">
                    @if ($menuItems->isNotEmpty())
                        <div id="menu-cards-grid" class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach ($menuItems as $menu)
                                @include('client.partials.menu-card', [
                                    'menu' => $menu,
                                    'placeholderImage' => $placeholderImage,
                                ])
                            @endforeach
                        </div>

                        <div
                            id="menu-filter-empty"
                            class="hidden rounded-2xl border border-dashed border-stone-300 bg-white p-10 text-center"
                        >
                            <p class="text-base font-semibold text-stone-800">No dishes match this category</p>
                            <p class="mt-1 text-sm text-stone-500">Try selecting another category or view all items.</p>
                            <button
                                type="button"
                                data-category-filter="all"
                                class="mt-4 inline-flex items-center rounded-xl bg-orange-500 px-4 py-2 text-sm font-semibold text-white transition hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500"
                            >
                                Show All Items
                            </button>
                        </div>
                    @else
                        <div class="rounded-2xl border border-stone-200 bg-white p-10 text-center shadow-sm">
                            <p class="text-base font-semibold text-stone-800">No menu items are available right now.</p>
                            <p class="mt-1 text-sm text-stone-500">Please check back shortly.</p>
                        </div>
                    @endif

                    @if ($menus instanceof \Illuminate\Pagination\AbstractPaginator && $menus->hasPages())
                        <div class="mt-8">
                            {{ $menus->links() }}
                        </div>
                    @endif
                </section>

                <aside
                    id="desktop-cart-sidebar"
                    class="hidden overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm lg:col-span-4 lg:sticky lg:top-20"
                    aria-label="Desktop order cart"
                    aria-hidden="true"
                >
                    @include('client.partials.cart-box', [
                        'variant' => 'desktop',
                        'tableName' => $table?->name,
                    ])
                </aside>
            </div>
        </main>

        {{-- Mobile Floating Cart Button --}}
        <button
            type="button"
            id="mobile-cart-trigger"
            class="fixed bottom-5 right-5 z-40 hidden items-center gap-2.5 rounded-full bg-orange-500 px-5 py-3 text-sm font-semibold text-white shadow-lg transition hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 lg:hidden"
            aria-label="Open order cart"
            aria-controls="mobile-cart-modal"
            aria-expanded="false"
        >
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-1.5 6h12.5M10 21a1 1 0 100-2 1 1 0 000 2zm7 0a1 1 0 100-2 1 1 0 000 2z" />
            </svg>
            <span>Cart</span>
            <span
                id="mobile-cart-badge"
                class="inline-flex h-6 min-w-[1.5rem] items-center justify-center rounded-full bg-white px-1.5 text-xs font-bold text-orange-600"
            >
                0
            </span>
        </button>

        {{-- Mobile Cart Bottom Sheet / Modal --}}
        <div
            id="mobile-cart-modal"
            class="fixed inset-0 z-50 hidden items-end justify-center lg:hidden"
            role="dialog"
            aria-modal="true"
            aria-label="Your order cart"
            aria-hidden="true"
        >
            <div
                class="fixed inset-0 bg-stone-900/50 backdrop-blur-sm transition-opacity"
                data-mobile-cart-backdrop
            ></div>

            <div class="relative z-10 flex max-h-[85vh] w-full flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl">
                @include('client.partials.cart-box', [
                    'variant' => 'mobile',
                    'tableName' => $table?->name,
                ])
            </div>
        </div>

        {{-- Mobile Category Sidebar --}}
        @include('client.partials.category-sidebar', [
            'categories' => $resolvedCategories,
            'activeCategory' => $activeCategory,
        ])

        {{-- Menu Detail Modal --}}
        @include('client.partials.menu-detail-modal')

        <script type="application/json" id="menu-app-data">@json($menuPayload)</script>
    </div>
</body>
</html>
