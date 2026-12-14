@extends('admin.layouts.app')

@section('title', 'Notification Settings | Admin Panel')
@section('page-title', 'Restaurant Settings')
@section('page-subtitle', 'Configure restaurant notification defaults and your personal sound preferences')

@section('content')
    <div class="w-full space-y-6">
        @include('admin.settings._nav')

        <section class="admin-glass-card relative z-20 p-6">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Restaurant Notification Defaults</h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Assign distinct default alert sounds for Orders, Table Reservations, and Low Stock alerts. Staff members can override these below.
            </p>

            <form method="POST" action="{{ route('admin.settings.notifications.update') }}" class="mt-5 grid gap-5 md:grid-cols-3">
                @csrf
                <div class="md:col-span-3">
                    <label class="admin-glass-subcard flex cursor-pointer items-center justify-between gap-4 p-4">
                        <div>
                            <span class="block text-sm font-semibold text-stone-800 dark:text-stone-100">Enable Notification Sound by Default</span>
                            <span class="block text-xs text-stone-500 dark:text-stone-400">Play alert sounds for new orders, reservation requests, and low-stock warnings.</span>
                        </div>
                        <input
                            type="checkbox"
                            name="notification_sound_enabled"
                            value="1"
                            @checked($notificationSoundEnabled)
                            class="h-5 w-5 rounded border-stone-300 text-orange-600 focus:ring-orange-500"
                        >
                    </label>
                </div>

                @if (empty($builtInSounds))
                    <div class="md:col-span-3">
                        <p class="rounded-xl border border-dashed border-stone-300 bg-stone-50 px-3.5 py-2.5 text-xs text-stone-500 dark:border-stone-700 dark:bg-stone-800/50 dark:text-stone-400">
                            No supported audio files (.mp3, .wav, .ogg, .m4a) found in <code class="font-mono">public/sounds</code>.
                        </p>
                    </div>
                @else
                    @php
                        $defaultCategoryFields = [
                            [
                                'name' => 'default_order_notification_sound',
                                'label' => 'Orders Alert Sound',
                                'hint' => 'New orders & payment reviews',
                                'selected' => old('default_order_notification_sound', $defaultOrderSound ?? $defaultNotificationSound),
                            ],
                            [
                                'name' => 'default_reservation_notification_sound',
                                'label' => 'Reservations Alert Sound',
                                'hint' => 'New table reservation holds',
                                'selected' => old('default_reservation_notification_sound', $defaultReservationSound ?? $defaultNotificationSound),
                            ],
                            [
                                'name' => 'default_low_stock_notification_sound',
                                'label' => 'Low Stock Alert Sound',
                                'hint' => 'Low & out-of-stock warnings',
                                'selected' => old('default_low_stock_notification_sound', $defaultLowStockSound ?? $defaultNotificationSound),
                            ],
                        ];
                    @endphp

                    @foreach ($defaultCategoryFields as $field)
                        @php
                            $selectedSoundMeta = ($field['selected'] && isset($builtInSounds[$field['selected']]))
                                ? $builtInSounds[$field['selected']]
                                : (reset($builtInSounds) ?: null);
                            $selectedSoundValue = $selectedSoundMeta['key'] ?? '';
                            $selectedSoundText = $selectedSoundMeta
                                ? "{$selectedSoundMeta['label']} ({$selectedSoundMeta['extension']})"
                                : 'Select sound';
                        @endphp
                        <div>
                            <label id="{{ $field['name'] }}_label" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                                {{ $field['label'] }}
                            </label>
                            <p class="mb-2 text-[11px] text-slate-500 dark:text-slate-400">{{ $field['hint'] }}</p>
                            <div class="relative" data-orange-select>
                                <input id="{{ $field['name'] }}" type="hidden" name="{{ $field['name'] }}" value="{{ $selectedSoundValue }}" data-orange-select-input>
                                <button
                                    type="button"
                                    aria-labelledby="{{ $field['name'] }}_label"
                                    aria-haspopup="listbox"
                                    aria-expanded="false"
                                    data-orange-select-trigger
                                    class="flex w-full items-center justify-between gap-2 rounded-xl border border-stone-300/80 bg-white/80 px-3.5 py-2.5 text-left text-sm font-medium text-stone-900 outline-none transition hover:border-orange-300 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/80 dark:text-stone-100 dark:hover:border-orange-500/40 dark:focus:border-orange-400"
                                >
                                    <span class="truncate" data-orange-select-label>{{ $selectedSoundText }}</span>
                                    <svg class="h-4 w-4 shrink-0 text-orange-500 transition-transform duration-150" data-orange-select-chevron viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </button>
                                <div
                                    role="listbox"
                                    data-orange-select-menu
                                    class="absolute left-0 right-0 z-50 mt-1.5 hidden max-h-64 overflow-y-auto rounded-2xl border border-orange-200/80 bg-white/95 p-1.5 shadow-xl shadow-orange-500/10 backdrop-blur-xl dark:border-orange-500/25 dark:bg-stone-900/95"
                                >
                                    @foreach ($builtInSounds as $sound)
                                        @php
                                            $optText = "{$sound['label']} ({$sound['extension']})";
                                            $isOptActive = $selectedSoundValue === $sound['key'];
                                        @endphp
                                        <button
                                            type="button"
                                            role="option"
                                            data-orange-select-option="{{ $sound['key'] }}"
                                            data-orange-select-text="{{ $optText }}"
                                            aria-selected="{{ $isOptActive ? 'true' : 'false' }}"
                                            class="{{ ! $loop->first ? 'mt-0.5 ' : '' }}flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-xs font-medium transition {{ $isOptActive ? 'bg-orange-500 text-white' : 'text-stone-700 hover:bg-orange-50 hover:text-orange-700 dark:text-stone-100 dark:hover:bg-orange-500/15 dark:hover:text-orange-300' }}"
                                        >
                                            <span class="truncate">{{ $optText }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach
                @endif

                <div class="md:col-span-3 flex justify-end">
                    <button type="submit" class="admin-btn-primary px-5 py-2.5 text-sm">
                        Save Restaurant Defaults
                    </button>
                </div>
            </form>
        </section>

        <section class="admin-glass-card relative z-10 p-6">
            @php
                $soundMode = $personalPref?->sound_enabled === null
                    ? 'default'
                    : ($personalPref->sound_enabled ? 'enabled' : 'disabled');

                $personalOrderKey = old('order_sound_key', $personalPref?->order_sound_key ?? $personalPref?->sound_key ?? 'default');
                $personalReservationKey = old('reservation_sound_key', $personalPref?->reservation_sound_key ?? $personalPref?->sound_key ?? 'default');
                $personalLowStockKey = old('low_stock_sound_key', $personalPref?->low_stock_sound_key ?? $personalPref?->sound_key ?? 'default');
                $personalVolume = $personalPref?->volume ?? 80;

                $fallbackSoundMeta = ($defaultNotificationSound && isset($builtInSounds[$defaultNotificationSound]))
                    ? $builtInSounds[$defaultNotificationSound]
                    : (reset($builtInSounds) ?: null);

                $categoryDefaults = [
                    'order' => ($defaultOrderSound && isset($builtInSounds[$defaultOrderSound])) ? $builtInSounds[$defaultOrderSound] : $fallbackSoundMeta,
                    'reservation' => ($defaultReservationSound && isset($builtInSounds[$defaultReservationSound])) ? $builtInSounds[$defaultReservationSound] : $fallbackSoundMeta,
                    'low_stock' => ($defaultLowStockSound && isset($builtInSounds[$defaultLowStockSound])) ? $builtInSounds[$defaultLowStockSound] : $fallbackSoundMeta,
                ];

                $soundLabelMap = collect($builtInSounds)->mapWithKeys(fn ($s) => [$s['key'] => $s['label']])->all();
                $activeOrderMeta = ($resolvedSound['categories']['order']['sound_key'] ?? null) && isset($builtInSounds[$resolvedSound['categories']['order']['sound_key']])
                    ? $builtInSounds[$resolvedSound['categories']['order']['sound_key']]
                    : null;
                $activeOrderLabel = $activeOrderMeta['label'] ?? ($resolvedSound['sound_key'] ?: 'None');
            @endphp

            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">My Staff Sound Picker</h2>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        Personal alert tones for {{ Auth::user()?->name }}. Choose a different tone for Orders, Reservations, and Low Stock alerts.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        id="sound-unsaved-badge"
                        class="hidden items-center gap-1.5 rounded-full border border-amber-300 bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-300"
                        role="status"
                    >
                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                        Unsaved changes
                    </span>
                    <span class="rounded-full bg-orange-50 px-3 py-1 text-xs font-semibold text-orange-700 dark:bg-orange-500/15 dark:text-orange-300">
                        Active: {{ $resolvedSound['sound_enabled'] ? $activeOrderLabel . ' (' . $resolvedSound['volume'] . '%)' : 'Muted' }}
                    </span>
                </div>
            </div>

            <form
                method="POST"
                action="{{ route('admin.notifications.preferences.update') }}"
                class="mt-5 space-y-5"
                id="staff-sound-prefs-form"
                data-initial-mode="{{ $soundMode }}"
                data-initial-order="{{ $personalOrderKey }}"
                data-initial-reservation="{{ $personalReservationKey }}"
                data-initial-low-stock="{{ $personalLowStockKey }}"
                data-initial-volume="{{ $personalVolume }}"
            >
                @csrf
                <input type="hidden" name="order_sound_key" id="input_order_sound_key" value="{{ $personalOrderKey }}">
                <input type="hidden" name="reservation_sound_key" id="input_reservation_sound_key" value="{{ $personalReservationKey }}">
                <input type="hidden" name="low_stock_sound_key" id="input_low_stock_sound_key" value="{{ $personalLowStockKey }}">

                {{-- Sound Mode --}}
                <div>
                    @php
                        $soundModeOptions = [
                            'default' => 'Use Restaurant Default (' . ($notificationSoundEnabled ? 'Enabled' : 'Disabled') . ')',
                            'enabled' => 'Always Enabled for Me',
                            'disabled' => 'Muted for Me',
                        ];
                        $selectedSoundModeLabel = $soundModeOptions[$soundMode] ?? $soundModeOptions['default'];
                    @endphp
                    <label id="sound_mode_label" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                        Sound Mode
                    </label>
                    <div class="relative" data-orange-select>
                        <input id="sound_mode" type="hidden" name="sound_mode" value="{{ $soundMode }}" data-orange-select-input>
                        <button
                            type="button"
                            aria-labelledby="sound_mode_label"
                            aria-haspopup="listbox"
                            aria-expanded="false"
                            data-orange-select-trigger
                            class="flex w-full items-center justify-between gap-2 rounded-xl border border-stone-300/80 bg-white/80 px-3.5 py-2.5 text-left text-sm font-medium text-stone-900 outline-none transition hover:border-orange-300 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/80 dark:text-stone-100 dark:hover:border-orange-500/40 dark:focus:border-orange-400"
                        >
                            <span class="truncate" data-orange-select-label>{{ $selectedSoundModeLabel }}</span>
                            <svg class="h-4 w-4 shrink-0 text-orange-500 transition-transform duration-150" data-orange-select-chevron viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div
                            role="listbox"
                            data-orange-select-menu
                            class="absolute left-0 right-0 z-30 mt-1.5 hidden overflow-hidden rounded-2xl border border-orange-200/80 bg-white/95 p-1.5 shadow-xl shadow-orange-500/10 backdrop-blur-xl dark:border-orange-500/25 dark:bg-stone-900/95"
                        >
                            @foreach ($soundModeOptions as $optVal => $optText)
                                @php $isOptActive = $soundMode === $optVal; @endphp
                                <button
                                    type="button"
                                    role="option"
                                    data-orange-select-option="{{ $optVal }}"
                                    data-orange-select-text="{{ $optText }}"
                                    aria-selected="{{ $isOptActive ? 'true' : 'false' }}"
                                    class="{{ ! $loop->first ? 'mt-0.5 ' : '' }}flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-xs font-medium transition {{ $isOptActive ? 'bg-orange-500 text-white' : 'text-stone-700 hover:bg-orange-50 hover:text-orange-700 dark:text-stone-100 dark:hover:bg-orange-500/15 dark:hover:text-orange-300' }}"
                                >
                                    <span>{{ $optText }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Event Category Selector Tabs --}}
                <div>
                    <div class="mb-2 flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                            1. Pick Alert Category
                        </span>
                    </div>
                    <div class="grid gap-2.5 sm:grid-cols-3" role="tablist" aria-label="Notification alert categories">
                        @php
                            $tabs = [
                                [
                                    'key' => 'order',
                                    'title' => 'Orders',
                                    'value' => $personalOrderKey,
                                    'defaultLabel' => $categoryDefaults['order']['label'] ?? 'None',
                                ],
                                [
                                    'key' => 'reservation',
                                    'title' => 'Reservations',
                                    'value' => $personalReservationKey,
                                    'defaultLabel' => $categoryDefaults['reservation']['label'] ?? 'None',
                                ],
                                [
                                    'key' => 'low_stock',
                                    'title' => 'Low Stock',
                                    'value' => $personalLowStockKey,
                                    'defaultLabel' => $categoryDefaults['low_stock']['label'] ?? 'None',
                                ],
                            ];
                        @endphp
                        @foreach ($tabs as $idx => $tab)
                            @php
                                $isActiveTab = $idx === 0;
                                $chosenLabel = $tab['value'] === 'default'
                                    ? 'Default (' . $tab['defaultLabel'] . ')'
                                    : ($soundLabelMap[$tab['value']] ?? $tab['value']);
                            @endphp
                            <button
                                type="button"
                                role="tab"
                                aria-selected="{{ $isActiveTab ? 'true' : 'false' }}"
                                data-sound-category-tab="{{ $tab['key'] }}"
                                data-default-label="{{ $tab['defaultLabel'] }}"
                                data-default-url="{{ $categoryDefaults[$tab['key']]['url'] ?? '' }}"
                                class="flex flex-col items-start rounded-2xl border px-4 py-3 text-left transition focus:outline-none focus:ring-2 focus:ring-orange-500 {{ $isActiveTab ? 'border-orange-500 bg-orange-50/90 text-orange-900 dark:border-orange-500/70 dark:bg-orange-500/15 dark:text-orange-100' : 'border-stone-200/80 bg-white/70 text-stone-700 hover:border-orange-300 dark:border-stone-700/80 dark:bg-stone-900/50 dark:text-stone-200' }}"
                            >
                                <span class="text-xs font-bold uppercase tracking-wide">{{ $tab['title'] }}</span>
                                <span data-tab-summary="{{ $tab['key'] }}" class="mt-0.5 truncate text-xs opacity-80">{{ $chosenLabel }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Mobile Phone Style Sound Picker List --}}
                <div>
                    <div class="mb-2 flex items-center justify-between gap-2">
                        <span id="picker-heading-label" class="text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                            2. Select Alert Tone for Orders
                        </span>
                        <span id="sound-preview-status" class="text-xs text-stone-500 dark:text-stone-400" aria-live="polite">
                            Tap Preview to test playback
                        </span>
                    </div>

                    @if (empty($builtInSounds))
                        <div class="rounded-2xl border border-dashed border-stone-300 bg-stone-50/70 p-6 text-center dark:border-stone-700 dark:bg-stone-900/50">
                            <p class="text-sm font-semibold text-stone-700 dark:text-stone-200">No supported sound files found</p>
                            <p class="mt-1 text-xs text-stone-500 dark:text-stone-400">
                                Add <code class="font-mono">.mp3</code>, <code class="font-mono">.wav</code>, <code class="font-mono">.ogg</code>, or <code class="font-mono">.m4a</code> files to <code class="font-mono">public/sounds</code> to enable tone selection.
                            </p>
                            <input type="hidden" name="sound_key" value="default">
                        </div>
                    @else
                        <div role="radiogroup" aria-label="Notification alert tones" class="max-h-96 divide-y divide-stone-200/80 overflow-y-auto rounded-2xl border border-stone-200/90 bg-white/80 shadow-sm dark:divide-stone-800 dark:border-stone-700/80 dark:bg-stone-900/70">
                            {{-- Restaurant Default Option --}}
                            @php($isDefaultSelected = $personalOrderKey === 'default')
                            <div
                                data-sound-row="default"
                                class="flex items-center justify-between gap-3 px-4 py-3.5 transition focus-within:ring-2 focus-within:ring-inset focus-within:ring-orange-500 {{ $isDefaultSelected ? 'bg-orange-50/90 dark:bg-orange-500/15' : 'hover:bg-stone-50/80 dark:hover:bg-stone-800/50' }}"
                            >
                                <label for="sound-opt-default" class="flex min-w-0 flex-1 cursor-pointer items-center gap-3">
                                    <input
                                        id="sound-opt-default"
                                        type="radio"
                                        name="active_category_sound_radio"
                                        value="default"
                                        @checked($isDefaultSelected)
                                        class="h-4 w-4 shrink-0 border-stone-300 text-orange-500 focus:ring-orange-500 dark:border-stone-600 dark:bg-stone-800"
                                    >
                                    <div class="min-w-0">
                                        <p id="sound-opt-default-title" class="truncate text-sm font-semibold text-stone-900 dark:text-white">
                                            Restaurant Default ({{ $categoryDefaults['order']['label'] ?? 'None' }})
                                        </p>
                                        <p class="text-xs text-stone-500 dark:text-stone-400">
                                            Automatically follows restaurant-wide setting for this category
                                        </p>
                                    </div>
                                </label>

                                @if (! empty($categoryDefaults['order']['url']))
                                    <button
                                        id="sound-opt-default-preview"
                                        type="button"
                                        data-sound-preview
                                        data-sound-url="{{ $categoryDefaults['order']['url'] }}"
                                        data-sound-label="Restaurant Default"
                                        class="inline-flex shrink-0 items-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3 py-1.5 text-xs font-semibold text-stone-700 shadow-sm transition hover:border-orange-300 hover:bg-orange-50 hover:text-orange-700 focus:outline-none focus:ring-2 focus:ring-orange-500 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-200 dark:hover:border-orange-500/40 dark:hover:text-orange-300"
                                    >
                                        <svg class="h-3.5 w-3.5 text-orange-500" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                            <path d="M8 5v14l11-7z" />
                                        </svg>
                                        <span data-preview-text>Preview</span>
                                    </button>
                                @endif
                            </div>

                            {{-- Discovered Local Sounds --}}
                            @foreach ($builtInSounds as $sound)
                                @php($isSelected = $personalOrderKey === $sound['key'])
                                <div
                                    data-sound-row="{{ $sound['key'] }}"
                                    class="flex items-center justify-between gap-3 px-4 py-3.5 transition focus-within:ring-2 focus-within:ring-inset focus-within:ring-orange-500 {{ $isSelected ? 'bg-orange-50/90 dark:bg-orange-500/15' : 'hover:bg-stone-50/80 dark:hover:bg-stone-800/50' }}"
                                >
                                    <label for="sound-opt-{{ md5($sound['key']) }}" class="flex min-w-0 flex-1 cursor-pointer items-center gap-3">
                                        <input
                                            id="sound-opt-{{ md5($sound['key']) }}"
                                            type="radio"
                                            name="active_category_sound_radio"
                                            value="{{ $sound['key'] }}"
                                            @checked($isSelected)
                                            class="h-4 w-4 shrink-0 border-stone-300 text-orange-500 focus:ring-orange-500 dark:border-stone-600 dark:bg-stone-800"
                                        >
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2">
                                                <p class="truncate text-sm font-semibold text-stone-900 dark:text-white">
                                                    {{ $sound['label'] }}
                                                </p>
                                                <span class="shrink-0 rounded bg-stone-100 px-1.5 py-0.5 text-[10px] font-bold text-stone-600 dark:bg-stone-800 dark:text-stone-300">
                                                    {{ $sound['extension'] }}
                                                </span>
                                            </div>
                                            <p class="truncate text-xs text-stone-500 dark:text-stone-400">
                                                {{ $sound['filename'] }}
                                            </p>
                                        </div>
                                    </label>

                                    <button
                                        type="button"
                                        data-sound-preview
                                        data-sound-url="{{ $sound['url'] }}"
                                        data-sound-label="{{ $sound['label'] }}"
                                        class="inline-flex shrink-0 items-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3 py-1.5 text-xs font-semibold text-stone-700 shadow-sm transition hover:border-orange-300 hover:bg-orange-50 hover:text-orange-700 focus:outline-none focus:ring-2 focus:ring-orange-500 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-200 dark:hover:border-orange-500/40 dark:hover:text-orange-300"
                                    >
                                        <svg class="h-3.5 w-3.5 text-orange-500" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                            <path d="M8 5v14l11-7z" />
                                        </svg>
                                        <span data-preview-text>Preview</span>
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Volume Slider --}}
                <div>
                    <div class="mb-1.5 flex items-center justify-between">
                        <label for="sound_volume" class="text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                            Alert Volume
                        </label>
                        <span id="sound-volume-label" class="text-xs font-bold text-orange-600 dark:text-orange-400">{{ old('volume', $personalVolume) }}%</span>
                    </div>
                    <input
                        id="sound_volume"
                        name="volume"
                        type="range"
                        min="0"
                        max="100"
                        value="{{ old('volume', $personalVolume) }}"
                        class="w-full accent-orange-500"
                    >
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-200/70 pt-4 dark:border-stone-800">
                    <p class="text-xs text-stone-500 dark:text-stone-400">
                        Previewing a sound does not change your saved preference until you click Save.
                    </p>
                    <button type="submit" class="admin-btn-primary px-5 py-2.5 text-sm">
                        Save My Sound Preferences
                    </button>
                </div>
            </form>
        </section>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('staff-sound-prefs-form');
            const modeSelect = document.getElementById('sound_mode');
            const volumeInput = document.getElementById('sound_volume');
            const volumeLabel = document.getElementById('sound-volume-label');
            const unsavedBadge = document.getElementById('sound-unsaved-badge');
            const statusEl = document.getElementById('sound-preview-status');
            const headingLabel = document.getElementById('picker-heading-label');
            const defaultTitleEl = document.getElementById('sound-opt-default-title');
            const defaultPreviewBtn = document.getElementById('sound-opt-default-preview');

            const categoryTabs = Array.from(document.querySelectorAll('[data-sound-category-tab]'));
            const radios = Array.from(document.querySelectorAll('input[name="active_category_sound_radio"]'));
            const rows = Array.from(document.querySelectorAll('[data-sound-row]'));
            const previewButtons = Array.from(document.querySelectorAll('[data-sound-preview]'));

            const categoryInputs = {
                order: document.getElementById('input_order_sound_key'),
                reservation: document.getElementById('input_reservation_sound_key'),
                low_stock: document.getElementById('input_low_stock_sound_key'),
            };
            const categoryNames = {
                order: 'Orders',
                reservation: 'Reservations',
                low_stock: 'Low Stock',
            };
            const soundLabels = @json($soundLabelMap);

            let activeCategory = 'order';
            let activeAudio = null;
            let activePreviewBtn = null;

            const syncSelectedRows = (selectedVal) => {
                radios.forEach((r) => {
                    r.checked = r.value === selectedVal;
                });
                rows.forEach((row) => {
                    const isSelected = row.dataset.soundRow === selectedVal;
                    row.classList.toggle('bg-orange-50/90', isSelected);
                    row.classList.toggle('dark:bg-orange-500/15', isSelected);
                    row.classList.toggle('hover:bg-stone-50/80', !isSelected);
                    row.classList.toggle('dark:hover:bg-stone-800/50', !isSelected);
                });
            };

            const syncTabSummaries = () => {
                categoryTabs.forEach((tab) => {
                    const key = tab.dataset.soundCategoryTab;
                    const val = categoryInputs[key]?.value || 'default';
                    const summaryEl = tab.querySelector(`[data-tab-summary="${key}"]`);
                    if (summaryEl) {
                        summaryEl.textContent = val === 'default'
                            ? `Default (${tab.dataset.defaultLabel || 'None'})`
                            : (soundLabels[val] || val);
                    }
                    const isActive = key === activeCategory;
                    tab.setAttribute('aria-selected', isActive ? 'true' : 'false');
                    tab.className = isActive
                        ? 'flex flex-col items-start rounded-2xl border px-4 py-3 text-left transition focus:outline-none focus:ring-2 focus:ring-orange-500 border-orange-500 bg-orange-50/90 text-orange-900 dark:border-orange-500/70 dark:bg-orange-500/15 dark:text-orange-100'
                        : 'flex flex-col items-start rounded-2xl border px-4 py-3 text-left transition focus:outline-none focus:ring-2 focus:ring-orange-500 border-stone-200/80 bg-white/70 text-stone-700 hover:border-orange-300 dark:border-stone-700/80 dark:bg-stone-900/50 dark:text-stone-200';
                });
            };

            const syncUnsavedState = () => {
                if (!form || !unsavedBadge) return;
                const currentMode = modeSelect?.value || 'default';
                const currentVol = String(volumeInput?.value ?? '80');

                const dirty =
                    currentMode !== form.dataset.initialMode ||
                    (categoryInputs.order?.value || 'default') !== form.dataset.initialOrder ||
                    (categoryInputs.reservation?.value || 'default') !== form.dataset.initialReservation ||
                    (categoryInputs.low_stock?.value || 'default') !== form.dataset.initialLowStock ||
                    currentVol !== form.dataset.initialVolume;

                unsavedBadge.classList.toggle('hidden', !dirty);
                unsavedBadge.classList.toggle('inline-flex', dirty);
            };

            const switchCategory = (categoryKey) => {
                activeCategory = categoryKey;
                const tab = categoryTabs.find((t) => t.dataset.soundCategoryTab === categoryKey);
                if (headingLabel) {
                    headingLabel.textContent = `2. Select Alert Tone for ${categoryNames[categoryKey] || 'Orders'}`;
                }
                if (defaultTitleEl && tab) {
                    defaultTitleEl.textContent = `Restaurant Default (${tab.dataset.defaultLabel || 'None'})`;
                }
                if (defaultPreviewBtn && tab && tab.dataset.defaultUrl) {
                    defaultPreviewBtn.dataset.soundUrl = tab.dataset.defaultUrl;
                }
                syncSelectedRows(categoryInputs[categoryKey]?.value || 'default');
                syncTabSummaries();
            };

            const stopActivePreview = () => {
                if (activeAudio) {
                    activeAudio.pause();
                    activeAudio.currentTime = 0;
                    activeAudio = null;
                }
                if (activePreviewBtn) {
                    const txt = activePreviewBtn.querySelector('[data-preview-text]');
                    if (txt) txt.textContent = 'Preview';
                    activePreviewBtn = null;
                }
            };

            categoryTabs.forEach((tab) => {
                tab.addEventListener('click', () => {
                    switchCategory(tab.dataset.soundCategoryTab);
                });
            });

            modeSelect?.addEventListener('change', syncUnsavedState);
            radios.forEach((r) => r.addEventListener('change', () => {
                if (!r.checked) return;
                if (categoryInputs[activeCategory]) {
                    categoryInputs[activeCategory].value = r.value;
                }
                syncSelectedRows(r.value);
                syncTabSummaries();
                syncUnsavedState();
            }));
            volumeInput?.addEventListener('input', () => {
                if (volumeLabel) volumeLabel.textContent = `${volumeInput.value}%`;
                syncUnsavedState();
            });

            previewButtons.forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const url = btn.dataset.soundUrl;
                    const label = btn.dataset.soundLabel || 'Sound';
                    if (!url) return;

                    stopActivePreview();

                    const audio = new Audio(url);
                    audio.volume = Math.max(0, Math.min(1, Number(volumeInput?.value ?? 80) / 100));
                    activeAudio = audio;
                    activePreviewBtn = btn;

                    const txt = btn.querySelector('[data-preview-text]');
                    if (txt) txt.textContent = 'Playing...';

                    audio.addEventListener('ended', () => {
                        if (activeAudio === audio) {
                            stopActivePreview();
                        }
                    });

                    try {
                        await audio.play();
                        if (statusEl) {
                            statusEl.textContent = `Previewing ${label}`;
                            statusEl.className = 'text-xs font-medium text-emerald-600 dark:text-emerald-400';
                        }
                    } catch (err) {
                        stopActivePreview();
                        if (statusEl) {
                            statusEl.textContent = 'Playback blocked by browser. Check device mute/autoplay settings and try Preview again.';
                            statusEl.className = 'text-xs font-medium text-red-600 dark:text-red-400';
                        }
                    }
                });
            });

            // Custom orange-themed select dropdowns
            const orangeDropdowns = Array.from(document.querySelectorAll('[data-orange-select]'));
            const ACTIVE_OPT_CLS = 'flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-xs font-medium transition bg-orange-500 text-white';
            const INACTIVE_OPT_CLS = 'flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-xs font-medium transition text-stone-700 hover:bg-orange-50 hover:text-orange-700 dark:text-stone-100 dark:hover:bg-orange-500/15 dark:hover:text-orange-300';

            const closeAllOrangeDropdowns = (except = null) => {
                orangeDropdowns.forEach((dd) => {
                    if (dd === except) return;
                    dd.querySelector('[data-orange-select-menu]')?.classList.add('hidden');
                    dd.querySelector('[data-orange-select-trigger]')?.setAttribute('aria-expanded', 'false');
                    dd.querySelector('[data-orange-select-chevron]')?.classList.remove('rotate-180');
                });
            };

            orangeDropdowns.forEach((dd) => {
                const trigger = dd.querySelector('[data-orange-select-trigger]');
                const menu = dd.querySelector('[data-orange-select-menu]');
                const input = dd.querySelector('[data-orange-select-input]');
                const labelEl = dd.querySelector('[data-orange-select-label]');
                const chevron = dd.querySelector('[data-orange-select-chevron]');
                const options = Array.from(dd.querySelectorAll('[data-orange-select-option]'));

                trigger?.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const isOpen = !menu.classList.contains('hidden');
                    closeAllOrangeDropdowns(dd);
                    menu.classList.toggle('hidden', isOpen);
                    trigger.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
                    chevron?.classList.toggle('rotate-180', !isOpen);
                });

                options.forEach((optBtn) => {
                    optBtn.addEventListener('click', () => {
                        const nextVal = optBtn.dataset.orangeSelectOption ?? '';
                        const nextText = optBtn.dataset.orangeSelectText || optBtn.textContent?.trim() || '';
                        if (input) {
                            input.value = nextVal;
                            input.dispatchEvent(new Event('change'));
                        }
                        if (labelEl) labelEl.textContent = nextText;
                        options.forEach((btn, idx) => {
                            const active = btn === optBtn;
                            btn.setAttribute('aria-selected', active ? 'true' : 'false');
                            btn.className = `${idx > 0 ? 'mt-0.5 ' : ''}${active ? ACTIVE_OPT_CLS : INACTIVE_OPT_CLS}`;
                        });
                        closeAllOrangeDropdowns();
                    });
                });
            });

            document.addEventListener('click', () => closeAllOrangeDropdowns());
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') closeAllOrangeDropdowns();
            });
        });
    </script>
@endsection
