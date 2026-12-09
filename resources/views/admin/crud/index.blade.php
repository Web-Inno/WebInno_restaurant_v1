@extends('admin.layouts.app')

@section('title', $title . ' | Admin Panel')
@section('page-title', $title)
@section('page-subtitle', $resource === 'orders' ? 'Review, update, and remove orders' : 'Manage ' . strtolower($title) . ' records')

@section('content')
    @if ($resource !== 'orders')
        <div class="mb-5 flex flex-wrap items-center justify-end gap-3">
            <a href="{{ route("admin.{$resource}.create") }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium">
                Create {{ strtolower($title) }}
            </a>
        </div>
    @endif

    @if (session('success'))
        <p role="status" class="mb-4 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-800">{{ session('success') }}</p>
    @endif

    @if (session('error'))
        <p role="alert" class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">{{ session('error') }}</p>
    @endif

    @if (in_array($resource, ['menus', 'orders', 'categories', 'users'], true))
        <form method="GET" action="{{ route("admin.{$resource}") }}" role="search" class="mb-5 flex max-w-lg gap-2">
            <label for="admin-search" class="sr-only">Search {{ strtolower($title) }}</label>
            <input id="admin-search" type="search" name="q" value="{{ $search ?? '' }}"
                placeholder="Search {{ strtolower($title) }}..." class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2">
            <button type="submit" class="rounded-lg border border-slate-300 px-4 py-2">Search</button>
        </form>
    @endif

    @if ($records->isEmpty())
        <div class="rounded-xl border border-slate-200 bg-white p-8 text-center">
            <p>No {{ strtolower($title) }} records yet.</p>
            @if ($resource !== 'orders')
                <a href="{{ route("admin.{$resource}.create") }}" class="mt-3 inline-block text-sm underline">Create the first one</a>
            @endif
        </div>
    @else
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50">
                        @foreach ($columns as $label)
                            <th scope="col" class="px-4 py-3 font-semibold">{{ $label }}</th>
                        @endforeach
                        <th scope="col" class="px-4 py-3 font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($records as $record)
                        <tr class="border-b border-slate-100 last:border-0">
                            @foreach ($columns as $key => $label)
                                <td class="px-4 py-3">
                                    @if ($resource === 'orders' && $key === 'table_id')
                                        {{ $record->table?->name ?? '—' }}
                                    @elseif ($resource === 'tables' && $key === 'qr_code_path')
                                        @if ($record->qr_code_path)
                                            <div class="flex flex-wrap items-center gap-2.5">
                                                <a href="{{ route('tables.qr', $record->public_token) }}" title="Download QR code" aria-label="Download QR code for {{ $record->name }}">
                                                    <img src="{{ asset('storage/' . $record->qr_code_path) }}" alt="QR code for {{ $record->name }}" class="h-14 w-14 rounded border border-slate-200">
                                                </a>
                                                <div class="flex flex-col gap-1 text-xs">
                                                    <a href="{{ route('admin.tables.qr.print', $record->id) }}"
                                                        class="inline-flex items-center rounded-md border border-slate-300 bg-white px-2.5 py-1 font-medium text-slate-700 hover:bg-slate-50">
                                                        Print
                                                    </a>
                                                    <form method="POST" action="{{ route('admin.tables.qr.generate', $record->id) }}">
                                                        @csrf
                                                        <button type="submit"
                                                            class="inline-flex w-full items-center justify-center rounded-md border border-slate-200 px-2.5 py-1 text-slate-600 hover:bg-slate-50">
                                                            Regenerate
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        @else
                                            <form method="POST" action="{{ route('admin.tables.qr.generate', $record->id) }}">
                                                @csrf
                                                <button type="submit"
                                                    class="inline-flex items-center rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-100">
                                                    Generate QR
                                                </button>
                                            </form>
                                        @endif
                                    @elseif ($resource === 'menus' && $key === 'image_url')
                                        @if ($record->image_url)
                                            @php
                                                $rawImageUrl = trim($record->image_url);
                                                $imageUrl = str_starts_with($rawImageUrl, 'http://') ||
                                                    str_starts_with($rawImageUrl, 'https://') ||
                                                    str_starts_with($rawImageUrl, '//') ||
                                                    str_starts_with($rawImageUrl, 'data:')
                                                    ? $rawImageUrl
                                                    : (str_starts_with($rawImageUrl, '/')
                                                        ? asset(ltrim($rawImageUrl, '/'))
                                                        : asset(str_starts_with($rawImageUrl, 'storage/') ? $rawImageUrl : 'storage/' . ltrim($rawImageUrl, '/')));
                                            @endphp
                                            <img src="{{ $imageUrl }}" alt="{{ $record->name }}" class="h-14 w-14 rounded object-cover">
                                        @else
                                            <span class="inline-flex h-14 w-14 items-center justify-center rounded bg-slate-100 text-xs text-slate-500">No image</span>
                                        @endif
                                    @elseif ($resource === 'tables' && $key === 'status')
                                        <form method="POST" action="{{ route('admin.tables.status', $record->id) }}">
                                            @csrf
                                            @method('PATCH')
                                            <label for="table-status-{{ $record->id }}" class="sr-only">Table status</label>
                                            <select
                                                id="table-status-{{ $record->id }}"
                                                name="status"
                                                onchange="this.form.submit()"
                                                class="rounded-lg border px-2.5 py-1.5 text-xs font-semibold outline-none transition {{ $record->status === 'available' ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : ($record->status === 'occupied' ? 'border-amber-200 bg-amber-50 text-amber-700' : 'border-slate-200 bg-slate-100 text-slate-700') }}"
                                            >
                                                <option value="available" @selected($record->status === 'available')>Available</option>
                                                <option value="occupied" @selected($record->status === 'occupied')>Occupied</option>
                                                <option value="reserved" @selected($record->status === 'reserved')>Reserved</option>
                                            </select>
                                        </form>
                                    @elseif ($resource === 'orders' && $key === 'status')
                                        <div class="flex flex-wrap items-center gap-2">
                                            <form method="POST" action="{{ route('admin.orders.status', $record->id) }}">
                                                @csrf
                                                @method('PATCH')
                                                <label for="order-status-{{ $record->id }}" class="sr-only">Order status</label>
                                                <select
                                                    id="order-status-{{ $record->id }}"
                                                    name="status"
                                                    onchange="this.form.submit()"
                                                    class="rounded-lg border px-2.5 py-1.5 text-xs font-semibold outline-none transition {{ $record->status === 'completed' ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : ($record->status === 'in_progress' ? 'border-blue-200 bg-blue-50 text-blue-700' : ($record->status === 'cancelled' ? 'border-red-200 bg-red-50 text-red-700' : 'border-amber-200 bg-amber-50 text-amber-700')) }}"
                                                >
                                                    <option value="pending" @selected($record->status === 'pending')>Pending</option>
                                                    <option value="in_progress" @selected($record->status === 'in_progress')>In progress</option>
                                                    <option value="completed" @selected($record->status === 'completed')>Completed</option>
                                                    <option value="cancelled" @selected($record->status === 'cancelled')>Cancelled</option>
                                                </select>
                                            </form>
                                            @if ($record->status === 'pending')
                                                <form method="POST" action="{{ route('admin.orders.status', $record->id) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="status" value="in_progress">
                                                    <button type="submit"
                                                        class="rounded-lg bg-blue-600 px-2.5 py-1.5 text-xs font-semibold text-white transition hover:bg-blue-700">
                                                        Accept
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    @elseif ($key === 'is_available')
                                        {{ $record->is_available ? 'Yes' : 'No' }}
                                    @elseif ($key === 'price' || $key === 'subtotal')
                                        {{ number_format((float) $record->{$key}, 2) }}
                                    @else
                                        {{ $record->{$key} ?? '—' }}
                                    @endif
                                </td>
                            @endforeach
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <a href="{{ route("admin.{$resource}.edit", $record->id) }}" title="Edit {{ strtolower($title) }}" aria-label="Edit {{ strtolower($title) }} {{ $record->id }}" class="rounded p-2 hover:bg-slate-100">
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m16 4 4 4M4 20l4-.8L19 8a2.1 2.1 0 00-3-3L5 16l-1 4z" />
                                        </svg>
                                    </a>
                                    <form method="POST" action="{{ route("admin.{$resource}.destroy", $record->id) }}"
                                        onsubmit="return confirm('Delete this record?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Delete {{ strtolower($title) }}" aria-label="Delete {{ strtolower($title) }} {{ $record->id }}" class="rounded p-2 text-red-700 hover:bg-red-50">
                                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3" />
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $records->links() }}</div>
    @endif
@endsection
