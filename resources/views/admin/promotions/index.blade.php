@extends('admin.layouts.app')

@section('title', 'Promotions | Admin Panel')
@section('page-title', 'Promotions')
@section('page-subtitle', 'Create and manage customer rewards and discounts')

@section('content')
    {{-- Header Actions --}}
    <div class="admin-glass-card mb-6 flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-sm text-stone-600 dark:text-stone-300">
                Manage automatic spending rewards and manual customer promotions.
            </p>
            <p class="mt-1 text-xs text-stone-500 dark:text-stone-400">
                Total promotions: {{ $promotions->total() }}
            </p>
        </div>

        <a href="{{ route('admin.promotions.create') }}"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-orange-600">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
            </svg>
            Create Promotion
        </a>
    </div>

    {{-- Success Message --}}
    @if (session('success'))
        <div
            class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
            {{ session('success') }}
        </div>
    @endif

    {{-- Promotions Table --}}
    <section class="admin-glass-card overflow-hidden">
        <div class="border-b border-stone-200/70 px-5 py-4 dark:border-stone-700/60">
            <h2 class="text-base font-bold text-stone-900 dark:text-white">
                All Promotions
            </h2>
        </div>

        @if ($promotions->isEmpty())
            <div class="px-6 py-14 text-center">
                <p class="text-base font-semibold text-stone-700 dark:text-stone-200">
                    No promotions created yet
                </p>
                <p class="mt-1 text-sm text-stone-500 dark:text-stone-400">
                    Create your first promotion to start rewarding customers.
                </p>
                <a href="{{ route('admin.promotions.create') }}"
                    class="mt-4 inline-flex rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-orange-600">
                    Create Your First Promotion
                </a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[950px] text-left text-sm">
                    <thead class="admin-table-head">
                        <tr>
                            <th class="px-5 py-3.5">Promotion</th>
                            <th class="px-5 py-3.5">Type</th>
                            <th class="px-5 py-3.5">Discount</th>
                            <th class="px-5 py-3.5">Target Spending</th>
                            <th class="px-5 py-3.5">Coupons Issued</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>

                    <tbody class="admin-table-body">
                        @foreach ($promotions as $promotion)
                            <tr class="admin-table-row">
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-stone-900 dark:text-white">
                                        {{ $promotion->name }}
                                    </p>
                                    <p class="mt-1 max-w-[220px] truncate text-xs text-stone-500 dark:text-stone-400">
                                        {{ $promotion->description ?: 'No description' }}
                                    </p>
                                </td>

                                <td class="px-5 py-4">
                                    @if ($promotion->trigger_type === 'threshold')
                                        <span
                                            class="inline-flex rounded-full bg-violet-50 px-2.5 py-1 text-xs font-semibold text-violet-700 dark:bg-violet-500/15 dark:text-violet-300">
                                            Automatic
                                        </span>
                                    @else
                                        <span
                                            class="inline-flex rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700 dark:bg-blue-500/15 dark:text-blue-300">
                                            Manual
                                        </span>
                                    @endif
                                </td>

                                <td class="px-5 py-4 font-semibold text-stone-900 dark:text-white">
                                    @if ($promotion->discount_type === 'percentage')
                                        {{ rtrim(rtrim(number_format((float) $promotion->discount_value, 2), '0'), '.') }}%
                                    @else
                                        ${{ number_format((float) $promotion->discount_value, 2) }}
                                    @endif

                                    @if ($promotion->maximum_discount !== null)
                                        <p class="mt-1 text-xs font-normal text-stone-500">
                                            Max ${{ number_format((float) $promotion->maximum_discount, 2) }}
                                        </p>
                                    @endif
                                </td>

                                <td class="px-5 py-4 text-stone-600 dark:text-stone-300">
                                    @if ($promotion->trigger_type === 'threshold')
                                        ${{ number_format((float) $promotion->target_spending, 2) }}
                                    @else
                                        <span class="text-stone-400">Not required</span>
                                    @endif
                                </td>

                                <td class="px-5 py-4 text-stone-600 dark:text-stone-300">
                                    {{ $promotion->coupons_count }}
                                </td>

                                <td class="px-5 py-4">
                                    @if ($promotion->is_active)
                                        <span
                                            class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                                            Active
                                        </span>
                                    @else
                                        <span
                                            class="inline-flex rounded-full bg-stone-100 px-2.5 py-1 text-xs font-semibold text-stone-600 dark:bg-stone-700 dark:text-stone-300">
                                            Inactive
                                        </span>
                                    @endif
                                </td>

                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.promotions.edit', $promotion->id) }}"
                                            class="rounded-lg border border-stone-200 px-3 py-1.5 text-xs font-semibold text-stone-700 transition hover:bg-stone-100 dark:border-stone-700 dark:text-stone-200 dark:hover:bg-stone-800">
                                            Edit
                                        </a>

                                        @if ($promotion->trigger_type === 'manual')
                                            <a href="{{ route('admin.promotions.issue-form', $promotion->id) }}"
                                                class="rounded-lg bg-orange-500 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-orange-600">
                                                Issue Coupon
                                            </a>
                                        @endif

                                        <form method="POST"
                                            action="{{ route('admin.promotions.toggle', $promotion->id) }}">
                                            @csrf
                                            @method('PATCH')

                                            <button type="submit"
                                                class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $promotion->is_active
                                                    ? 'border border-red-200 text-red-600 hover:bg-red-50 dark:border-red-500/30 dark:text-red-400 dark:hover:bg-red-500/10'
                                                    : 'bg-emerald-600 text-white hover:bg-emerald-700' }}">
                                                {{ $promotion->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-stone-200/70 px-5 py-4 dark:border-stone-700/60">
                {{ $promotions->links() }}
            </div>
        @endif
    </section>
@endsection
