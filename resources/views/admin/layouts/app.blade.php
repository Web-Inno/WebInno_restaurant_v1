<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Admin Panel')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="w-full min-h-screen bg-white text-slate-800">

    @if (request()->routeIs('admin.home'))
        {{-- Decorative background only on the admin home screen --}}
        <div aria-hidden="true" class="admin-home-bg pointer-events-none fixed inset-0 z-0"></div>
        <div aria-hidden="true" class="pointer-events-none fixed inset-x-0 bottom-0 z-0 h-[160px] overflow-hidden">
            <svg class="absolute inset-x-0 bottom-0 h-full w-full" viewBox="0 0 1440 160" preserveAspectRatio="none" fill="none">
                <path fill="rgba(139, 92, 246, 0.10)" d="M0 96c160-48 320-48 480 0s320 48 480 0 320-48 480 0v64H0Z" />
                <path fill="rgba(59, 130, 246, 0.08)" d="M0 116c120-32 240-32 360 0s240 32 360 0 240-32 360 0 240 32 360 0v44H0Z" />
                <path fill="rgba(249, 115, 22, 0.07)" d="M0 132c180-28 360-28 540 0s360 28 540 0 240-20 360 0v28H0Z" />
            </svg>
        </div>
    @endif

    <!-- Main application container -->
    <div class="relative z-10 flex w-full min-h-screen">
        <div class="flex flex-col w-full min-h-screen overflow-hidden lg:flex-row {{ request()->routeIs('admin.home') ? 'bg-transparent' : 'bg-white' }}">
            @unless (request()->routeIs('admin.home'))
                <!-- Mobile sidebar overlay -->
                <button id="sidebar-overlay" type="button"
                    class="fixed inset-0 z-40 hidden cursor-default bg-black/40 backdrop-blur-[1px] lg:hidden"
                    aria-label="Close navigation menu" tabindex="-1">
                </button>

                <!-- Sidebar -->
                <aside id="admin-sidebar"
                class="fixed inset-y-0 left-0 z-50 flex h-screen w-[250px] -translate-x-full flex-col overflow-hidden bg-[#0645f5] text-white shadow-2xl transition-transform duration-300 ease-in-out lg:w-[192px] lg:translate-x-0 lg:shadow-none"
                aria-label="Admin navigation">

                <!-- Sidebar logo and mobile close button -->
                <div class="flex items-center justify-between px-8 pb-8 pt-9">
                    <a href="{{ route('home') }}"
                        title="Back to client site"
                        class="text-[21px] font-semibold tracking-tight text-white transition hover:text-blue-100 focus:outline-none focus:ring-2 focus:ring-white/70 rounded-lg">
                        RestoMenu
                    </a>

                    <button id="sidebar-close" type="button"
                        class="p-2 text-white transition rounded-lg hover:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-white/70 lg:hidden"
                        aria-label="Close sidebar">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Sidebar navigation -->
                <nav class="flex min-h-0 flex-1 flex-col gap-2 overflow-y-auto px-3 pb-5 lg:gap-3 lg:px-4">

                    <!-- Dashboard -->
                    <a href="{{ route('admin.dashboard') }}"
                        class="flex min-h-[46px] items-center gap-4 rounded-full px-5 py-3 transition focus:outline-none focus:ring-2 focus:ring-white/70 {{ request()->routeIs('admin.dashboard') ? 'bg-white text-blue-700 shadow-sm' : 'text-white hover:bg-blue-600' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            stroke-width="1.7" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 19V5m0 14h16" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="m7 15 4-4 3 2 5-6" />
                            <circle cx="7" cy="15" r=".8" fill="currentColor" stroke="none" />
                            <circle cx="11" cy="11" r=".8" fill="currentColor" stroke="none" />
                            <circle cx="14" cy="13" r=".8" fill="currentColor" stroke="none" />
                            <circle cx="19" cy="7" r=".8" fill="currentColor" stroke="none" />
                        </svg>
                        <span class="whitespace-nowrap text-[15px]">Dashboard</span>
                    </a>

                    <!-- Orders -->
                    <a href="{{ route('admin.orders') }}"
                        class="flex min-h-[46px] items-center gap-4 rounded-full px-5 py-3 transition focus:outline-none focus:ring-2 focus:ring-white/70 {{ request()->routeIs('admin.orders*') ? 'bg-white text-blue-700 shadow-sm' : 'text-white hover:bg-blue-600' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            stroke-width="1.6" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M3 3h2l2.4 12.2a2 2 0 002 1.6h9.9a2 2 0 002-1.6L23 8H6" />
                            <circle cx="10" cy="21" r="1" />
                            <circle cx="19" cy="21" r="1" />
                        </svg>
                        <span class="whitespace-nowrap text-[15px]">Order</span>
                    </a>

                    <a href="{{ route('admin.menus') }}"
                        class="flex min-h-[46px] items-center gap-4 rounded-full px-5 py-3 transition focus:outline-none focus:ring-2 focus:ring-white/70 {{ request()->routeIs('admin.menus*') ? 'bg-white text-blue-700 shadow-sm' : 'text-white hover:bg-blue-600' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            stroke-width="1.7" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M4 12a8 8 0 1016 0H4z" />
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M4 12a8 8 0 0116 0M12 4v8m-5-6 2 6m8-6-2 6" />
                        </svg>
                        <span class="whitespace-nowrap text-[15px]">Menu</span>
                    </a>

                    <a href="{{ route('admin.categories') }}"
                        class="flex min-h-[46px] items-center gap-4 rounded-full px-5 py-3 transition focus:outline-none focus:ring-2 focus:ring-white/70 {{ request()->routeIs('admin.categories*') ? 'bg-white text-blue-700 shadow-sm' : 'text-white hover:bg-blue-600' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            stroke-width="1.7" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h10" />
                        </svg>
                        <span class="whitespace-nowrap text-[15px]">Categories</span>
                    </a>

                    <a href="{{ route('admin.tables') }}"
                        class="flex min-h-[46px] items-center gap-4 rounded-full px-5 py-3 transition focus:outline-none focus:ring-2 focus:ring-white/70 {{ request()->routeIs('admin.tables*') ? 'bg-white text-blue-700 shadow-sm' : 'text-white hover:bg-blue-600' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            stroke-width="1.7" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 8h18M5 8v11h14V8" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 8V5h8v3M8 12h8M8 15h5" />
                        </svg>
                        <span class="whitespace-nowrap text-[15px]">Table</span>
                    </a>

                    <a href="{{ route('admin.users') }}"
                        class="flex min-h-[46px] items-center gap-4 rounded-full px-5 py-3 transition focus:outline-none focus:ring-2 focus:ring-white/70 {{ request()->routeIs('admin.users*') ? 'bg-white text-blue-700 shadow-sm' : 'text-white hover:bg-blue-600' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            stroke-width="1.7" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v6m3-3h-6M13 7a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0" />
                        </svg>
                        <span class="whitespace-nowrap text-[15px]">Users</span>
                    </a>
                </nav>

                <a href="{{ route('admin.home') }}"
                    class="mx-3 mb-5 mt-auto flex min-h-[46px] items-center gap-4 rounded-full px-5 py-3 transition focus:outline-none focus:ring-2 focus:ring-white/70 {{ request()->routeIs('admin.home') ? 'bg-white text-blue-700 shadow-sm' : 'text-white hover:bg-blue-600' }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                        stroke-width="1.7" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m3 10 9-7 9 7" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 9v12h14V9M9 21v-7h6v7" />
                    </svg>
                    <span class="whitespace-nowrap text-[15px]">Home</span>
                </a>
                </aside>
            @endunless

            <!-- Main content -->
            <main class="flex min-w-0 flex-1 flex-col {{ request()->routeIs('admin.home') ? '' : 'lg:ml-[192px]' }}">

                <!-- Top navbar -->
                <header
                    class="relative flex items-center justify-between gap-3 px-4 py-5 border-b border-slate-100 sm:px-8 lg:border-none lg:px-8 lg:pt-8">

                    <!-- Hamburger and page heading -->
                    <div class="flex items-center min-w-0 gap-3 {{ request()->routeIs('admin.home') ? 'absolute left-1/2 top-1/2 w-max -translate-x-1/2 -translate-y-1/2 justify-center text-center' : '' }}">
                        @unless (request()->routeIs('admin.home'))
                            <button id="sidebar-toggle" type="button"
                                class="flex items-center justify-center text-gray-700 transition rounded-lg h-9 w-9 shrink-0 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-blue-500 lg:hidden"
                                aria-label="Open sidebar" aria-expanded="false" aria-controls="admin-sidebar">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                    aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M4 6h16M4 12h16M4 18h16" />
                                </svg>
                            </button>
                        @endunless

                        <div class="min-w-0">
                            <h1 class="{{ request()->routeIs('admin.home') ? 'font-display text-2xl font-semibold tracking-[0.04em] text-slate-800 sm:text-3xl' : 'text-xl font-bold truncate text-slate-800 sm:text-2xl' }}">
                                @yield('page-title', 'Dashboard')
                            </h1>
                            @php($pageSubtitle = trim($__env->yieldContent('page-subtitle', request()->routeIs('admin.home') ? '' : 'Welcome back')))
                            @if ($pageSubtitle !== '')
                                <p class="mt-1 truncate text-xs text-slate-500 sm:text-sm">
                                    {{ $pageSubtitle }}
                                </p>
                            @endif
                        </div>
                    </div>

                    <!-- Navbar actions -->
                    <div class="ml-auto flex shrink-0 items-center gap-4">
                        <a href="{{ route('profile.edit') }}"
                            class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-600 transition hover:text-blue-600 sm:text-sm">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.25a7.5 7.5 0 0115 0" />
                            </svg>
                            <span>{{ Auth::user()?->name ?? 'Profile' }}</span>
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="ml-1">
                            @csrf
                            <button type="submit"
                                class="text-xs font-medium text-red-500 transition hover:text-red-700 sm:text-sm">
                                Logout
                            </button>
                        </form>
                    </div>
                </header>

                <!-- Dynamic page content -->
                <section class="flex-1 min-w-0 px-4 pt-5 pb-8 sm:px-8">
                    @yield('content')
                </section>
            </main>
        </div>
    </div>

    <!-- Hamburger menu behavior -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('admin-sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            const toggleButton = document.getElementById('sidebar-toggle');
            const closeButton = document.getElementById('sidebar-close');

            // Stop safely if the required elements are missing.
            if (!sidebar || !overlay || !toggleButton || !closeButton) {
                return;
            }

            function openSidebar() {
                sidebar.classList.remove('-translate-x-full');
                overlay.classList.remove('hidden');
                toggleButton.setAttribute('aria-expanded', 'true');
                document.body.classList.add('overflow-hidden');
            }

            function closeSidebar() {
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('hidden');
                toggleButton.setAttribute('aria-expanded', 'false');
                document.body.classList.remove('overflow-hidden');
            }

            // Open the sidebar with the hamburger button.
            toggleButton.addEventListener('click', openSidebar);

            // Close the sidebar with the close button or backdrop.
            closeButton.addEventListener('click', closeSidebar);
            overlay.addEventListener('click', closeSidebar);

            // Close after choosing a navigation link on mobile/tablet.
            sidebar.querySelectorAll('a').forEach(function(link) {
                link.addEventListener('click', function() {
                    if (window.innerWidth < 1024) {
                        closeSidebar();
                    }
                });
            });

            // Close the sidebar with the Escape key.
            document.addEventListener('keydown', function(event) {
                if (event.key === 'Escape') {
                    closeSidebar();
                }
            });

            // Reset mobile drawer state when resizing to desktop.
            window.addEventListener('resize', function() {
                if (window.innerWidth >= 1024) {
                    closeSidebar();
                }
            });
        });
    </script>

</body>

</html>
