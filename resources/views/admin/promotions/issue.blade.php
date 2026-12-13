
@extends('admin.layouts.app')

@section('title', 'Issue Customer Coupon | Admin Panel')
@section('page-title', 'Issue Customer Coupon')
@section('page-subtitle', 'Give a promotion coupon to an existing customer')

@section('content')
    <div class="mx-auto max-w-3xl">
        <div class="admin-glass-card mb-5 p-5">
            <h2 class="text-lg font-bold text-stone-900 dark:text-white">
                {{ $promotion->name }}
            </h2>

            <p class="mt-1 text-sm text-stone-500 dark:text-stone-400">
                {{ $promotion->description ?: 'Manual customer promotion' }}
            </p>

            <div class="mt-5 grid grid-cols-2 gap-4 sm:grid-cols-3">
                <div>
                    <p class="text-xs text-stone-500">Discount</p>
                    <p class="mt-1 font-bold text-orange-600">
                        @if ($promotion->discount_type === 'percentage')
                            {{ number_format((float) $promotion->discount_value, 2) }}%
                        @else
                            ${{ number_format((float) $promotion->discount_value, 2) }}
                        @endif
                    </p>
                </div>

                <div>
                    <p class="text-xs text-stone-500">Minimum Order</p>
                    <p class="mt-1 font-bold text-stone-900 dark:text-white">
                        ${{ number_format((float) $promotion->minimum_order_amount, 2) }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-stone-500">Validity</p>
                    <p class="mt-1 font-bold text-stone-900 dark:text-white">
                        {{ $promotion->coupon_validity_days }} days
                    </p>
                </div>
            </div>
        </div>

        <form method="POST"
            action="{{ route('admin.promotions.issue', $promotion->id) }}"
            class="admin-glass-card space-y-5 p-5 sm:p-6">

            @csrf

            @if ($errors->any())
                <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <div>
                <h3 class="text-base font-bold text-stone-900 dark:text-white">
                    Customer Information
                </h3>

                <p class="mt-1 text-sm text-stone-500 dark:text-stone-400">
                    Enter the phone number registered in your CRM.
                </p>
            </div>

            <div>
                <label for="customer-phone"
                    class="mb-1.5 block text-sm font-semibold text-stone-700 dark:text-stone-200">
                    Customer Phone Number
                </label>

                <input
                    id="customer-phone"
                    type="tel"
                    name="customer_phone"
                    value="{{ old('customer_phone') }}"
                    placeholder="e.g. 09XXXXXXXXX"
                    required
                    maxlength="40"
                    class="w-full rounded-xl border border-stone-200 bg-white px-3 py-3 text-sm outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800 dark:text-white"
                >
            </div>

            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                One customer can receive this promotion only once.
                The coupon will expire according to the promotion validity period.
            </div>

            <div class="flex flex-wrap justify-end gap-3 border-t border-stone-200 pt-5 dark:border-stone-700">
                <a href="{{ route('admin.promotions') }}"
                    class="rounded-xl border border-stone-200 px-5 py-2.5 text-sm font-semibold text-stone-700 hover:bg-stone-100 dark:border-stone-700 dark:text-stone-200 dark:hover:bg-stone-800">
                    Cancel
                </a>

                <button type="submit"
                    class="rounded-xl bg-orange-500 px-5 py-2.5 text-sm font-semibold text-white hover:bg-orange-600">
                    Issue Coupon
                </button>
            </div>
        </form>
    </div>
@endsection
