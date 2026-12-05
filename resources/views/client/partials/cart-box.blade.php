@props([
    'variant' => 'desktop',
    'tableName' => null,
])

<div class="flex h-full flex-col" data-cart-container="{{ $variant }}">
    <div class="flex items-center justify-between border-b border-stone-200 px-5 py-4">
        <div>
            <h2 class="text-base font-bold text-stone-900">Your Order</h2>
            @if ($tableName)
                <p class="text-xs font-medium text-orange-600">Table {{ $tableName }}</p>
            @endif
        </div>

        <div class="flex items-center gap-2">
            <span
                class="inline-flex items-center rounded-full bg-orange-50 px-2.5 py-0.5 text-xs font-semibold text-orange-700"
                data-cart-count-badge
            >
                0 items
            </span>

            @if ($variant === 'mobile')
                <button
                    type="button"
                    class="rounded-lg p-1.5 text-stone-500 transition hover:bg-stone-100 hover:text-stone-800 focus:outline-none focus:ring-2 focus:ring-orange-500"
                    data-mobile-cart-close
                    aria-label="Close cart"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            @endif
        </div>
    </div>

    <div
        class="hidden mx-5 mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
        data-cart-feedback
        role="status"
        aria-live="polite"
    ></div>

    <div class="flex-1 overflow-y-auto px-5 py-4" data-cart-items></div>

    <div class="border-t border-stone-200 bg-stone-50/70 px-5 py-4">
        <div class="flex items-center justify-between text-sm text-stone-600">
            <span>Total items</span>
            <span class="font-medium text-stone-900" data-cart-total-qty>0</span>
        </div>
        <div class="mt-1.5 flex items-center justify-between text-base font-bold text-stone-900">
            <span>Total</span>
            <span class="text-orange-600" data-cart-total-price>$0.00</span>
        </div>

        <div class="mt-4 flex items-center gap-2">
            <button
                type="button"
                class="inline-flex items-center justify-center rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm font-medium text-stone-700 transition hover:bg-stone-100 focus:outline-none focus:ring-2 focus:ring-orange-500"
                data-cart-clear
            >
                Clear
            </button>
            <button
                type="button"
                class="inline-flex flex-1 items-center justify-center rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-1"
                data-cart-submit
            >
                Submit Order
            </button>
        </div>
    </div>
</div>
