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

            <a href="{{ url('/') }}" class="flex items-center gap-2.5 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-orange-500 text-white shadow-sm">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 3v7a4 4 0 004 4v7M8 3v7M16 3v18M16 3c2.5 0 4 2.5 4 6s-1.5 5-4 5" />
                    </svg>
                </span>
                <span class="text-lg font-bold tracking-tight text-stone-900">RestoMenu</span>
            </a>
        </div>

        <div class="flex items-center gap-2.5">
            <button
                type="button"
                id="header-order-status-pill"
                class="hidden items-center gap-2 rounded-xl border border-stone-200 bg-stone-50 px-3 py-2 text-xs font-semibold text-stone-700 transition hover:border-orange-300 hover:bg-orange-50 focus:outline-none focus:ring-2 focus:ring-orange-500"
                aria-label="View current order status"
            >
                <span id="header-order-status-dot" class="h-2 w-2 rounded-full bg-amber-500"></span>
                <span id="header-order-status-text">Pending</span>
            </button>

            <button
                type="button"
                id="cart-drawer-trigger"
                class="relative inline-flex items-center gap-2 rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-sm font-semibold text-stone-800 shadow-sm transition hover:border-orange-300 hover:bg-orange-50 hover:text-orange-700 focus:outline-none focus:ring-2 focus:ring-orange-500"
                aria-label="Open order cart"
                aria-controls="cart-drawer"
                aria-expanded="false"
            >
                <svg class="h-5 w-5 text-orange-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-1.5 6h12.5M10 21a1 1 0 100-2 1 1 0 000 2zm7 0a1 1 0 100-2 1 1 0 000 2z" />
                </svg>
                <span class="hidden sm:inline">Cart</span>
                <span
                    id="header-cart-badge"
                    class="inline-flex h-5 min-w-[1.25rem] items-center justify-center rounded-full bg-orange-500 px-1.5 text-xs font-bold text-white"
                >
                    0
                </span>
            </button>
        </div>
    </div>
</header>
