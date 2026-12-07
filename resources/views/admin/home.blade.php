@extends('admin.layouts.app')

@section('title', 'Admin Home')
@section('page-title', 'Admin Panel')

@section('content')
    <div class="flex min-h-[60vh] flex-col items-center justify-center">
        <p class="mb-8 text-center font-display text-3xl font-semibold tracking-[0.03em] text-slate-800 sm:text-4xl">
            Choose an area to manage
        </p>

        <nav aria-label="Admin sections" class="grid w-full max-w-4xl grid-cols-1 gap-5 sm:grid-cols-2">
            <a href="{{ route('admin.dashboard') }}"
                class="group relative isolate flex min-h-[180px] flex-col justify-start overflow-hidden rounded-2xl border border-violet-100 bg-gradient-to-br from-white via-white to-violet-50 px-6 pb-6 pt-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-violet-400">
                <span class="relative z-10 flex flex-col items-start">
                    <span class="rounded-full bg-violet-100 px-3 py-1 text-xs font-medium text-violet-700">Overview</span>
                    <span class="mt-3 text-2xl font-semibold tracking-tight text-slate-900">Dashboard</span>
                    <span class="mt-1 text-sm text-slate-600">View order and menu analytics</span>
                </span>
                <svg class="pointer-events-none absolute inset-x-0 bottom-0 h-9 w-full text-violet-100" viewBox="0 0 400 36" preserveAspectRatio="none" aria-hidden="true">
                    <path fill="currentColor" d="M0 18c50-14 100-14 150 0s100 14 150 0 70-10 100-2v20H0Z" />
                </svg>
                <svg class="pointer-events-none absolute inset-x-0 bottom-0 h-6 w-full text-violet-200/70" viewBox="0 0 400 36" preserveAspectRatio="none" aria-hidden="true">
                    <path fill="currentColor" d="M0 26c55-16 95-16 150 0s95 16 150 0 70-8 100 0v10H0Z" />
                </svg>
                <svg class="pointer-events-none absolute bottom-4 right-4 h-28 w-28 translate-x-4 scale-90 text-violet-300/70 opacity-0 transition-all duration-300 group-hover:translate-x-0 group-hover:scale-100 group-hover:opacity-100 group-focus-visible:translate-x-0 group-focus-visible:scale-100 group-focus-visible:opacity-100" viewBox="0 0 100 100" fill="none" stroke="currentColor" stroke-width="8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M15 18v66h72" />
                    <path d="m26 68 17-18 16 7 24-31" />
                    <path d="M69 26h14v14" />
                </svg>
            </a>

            <a href="{{ route('admin.menus') }}"
                class="group relative isolate flex min-h-[180px] flex-col justify-start overflow-hidden rounded-2xl border border-emerald-100 bg-gradient-to-br from-white via-white to-emerald-50 px-6 pb-6 pt-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-emerald-400">
                <span class="relative z-10 flex flex-col items-start">
                    <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-medium text-emerald-700">Catalog</span>
                    <span class="mt-3 text-2xl font-semibold tracking-tight text-slate-900">Menu</span>
                    <span class="mt-1 text-sm text-slate-600">Manage menu items</span>
                </span>
                <svg class="pointer-events-none absolute inset-x-0 bottom-0 h-9 w-full text-emerald-100" viewBox="0 0 400 36" preserveAspectRatio="none" aria-hidden="true">
                    <path fill="currentColor" d="M0 18c50-14 100-14 150 0s100 14 150 0 70-10 100-2v20H0Z" />
                </svg>
                <svg class="pointer-events-none absolute inset-x-0 bottom-0 h-6 w-full text-emerald-200/70" viewBox="0 0 400 36" preserveAspectRatio="none" aria-hidden="true">
                    <path fill="currentColor" d="M0 26c55-16 95-16 150 0s95 16 150 0 70-8 100 0v10H0Z" />
                </svg>
                <svg class="pointer-events-none absolute bottom-2 right-3 h-32 w-32 translate-x-4 scale-90 text-emerald-300/70 opacity-0 transition-all duration-300 group-hover:translate-x-0 group-hover:scale-100 group-hover:opacity-100 group-focus-visible:translate-x-0 group-focus-visible:scale-100 group-focus-visible:opacity-100" viewBox="0 0 100 100" fill="none" stroke="currentColor" stroke-width="7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M17 58h66M23 58a27 27 0 0154 0M50 31V21m-7 0h14M11 68h78" />
                </svg>
            </a>

            <a href="{{ route('admin.tables') }}"
                class="group relative isolate flex min-h-[180px] flex-col justify-start overflow-hidden rounded-2xl border border-orange-100 bg-gradient-to-br from-white via-white to-orange-50 px-6 pb-6 pt-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-orange-400">
                <span class="relative z-10 flex flex-col items-start">
                    <span class="rounded-full bg-orange-100 px-3 py-1 text-xs font-medium text-orange-700">Restaurant</span>
                    <span class="mt-3 text-2xl font-semibold tracking-tight text-slate-900">Table</span>
                    <span class="mt-1 text-sm text-slate-600">Manage tables and QR codes</span>
                </span>
                <svg class="pointer-events-none absolute inset-x-0 bottom-0 h-9 w-full text-orange-100" viewBox="0 0 400 36" preserveAspectRatio="none" aria-hidden="true">
                    <path fill="currentColor" d="M0 18c50-14 100-14 150 0s100 14 150 0 70-10 100-2v20H0Z" />
                </svg>
                <svg class="pointer-events-none absolute inset-x-0 bottom-0 h-6 w-full text-orange-200/70" viewBox="0 0 400 36" preserveAspectRatio="none" aria-hidden="true">
                    <path fill="currentColor" d="M0 26c55-16 95-16 150 0s95 16 150 0 70-8 100 0v10H0Z" />
                </svg>
                <svg class="pointer-events-none absolute bottom-2 right-3 h-32 w-32 translate-x-4 scale-90 text-orange-300/70 opacity-0 transition-all duration-300 group-hover:translate-x-0 group-hover:scale-100 group-hover:opacity-100 group-focus-visible:translate-x-0 group-focus-visible:scale-100 group-focus-visible:opacity-100" viewBox="0 0 100 100" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M28 42h44" />
                    <path d="M38 42v40M62 42v40" />
                    <ellipse cx="50" cy="39" rx="7" ry="2.5" />
                    <path d="M14 34v24M14 58h16M18 58v18M27 58v18" />
                    <path d="M86 34v24M86 58H70M82 58v18M73 58v18" />
                </svg>
            </a>

            <a href="{{ route('admin.orders') }}"
                class="group relative isolate flex min-h-[180px] flex-col justify-start overflow-hidden rounded-2xl border border-blue-100 bg-gradient-to-br from-white via-white to-blue-50 px-6 pb-6 pt-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-blue-400">
                <span class="relative z-10 flex flex-col items-start">
                    <span class="rounded-full bg-blue-100 px-3 py-1 text-xs font-medium text-blue-700">Service</span>
                    <span class="mt-3 text-2xl font-semibold tracking-tight text-slate-900">Order</span>
                    <span class="mt-1 text-sm text-slate-600">Review and manage orders</span>
                </span>
                <svg class="pointer-events-none absolute inset-x-0 bottom-0 h-9 w-full text-blue-100" viewBox="0 0 400 36" preserveAspectRatio="none" aria-hidden="true">
                    <path fill="currentColor" d="M0 18c50-14 100-14 150 0s100 14 150 0 70-10 100-2v20H0Z" />
                </svg>
                <svg class="pointer-events-none absolute inset-x-0 bottom-0 h-6 w-full text-blue-200/70" viewBox="0 0 400 36" preserveAspectRatio="none" aria-hidden="true">
                    <path fill="currentColor" d="M0 26c55-16 95-16 150 0s95 16 150 0 70-8 100 0v10H0Z" />
                </svg>
                <svg class="pointer-events-none absolute bottom-2 right-3 h-32 w-32 translate-x-4 scale-90 text-blue-300/70 opacity-0 transition-all duration-300 group-hover:translate-x-0 group-hover:scale-100 group-hover:opacity-100 group-focus-visible:translate-x-0 group-focus-visible:scale-100 group-focus-visible:opacity-100" viewBox="0 0 100 100" fill="none" stroke="currentColor" stroke-width="6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M26 17h39l15 15v49H26zM65 17v17h15M38 48h28M38 60h28M38 72h17" />
                    <circle cx="77" cy="75" r="13" fill="currentColor" stroke="white" stroke-width="3" />
                    <path d="m71 75 4 4 8-9" stroke="white" stroke-width="3" />
                </svg>
            </a>
        </nav>
    </div>
@endsection
