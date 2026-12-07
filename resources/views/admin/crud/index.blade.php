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

    @if (in_array($resource, ['menus', 'orders'], true))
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
                                            <a href="{{ route('tables.qr', $record->public_token) }}" title="Download QR code" aria-label="Download QR code for {{ $record->name }}">
                                                <img src="{{ asset('storage/' . $record->qr_code_path) }}" alt="QR code for {{ $record->name }}" class="h-14 w-14 rounded border border-slate-200">
                                            </a>
                                        @else
                                            <span class="text-slate-500">Not generated</span>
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
