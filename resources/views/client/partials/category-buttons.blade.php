@props([
    'categories',
    'activeCategory' => 'all',
])

<div class="hidden lg:flex lg:flex-wrap lg:items-center lg:gap-2" role="tablist" aria-label="Menu categories">
    <button
        type="button"
        role="tab"
        data-category-filter="all"
        aria-selected="{{ strtolower($activeCategory) === 'all' ? 'true' : 'false' }}"
        class="rounded-full px-4 py-2 text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-1 {{ strtolower($activeCategory) === 'all' ? 'bg-orange-500 text-white shadow-sm' : 'border border-stone-200 bg-white text-stone-700 hover:border-orange-300 hover:text-orange-600' }}"
    >
        All
    </button>

    @foreach ($categories as $cat)
        @php
            $catKey = strtolower(trim((string) $cat));
            $isActive = strtolower(trim((string) $activeCategory)) === $catKey;
        @endphp
        <button
            type="button"
            role="tab"
            data-category-filter="{{ $catKey }}"
            aria-selected="{{ $isActive ? 'true' : 'false' }}"
            class="rounded-full px-4 py-2 text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-1 {{ $isActive ? 'bg-orange-500 text-white shadow-sm' : 'border border-stone-200 bg-white text-stone-700 hover:border-orange-300 hover:text-orange-600' }}"
        >
            {{ $cat }}
        </button>
    @endforeach
</div>
