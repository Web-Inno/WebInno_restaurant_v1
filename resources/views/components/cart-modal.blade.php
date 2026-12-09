@props([
    'tableName' => null,
    'tableToken' => null,
])

@php
    $selectableTables = empty($tableToken)
        ? \App\Models\Table::query()
            ->whereIn('status', ['available', 'occupied'])
            ->orderBy('name')
            ->get(['name', 'public_token'])
        : collect();
@endphp

{{-- Slide-Over Cart Drawer (from right, all screen sizes) --}}
<div
    id="cart-drawer"
    class="fixed inset-0 z-50 hidden"
    role="dialog"
    aria-modal="true"
    aria-label="Your order cart"
    aria-hidden="true"
>
    <div
        id="cart-drawer-backdrop"
        class="fixed inset-0 bg-stone-900/50 backdrop-blur-sm opacity-0 transition-opacity duration-300"
        data-cart-backdrop
    ></div>

    <aside
        id="cart-drawer-panel"
        class="fixed inset-y-0 right-0 z-10 flex h-full w-full max-w-md translate-x-full flex-col bg-white shadow-2xl transition-transform duration-300 ease-out"
        data-cart-container="drawer"
    >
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
                <button
                    type="button"
                    class="rounded-lg p-1.5 text-stone-500 transition hover:bg-stone-100 hover:text-stone-800 focus:outline-none focus:ring-2 focus:ring-orange-500"
                    data-cart-close
                    aria-label="Close cart"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        <div
            class="mx-5 mt-4 hidden rounded-xl border px-4 py-3 text-sm font-medium"
            data-cart-feedback
            role="status"
            aria-live="polite"
        ></div>

        <div
            class="mx-5 mt-4 hidden rounded-2xl border border-stone-200 bg-stone-50 p-4"
            data-order-tracker
            aria-live="polite"
        >
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Live Order Status</p>
                    <p class="mt-0.5 text-sm font-bold text-stone-900" data-order-number></p>
                </div>
                <span
                    class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
                    data-order-status-badge
                ></span>
            </div>
            <p class="mt-2 text-xs text-stone-600" data-order-status-message></p>
            <div class="mt-3 flex items-center justify-end gap-2">
                <button
                    type="button"
                    class="rounded-lg border border-stone-200 bg-white px-2.5 py-1 text-xs font-medium text-stone-700 hover:bg-stone-100"
                    data-order-refresh
                >
                    Refresh
                </button>
                <button
                    type="button"
                    class="rounded-lg px-2.5 py-1 text-xs font-medium text-stone-500 hover:bg-stone-200/60 hover:text-stone-800"
                    data-order-dismiss
                >
                    Dismiss
                </button>
            </div>
        </div>

        <div class="flex-1 overflow-y-auto px-5 py-4" data-cart-items></div>

        <div class="border-t border-stone-200 bg-stone-50/70 px-5 py-4">
            @if (empty($tableToken))
                <div class="mb-3">
                    <label for="cart-table-select" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-stone-500">
                        Table (Optional)
                    </label>
                    <select
                        id="cart-table-select"
                        data-cart-table-select
                        class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm text-stone-800 outline-none focus:border-orange-400 focus:ring-2 focus:ring-orange-500/20"
                    >
                        <option value="">No table / Notice board order</option>
                        @foreach ($selectableTables as $tbl)
                            <option value="{{ $tbl->public_token }}">Table {{ $tbl->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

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
                    class="inline-flex items-center justify-center rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm font-medium text-stone-700 transition hover:bg-stone-100 disabled:cursor-not-allowed disabled:opacity-50 focus:outline-none focus:ring-2 focus:ring-orange-500"
                    data-cart-clear
                >
                    Clear
                </button>
                <button
                    type="button"
                    class="inline-flex flex-1 items-center justify-center rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-orange-600 disabled:cursor-not-allowed disabled:opacity-50 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-1"
                    data-cart-submit
                >
                    Submit Order
                </button>
            </div>
        </div>
    </aside>
</div>
