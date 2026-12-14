<x-menu-layout :title="'Recent Reservations · ' . \App\Models\Setting::siteName()">
    <main class="mx-auto w-full max-w-2xl px-4 py-10 sm:px-6">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-2">
            <a href="{{ route('home') }}"
                class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-xs font-semibold text-stone-700 transition hover:border-orange-300 hover:text-orange-700 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-200 dark:hover:border-orange-500/40 dark:hover:text-orange-300">
                &larr; Back to Menu
            </a>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('reservations.lookup') }}"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-xs font-semibold text-stone-700 transition hover:border-orange-300 hover:text-orange-700 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-200 dark:hover:border-orange-500/40 dark:hover:text-orange-300">
                    Find Existing Booking
                </a>
                <a href="{{ route('reservations.create') }}"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-orange-500 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-orange-600">
                    Reserve a Table
                </a>
            </div>
        </div>

        <section class="client-glass-card p-6 space-y-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-stone-900 dark:text-white">Recent Reservation History</h1>
                    <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">
                        Quick links to bookings opened on this device.
                    </p>
                </div>
                <button type="button" id="clear-recent-reservations"
                    class="hidden rounded-xl border border-stone-200 bg-white px-3 py-1.5 text-xs font-semibold text-stone-600 transition hover:border-rose-300 hover:text-rose-600 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-300 dark:hover:border-rose-500/40 dark:hover:text-rose-300">
                    Clear History
                </button>
            </div>

            <ul id="recent-reservations-list" class="divide-y divide-stone-200/70 dark:divide-stone-700/70"></ul>

            <div id="recent-reservations-empty" class="hidden rounded-xl border border-dashed border-stone-300 p-6 text-center text-sm text-stone-500 dark:border-stone-700 dark:text-stone-400">
                No recent reservations saved on this device yet.
                <div class="mt-3 flex flex-wrap justify-center gap-2">
                    <a href="{{ route('reservations.create') }}" class="inline-flex items-center rounded-xl bg-orange-500 px-4 py-2 text-xs font-semibold text-white transition hover:bg-orange-600">
                        Reserve a Table
                    </a>
                    <a href="{{ route('reservations.lookup') }}" class="inline-flex items-center rounded-xl border border-stone-200 bg-white px-4 py-2 text-xs font-semibold text-stone-700 transition hover:border-orange-300 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-200">
                        Find by Reference
                    </a>
                </div>
            </div>
        </section>

        <script>
            (function () {
                const KEY = 'restomenu_recent_reservations';
                const list = document.getElementById('recent-reservations-list');
                const empty = document.getElementById('recent-reservations-empty');
                const clearBtn = document.getElementById('clear-recent-reservations');
                if (!list || !empty) return;

                function load() {
                    try {
                        const parsed = JSON.parse(window.localStorage.getItem(KEY) || '[]');
                        return Array.isArray(parsed) ? parsed.filter((r) => r && r.reference && r.url) : [];
                    } catch {
                        return [];
                    }
                }

                function render() {
                    const items = load();
                    const hasItems = items.length > 0;
                    list.classList.toggle('hidden', !hasItems);
                    empty.classList.toggle('hidden', hasItems);
                    clearBtn?.classList.toggle('hidden', !hasItems);

                    list.innerHTML = items.map((item) => {
                        const status = String(item.status || '').replace(/_/g, ' ');
                        return `
                            <li class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-stone-900 dark:text-white">${String(item.reference)}</p>
                                    <p class="text-xs text-stone-500 dark:text-stone-400">${String(item.tables || '')}${item.slot ? ' · ' + String(item.slot) : ''}${status ? ' · ' + status : ''}</p>
                                </div>
                                <a href="${String(item.url)}" class="inline-flex items-center rounded-xl bg-orange-500 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-orange-600">
                                    View Status
                                </a>
                            </li>
                        `;
                    }).join('');
                }

                clearBtn?.addEventListener('click', () => {
                    try { window.localStorage.removeItem(KEY); } catch {}
                    render();
                });

                render();
            })();
        </script>
    </main>
</x-menu-layout>
