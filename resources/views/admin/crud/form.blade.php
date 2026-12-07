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
                $value = old($name, $record?->{$name} ?? ($name === 'is_available' ? true : null));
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
@endsection
