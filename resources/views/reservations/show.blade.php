<x-menu-layout :title="'Reservation ' . $reservation->booking_reference . ' · ' . \App\Models\Setting::siteName()">
    <main class="mx-auto w-full max-w-3xl px-4 py-8 sm:px-6 lg:px-8 space-y-6">
        @if (session('status'))
            <div role="status" class="rounded-2xl border border-emerald-200 bg-emerald-50/90 p-4 text-sm font-medium text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/60 dark:text-emerald-300">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-2xl border border-red-200 bg-red-50/90 p-4 text-sm text-red-800 dark:border-red-900/50 dark:bg-red-950/60 dark:text-red-300">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-2">
            <a href="{{ route('home') }}"
                class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-xs font-semibold text-stone-700 transition hover:border-orange-300 hover:text-orange-700 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-200 dark:hover:border-orange-500/40 dark:hover:text-orange-300">
                &larr; Back to Home
            </a>
            <a href="{{ route('reservations.create') }}"
                class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-xs font-semibold text-stone-700 transition hover:border-orange-300 hover:text-orange-700 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-200 dark:hover:border-orange-500/40 dark:hover:text-orange-300">
                Reserve Another Table
            </a>
        </div>

        <section class="client-glass-card p-6 space-y-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-orange-600 dark:text-orange-400">
                        Booking Reference
                    </p>
                    <h1 class="mt-0.5 text-2xl font-extrabold tracking-tight text-stone-900 dark:text-white">
                        {{ $reservation->booking_reference }}
                    </h1>
                </div>

                @php
                    $statusColors = match ($reservation->status) {
                        \App\Models\Reservation::STATUS_CONFIRMED => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300',
                        \App\Models\Reservation::STATUS_SEATED => 'bg-orange-100 text-orange-800 dark:bg-orange-500/20 dark:text-orange-300',
                        \App\Models\Reservation::STATUS_PENDING_REVIEW => 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300',
                        \App\Models\Reservation::STATUS_REJECTED, \App\Models\Reservation::STATUS_CANCELLED, \App\Models\Reservation::STATUS_EXPIRED, \App\Models\Reservation::STATUS_NO_SHOW => 'bg-rose-100 text-rose-800 dark:bg-rose-500/20 dark:text-rose-300',
                        default => 'bg-stone-100 text-stone-800 dark:bg-stone-800 dark:text-stone-200',
                    };
                @endphp
                <span class="rounded-full px-3.5 py-1 text-xs font-bold {{ $statusColors }}">
                    {{ $reservation->statusLabel() }}
                </span>
            </div>

            <dl class="grid gap-3 rounded-2xl border border-stone-200/80 bg-white/60 p-4 text-sm sm:grid-cols-2 dark:border-stone-700/80 dark:bg-stone-800/50">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">Table</dt>
                    <dd class="mt-0.5 font-semibold text-stone-900 dark:text-white">{{ $reservation->tablesLabel() }} ({{ $reservation->party_size }} guests)</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">Date &amp; Time</dt>
                    <dd class="mt-0.5 font-semibold text-stone-900 dark:text-white">{{ $reservation->start_time->format('M j, Y · g:i A') }} – {{ $reservation->end_time->format('g:i A') }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">Deposit</dt>
                    <dd class="mt-0.5 font-semibold text-stone-900 dark:text-white">
                        {{ number_format((float) $reservation->deposit_amount, 0) }} MMK · {{ $reservation->depositStatusLabel() }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">Bill Policy</dt>
                    <dd class="mt-0.5 text-xs text-stone-700 dark:text-stone-300">
                        {{ $billPolicy === 'deduct_from_final_bill' ? 'Deducted from final bill' : 'Separate reservation fee' }}
                    </dd>
                </div>
            </dl>

            @if ($reservation->status === \App\Models\Reservation::STATUS_PENDING_REVIEW)
                <div class="rounded-2xl border border-amber-200 bg-amber-50/70 p-4 text-xs text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                    <p class="font-bold">Temporary Hold Active</p>
                    <p class="mt-1">
                        Your table is held until <span class="font-semibold">{{ $reservation->hold_expires_at?->format('M j, g:i A') }}</span>.
                        Submit your MMQR deposit payment below so our staff can verify and confirm your reservation.
                    </p>
                </div>

                @if ((float) $reservation->deposit_amount > 0)
                    @php
                        $hasSubmittedProof = filled($reservation->payment_reference) || filled($reservation->payment_proof_path);
                    @endphp

                    @if ($hasSubmittedProof)
                        <div class="space-y-3 rounded-2xl border border-emerald-200/80 bg-emerald-50/70 p-4 text-xs dark:border-emerald-500/30 dark:bg-emerald-500/10">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-sm font-bold text-emerald-900 dark:text-emerald-200">Deposit Proof Submitted — Awaiting Staff Verification</p>
                                <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300">
                                    {{ number_format((float) $reservation->deposit_amount, 0) }} MMK
                                </span>
                            </div>
                            <p class="text-emerald-800 dark:text-emerald-300">
                                Thank you! Our staff is reviewing your deposit payment and will confirm your reservation shortly.
                            </p>
                            @if ($reservation->payment_reference)
                                <p class="text-stone-700 dark:text-stone-300">
                                    Submitted Transaction ID: <span class="font-mono font-semibold">{{ $reservation->payment_reference }}</span>
                                </p>
                            @endif
                            @if ($reservation->payment_proof_path)
                                <div>
                                    <a href="{{ asset('storage/' . ltrim($reservation->payment_proof_path, '/')) }}" target="_blank" rel="noopener" class="inline-block">
                                        <img src="{{ asset('storage/' . ltrim($reservation->payment_proof_path, '/')) }}" alt="Submitted Deposit Proof" class="max-h-36 rounded-xl border border-stone-200 object-contain dark:border-stone-700">
                                    </a>
                                </div>
                            @endif

                            <details class="pt-1">
                                <summary class="cursor-pointer font-semibold text-orange-700 hover:underline dark:text-orange-300">
                                    Need to update your transaction ID or screenshot?
                                </summary>
                                <form method="POST" action="{{ route('reservations.deposit', $reservation->access_token) }}" enctype="multipart/form-data" class="mt-3 space-y-3 rounded-xl border border-stone-200/80 bg-white/80 p-3.5 dark:border-stone-700 dark:bg-stone-900/70">
                                    @csrf
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <div>
                                            <label for="deposit-ref-edit" class="mb-1 block text-xs font-semibold text-stone-700 dark:text-stone-300">Transaction ID (Last 6 digits, numbers only) <span class="text-rose-500">*</span></label>
                                            <input
                                                id="deposit-ref-edit"
                                                name="payment_reference"
                                                type="text"
                                                inputmode="numeric"
                                                maxlength="6"
                                                pattern="[0-9]{6}"
                                                required
                                                oninput="this.value = (this.value || '').replace(/\D+/g, '').slice(0, 6)"
                                                value="{{ old('payment_reference', $reservation->payment_reference) }}"
                                                placeholder="e.g. 123456"
                                                class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm text-stone-900 outline-none focus:border-orange-400 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-100"
                                            >
                                        </div>
                                        <div>
                                            <label for="deposit-proof-edit" class="mb-1 block text-xs font-semibold text-stone-700 dark:text-stone-300">Payment Screenshot</label>
                                            <input
                                                id="deposit-proof-edit"
                                                name="payment_proof"
                                                type="file"
                                                accept="image/png,image/jpeg,image/webp"
                                                class="block w-full rounded-xl border border-stone-200 bg-white px-2.5 py-1.5 text-xs text-stone-700 file:mr-2 file:rounded-lg file:border-0 file:bg-orange-100 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-orange-700 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-300"
                                            >
                                        </div>
                                    </div>
                                    <button type="submit" class="inline-flex items-center rounded-xl bg-orange-500 px-4 py-2 text-xs font-semibold text-white transition hover:bg-orange-600">
                                        Update Deposit Proof
                                    </button>
                                </form>
                            </details>
                        </div>
                    @else
                        <form method="POST" action="{{ route('reservations.deposit', $reservation->access_token) }}" enctype="multipart/form-data" class="space-y-4 rounded-2xl border border-stone-200/80 bg-white/70 p-4 dark:border-stone-700 dark:bg-stone-800/60">
                            @csrf
                            <p class="text-sm font-bold text-stone-900 dark:text-white">Submit Deposit Payment ({{ number_format((float) $reservation->deposit_amount, 0) }} MMK)</p>

                            @if ($paymentQrUrl)
                                <div class="flex justify-center rounded-xl border border-stone-200 bg-white p-3 dark:border-stone-700">
                                    <img src="{{ $paymentQrUrl }}" alt="MMQR Payment Code" class="max-h-44 w-auto rounded-lg object-contain">
                                </div>
                            @endif

                            <x-payment-wallet-box />

                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="deposit-ref" class="mb-1 block text-xs font-semibold text-stone-700 dark:text-stone-300">
                                        Transaction ID (Last 6 digits, numbers only)
                                        <span class="text-rose-500">*</span>
                                    </label>
                                    <input
                                        id="deposit-ref"
                                        name="payment_reference"
                                        type="text"
                                        inputmode="numeric"
                                        maxlength="6"
                                        pattern="[0-9]{6}"
                                        required
                                        oninput="this.value = (this.value || '').replace(/\D+/g, '').slice(0, 6)"
                                        value="{{ old('payment_reference', $reservation->payment_reference) }}"
                                        placeholder="e.g. 123456"
                                        class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm text-stone-900 outline-none focus:border-orange-400 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-100"
                                    >
                                </div>
                                <div>
                                    <label for="deposit-proof" class="mb-1 block text-xs font-semibold text-stone-700 dark:text-stone-300">
                                        Payment Screenshot
                                        @if (! $reservation->payment_proof_path)
                                            <span class="text-rose-500">*</span>
                                        @endif
                                    </label>
                                    <input
                                        id="deposit-proof"
                                        name="payment_proof"
                                        type="file"
                                        accept="image/png,image/jpeg,image/webp"
                                        @required(! $reservation->payment_proof_path)
                                        class="block w-full rounded-xl border border-stone-200 bg-white px-2.5 py-1.5 text-xs text-stone-700 file:mr-2 file:rounded-lg file:border-0 file:bg-orange-100 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-orange-700 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-300"
                                    >
                                </div>
                            </div>

                            <button type="submit" class="inline-flex items-center rounded-xl bg-orange-500 px-4 py-2 text-xs font-semibold text-white transition hover:bg-orange-600">
                                Submit Deposit Proof
                            </button>
                        </form>
                    @endif
                @endif
            @endif

            @if ($reservation->status === \App\Models\Reservation::STATUS_CONFIRMED && $qrDataUri)
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50/60 p-5 text-center space-y-3 dark:border-emerald-500/30 dark:bg-emerald-500/10">
                    <p class="text-sm font-bold text-emerald-900 dark:text-emerald-200">Check-In Confirmation QR</p>
                    <p class="text-xs text-emerald-800 dark:text-emerald-300">
                        Show this QR code or your booking reference (<span class="font-bold">{{ $reservation->booking_reference }}</span>) to our host when you arrive.
                    </p>
                    <div class="inline-flex rounded-2xl border border-stone-200 bg-white p-3 shadow-sm">
                        <img src="{{ $qrDataUri }}" alt="Reservation Confirmation QR" class="h-52 w-52">
                    </div>
                </div>
            @endif

            @if ($reservation->status === \App\Models\Reservation::STATUS_SEATED && $reservation->session)
                <div class="rounded-2xl border border-orange-200 bg-orange-50/70 p-4 space-y-2 dark:border-orange-500/30 dark:bg-orange-500/10">
                    <p class="text-sm font-bold text-orange-900 dark:text-orange-200">You are Seated at {{ $reservation->tablesLabel() }}</p>
                    <p class="text-xs text-stone-700 dark:text-stone-200">
                        Table Session Code: <span class="font-mono text-sm font-bold">{{ $reservation->session->join_code }}</span>
                        @if ($reservation->tables->count() > 1)
                            <span class="text-stone-500 dark:text-stone-400">(Shared across all assigned tables)</span>
                        @endif
                    </p>
                    @if ($reservation->table)
                        <a href="{{ route('guest.menu', ['table' => $reservation->table->public_token, 'session_code' => $reservation->session->join_code]) }}"
                            class="inline-flex items-center rounded-xl bg-orange-500 px-4 py-2 text-xs font-semibold text-white transition hover:bg-orange-600">
                            Open Table Menu &amp; Order
                        </a>
                    @endif
                </div>
            @endif

            @if ($reservation->rejection_reason)
                <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-200">
                    <span class="font-bold">Reason:</span> {{ $reservation->rejection_reason }}
                </div>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-200 pt-4 text-xs dark:border-stone-700">
                <p class="text-stone-500 dark:text-stone-400">
                    {{ $cancellationPolicy }}
                </p>

                @if (in_array($reservation->status, [\App\Models\Reservation::STATUS_PENDING_REVIEW, \App\Models\Reservation::STATUS_CONFIRMED], true))
                    <form method="POST" action="{{ route('reservations.cancel', $reservation->access_token) }}" onsubmit="return confirm('Cancel this reservation?');">
                        @csrf
                        <button type="submit" class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2 font-semibold text-rose-700 transition hover:bg-rose-100 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300">
                            Cancel Reservation
                        </button>
                    </form>
                @endif
            </div>
            <p id="reservation-live-status" class="text-xs text-stone-500 dark:text-stone-400" aria-live="polite">Live updates reconnect automatically; reload if connection is unavailable.</p>
        </section>
    <script>
    (() => {
        try {
            const KEY = 'restomenu_recent_reservations';
            const entry = {
                reference: @json($reservation->booking_reference),
                url: @json(route('reservations.show', $reservation->access_token)),
                tables: @json($reservation->tablesLabel()),
                slot: @json($reservation->start_time->format('M j, Y · g:i A')),
                status: @json($reservation->status),
            };
            const existing = JSON.parse(window.localStorage.getItem(KEY) || '[]');
            const next = Array.isArray(existing) ? existing.filter((r) => r && r.reference !== entry.reference) : [];
            next.unshift(entry);
            window.localStorage.setItem(KEY, JSON.stringify(next.slice(0, 5)));
        } catch {}

        const indicator = document.getElementById('reservation-live-status');
        const reload = () => window.location.reload();
        if (!window.Echo) {
            if (indicator) indicator.textContent = 'Live updates unavailable. Reload this page to check the latest reservation status.';
            return;
        }
        window.Echo.channel(@json('reservation.'.$reservation->access_token))
            .listen('.reservation.updated', reload);
        const connection = window.Echo.connector?.pusher?.connection;
        connection?.bind('connected', () => {
            if (indicator) indicator.textContent = 'Live updates connected.';
            reload(); // recover anything missed while disconnected
        });
        connection?.bind('disconnected', () => {
            if (indicator) indicator.textContent = 'Live updates disconnected. Reload to check the latest status.';
        });
    })();
    </script>
    </main>
</x-menu-layout>
