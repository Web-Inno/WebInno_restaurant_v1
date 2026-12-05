@props([
    'menu',
    'placeholderImage',
])

@php
    $rawImage = trim((string) ($menu->image_url ?? ''));
    if ($rawImage === '') {
        $resolvedImage = $placeholderImage;
    } elseif (
        str_starts_with($rawImage, 'http://') ||
        str_starts_with($rawImage, 'https://') ||
        str_starts_with($rawImage, '//') ||
        str_starts_with($rawImage, 'data:')
    ) {
        $resolvedImage = $rawImage;
    } elseif (str_starts_with($rawImage, '/')) {
        $resolvedImage = asset(ltrim($rawImage, '/'));
    } elseif (str_starts_with($rawImage, 'storage/')) {
        $resolvedImage = asset($rawImage);
    } else {
        $resolvedImage = asset('storage/' . ltrim($rawImage, '/'));
    }

    $categoryLabel = filled($menu->category) ? $menu->category : 'Uncategorized';
    $categoryKey = strtolower(trim($categoryLabel));
    $isAvailable = (bool) $menu->is_available;
@endphp

<article
    class="group flex flex-col overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm transition hover:border-orange-200 hover:shadow-md"
    data-menu-card
    data-menu-id="{{ $menu->id }}"
    data-category="{{ $categoryKey }}"
>
    <div class="relative aspect-[16/10] w-full overflow-hidden bg-stone-100">
        <img
            src="{{ $resolvedImage }}"
            alt="{{ $menu->name }}"
            loading="lazy"
            onerror="this.onerror=null;this.src='{{ $placeholderImage }}';"
            class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
        />

        <span class="absolute left-3 top-3 inline-flex items-center rounded-full bg-white/95 px-2.5 py-1 text-xs font-medium text-stone-700 shadow-sm backdrop-blur">
            {{ $categoryLabel }}
        </span>

        @unless ($isAvailable)
            <span class="absolute right-3 top-3 inline-flex items-center rounded-full bg-stone-900/85 px-2.5 py-1 text-xs font-medium text-white">
                Unavailable
            </span>
        @endunless
    </div>

    <div class="flex flex-1 flex-col p-4 sm:p-5">
        <div class="flex items-start justify-between gap-3">
            <h2 class="text-base font-semibold leading-snug text-stone-900">
                {{ $menu->name }}
            </h2>
            <span class="shrink-0 text-base font-bold text-orange-600">
                ${{ number_format((float) $menu->price, 2) }}
            </span>
        </div>

        @if ($menu->description)
            <p class="mt-2 line-clamp-2 text-sm leading-relaxed text-stone-600">
                {{ $menu->description }}
            </p>
        @else
            <p class="mt-2 text-sm italic text-stone-400">
                Freshly prepared to order.
            </p>
        @endif

        <div class="mt-auto flex items-center gap-2 pt-4">
            <button
                type="button"
                class="inline-flex flex-1 items-center justify-center rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm font-medium text-stone-700 transition hover:border-stone-300 hover:bg-stone-50 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-1"
                data-action="view-detail"
                data-menu-id="{{ $menu->id }}"
                aria-label="View details for {{ $menu->name }}"
            >
                View Detail
            </button>

            <button
                type="button"
                @disabled(!$isAvailable)
                class="inline-flex flex-1 items-center justify-center rounded-xl px-3 py-2 text-sm font-semibold text-white transition focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-1 {{ $isAvailable ? 'bg-orange-500 hover:bg-orange-600 active:bg-orange-700' : 'cursor-not-allowed bg-stone-300 text-stone-500' }}"
                data-action="add-to-cart"
                data-menu-id="{{ $menu->id }}"
                aria-label="Add {{ $menu->name }} to cart"
            >
                {{ $isAvailable ? 'Add to Cart' : 'Unavailable' }}
            </button>
        </div>
    </div>
</article>
