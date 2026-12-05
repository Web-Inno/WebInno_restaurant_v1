<div
    id="menu-detail-modal"
    class="fixed inset-0 z-50 hidden items-center justify-center p-4 sm:p-6"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modal-menu-title"
    aria-hidden="true"
>
    <div
        class="fixed inset-0 bg-stone-900/60 backdrop-blur-sm transition-opacity"
        data-modal-backdrop
    ></div>

    <div class="relative z-10 flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-stone-200 px-5 py-4">
            <span
                id="modal-menu-category"
                class="inline-flex items-center rounded-full bg-orange-50 px-3 py-1 text-xs font-semibold text-orange-700"
            ></span>

            <button
                type="button"
                class="rounded-lg p-1.5 text-stone-500 transition hover:bg-stone-100 hover:text-stone-800 focus:outline-none focus:ring-2 focus:ring-orange-500"
                data-modal-close
                aria-label="Close item details"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="overflow-y-auto p-5 sm:p-6">
            <div class="grid gap-5 sm:grid-cols-2">
                <div class="aspect-[4/3] overflow-hidden rounded-xl bg-stone-100">
                    <img
                        id="modal-menu-image"
                        src=""
                        alt=""
                        class="h-full w-full object-cover"
                    />
                </div>

                <div class="flex flex-col">
                    <h2 id="modal-menu-title" class="text-xl font-bold text-stone-900"></h2>
                    <p id="modal-menu-price" class="mt-2 text-2xl font-bold text-orange-600"></p>
                    <p id="modal-menu-description" class="mt-3 text-sm leading-relaxed text-stone-600"></p>

                    <div class="mt-auto pt-5">
                        <button
                            type="button"
                            id="modal-add-to-cart"
                            class="inline-flex w-full items-center justify-center rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-1"
                        >
                            Add to Cart
                        </button>
                    </div>
                </div>
            </div>

            <section class="mt-7 border-t border-stone-200 pt-5" aria-labelledby="related-menu-heading">
                <h3 id="related-menu-heading" class="text-sm font-semibold uppercase tracking-wide text-stone-500">
                    Related Suggested Menu
                </h3>
                <div id="modal-related-list" class="mt-3 grid gap-3 sm:grid-cols-2"></div>
            </section>
        </div>
    </div>
</div>
