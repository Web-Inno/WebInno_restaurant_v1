@component('client.menu-app', [
    'menus' => $menus,
    'categories' => $categories ?? null,
    'activeCategory' => $category ?? 'all',
])
    @slot('hero')
        <section class="border-b border-stone-200 bg-gradient-to-br from-orange-50 via-white to-stone-50">
            <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
                <div class="grid items-center gap-8 lg:grid-cols-12">
                    <div class="lg:col-span-7">
                        <span class="inline-flex items-center gap-2 rounded-full border border-orange-200 bg-orange-50 px-3.5 py-1 text-xs font-semibold uppercase tracking-wider text-orange-700">
                            <span class="h-1.5 w-1.5 rounded-full bg-orange-500"></span>
                            Freshly Prepared Daily
                        </span>

                        <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-stone-900 sm:text-4xl lg:text-5xl">
                            Crafted dishes, served <span class="text-orange-600">warm &amp; fresh</span>.
                        </h1>

                        <p class="mt-4 max-w-2xl text-base leading-relaxed text-stone-600 sm:text-lg">
                            Explore our seasonal selection of appetizers, chef specials, drinks, and desserts. Filter by category, view dish details, and build your order in seconds.
                        </p>

                        <div class="mt-6 flex flex-wrap items-center gap-3">
                            <a
                                href="#menu-listing"
                                class="inline-flex items-center gap-2 rounded-xl bg-orange-500 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2"
                            >
                                Explore Menu
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </a>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4 lg:col-span-5">
                        <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm">
                            <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Menu Items</p>
                            <p class="mt-2 text-2xl font-bold text-stone-900">
                                {{ $menus instanceof \Illuminate\Pagination\AbstractPaginator ? $menus->total() : $menus->count() }}
                            </p>
                            <p class="mt-1 text-xs text-stone-500">Curated dishes</p>
                        </div>

                        <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm">
                            <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Categories</p>
                            <p class="mt-2 text-2xl font-bold text-orange-600">
                                {{ isset($categories) ? $categories->count() : 0 }}
                            </p>
                            <p class="mt-1 text-xs text-stone-500">Browse by taste</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endslot
@endcomponent
