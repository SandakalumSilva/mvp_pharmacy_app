<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="theme-color" content="#00008B" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>PharmaCare — Pharmacy Management</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            500: '#2563eb',
                            600: '#1d4ed8',
                            700: '#1e40af'
                        }
                    },
                    boxShadow: {
                        soft: '0 8px 30px rgba(15, 23, 42, .05)'
                    }
                }
            }
        }
    </script>
    @vite('resources/css/dashboard.css')
    @yield('style')

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.css">
    <!-- DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <!-- Select2 -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet">
    <style>

    </style>
</head>

<body class="bg-slate-50 text-[#111827] antialiased">
    <div class="min-h-screen">
        <!-- Mobile overlay -->
        <div id="sidebarOverlay" class="fixed inset-0 z-40 hidden bg-slate-950/40 lg:hidden"
            onclick="toggleSidebar(false)"></div>

        @include('layouts.sidebar')

        <!-- Main content -->
        <main class="min-h-screen lg:pl-72">
            <!-- Top bar -->
            <header
                class="sticky top-0 z-30 flex h-20 items-center justify-between border-b border-slate-200/80 bg-white/90 px-4 backdrop-blur-xl sm:px-7 lg:px-9">
                <div class="flex items-center gap-3">
                    <button class="rounded-xl border border-slate-200 p-2 text-slate-600 hover:bg-slate-50 lg:hidden"
                        onclick="toggleSidebar(true)" aria-label="Open menu">☰</button>
                    <div>
                        <p class="text-xs font-medium text-slate-400">Workspace / <span
                                class="text-slate-600">Overview</span></p>
                        <h1 class="mt-0.5 text-lg font-bold tracking-tight text-slate-900">Dashboard</h1>
                    </div>
                </div>
                <div class="relative flex items-center gap-2 sm:gap-4">
                    <button type="button" id="profileDropdownBtn"
                        class="flex items-center gap-2 rounded-xl p-1.5 pr-2 hover:bg-slate-50">
                        <div
                            class="flex h-9 w-9 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-700">
                            AD
                        </div>

                        <div class="hidden text-left sm:block">
                            <p class="text-xs font-semibold text-slate-800">{{Auth::user()->name}}</p>
                            <p class="text-[10px] text-slate-400">{{ Auth::user()->roles->first()?->name }}</p>
                        </div>

                        <span id="dropdownArrow" class="hidden text-xs text-slate-400 transition-transform sm:block">
                            ⌄
                        </span>
                    </button>

                    <!-- Dropdown -->
                    <div id="profileDropdown"
                        class="absolute right-0 top-full z-50 mt-2 hidden w-52 overflow-hidden rounded-xl border border-slate-100 bg-white shadow-lg">
                        <div class="border-b border-slate-100 px-4 py-3">
                            <p class="text-sm font-semibold text-slate-800">{{Auth::user()->name}}</p>
                            <p class="text-xs text-slate-400">{{Auth::user()->email}}</p>
                        </div>

                        <div class="p-2">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf

                                <button type="submit"
                                    class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-red-600 transition hover:bg-red-50">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6A2.25 2.25 0 005.25 5.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M18 15l3-3m0 0l-3-3m3 3H9" />
                                    </svg>

                                    Logout
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>
            <div class="mx-auto max-w-[1600px] space-y-6 p-4 sm:p-7 lg:p-9">
                @yield('content')

                @include('layouts.footer')
            </div>

        </main>



    </div>

    <!-- jQuery -->
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <!-- Notyf -->
    <script src="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.js"></script>
    <!-- NProgress -->
    <script src="https://unpkg.com/nprogress@0.2.0/nprogress.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- DataTables -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <!-- Select2 -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>
    <script>
        var notyf = new Notyf({
            duration: 5000
        });
    </script>
    @vite('resources/js/dashboard.js')
    @yield('script')
</body>

</html>
