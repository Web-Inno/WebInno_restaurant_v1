<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Admin Panel')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="w-full min-h-screen bg-white text-slate-800">


    <!-- Main application container -->
    <div class="relative flex w-full min-h-screen">
        <div class="flex flex-col w-full min-h-screen overflow-hidden bg-white lg:flex-row">
            <!-- Mobile sidebar overlay -->
            <button id="sidebar-overlay" type="button"
                class="fixed inset-0 z-40 hidden cursor-default bg-black/40 backdrop-blur-[1px] lg:hidden"
                aria-label="Close navigation menu" tabindex="-1">
            </button>

            <!-- Sidebar -->
            <aside id="admin-sidebar"
                class="fixed inset-y-0 left-0 z-50 flex h-screen w-[250px] -translate-x-full flex-col bg-[#0645f5] text-white shadow-2xl transition-transform duration-300 ease-in-out lg:static lg:h-auto lg:min-h-screen lg:w-[192px] lg:shrink-0 lg:translate-x-0 lg:shadow-none"
                aria-label="Admin navigation">

                <!-- Sidebar logo and mobile close button -->
                <div class="flex items-center justify-between px-8 pb-8 pt-9">
                    <span class="text-[21px] font-semibold tracking-tight">eProduct</span>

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
                <nav class="flex flex-col flex-1 gap-2 px-3 pb-5 overflow-y-auto lg:gap-3 lg:px-4">

                    <!-- Dashboard -->
                    <a href="{{ route('admin.dashboard') }}"
                        class="flex min-h-[46px] items-center gap-4 rounded-full px-5 py-3 transition focus:outline-none focus:ring-2 focus:ring-white/70 {{ request()->routeIs('admin.dashboard') ? 'bg-white text-blue-700 shadow-sm' : 'text-white hover:bg-blue-600' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            stroke-width="1.5" aria-hidden="true">
                            <rect x="3" y="3" width="7" height="7" rx="1" />
                            <rect x="14" y="3" width="7" height="7" rx="1" />
                            <rect x="3" y="14" width="7" height="7" rx="1" />
                            <rect x="14" y="14" width="7" height="7" rx="1" />
                        </svg>
                        <span class="whitespace-nowrap text-[15px]">Dashboard</span>
                    </a>

                    <!-- Orders -->
                    <a href="{{ route('admin.orders') }}"
                        class="flex min-h-[46px] items-center gap-4 rounded-full px-5 py-3 transition focus:outline-none focus:ring-2 focus:ring-white/70 {{ request()->routeIs('admin.orders') ? 'bg-white text-blue-700 shadow-sm' : 'text-white hover:bg-blue-600' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            stroke-width="1.6" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M3 3h2l2.4 12.2a2 2 0 002 1.6h9.9a2 2 0 002-1.6L23 8H6" />
                            <circle cx="10" cy="21" r="1" />
                            <circle cx="19" cy="21" r="1" />
                        </svg>
                        <span class="whitespace-nowrap text-[15px]">Order</span>
                    </a>

                    <!-- Statistic -->
                    <a href="#"
                        class="flex min-h-[46px] items-center gap-4 rounded-full px-5 py-3 text-white transition hover:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-white/70">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            stroke-width="1.5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 3v9h9M20.5 14a9 9 0 11-9.5-11" />
                        </svg>
                        <span class="whitespace-nowrap text-[15px]">Statistic</span>
                    </a>

                    <!-- Products -->
                    <a href="#"
                        class="flex min-h-[46px] items-center gap-4 rounded-full px-5 py-3 text-white transition hover:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-white/70">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            stroke-width="1.5" aria-hidden="true">
                            <path stroke-linejoin="round" d="M12 2 3 7l9 5 9-5-9-5z" />
                            <path stroke-linejoin="round" d="M3 7v10l9 5 9-5V7M12 12v10" />
                        </svg>
                        <span class="whitespace-nowrap text-[15px]">Product</span>
                    </a>

                    <!-- Stock -->
                    <a href="#"
                        class="flex min-h-[46px] items-center gap-4 rounded-full px-5 py-3 text-white transition hover:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-white/70">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 19l4-4 2 2 7-8" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 9h3v3" />
                        </svg>
                        <span class="whitespace-nowrap text-[15px]">Stock</span>
                    </a>

                    <!-- Offers -->
                    <a href="#"
                        class="flex min-h-[46px] items-center gap-4 rounded-full px-5 py-3 text-white transition hover:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-white/70">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            stroke-width="1.8" aria-hidden="true">
                            <path stroke-linejoin="round" d="M20 13L11 22l-9-9V4h9l9 9z" />
                            <circle cx="7" cy="7" r="1.5" />
                        </svg>
                        <span class="whitespace-nowrap text-[15px]">Offer</span>
                    </a>
                </nav>

                <!-- Social links -->
                <div class="mt-auto flex gap-3 px-7 py-8 text-[9px] text-blue-100">
                    <a href="#" class="underline">Facebook</a>
                    <a href="#" class="underline">Twitter</a>
                    <a href="#" class="underline">Google</a>
                </div>
            </aside>

            <!-- Main content -->
            <main class="flex flex-col flex-1 min-w-0">

                <!-- Top navbar -->
                <header
                    class="flex items-center justify-between gap-3 px-4 py-5 border-b border-slate-100 sm:px-8 lg:border-none lg:px-8 lg:pt-8">

                    <!-- Hamburger and page heading -->
                    <div class="flex items-center min-w-0 gap-3">
                        <button id="sidebar-toggle" type="button"
                            class="flex items-center justify-center text-gray-700 transition rounded-lg h-9 w-9 shrink-0 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-blue-500 lg:hidden"
                            aria-label="Open sidebar" aria-expanded="false" aria-controls="admin-sidebar">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </button>

                        <div class="min-w-0">
                            <h1 class="text-xl font-bold truncate text-slate-800 sm:text-2xl">
                                @yield('page-title', 'Dashboard')
                            </h1>
                            <p class="mt-1 text-xs truncate text-slate-500 sm:text-sm">
                                @yield('page-subtitle', 'Welcome back')
                            </p>
                        </div>
                    </div>

                    <!-- Navbar actions -->
                    <div class="flex shrink-0 items-center gap-1.5 sm:gap-3">

                        <!-- Notifications -->
                        <button type="button"
                            class="relative flex items-center justify-center transition h-9 w-9 rounded-xl bg-slate-50 text-slate-700 hover:bg-slate-100"
                            aria-label="Notifications">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M18 8a6 6 0 00-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9" />
                                <path stroke-linecap="round" stroke-width="1.8" d="M10 21h4" />
                            </svg>
                            <span class="absolute w-2 h-2 bg-red-500 rounded-full right-2 top-2"></span>
                        </button>

                        <!-- Search (visual only for now) -->
                        <button type="button"
                            class="items-center justify-center hidden transition h-9 w-9 rounded-xl bg-slate-50 text-slate-700 hover:bg-slate-100 sm:flex"
                            aria-label="Search">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                aria-hidden="true">
                                <circle cx="11" cy="11" r="7" stroke-width="1.8" />
                                <path stroke-linecap="round" stroke-width="1.8" d="m20 20-4-4" />
                            </svg>
                        </button>

                        <!-- User profile -->
                        <div class="flex items-center gap-2 pl-1">
                            <div class="flex items-center justify-center text-sm font-bold text-blue-700 bg-blue-100 rounded-full h-9 w-9"
                                aria-label="User profile">
                                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                            </div>
                            <svg class="hidden w-4 h-4 text-slate-500 sm:block" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="m6 9 6 6 6-6" />
                            </svg>
                        </div>

                        <!-- Logout -->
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
