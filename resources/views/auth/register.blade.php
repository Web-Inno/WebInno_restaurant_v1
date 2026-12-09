<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Account | RestoMenu</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-white text-slate-900 rm-page-enter">

    <main class="grid w-full min-h-screen lg:h-screen lg:min-h-0 lg:grid-cols-2 lg:overflow-hidden">

        <!-- LEFT: REGISTER FORM -->
        <section
            class="relative flex flex-col min-h-screen px-6 py-6 bg-white sm:px-12 lg:h-screen lg:min-h-0 lg:overflow-y-auto lg:px-14 xl:px-20">

            <!-- HEADER -->
            <header class="flex items-center justify-between">

                <a href="/" class="flex items-center gap-2.5">

                    <div class="flex items-center justify-center bg-blue-500 rounded-full h-9 w-9">

                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M4 3v7a3 3 0 003 3h2a3 3 0 003-3V3M8 3v18M16 3v18M16 3c4 3 4 6 4 9h-4" />
                        </svg>

                    </div>

                    <span class="text-lg font-bold tracking-tight">
                        RestoMenu<span class="text-blue-500">.</span>
                    </span>

                </a>

                <nav class="flex items-center gap-6 text-sm">

                    <a href="/" class="transition text-slate-400 hover:text-blue-500">
                        Home
                    </a>

                    @if (Route::has('login'))
                        <a href="{{ route('login') }}" data-page-transition
                            class="font-medium transition text-slate-600 hover:text-blue-500">
                            Login
                        </a>
                    @endif

                </nav>

            </header>


            <!-- REGISTER CONTENT -->
            <div class="flex flex-col justify-center flex-1 w-full max-w-md py-6 mx-auto lg:py-3">

                <!-- HEADING -->
                <div class="mb-6">

                    <p class="mb-3 text-xs font-semibold tracking-widest uppercase text-slate-400">
                        Start for free
                    </p>

                    <h1 class="text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">
                        Create new account<span class="text-blue-500">.</span>
                    </h1>

                    <p class="mt-3 text-sm text-slate-400">

                        Return to
                        <a href="{{ route('admin.home') }}" data-page-transition
                            class="font-semibold text-blue-500 hover:text-blue-700">
                            Admin Home
                        </a>

                    </p>

                </div>

                @if (session('status'))
                    <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700" role="status">
                        {{ session('status') }}
                    </div>
                @endif


                <!-- REGISTER FORM -->
                <form method="POST" action="{{ route('register') }}">

                    @csrf


                    <!-- NAME -->
                    <div class="mb-3">

                        <label for="name" class="block mb-2 text-xs font-semibold text-slate-600">
                            Full Name
                        </label>

                        <input id="name" type="text" name="name" value="{{ old('name') }}" required
                            autofocus autocomplete="name" placeholder="Enter your full name"
                            class="w-full rounded-xl border border-transparent
                               bg-[#f3f6fa] px-4 py-3 text-sm text-slate-800
                               outline-none transition placeholder:text-slate-400
                               focus:border-blue-400 focus:bg-white
                               focus:ring-4 focus:ring-blue-100
                               @error('name') border-red-400 @enderror">

                        @error('name')
                            <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>
                        @enderror

                    </div>


                    <!-- EMAIL -->
                    <div class="mb-3">

                        <label for="email" class="block mb-2 text-xs font-semibold text-slate-600">
                            Email Address
                        </label>

                        <input id="email" type="email" name="email" value="{{ old('email') }}" required
                            autocomplete="username" placeholder="Enter your email address"
                            class="w-full rounded-xl border border-transparent
                               bg-[#f3f6fa] px-4 py-3 text-sm text-slate-800
                               outline-none transition placeholder:text-slate-400
                               focus:border-blue-400 focus:bg-white
                               focus:ring-4 focus:ring-blue-100
                               @error('email') border-red-400 @enderror">

                        @error('email')
                            <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>
                        @enderror

                    </div>


                    <!-- ROLE -->
                    <div class="mb-3">
                        <label for="role" class="block mb-2 text-xs font-semibold text-slate-600">
                            Account Role
                        </label>
                        <select id="role" name="role"
                            class="w-full rounded-xl border border-transparent bg-[#f3f6fa] px-4 py-3 text-sm text-slate-800 outline-none transition focus:border-blue-400 focus:bg-white focus:ring-4 focus:ring-blue-100 @error('role') border-red-400 @enderror">
                            <option value="user" @selected(old('role', 'user') === 'user')>Staff / User</option>
                            <option value="admin" @selected(old('role') === 'admin')>Admin</option>
                        </select>
                        @error('role')
                            <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- PASSWORD -->
                    <div class="mb-3">

                        <label for="password" class="block mb-2 text-xs font-semibold text-slate-600">
                            Password
                        </label>

                        <div class="relative">

                            <input id="password" type="password" name="password" required autocomplete="new-password"
                                placeholder="Create a password"
                                class="w-full rounded-xl border border-transparent
                                   bg-[#f3f6fa] px-4 py-3 pr-12 text-sm
                                   text-slate-800 outline-none transition
                                   placeholder:text-slate-400
                                   focus:border-blue-400 focus:bg-white
                                   focus:ring-4 focus:ring-blue-100
                                   @error('password') border-red-400 @enderror">

                            <button type="button" data-password-toggle="password" aria-label="Show password"
                                aria-pressed="false"
                                class="absolute inset-y-0 right-0 flex items-center px-4 text-slate-400 hover:text-blue-500">

                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                    stroke-width="1.7">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>

                            </button>

                        </div>

                        @error('password')
                            <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>
                        @enderror

                    </div>


                    <!-- CONFIRM PASSWORD -->
                    <div class="mb-5">

                        <label for="password_confirmation" class="block mb-2 text-xs font-semibold text-slate-600">
                            Confirm Password
                        </label>

                        <div class="relative">

                            <input id="password_confirmation" type="password" name="password_confirmation" required
                                autocomplete="new-password" placeholder="Confirm your password"
                                class="w-full rounded-xl border border-transparent
                                   bg-[#f3f6fa] px-4 py-3 pr-12 text-sm
                                   text-slate-800 outline-none transition
                                   placeholder:text-slate-400
                                   focus:border-blue-400 focus:bg-white
                                   focus:ring-4 focus:ring-blue-100
                                   @error('password') border-red-400 @enderror">

                            <button type="button" data-password-toggle="password_confirmation"
                                aria-label="Show confirm password" aria-pressed="false"
                                class="absolute inset-y-0 right-0 flex items-center px-4 text-slate-400 hover:text-blue-500">

                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                    stroke-width="1.7">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>

                            </button>

                        </div>

                        @error('password')
                            <p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>
                        @enderror

                    </div>


                    <!-- CREATE ACCOUNT BUTTON -->
                    <button type="submit"
                        class="group flex w-full items-center justify-center gap-2
                           rounded-xl bg-[#258ee9] px-5 py-3.5
                           text-sm font-semibold text-white
                           shadow-sm shadow-blue-200 transition duration-200
                           hover:bg-blue-600 active:scale-[0.99]">

                        Create Account

                        <svg class="w-4 h-4 transition group-hover:translate-x-1" fill="none"
                            stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6" />
                        </svg>

                    </button>

                </form>


                <!-- LOGIN LINK -->
                @if (Route::has('login'))
                    <p class="mt-5 text-xs text-center text-slate-400">

                        Already have an account?

                        <a href="{{ route('login') }}" data-page-transition
                            class="font-semibold text-blue-500 hover:text-blue-700">
                            Log in
                        </a>

                    </p>
                @endif

            </div>


            <!-- FOOTER -->
            <footer class="pt-3 mt-auto">

                <p class="text-center text-[11px] text-slate-400 lg:text-left">
                    © {{ date('Y') }} RestoMenu. All rights reserved.
                </p>

            </footer>

        </section>



        <!-- RIGHT: IMAGE SPACE -->
        <section class="relative hidden overflow-hidden bg-[#edf4f5] lg:block">
            <img src="https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?auto=format&fit=crop&w=1400&q=85"
                alt="Restaurant Interior" class="absolute inset-0 z-0 object-cover w-full h-full">
            <x-auth-visual />

        </section>


    </main>


    <!-- PAGE TRANSITION -->
    <x-auth-transition />


    <!-- PASSWORD VISIBILITY -->
    <script>
        document.querySelectorAll('[data-password-toggle]').forEach(function(button) {

            button.addEventListener('click', function() {

                const inputId = this.dataset.passwordToggle;
                const passwordInput = document.getElementById(inputId);

                if (!passwordInput) return;

                const isHidden = passwordInput.type === 'password';

                passwordInput.type = isHidden ? 'text' : 'password';

                this.setAttribute(
                    'aria-label',
                    isHidden ? 'Hide password' : 'Show password'
                );

                this.setAttribute(
                    'aria-pressed',
                    isHidden ? 'true' : 'false'
                );

            });

        });
    </script>

</body>

</html>
