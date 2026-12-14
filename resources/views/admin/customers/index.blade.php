
@extends('admin.layouts.app')

@section('title', 'Customers | Admin Panel')
@section('page-title', 'Customer CRM')
@section('page-subtitle', 'Manage customer relationships, spending and loyalty')

@section('content')
    {{-- Search --}}
    <div class="admin-glass-card mb-6 flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" action="{{ route('admin.customers') }}"
            class="flex w-full gap-2 sm:max-w-xl">

            <input
                type="search"
                name="q"
                value="{{ $search }}"
                placeholder="Search customer name, phone or email..."
                class="min-w-0 flex-1 rounded-xl border border-stone-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-orange-500 dark:border-stone-700 dark:bg-stone-800 dark:text-white"
            >

            <button type="submit"
                class="rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-orange-600">
                Search
            </button>

            @if ($search !== '')
                <a href="{{ route('admin.customers') }}"
                    class="rounded-xl border border-stone-200 px-4 py-2.5 text-sm font-semibold text-stone-600 hover:bg-stone-100 dark:border-stone-700 dark:text-stone-300 dark:hover:bg-stone-800">
                    Clear
                </a>
            @endif
        </form>

        <p class="text-sm text-stone-500 dark:text-stone-400">
            Total customers: {{ $customers->total() }}
        </p>
    </div>

    {{-- Customer Table --}}
    <section class="admin-glass-card overflow-hidden">
        <div class="border-b border-stone-200/70 px-5 py-4 dark:border-stone-700/60">
            <h2 class="text-base font-bold text-stone-900 dark:text-white">
                Customer Directory
            </h2>
        </div>

        @if ($customers->isEmpty())
            <div class="px-6 py-14 text-center">
                <p class="font-semibold text-stone-700 dark:text-stone-200">
                    No customers found
                </p>
                <p class="mt-1 text-sm text-stone-500">
                    Customers will appear here when they place orders.
                </p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[850px] text-left text-sm">
                    <thead class="admin-table-head">
                        <tr>
                            <th class="px-5 py-3.5">Customer</th>
                            <th class="px-5 py-3.5">Phone</th>
                            <th class="px-5 py-3.5 text-right">Lifetime Spending</th>
                            <th class="px-5 py-3.5 text-right">Orders</th>
                            <th class="px-5 py-3.5">Last Order</th>
                            <th class="px-5 py-3.5 text-right">Action</th>
                        </tr>
                    </thead>

                    <tbody class="admin-table-body">
                        @foreach ($customers as $customer)
                            <tr class="admin-table-row">
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-stone-900 dark:text-white">
                                        {{ $customer->name }}
                                    </p>
                                    <p class="mt-1 text-xs text-stone-500">
                                        {{ $customer->email ?: 'No email' }}
                                    </p>
                                </td>

                                <td class="px-5 py-4 text-stone-600 dark:text-stone-300">
                                    {{ $customer->phone }}
                                </td>

                                <td class="px-5 py-4 text-right font-semibold text-stone-900 dark:text-white">
                                    ${{ number_format((float) ($customer->loyalty?->lifetime_spending ?? 0), 2) }}
                                </td>

                                <td class="px-5 py-4 text-right text-stone-600 dark:text-stone-300">
                                    {{ $customer->loyalty?->lifetime_orders ?? 0 }}
                                </td>

                                <td class="px-5 py-4 text-stone-500 dark:text-stone-400">
                                    {{ $customer->loyalty?->last_order_at?->format('d M Y') ?? 'No completed orders' }}
                                </td>

                                <td class="px-5 py-4 text-right">
                                    <a href="{{ route('admin.customers.show', $customer->id) }}"
                                        class="inline-flex rounded-lg bg-orange-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-orange-600">
                                        View Details
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-stone-200/70 px-5 py-4 dark:border-stone-700/60">
                {{ $customers->links() }}
            </div>
        @endif
    </section>
@endsection
