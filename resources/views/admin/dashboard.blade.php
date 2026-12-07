
@extends('admin.layouts.app')

@section('title', 'Analytics Dashboard')
@section('page-title', 'Dashboard')
@section('page-subtitle', 'Order and menu analytics')

@section('content')
    {{-- KPI cards — replace the placeholder values with live analytics. --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-sm text-slate-500">Revenue today</p>
            <p class="mt-2 text-2xl font-semibold text-slate-800">—</p>
            <p class="mt-1 text-xs text-slate-400">Placeholder · sales data</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-sm text-slate-500">Orders today</p>
            <p class="mt-2 text-2xl font-semibold text-slate-800">—</p>
            <p class="mt-1 text-xs text-slate-400">Placeholder · order data</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-sm text-slate-500">Active tables</p>
            <p class="mt-2 text-2xl font-semibold text-slate-800">—</p>
            <p class="mt-1 text-xs text-slate-400">Placeholder · table data</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-sm text-slate-500">Menu items</p>
            <p class="mt-2 text-2xl font-semibold text-slate-800">—</p>
            <p class="mt-1 text-xs text-slate-400">Placeholder · menu data</p>
        </div>
    </div>

    <div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-2">
        <section class="rounded-xl border border-slate-200 bg-white p-6">
            <h2 class="text-lg font-semibold">Order analytics</h2>
            <p class="mt-2 text-sm text-slate-600">Order volume, status breakdown, and sales totals will appear here.</p>
            <div class="mt-5 grid grid-cols-2 gap-4">
                <div class="rounded-lg border border-slate-200 p-4"><p class="text-sm">Total orders</p><p class="mt-2 text-2xl">—</p></div>
                <div class="rounded-lg border border-slate-200 p-4"><p class="text-sm">Sales total</p><p class="mt-2 text-2xl">—</p></div>
            </div>
            <div class="mt-5 min-h-40 rounded-lg border border-dashed border-slate-300 p-4 text-sm text-slate-500">Order chart placeholder</div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-6">
            <h2 class="text-lg font-semibold">Menu analytics</h2>
            <p class="mt-2 text-sm text-slate-600">Menu item counts, availability, and popular items will appear here.</p>
            <div class="mt-5 grid grid-cols-2 gap-4">
                <div class="rounded-lg border border-slate-200 p-4"><p class="text-sm">Menu items</p><p class="mt-2 text-2xl">—</p></div>
                <div class="rounded-lg border border-slate-200 p-4"><p class="text-sm">Available items</p><p class="mt-2 text-2xl">—</p></div>
            </div>
            <div class="mt-5 min-h-40 rounded-lg border border-dashed border-slate-300 p-4 text-sm text-slate-500">Menu chart placeholder</div>
        </section>

        {{-- Most popular menu — replace skeleton rows with live best-sellers. --}}
        <section class="rounded-xl border border-slate-200 bg-white p-6">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold">Most popular menu</h2>
                    <p class="mt-2 text-sm text-slate-600">Best-selling items by order volume.</p>
                </div>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-500">Top 5</span>
            </div>
            <ol class="mt-5 space-y-4">
                @for ($rank = 1; $rank <= 5; $rank++)
                    <li class="flex items-center gap-4">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-semibold text-slate-500">{{ $rank }}</span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-3">
                                <span class="h-3 w-32 max-w-[55%] rounded bg-slate-200"></span>
                                <span class="text-xs text-slate-400">— orders</span>
                            </div>
                            <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full bg-slate-300" style="width: {{ 100 - $rank * 14 }}%"></div>
                            </div>
                        </div>
                    </li>
                @endfor
            </ol>
        </section>

        {{-- Recent orders — replace skeleton table body with live orders. --}}
        <section class="rounded-xl border border-slate-200 bg-white p-6">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold">Recent orders</h2>
                    <p class="mt-2 text-sm text-slate-600">The latest orders placed by guests.</p>
                </div>
                <a href="{{ route('admin.orders') }}" class="text-sm font-medium text-blue-600 hover:underline">View all</a>
            </div>
            <div class="mt-5 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="text-xs uppercase tracking-wide text-slate-400">
                        <tr>
                            <th class="pb-3 font-medium">Order</th>
                            <th class="pb-3 font-medium">Table</th>
                            <th class="pb-3 font-medium">Total</th>
                            <th class="pb-3 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @for ($row = 0; $row < 4; $row++)
                            <tr class="border-t border-slate-100">
                                <td class="py-3"><span class="block h-3 w-16 rounded bg-slate-200"></span></td>
                                <td class="py-3"><span class="block h-3 w-10 rounded bg-slate-200"></span></td>
                                <td class="py-3"><span class="block h-3 w-12 rounded bg-slate-200"></span></td>
                                <td class="py-3"><span class="block h-5 w-20 rounded-full bg-slate-100"></span></td>
                            </tr>
                        @endfor
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Top categories — placeholder for a category breakdown chart. --}}
        <section class="rounded-xl border border-slate-200 bg-white p-6">
            <h2 class="text-lg font-semibold">Top categories</h2>
            <p class="mt-2 text-sm text-slate-600">Which menu categories sell the most.</p>
            <div class="mt-5 flex flex-col items-center gap-6 sm:flex-row">
                <div class="flex h-36 w-36 shrink-0 items-center justify-center rounded-full border-[14px] border-dashed border-slate-200 text-xs text-slate-400">
                    Chart
                </div>
                <ul class="w-full space-y-3">
                    @for ($item = 0; $item < 4; $item++)
                        <li class="flex items-center gap-3">
                            <span class="h-3 w-3 shrink-0 rounded-sm bg-slate-200"></span>
                            <span class="h-3 flex-1 rounded bg-slate-100"></span>
                            <span class="text-xs text-slate-400">—%</span>
                        </li>
                    @endfor
                </ul>
            </div>
        </section>

        {{-- Table occupancy — placeholder for live table status. --}}
        <section class="rounded-xl border border-slate-200 bg-white p-6">
            <h2 class="text-lg font-semibold">Table occupancy</h2>
            <p class="mt-2 text-sm text-slate-600">How many tables are currently in use.</p>
            <div class="mt-5 space-y-4">
                @for ($table = 1; $table <= 4; $table++)
                    <div class="flex items-center gap-4">
                        <span class="h-3 w-20 rounded bg-slate-200"></span>
                        <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-slate-300" style="width: {{ 100 - $table * 18 }}%"></div>
                        </div>
                        <span class="text-xs text-slate-400">—</span>
                    </div>
                @endfor
            </div>
            <div class="mt-6 rounded-lg border border-dashed border-slate-300 p-4 text-sm text-slate-500">
                Live occupancy placeholder
            </div>
        </section>
    </div>
@endsection
