{{-- <x-guest-layout>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" name="remember">
                <span class="ms-2 text-sm text-gray-600">{{ __('Remember me') }}</span>
            </label>
        </div>

        <div class="flex items-center justify-end mt-4">
            @if (Route::has('password.request'))
                <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @endif

            <x-primary-button class="ms-3">
                {{ __('Log in') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout> --}}


<!DOCTYPE html>

<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Sign In | Pharmacy Management</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            navy: '#00008B',
                            blue: '#2563EB',
                            pale: '#EFF6FF'
                        }
                    },
                    boxShadow: {
                        panel: '0 24px 70px rgba(15, 23, 42, 0.12)'
                    }
                }
            }
        }
    </script>
</head>

<body class="min-h-dvh bg-slate-100 font-sans text-gray-950 antialiased">
    <main class="flex min-h-dvh w-full items-center justify-center px-4 py-8 sm:px-6 sm:py-10">
        <!-- Brand panel -->

        <!-- Login panel -->
        <section class="flex w-full items-center justify-center">
            <div class="mx-auto w-full max-w-md">

                <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-panel sm:rounded-3xl sm:p-8 md:p-10">
                    <div class="mb-8">
                        <p class="text-sm font-semibold text-blue-700">WELCOME BACK</p>
                        <h2 class="mt-2 text-2xl font-bold tracking-tight text-gray-950 sm:text-3xl">Sign in to your
                            account</h2>
                        <p class="mt-2 text-sm leading-6 text-gray-500">Enter your details to access your pharmacy
                            workspace.</p>
                    </div>

                    <form class="space-y-5" id="loginForm" method="POST" action="{{ route('login') }}">
                        @csrf

                        {{-- Email --}}
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-gray-800" for="email">
                                Email address
                            </label>

                            <div class="relative">
                                <span
                                    class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-gray-400">
                                    <!-- Email icon -->
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8"
                                        viewBox="0 0 24 24">
                                        <rect height="14" rx="2" width="18" x="3" y="5"></rect>
                                        <path d="m3 7 9 6 9-6"></path>
                                    </svg>
                                </span>

                                <input autocomplete="username"
                                    class="w-full rounded-xl border {{ $errors->has('email') ? 'border-red-500' : 'border-gray-200' }} bg-white py-3.5 pl-12 pr-4 text-sm text-gray-950 outline-none transition placeholder:text-gray-400 focus:border-blue-600 focus:ring-4 focus:ring-blue-100"
                                    id="email" name="email" placeholder="name@company.com" type="email"
                                    value="{{ old('email') }}" autofocus />
                            </div>

                            @error('email')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Password --}}
                        <div>
                            <div class="mb-2 flex items-center justify-between">
                                <label class="block text-sm font-semibold text-gray-800" for="password">
                                    Password
                                </label>

                                <a class="text-sm font-semibold text-blue-700 hover:text-blue-800"
                                    href="{{ route('password.request') }}">
                                    Forgot password?
                                </a>
                            </div>

                            <div class="relative">
                                <span
                                    class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-gray-400">
                                    <!-- Lock icon -->
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8"
                                        viewBox="0 0 24 24">
                                        <rect height="11" rx="2" width="16" x="4" y="10"></rect>
                                        <path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"></path>
                                    </svg>
                                </span>

                                <input autocomplete="current-password"
                                    class="w-full rounded-xl border {{ $errors->has('password') ? 'border-red-500' : 'border-gray-200' }} bg-white py-3.5 pl-12 pr-12 text-sm text-gray-950 outline-none transition placeholder:text-gray-400 focus:border-blue-600 focus:ring-4 focus:ring-blue-100"
                                    id="password" name="password" placeholder="Enter your password" type="password" />

                                <button aria-label="Show password"
                                    class="absolute inset-y-0 right-0 flex items-center px-4 text-gray-400 transition hover:text-gray-700"
                                    id="togglePassword" type="button">
                                    <svg class="h-5 w-5" fill="none" id="eyeIcon" stroke="currentColor"
                                        stroke-width="1.8" viewBox="0 0 24 24">
                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </button>
                            </div>

                            @error('password')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>


                        {{-- Submit --}}
                        <button
                            class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#00008B] px-5 py-3.5 text-sm font-semibold text-white shadow-lg shadow-blue-900/15 transition hover:bg-blue-900 focus:outline-none focus:ring-4 focus:ring-blue-200"
                            type="submit">
                            Sign in

                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2"
                                viewBox="0 0 24 24">
                                <path d="M5 12h14m-6-6 6 6-6 6"></path>
                            </svg>
                        </button>
                    </form>

                    <div class="my-7 flex items-center gap-4">
                        <div class="h-px flex-1 bg-gray-100"></div>
                        <span class="text-xs text-gray-400">SECURE PHARMACY ACCESS</span>
                        <div class="h-px flex-1 bg-gray-100"></div>
                    </div>
                    <div class="flex items-start gap-3 rounded-xl bg-slate-50 p-4">
                        <svg class="mt-0.5 h-5 w-5 shrink-0 text-blue-700" fill="none" stroke="currentColor"
                            stroke-width="1.8" viewbox="0 0 24 24">
                            <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"></path>
                            <path d="m9 12 2 2 4-4"></path>
                        </svg>
                        <p class="text-xs leading-5 text-gray-500">Your account access is protected. If you need help
                            signing in, contact your system administrator.</p>
                    </div>
                </div>
                <p class="mt-6 text-center text-xs text-gray-400">© 2026 PharmaCare · Pharmacy Management System</p>
            </div>
        </section>
    </main>
    <script>
        // const passwordInput = document.getElementById('password');
        // const togglePassword = document.getElementById('togglePassword');

        // togglePassword.addEventListener('click', () => {
        //     const isHidden = passwordInput.type === 'password';
        //     passwordInput.type = isHidden ? 'text' : 'password';
        //     togglePassword.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
        // });

        // document.getElementById('loginForm').addEventListener('submit', (event) => {
        //     event.preventDefault();
        //     document.getElementById('demoMessage').classList.remove('hidden');
        // });
    </script>
</body>

</html>
