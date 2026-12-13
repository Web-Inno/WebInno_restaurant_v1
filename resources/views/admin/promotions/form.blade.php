
@extends('admin.layouts.app')

@section('title', $pageTitle . ' | Admin Panel')
@section('page-title', $pageTitle)
@section('page-subtitle', 'Configure promotion and discount settings')

@section('content')
    <div class="mx-auto max-w-5xl">
        <form method="POST" action="{{ $formAction }}"
            class="admin-glass-card space-y-6 p-5 sm:p-7">
            @csrf

            @if ($formMethod === 'PUT')
                @method('PUT')
            @endif

            @if ($errors->any())
                <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                    <p class="mb-2 font-semibold">Please fix these errors:</p>
                    <ul class="list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div>
                <h2 class="text-base font-bold text-stone-900 dark:text-white">
                    Basic Information
                </h2>
                <p class="mt-1 text-sm text-stone-500 dark:text-stone-400">
                    Set the promotion name and how customers receive it.
                </p>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="mb-1.5 block text-sm font-semibold">Promotion Name</label>
                    <input type="text" name="name"
                        value="{{ old('name', $promotion->name) }}"
                        required maxlength="255"
                        class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2.5 text-sm dark:border-stone-700 dark:bg-stone-800 dark:text-white"
                        placeholder="e.g. Silver Member Reward">
                </div>

                <div class="sm:col-span-2">
                    <label class="mb-1.5 block text-sm font-semibold">Description</label>
                    <textarea name="description" rows="3"
                        class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2.5 text-sm dark:border-stone-700 dark:bg-stone-800 dark:text-white"
                        placeholder="Describe this promotion...">{{ old('description', $promotion->description) }}</textarea>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-semibold">Promotion Type</label>
                    <select name="trigger_type" id="promotion-trigger"
                        class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2.5 text-sm dark:border-stone-700 dark:bg-stone-800 dark:text-white">
                        <option value="threshold"
                            @selected(old('trigger_type', $promotion->trigger_type ?? 'threshold') === 'threshold')>
                            Automatic Spending Reward
                        </option>
                        <option value="manual"
                            @selected(old('trigger_type', $promotion->trigger_type) === 'manual')>
                            Manual Customer Coupon
                        </option>
                    </select>
                    <p class="mt-1 text-xs text-stone-500">
                        Automatic rewards are issued when spending reaches the target.
                    </p>
                </div>

                <div id="target-spending-wrapper">
                    <label class="mb-1.5 block text-sm font-semibold">
                        Target Lifetime Spending
                    </label>
                    <input type="number" step="0.01" min="0.01"
                        name="target_spending"
                        value="{{ old('target_spending', $promotion->target_spending) }}"
                        class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2.5 text-sm dark:border-stone-700 dark:bg-stone-800 dark:text-white"
                        placeholder="e.g. 500">
                    <p class="mt-1 text-xs text-stone-500">
                        Required for automatic spending rewards.
                    </p>
                </div>
            </div>

            <div class="border-t border-stone-200/70 pt-5 dark:border-stone-700">
                <h2 class="text-base font-bold text-stone-900 dark:text-white">
                    Discount Settings
                </h2>
            </div>

            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label class="mb-1.5 block text-sm font-semibold">Discount Type</label>
                    <select name="discount_type"
                        class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2.5 text-sm dark:border-stone-700 dark:bg-stone-800 dark:text-white">
                        <option value="percentage"
                            @selected(old('discount_type', $promotion->discount_type ?? 'percentage') === 'percentage')>
                            Percentage (%)
                        </option>
                        <option value="fixed"
                            @selected(old('discount_type', $promotion->discount_type) === 'fixed')>
                            Fixed Amount
                        </option>
                    </select>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-semibold">Discount Value</label>
                    <input type="number" name="discount_value" step="0.01" min="0.01"
                        value="{{ old('discount_value', $promotion->discount_value) }}"
                        required
                        class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2.5 text-sm dark:border-stone-700 dark:bg-stone-800 dark:text-white">
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-semibold">Minimum Order Amount</label>
                    <input type="number" name="minimum_order_amount" step="0.01" min="0"
                        value="{{ old('minimum_order_amount', $promotion->minimum_order_amount ?? 0) }}"
                        required
                        class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2.5 text-sm dark:border-stone-700 dark:bg-stone-800 dark:text-white">
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-semibold">
                        Maximum Discount (Optional)
                    </label>
                    <input type="number" name="maximum_discount" step="0.01" min="0.01"
                        value="{{ old('maximum_discount', $promotion->maximum_discount) }}"
                        class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2.5 text-sm dark:border-stone-700 dark:bg-stone-800 dark:text-white">
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-semibold">Coupon Validity (Days)</label>
                    <input type="number" name="coupon_validity_days" min="1" max="3650"
                        value="{{ old('coupon_validity_days', $promotion->coupon_validity_days ?? 30) }}"
                        required
                        class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2.5 text-sm dark:border-stone-700 dark:bg-stone-800 dark:text-white">
                </div>
            </div>

            <div class="border-t border-stone-200/70 pt-5 dark:border-stone-700">
                <h2 class="text-base font-bold text-stone-900 dark:text-white">
                    Promotion Schedule
                </h2>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="mb-1.5 block text-sm font-semibold">Starts At (Optional)</label>
                    <input type="datetime-local" name="starts_at"
                        value="{{ old('starts_at', $promotion->starts_at?->format('Y-m-d\TH:i')) }}"
                        class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2.5 text-sm dark:border-stone-700 dark:bg-stone-800 dark:text-white">
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-semibold">Ends At (Optional)</label>
                    <input type="datetime-local" name="ends_at"
                        value="{{ old('ends_at', $promotion->ends_at?->format('Y-m-d\TH:i')) }}"
                        class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2.5 text-sm dark:border-stone-700 dark:bg-stone-800 dark:text-white">
                </div>
            </div>

            <label class="flex items-center gap-3 rounded-xl border border-stone-200 p-4 dark:border-stone-700">
                <input type="checkbox" name="is_active" value="1"
                    @checked(old('is_active', $promotion->exists ? $promotion->is_active : true))
                    class="h-4 w-4 rounded border-stone-300 text-orange-500 focus:ring-orange-500">
                <span>
                    <span class="block text-sm font-semibold">Active Promotion</span>
                    <span class="block text-xs text-stone-500">
                        Inactive promotions cannot issue or redeem coupons.
                    </span>
                </span>
            </label>

            <div class="flex flex-wrap justify-end gap-3 border-t border-stone-200/70 pt-5 dark:border-stone-700">
                <a href="{{ route('admin.promotions') }}"
                    class="rounded-xl border border-stone-200 px-5 py-2.5 text-sm font-semibold text-stone-700 hover:bg-stone-100 dark:border-stone-700 dark:text-stone-200 dark:hover:bg-stone-800">
                    Cancel
                </a>

                <button type="submit"
                    class="rounded-xl bg-orange-500 px-5 py-2.5 text-sm font-semibold text-white hover:bg-orange-600">
                    {{ $promotion->exists ? 'Save Changes' : 'Create Promotion' }}
                </button>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const trigger = document.getElementById('promotion-trigger');
            const targetWrapper = document.getElementById('target-spending-wrapper');

            function syncTargetField() {
                if (!trigger || !targetWrapper) return;

                targetWrapper.classList.toggle(
                    'hidden',
                    trigger.value !== 'threshold'
                );
            }

            trigger?.addEventListener('change', syncTargetField);
            syncTargetField();
        });
    </script>
@endsection
