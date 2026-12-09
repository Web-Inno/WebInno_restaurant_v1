<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Print QR Code · Table {{ $table->name }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-100 text-stone-900 antialiased print:bg-white">
    <div class="mx-auto max-w-xl px-4 py-8 print:max-w-none print:p-0">
        {{-- Top Actions (hidden when printing) --}}
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3 print:hidden">
            <a
                href="{{ route('admin.tables') }}"
                class="inline-flex items-center gap-1.5 rounded-xl border border-stone-300 bg-white px-4 py-2 text-sm font-medium text-stone-700 transition hover:bg-stone-50"
            >
                &larr; Back to Tables
            </a>

            <div class="flex items-center gap-2">
                <a
                    href="{{ route('tables.qr', $table->public_token) }}"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-stone-300 bg-white px-4 py-2 text-sm font-medium text-stone-700 transition hover:bg-stone-50"
                >
                    Download PNG
                </a>
                <button
                    type="button"
                    onclick="window.print()"
                    class="inline-flex items-center gap-2 rounded-xl bg-orange-500 px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500"
                >
                    Print QR Code
                </button>
            </div>
        </div>

        {{-- Printable Table Tent Card --}}
        <main class="rounded-3xl border border-stone-200 bg-white p-8 text-center shadow-sm print:border-2 print:border-stone-300 print:shadow-none">
            <div class="inline-flex items-center gap-2 rounded-full bg-orange-50 px-4 py-1.5 text-sm font-bold text-orange-600">
                RestoMenu
            </div>

            <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-stone-900">
                Table {{ $table->name }}
            </h1>
            <p class="mt-1 text-sm text-stone-500">
                Seats {{ $table->capacity }} {{ $table->capacity === 1 ? 'guest' : 'guests' }}
            </p>

            <div class="mx-auto my-6 inline-block rounded-2xl border border-stone-200 bg-white p-4">
                <img
                    src="{{ asset('storage/' . $table->qr_code_path) }}"
                    alt="QR code for Table {{ $table->name }}"
                    class="h-64 w-64 object-contain"
                />
            </div>

            <p class="text-base font-semibold text-stone-800">
                Scan to view menu &amp; order
            </p>
            <p class="mt-1 break-all text-xs text-stone-400">
                {{ $table->menu_url }}
            </p>
        </main>
    </div>
</body>
</html>
