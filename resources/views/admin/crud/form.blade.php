@extends('admin.layouts.app')

@section('title', ($record ? 'Edit ' : 'Create ') . $title . ' | Admin Panel')
@section('page-title', ($record ? 'Edit ' : 'Create ') . $title)
@section('page-subtitle', 'Enter the details below')

@section('content')
    <div class="mb-5">
        <a href="{{ route("admin.{$resource}") }}" class="text-sm underline">Back to {{ strtolower($title) }}</a>
    </div>

    <form method="POST"
        action="{{ $record ? route("admin.{$resource}.update", $record->id) : route("admin.{$resource}.store") }}"
        enctype="multipart/form-data"
        class="max-w-2xl space-y-5 rounded-xl border border-slate-200 bg-white p-6">
        @csrf
        @if ($record)
            @method('PUT')
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                <p class="font-semibold">Please fix the following:</p>
                <ul class="mt-2 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($resource === 'orders' && $record)
            <section class="rounded-lg border border-slate-200 p-4">
                <h2 class="font-semibold">Order {{ $record->order_number }}</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    @foreach ($record->items as $item)
                        <li class="flex justify-between gap-3">
                            <span>{{ $item->quantity }} × {{ $item->menu?->name ?? 'Removed menu item' }}</span>
                            <span>{{ number_format((float) $item->unit_price * $item->quantity, 2) }}</span>
                        </li>
                    @endforeach
                </ul>
                <p class="mt-3 border-t border-slate-200 pt-3 text-sm font-medium">
                    Subtotal: {{ number_format((float) $record->subtotal, 2) }}
                </p>
            </section>
        @endif

        @foreach ($fields as $name => $field)
            @php
                $value = $field['type'] === 'password'
                    ? ''
                    : old($name, $record?->{$name} ?? ($name === 'is_available' ? true : null));
            @endphp
            <div>
                @if ($field['type'] === 'checkbox')
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="{{ $name }}" value="1" @checked((bool) $value)>
                        <span>{{ $field['label'] }}</span>
                    </label>
                @else
                    <label for="{{ $name }}" class="mb-1 block text-sm font-medium">{{ $field['label'] }}</label>
                    @if ($field['type'] === 'textarea')
                        <textarea id="{{ $name }}" name="{{ $name }}" rows="4"
                            class="w-full rounded-lg border border-slate-300 p-2"
                            @required($field['required'] ?? false)>{{ $value }}</textarea>
                    @elseif ($field['type'] === 'file')
                        @if ($record && $record->image_url)
                            @php
                                $currentImage = str_starts_with($record->image_url, 'http')
                                    ? $record->image_url
                                    : asset(ltrim(str_starts_with($record->image_url, 'storage/') ? $record->image_url : 'storage/' . ltrim($record->image_url, '/'), '/'));
                            @endphp
                            <img src="{{ $currentImage }}" alt="Current menu image" class="mb-2 h-24 w-24 rounded object-cover">
                        @endif
                        <input id="{{ $name }}" name="{{ $name }}" type="file" accept="{{ $field['accept'] ?? '' }}"
                            class="w-full rounded-lg border border-slate-300 p-2">
                        <p class="mt-1 text-xs text-slate-500">Optional image, up to 5 MB. Leave empty to keep the current image.</p>
                    @elseif ($field['type'] === 'searchable_select')
                        @php
                            $selectedLabel = filled($value)
                                ? ($field['options'][$value] ?? $value)
                                : ($field['placeholder'] ?? 'Select an option...');
                        @endphp
                        <div class="relative" data-admin-searchable-select>
                            <input type="hidden" id="{{ $name }}" name="{{ $name }}" value="{{ $value }}" data-ss-input>
                            <button
                                type="button"
                                data-ss-trigger
                                aria-haspopup="listbox"
                                aria-expanded="false"
                                class="flex w-full items-center justify-between rounded-lg border border-slate-300 bg-white px-3 py-2 text-left text-sm text-slate-800 transition hover:border-slate-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                            >
                                <span data-ss-label class="{{ filled($value) ? 'text-slate-900' : 'text-slate-400' }}">{{ $selectedLabel }}</span>
                                <svg class="h-4 w-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <div data-ss-panel class="absolute left-0 right-0 z-30 mt-1 hidden overflow-hidden rounded-lg border border-slate-200 bg-white shadow-lg" role="listbox">
                                <div class="border-b border-slate-100 p-2">
                                    <input
                                        type="search"
                                        data-ss-search
                                        placeholder="Search {{ strtolower($field['label']) }}..."
                                        class="w-full rounded-md border border-slate-200 bg-slate-50 px-3 py-1.5 text-sm text-slate-800 outline-none focus:border-blue-400 focus:bg-white"
                                    >
                                </div>
                                <ul class="max-h-56 overflow-y-auto p-1" data-ss-list>
                                    @if ($field['nullable'] ?? false)
                                        <li data-ss-option-item data-ss-text="no category none">
                                            <button
                                                type="button"
                                                data-ss-option=""
                                                data-ss-option-label="{{ $field['placeholder'] ?? 'No category' }}"
                                                class="flex w-full items-center rounded-md px-3 py-2 text-left text-sm text-slate-500 hover:bg-slate-100"
                                            >
                                                No category
                                            </button>
                                        </li>
                                    @endif
                                    @foreach ($field['options'] as $optionValue => $optionLabel)
                                        <li data-ss-option-item data-ss-text="{{ strtolower((string) $optionLabel) }}">
                                            <button
                                                type="button"
                                                data-ss-option="{{ $optionValue }}"
                                                data-ss-option-label="{{ $optionLabel }}"
                                                class="flex w-full items-center justify-between rounded-md px-3 py-2 text-left text-sm transition {{ (string) $value === (string) $optionValue ? 'bg-blue-50 font-semibold text-blue-700' : 'text-slate-700 hover:bg-slate-100' }}"
                                            >
                                                <span>{{ $optionLabel }}</span>
                                            </button>
                                        </li>
                                    @endforeach
                                </ul>
                                <p data-ss-empty class="hidden px-3 py-2.5 text-center text-xs text-slate-500">
                                    No matching {{ strtolower($field['label']) }}.
                                </p>
                            </div>
                        </div>
                    @elseif ($field['type'] === 'select')
                        <select id="{{ $name }}" name="{{ $name }}" class="w-full rounded-lg border border-slate-300 p-2">
                            @if ($field['nullable'] ?? false)
                                <option value="">No table</option>
                            @endif
                            @foreach ($field['options'] as $optionValue => $optionLabel)
                                <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
                            @endforeach
                        </select>
                    @else
                        <input id="{{ $name }}" name="{{ $name }}" type="{{ $field['type'] }}"
                            value="{{ $value }}" class="w-full rounded-lg border border-slate-300 p-2"
                            @required($field['required'] ?? false)
                            @if (isset($field['step'])) step="{{ $field['step'] }}" @endif
                            @if (isset($field['min'])) min="{{ $field['min'] }}" @endif>
                    @endif
                @endif
                @error($name)
                    <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>
        @endforeach

        <div class="flex gap-3">
            <button type="submit" class="rounded-lg border border-slate-300 px-4 py-2 font-medium">
                {{ $record ? 'Save changes' : 'Create ' . strtolower($title) }}
            </button>
            <a href="{{ route("admin.{$resource}") }}" class="rounded-lg border border-slate-300 px-4 py-2">Cancel</a>
        </div>
    </form>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('[data-admin-searchable-select]').forEach((wrapper) => {
                const input = wrapper.querySelector('[data-ss-input]');
                const trigger = wrapper.querySelector('[data-ss-trigger]');
                const label = wrapper.querySelector('[data-ss-label]');
                const panel = wrapper.querySelector('[data-ss-panel]');
                const search = wrapper.querySelector('[data-ss-search]');
                const items = Array.from(wrapper.querySelectorAll('[data-ss-option-item]'));
                const empty = wrapper.querySelector('[data-ss-empty]');

                if (!input || !trigger || !label || !panel) return;

                const filterItems = (query) => {
                    const q = (query || '').toLowerCase().trim();
                    let visible = 0;
                    items.forEach((li) => {
                        const text = li.dataset.ssText || '';
                        const matches = q === '' || text.includes(q);
                        li.classList.toggle('hidden', !matches);
                        if (matches) visible += 1;
                    });
                    if (empty) empty.classList.toggle('hidden', visible > 0);
                };

                const closePanel = () => {
                    panel.classList.add('hidden');
                    trigger.setAttribute('aria-expanded', 'false');
                };

                trigger.addEventListener('click', () => {
                    const isHidden = panel.classList.contains('hidden');
                    panel.classList.toggle('hidden', !isHidden);
                    trigger.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
                    if (isHidden && search) {
                        search.value = '';
                        filterItems('');
                        search.focus();
                    }
                });

                if (search) {
                    search.addEventListener('input', () => filterItems(search.value));
                }

                wrapper.addEventListener('click', (event) => {
                    const opt = event.target.closest('[data-ss-option]');
                    if (!opt) return;
                    const val = opt.dataset.ssOption || '';
                    input.value = val;
                    label.textContent = opt.dataset.ssOptionLabel || 'No category';
                    label.className = val ? 'text-slate-900' : 'text-slate-400';

                    wrapper.querySelectorAll('[data-ss-option]').forEach((btn) => {
                        const active = btn === opt && val !== '';
                        btn.className = active
                            ? 'flex w-full items-center justify-between rounded-md px-3 py-2 text-left text-sm transition bg-blue-50 font-semibold text-blue-700'
                            : 'flex w-full items-center justify-between rounded-md px-3 py-2 text-left text-sm transition text-slate-700 hover:bg-slate-100';
                    });

                    closePanel();
                });

                document.addEventListener('click', (event) => {
                    if (!wrapper.contains(event.target)) {
                        closePanel();
                    }
                });

                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape') closePanel();
                });
            });
        });
    </script>
@endsection
