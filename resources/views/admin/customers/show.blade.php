
@extends('admin.layouts.app')

@section('title', 'Customer Details | Admin Panel')
@section('page-title', 'Customer Details')
@section('page-subtitle', 'Customer spending, loyalty and coupon history')

@section('content')
    @php
        $loyalty = $customer->loyalty;
        $allCoupons = $customer->coupons;

        $availableCount = $allCoupons->filter(function ($coupon) {
            return !$coupon->used_at
                && (!$coupon->expires_at || !$coupon->expires_at->isPast())
                && (!$coupon->promotion || (
                    $coupon->promotion->is_active
                    && (!$coupon->promotion->starts_at || !$coupon->promotion->starts_at->isFuture())
                    && (!$coupon->promotion->ends_at || !$coupon->promotion->ends_at->isPast())
                ));
        })->count();
    @endphp

    {{-- Customer Header --}}
    <div class="admin-glass-card mb-6 flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <a href="{{ route('admin.customers') }}"
                class="text-xs font-semibold text-orange-600 hover:underline dark:text-orange-400">
                ← Back to Customers
            </a>

            <h2 class="mt-3 text-2xl font-bold text-stone-900 dark:text-white">
                {{ $customer->name }}
            </h2>

            <p class="mt-1 text-sm text-stone-500 dark:text-stone-400">
                {{ $customer->phone }}
            </p>

            <p class="mt-1 text-sm text-stone-500 dark:text-stone-400">
                {{ $customer->email ?: 'No email registered' }}
            </p>
        </div>

        <div class="text-sm text-stone-600 dark:text-stone-300">
            <p>Customer since</p>
            <p class="mt-1 font-semibold text-stone-900 dark:text-white">
                {{ $customer->created_at?->format('d M Y') }}
            </p>
        </div>
    </div>

    {{-- CRM Summary --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="admin-glass-card p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">
                Lifetime Spending
            </p>
            <p class="mt-2 text-2xl font-bold text-stone-900 dark:text-white">
                ${{ number_format((float) ($loyalty?->lifetime_spending ?? 0), 2) }}
            </p>
        </div>

        <div class="admin-glass-card p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">
                Lifetime Orders
            </p>
            <p class="mt-2 text-2xl font-bold text-stone-900 dark:text-white">
                {{ $loyalty?->lifetime_orders ?? 0 }}
            </p>
        </div>

        <div class="admin-glass-card p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">
                Available Coupons
            </p>
            <p class="mt-2 text-2xl font-bold text-emerald-600 dark:text-emerald-400">
                {{ $availableCount }}
            </p>
        </div>

        <div class="admin-glass-card p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">
                Last Completed Order
            </p>
            <p class="mt-2 text-lg font-bold text-stone-900 dark:text-white">
                {{ $loyalty?->last_order_at?->format('d M Y') ?? 'N/A' }}
            </p>
        </div>
    </div>

    {{-- Coupon History --}}
    <section class="admin-glass-card mt-6 overflow-hidden">
        <div class="border-b border-stone-200/70 px-5 py-4 dark:border-stone-700/60">
            <h2 class="text-base font-bold text-stone-900 dark:text-white">
                Coupon History ({{ $allCoupons->count() }})
            </h2>
        </div>

        @if ($allCoupons->isEmpty())
            <p class="p-6 text-sm text-stone-500 dark:text-stone-400">
                This customer has no coupons yet.
            </p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[650px] text-left text-sm">
                    <thead class="admin-table-head">
                        <tr>
                            <th class="px-5 py-3">Coupon Code</th>
                            <th class="px-5 py-3">Promotion</th>
                            <th class="px-5 py-3">Discount</th>
                            <th class="px-5 py-3">Expires</th>
                            <th class="px-5 py-3">Status</th>
                        </tr>
                    </thead>

                    <tbody class="admin-table-body">
                        @foreach ($allCoupons as $coupon)
                            @php
                                $isExpired = $coupon->expires_at && $coupon->expires_at->isPast();

                                $promotionInactive = $coupon->promotion_id && (
                                    !$coupon->promotion ||
                                    !$coupon->promotion->is_active ||
                                    ($coupon->promotion->starts_at && $coupon->promotion->starts_at->isFuture()) ||
                                    ($coupon->promotion->ends_at && $coupon->promotion->ends_at->isPast())
                                );
                            @endphp

                            <tr class="admin-table-row">
                                <td class="px-5 py-4 font-semibold text-stone-900 dark:text-white">
                                    {{ $coupon->coupon_code }}
                                </td>

                                <td class="px-5 py-4 text-stone-600 dark:text-stone-300">
                                    {{ $coupon->promotion?->name ?? 'Customer Reward' }}
                                </td>

                                <td class="px-5 py-4 text-stone-700 dark:text-stone-200">
                                    @if ($coupon->discount_type === 'percentage')
                                        {{ number_format((float) $coupon->discount_value, 2) }}%
                                    @else
                                        ${{ number_format((float) $coupon->discount_value, 2) }}
                                    @endif
                                </td>

                                <td class="px-5 py-4 text-stone-500 dark:text-stone-400">
                                    {{ $coupon->expires_at?->format('d M Y') ?? 'No expiry' }}
                                </td>

                                <td class="px-5 py-4">
                                    @if ($coupon->used_at)
                                        <span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700 dark:bg-blue-500/15 dark:text-blue-300">
                                            Used
                                        </span>
                                    @elseif ($isExpired || $promotionInactive)
                                        <span class="rounded-full bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700 dark:bg-red-500/15 dark:text-red-300">
                                            Expired / Inactive
                                        </span>
                                    @else
                                        <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                                            Available
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    {{-- Order History --}}
    <section class="admin-glass-card mt-6 overflow-hidden">
        <div class="border-b border-stone-200/70 px-5 py-4 dark:border-stone-700/60">
            <h2 class="text-base font-bold text-stone-900 dark:text-white">
                Order History
            </h2>
        </div>

        @if ($orders->isEmpty())
            <p class="p-6 text-sm text-stone-500 dark:text-stone-400">
                No orders found for this customer.
            </p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[650px] text-left text-sm">
                    <thead class="admin-table-head">
                        <tr>
                            <th class="px-5 py-3">Order Number</th>
                            <th class="px-5 py-3">Type</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Payment</th>
                            <th class="px-5 py-3 text-right">Total</th>
                            <th class="px-5 py-3">Date</th>
                        </tr>
                    </thead>

                    <tbody class="admin-table-body">
                        @foreach ($orders as $order)
                            <tr class="admin-table-row">
                                <td class="px-5 py-4 font-semibold text-stone-900 dark:text-white">
                                    {{ $order->order_number }}
                                </td>

                                <td class="px-5 py-4 text-stone-600 dark:text-stone-300">
                                    {{ ucfirst(str_replace('_', ' ', $order->order_type)) }}
                                </td>

                                <td class="px-5 py-4 text-stone-600 dark:text-stone-300">
                                    {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                                </td>

                                <td class="px-5 py-4 text-stone-600 dark:text-stone-300">
                                    {{ ucfirst(str_replace('_', ' ', $order->payment_status)) }}
                                </td>

                                <td class="px-5 py-4 text-right font-semibold text-stone-900 dark:text-white">
                                    ${{ number_format((float) $order->subtotal, 2) }}
                                </td>

                                <td class="px-5 py-4 text-stone-500 dark:text-stone-400">
                                    {{ $order->created_at?->format('d M Y') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-stone-200/70 px-5 py-4 dark:border-stone-700/60">
                {{ $orders->links() }}
            </div>
        @endif
    </section>
@endsection
