{{-- <x-guest-layout>
    <form method="POST" action="{{ route('password.store') }}">
        @csrf

        <!-- Password Reset Token -->
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email', $request->email)" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" class="block mt-1 w-full" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />

            <x-text-input id="password_confirmation" class="block mt-1 w-full"
                                type="password"
                                name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <x-primary-button>
                {{ __('Reset Password') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout> --}}



<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create New Password | Pharmacy Management System</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-slate-50 text-slate-900">

    <div class="min-h-screen flex">

        <!-- Left Section -->
        <div class="hidden lg:flex lg:w-1/2 bg-[#00008B] relative overflow-hidden">
            <div class="absolute inset-0 bg-gradient-to-br from-[#00008B] via-blue-900 to-blue-950"></div>

            <!-- Decorative circles -->
            <div class="absolute -top-32 -left-32 w-96 h-96 rounded-full bg-white/5"></div>
            <div class="absolute bottom-[-100px] right-[-100px] w-96 h-96 rounded-full bg-white/5"></div>

            <div class="relative z-10 flex flex-col justify-between w-full p-12 xl:p-16">

                <!-- Logo -->
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 bg-white rounded-xl flex items-center justify-center shadow-lg">
                        <svg class="w-7 h-7 text-[#00008B]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                    </div>

                    <div>
                        <h1 class="text-white text-xl font-bold">PharmaCare</h1>
                        <p class="text-blue-200 text-xs">Management System</p>
                    </div>
                </div>

                <!-- Main Content -->
                <div class="max-w-lg">
                    <div
                        class="w-16 h-16 rounded-2xl bg-white/10 border border-white/20 flex items-center justify-center mb-8">
                        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M12 15v2m-6 4h12a2 2 0 002-2v-7a2 2 0 00-2-2H6a2 2 0 00-2 2v7a2 2 0 002 2zm10-11V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                    </div>

                    <h2 class="text-4xl xl:text-5xl font-bold text-white leading-tight">
                        Secure your account with a new password.
                    </h2>

                    <p class="text-blue-100 mt-6 text-lg leading-8">
                        Create a strong password to protect your pharmacy business.
                        Your branches, inventory, purchases and sales remain organized
                        in one secure workspace.
                    </p>

                    <div class="mt-10 space-y-4">
                        <div class="flex items-center gap-3 text-blue-100">
                            <svg class="w-5 h-5 text-green-300" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M5 13l4 4L19 7" />
                            </svg>
                            Secure password protection
                        </div>

                        <div class="flex items-center gap-3 text-blue-100">
                            <svg class="w-5 h-5 text-green-300" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M5 13l4 4L19 7" />
                            </svg>
                            Manage your pharmacy confidently
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <p class="text-blue-200 text-sm">
                    &copy; {{ date('Y') }} PharmaCare. All rights reserved.
                </p>
            </div>
        </div>

        <!-- Right Section -->
        <div class="w-full lg:w-1/2 flex items-center justify-center px-6 py-12 sm:px-10">

            <div class="w-full max-w-md">

                <!-- Mobile Logo -->
                <div class="flex lg:hidden items-center justify-center gap-3 mb-10">
                    <div class="w-11 h-11 bg-[#00008B] rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                    </div>
                    <div>
                        <h1 class="text-xl font-bold text-slate-900">PharmaCare</h1>
                        <p class="text-xs text-slate-500">Management System</p>
                    </div>
                </div>

                <!-- Heading -->
                <div class="mb-8">
                    <div class="w-12 h-12 rounded-xl bg-blue-100 flex items-center justify-center mb-5">
                        <svg class="w-6 h-6 text-[#00008B]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 15v2m-6 4h12a2 2 0 002-2v-7a2 2 0 00-2-2H6a2 2 0 00-2 2v7a2 2 0 002 2zm10-11V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                    </div>

                    <h2 class="text-3xl font-bold text-slate-900">
                        Create New Password
                    </h2>

                    <p class="text-slate-500 mt-2 text-sm leading-6">
                        Set a new password for your account. Make sure it is strong
                        and different from your previous password.
                    </p>
                </div>

                <!-- Reset Password Form -->
                <form method="POST" action="{{ route('password.store') }}" class="space-y-5">
                    @csrf

                    <!-- Password Reset Token -->
                    <input type="hidden" name="token" value="{{ $request->route('token') }}">

                    <!-- Email -->
                    <div>
                        <label for="email" class="block text-sm font-semibold text-slate-700 mb-2">
                            Email Address
                        </label>

                        <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}"
                            required autofocus autocomplete="username" placeholder="Enter your email address"
                            class="w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-blue-600 focus:ring-4 focus:ring-blue-100 @error('email') border-red-500 @enderror">

                        @error('email')
                            <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Password -->
                    <div>
                        <label for="password" class="block text-sm font-semibold text-slate-700 mb-2">
                            New Password
                        </label>

                        <input id="password" type="password" name="password" required autocomplete="new-password"
                            placeholder="Enter your new password"
                            class="w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-blue-600 focus:ring-4 focus:ring-blue-100 @error('password') border-red-500 @enderror">

                        @error('password')
                            <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Confirm Password -->
                    <div>
                        <label for="password_confirmation" class="block text-sm font-semibold text-slate-700 mb-2">
                            Confirm New Password
                        </label>

                        <input id="password_confirmation" type="password" name="password_confirmation" required
                            autocomplete="new-password" placeholder="Confirm your new password"
                            class="w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-blue-600 focus:ring-4 focus:ring-blue-100">

                        @error('password_confirmation')
                            <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Submit Button -->
                    <button type="submit"
                        class="w-full flex items-center justify-center gap-2 rounded-lg bg-[#00008B] px-4 py-3.5 text-sm font-semibold text-white shadow-lg shadow-blue-900/20 transition hover:bg-blue-900 focus:outline-none focus:ring-4 focus:ring-blue-200">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M5 13l4 4L19 7" />
                        </svg>

                        Reset Password
                    </button>
                </form>

                <!-- Footer -->
                <div class="mt-8 text-center">
                    <p class="text-sm text-slate-500">
                        Need help?
                        <a href="mailto:support@example.com" class="font-semibold text-[#00008B] hover:underline">
                            Contact Support
                        </a>
                    </p>

                    <p class="text-xs text-slate-400 mt-6">
                        &copy; {{ date('Y') }} PharmaCare Management System
                    </p>
                </div>

            </div>
        </div>
    </div>

</body>

</html>
