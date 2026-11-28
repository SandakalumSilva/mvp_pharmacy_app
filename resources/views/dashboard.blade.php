<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="theme-color" content="#00008B" />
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
    <style>
        body {
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }

        .nav-link.active {
            background: #1d4ed8 !important;
            color: #ffffff !important;
            font-weight: 600;
        }

        .nav-link.active .nav-icon {
            background: #2563eb !important;
            color: #ffffff !important;
        }

        .nav-link {
            transition: background .18s ease, color .18s ease;
        }

        #sidebar {
            background: #00008B;
            border-color: #1a1a9e;
            color: #f8fafc;
        }

        #sidebar .border-b {
            border-color: #1a1a9e;
        }

        #sidebar .text-slate-900 {
            color: #ffffff !important;
        }

        #sidebar .text-slate-600,
        #sidebar .text-slate-500 {
            color: #cbd5e1 !important;
        }

        #sidebar .text-slate-400 {
            color: #94a3b8 !important;
        }

        #sidebar .nav-link {
            color: #dbeafe !important;
        }

        #sidebar .nav-link:hover {
            background: #18365f !important;
            color: #ffffff !important;
        }

        #sidebar .nav-icon {
            background: #1b3761 !important;
            color: #bfdbfe !important;
        }

        #sidebar .nav-link.active {
            background: #2563eb !important;
            color: #ffffff !important;
            box-shadow: 0 6px 18px rgba(37, 99, 235, .22);
        }

        #sidebar .nav-link.active .nav-icon {
            background: #3b82f6 !important;
            color: #ffffff !important;
        }

        #sidebar .hover\:bg-slate-100:hover {
            background: #1b3761 !important;
        }

        #sidebar .bg-slate-900 {
            background: #0b1b35 !important;
        }

        #sidebar .text-emerald-300 {
            color: #93c5fd !important;
        }

        #sidebar .hover\:text-emerald-200:hover {
            color: #bfdbfe !important;
        }

        main {
            color: #111827;
        }

        .bar {
            transform-origin: bottom;
            animation: grow .65s ease-out both;
        }

        @keyframes grow {
            from {
                transform: scaleY(.15);
                opacity: .3;
            }

            to {
                transform: scaleY(1);
                opacity: 1;
            }
        }

        @media (prefers-reduced-motion: reduce) {

            *,
            *::before,
            *::after {
                animation-duration: .01ms !important;
                transition-duration: .01ms !important;
            }
        }
    </style>
</head>

<body class="bg-slate-50 text-[#111827] antialiased">
    <div class="min-h-screen">
        <!-- Mobile overlay -->
        <div id="sidebarOverlay" class="fixed inset-0 z-40 hidden bg-slate-950/40 lg:hidden"
            onclick="toggleSidebar(false)"></div>

        <!-- Sidebar -->
        <aside id="sidebar"
            class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col border-r border-slate-800 bg-[#00008B] transition-transform duration-200 lg:translate-x-0">
            <div class="flex h-20 items-center gap-3 border-b border-slate-100 px-6">
                <div
                    class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-600 text-white shadow-lg shadow-blue-950/30">
                    <svg viewBox="0 0 24 24" fill="none" class="h-6 w-6" stroke="currentColor" stroke-width="1.8">
                        <path d="M4.5 8.5 8.5 4.5h7l4 4v7l-4 4h-7l-4-4z" />
                        <path d="M12 7v10M7 12h10" stroke-linecap="round" />
                    </svg>
                </div>
                <div>
                    <p class="text-lg font-bold tracking-tight text-white">PharmaCare</p>
                    <p class="text-xs font-medium text-slate-400">PHARMACY MANAGEMENT</p>
                </div>
                <button class="ml-auto rounded-lg p-2 text-slate-400 hover:bg-slate-100 lg:hidden"
                    onclick="toggleSidebar(false)" aria-label="Close menu">✕</button>
            </div>

            <div class="px-4 pt-5">
                <p class="px-3 pb-2 text-[10px] font-bold uppercase tracking-[.16em] text-slate-400">Workspace</p>
                <nav class="space-y-1" aria-label="Main navigation">
                    <a href="#dashboard"
                        class="nav-link active flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-slate-600"
                        onclick="setActive(this)"><span
                            class="nav-icon flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-500">▦</span>Dashboard</a>
                    <a href="#branches"
                        class="nav-link flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-slate-600 hover:bg-slate-50"
                        onclick="setActive(this)"><span
                            class="nav-icon flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-500">⌂</span>Branch
                        Management</a>
                    <a href="#products"
                        class="nav-link flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-slate-600 hover:bg-slate-50"
                        onclick="setActive(this)"><span
                            class="nav-icon flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-500">▤</span>Medicines
                        & Products</a>
                    <a href="#suppliers"
                        class="nav-link flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-slate-600 hover:bg-slate-50"
                        onclick="setActive(this)"><span
                            class="nav-icon flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-500">♧</span>Suppliers</a>
                    <a href="#purchases"
                        class="nav-link flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-slate-600 hover:bg-slate-50"
                        onclick="setActive(this)"><span
                            class="nav-icon flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-500">⇩</span>Purchases</a>
                    <a href="#inventory"
                        class="nav-link flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-slate-600 hover:bg-slate-50"
                        onclick="setActive(this)"><span
                            class="nav-icon flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-500">▥</span>Inventory</a>
                    <a href="#sales"
                        class="nav-link flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-slate-600 hover:bg-slate-50"
                        onclick="setActive(this)"><span
                            class="nav-icon flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-500">▣</span>POS
                        / Sales</a>
                    <a href="#customers"
                        class="nav-link flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-slate-600 hover:bg-slate-50"
                        onclick="setActive(this)"><span
                            class="nav-icon flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-500">♙</span>Customers</a>
                    <a href="#transfers"
                        class="nav-link flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-slate-600 hover:bg-slate-50"
                        onclick="setActive(this)"><span
                            class="nav-icon flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-500">⇄</span>Stock
                        Transfers</a>
                    <a href="#returns"
                        class="nav-link flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-slate-600 hover:bg-slate-50"
                        onclick="setActive(this)"><span
                            class="nav-icon flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-500">↶</span>Returns</a>
                </nav>
            </div>

            <div class="mt-6 px-4">
                <p class="px-3 pb-2 text-[10px] font-bold uppercase tracking-[.16em] text-slate-400">Management</p>
                <nav class="space-y-1">
                    <a href="#reports"
                        class="nav-link flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-slate-600 hover:bg-slate-50"
                        onclick="setActive(this)"><span
                            class="nav-icon flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-500">▧</span>Reports
                        & Analytics</a>
                    <a href="#users"
                        class="nav-link flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-slate-600 hover:bg-slate-50"
                        onclick="setActive(this)"><span
                            class="nav-icon flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-500">⚙</span>Users
                        & Permissions</a>
                </nav>
            </div>

            <div class="mt-auto p-4">
                <div class="rounded-2xl bg-[#0b1b35] p-4 text-white">
                    <div class="mb-3 flex items-center justify-between"><span
                            class="text-xs font-semibold text-slate-300">Need assistance?</span><span
                            class="h-2 w-2 rounded-full bg-emerald-400"></span></div>
                    <p class="text-sm font-semibold">We're here to help</p>
                    <p class="mt-1 text-xs leading-5 text-slate-400">Get help with your pharmacy workspace.</p>
                    <a href="#support"
                        class="mt-3 inline-flex text-xs font-semibold text-emerald-300 hover:text-emerald-200">Contact
                        support →</a>
                </div>
                <p class="px-2 pt-4 text-[10px] text-slate-400">PharmaCare UI · Demo template</p>
            </div>
        </aside>

        <!-- Main content -->
        <main class="min-h-screen lg:pl-72">
            <!-- Top bar -->
            <header
                class="sticky top-0 z-30 flex h-20 items-center justify-between border-b border-slate-200/80 bg-white/90 px-4 backdrop-blur-xl sm:px-7 lg:px-9">
                <div class="flex items-center gap-3">
                    <button class="rounded-xl border border-slate-200 p-2 text-slate-600 hover:bg-slate-50 lg:hidden"
                        onclick="toggleSidebar(true)" aria-label="Open menu">☰</button>
                    <div>
                        <p class="text-xs font-medium text-slate-400">Workspace ccc / <span
                                class="text-slate-600">Overview</span></p>
                        <h1 class="mt-0.5 text-lg font-bold tracking-tight text-slate-900">Dashboard</h1>
                    </div>
                </div>
                <div class="flex items-center gap-2 sm:gap-4">
                    <label
                        class="hidden items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 md:flex">
                        <span class="text-slate-400">⌕</span><input
                            class="w-36 bg-transparent text-xs outline-none placeholder:text-slate-400"
                            placeholder="Search anything..." />
                        <kbd class="rounded border border-slate-200 bg-white px-1.5 py-0.5 text-[10px] text-slate-400">⌘
                            K</kbd>
                    </label>
                    <button class="relative rounded-xl border border-slate-200 p-2.5 text-slate-500 hover:bg-slate-50"
                        aria-label="Notifications">♧<span
                            class="absolute right-2 top-2 h-1.5 w-1.5 rounded-full bg-rose-500 ring-2 ring-white"></span></button>
                    <div class="hidden h-8 w-px bg-slate-200 sm:block"></div>
                    <button class="flex items-center gap-2 rounded-xl p-1.5 pr-2 hover:bg-slate-50">
                        <div
                            class="flex h-9 w-9 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-700">
                            AD</div>
                        <div class="hidden text-left sm:block">
                            <p class="text-xs font-semibold text-slate-800">Admin User</p>
                            <p class="text-[10px] text-slate-400">Administrator</p>
                        </div>
                        <span class="hidden text-xs text-slate-400 sm:block">⌄</span>
                    </button>
                </div>
            </header>

            <div class="mx-auto max-w-[1600px] space-y-6 p-4 sm:p-7 lg:p-9">
                <!-- Welcome and branch selector -->
                <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                    <div>
                        <p class="text-sm font-medium text-brand-600">Saturday, 28 November 2026</p>
                        <h2 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Good afternoon,
                            Admin <span>👋</span></h2>
                        <p class="mt-1 text-sm text-slate-500">Here's what's happening across your pharmacy today.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <label
                            class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm shadow-sm">
                            <span class="text-slate-400">⌂</span><select id="branchSelect"
                                class="max-w-[180px] bg-transparent text-xs font-semibold text-slate-700 outline-none">
                                <option value="all">All branches</option>
                                <option>Downtown Branch</option>
                                <option>Northside Branch</option>
                                <option>Westside Branch</option>
                            </select>
                        </label>
                        <button onclick="alert('Connect this button to your Laravel sales route.')"
                            class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-xs font-semibold text-white shadow-lg shadow-emerald-900/10 transition hover:bg-brand-700"><span
                                class="text-base leading-none">＋</span> New sale</button>
                    </div>
                </section>

                <!-- KPI cards -->
                <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <article class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-soft">
                        <div class="flex items-start justify-between">
                            <div>
                                <p class="text-xs font-medium text-slate-500">Today's sales</p>
                                <p class="mt-3 text-2xl font-bold tracking-tight text-slate-900">$2,486.50</p>
                            </div><span
                                class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-lg text-emerald-700">↗</span>
                        </div>
                        <div class="mt-4 flex items-center gap-2"><span
                                class="rounded-md bg-emerald-50 px-1.5 py-1 text-[10px] font-bold text-emerald-700">↑
                                12.8%</span><span class="text-[10px] text-slate-400">vs. yesterday</span></div>
                    </article>
                    <article class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-soft">
                        <div class="flex items-start justify-between">
                            <div>
                                <p class="text-xs font-medium text-slate-500">Total orders</p>
                                <p class="mt-3 text-2xl font-bold tracking-tight text-slate-900">186</p>
                            </div><span
                                class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-lg text-blue-700">▣</span>
                        </div>
                        <div class="mt-4 flex items-center gap-2"><span
                                class="rounded-md bg-emerald-50 px-1.5 py-1 text-[10px] font-bold text-emerald-700">↑
                                8.2%</span><span class="text-[10px] text-slate-400">vs. yesterday</span></div>
                    </article>
                    <article class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-soft">
                        <div class="flex items-start justify-between">
                            <div>
                                <p class="text-xs font-medium text-slate-500">Products in stock</p>
                                <p class="mt-3 text-2xl font-bold tracking-tight text-slate-900">2,450</p>
                            </div><span
                                class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-50 text-lg text-violet-700">▤</span>
                        </div>
                        <div class="mt-4 flex items-center gap-2"><span
                                class="rounded-md bg-amber-50 px-1.5 py-1 text-[10px] font-bold text-amber-700">24 low
                                stock</span><span class="text-[10px] text-slate-400">across branches</span></div>
                    </article>
                    <article class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-soft">
                        <div class="flex items-start justify-between">
                            <div>
                                <p class="text-xs font-medium text-slate-500">Active branches</p>
                                <p class="mt-3 text-2xl font-bold tracking-tight text-slate-900">03</p>
                            </div><span
                                class="flex h-10 w-10 items-center justify-center rounded-xl bg-orange-50 text-lg text-orange-700">⌂</span>
                        </div>
                        <div class="mt-4 flex items-center gap-2"><span
                                class="rounded-md bg-emerald-50 px-1.5 py-1 text-[10px] font-bold text-emerald-700">All
                                operational</span><span class="text-[10px] text-slate-400">today</span></div>
                    </article>
                </section>

                <!-- Chart and alerts -->
                <section class="grid gap-5 xl:grid-cols-3">
                    <article
                        class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-soft xl:col-span-2 sm:p-6">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">Sales overview</h3>
                                <p class="mt-1 text-xs text-slate-400">Sales performance for the current week</p>
                            </div>
                            <select
                                class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-600 outline-none">
                                <option>This week</option>
                                <option>This month</option>
                                <option>This year</option>
                            </select>
                        </div>
                        <div class="mt-7 flex h-56 gap-3">
                            <div class="flex flex-col justify-between pb-7 text-[10px] text-slate-400">
                                <span>300k</span><span>200k</span><span>100k</span><span>0</span>
                            </div>
                            <div class="relative flex flex-1 flex-col justify-between pb-7">
                                <div class="absolute inset-x-0 top-0 border-t border-dashed border-slate-100"></div>
                                <div class="absolute inset-x-0 top-1/3 border-t border-dashed border-slate-100"></div>
                                <div class="absolute inset-x-0 top-2/3 border-t border-dashed border-slate-100"></div>
                                <div class="relative z-10 flex h-full items-end justify-around gap-2 px-2 sm:px-5">
                                    <div class="flex h-full flex-1 items-end justify-center gap-1">
                                        <div class="bar w-3 rounded-t-md bg-emerald-100 sm:w-5" style="height:48%">
                                        </div>
                                        <div class="bar w-3 rounded-t-md bg-brand-500 sm:w-5" style="height:62%">
                                        </div>
                                    </div>
                                    <div class="flex h-full flex-1 items-end justify-center gap-1">
                                        <div class="bar w-3 rounded-t-md bg-emerald-100 sm:w-5" style="height:55%">
                                        </div>
                                        <div class="bar w-3 rounded-t-md bg-brand-500 sm:w-5" style="height:70%">
                                        </div>
                                    </div>
                                    <div class="flex h-full flex-1 items-end justify-center gap-1">
                                        <div class="bar w-3 rounded-t-md bg-emerald-100 sm:w-5" style="height:43%">
                                        </div>
                                        <div class="bar w-3 rounded-t-md bg-brand-500 sm:w-5" style="height:57%">
                                        </div>
                                    </div>
                                    <div class="flex h-full flex-1 items-end justify-center gap-1">
                                        <div class="bar w-3 rounded-t-md bg-emerald-100 sm:w-5" style="height:68%">
                                        </div>
                                        <div class="bar w-3 rounded-t-md bg-brand-500 sm:w-5" style="height:82%">
                                        </div>
                                    </div>
                                    <div class="flex h-full flex-1 items-end justify-center gap-1">
                                        <div class="bar w-3 rounded-t-md bg-emerald-100 sm:w-5" style="height:58%">
                                        </div>
                                        <div class="bar w-3 rounded-t-md bg-brand-500 sm:w-5" style="height:74%">
                                        </div>
                                    </div>
                                    <div class="flex h-full flex-1 items-end justify-center gap-1">
                                        <div class="bar w-3 rounded-t-md bg-emerald-100 sm:w-5" style="height:72%">
                                        </div>
                                        <div class="bar w-3 rounded-t-md bg-brand-500 sm:w-5" style="height:91%">
                                        </div>
                                    </div>
                                    <div class="flex h-full flex-1 items-end justify-center gap-1">
                                        <div class="bar w-3 rounded-t-md bg-emerald-100 sm:w-5" style="height:60%">
                                        </div>
                                        <div class="bar w-3 rounded-t-md bg-brand-500 sm:w-5" style="height:78%">
                                        </div>
                                    </div>
                                </div>
                                <div
                                    class="absolute inset-x-0 bottom-0 flex justify-around px-2 text-[10px] text-slate-400 sm:px-5">
                                    <span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span><span>Sun</span>
                                </div>
                            </div>
                        </div>
                        <div class="mt-3 flex items-center justify-center gap-5"><span
                                class="flex items-center gap-2 text-[10px] text-slate-500"><i
                                    class="h-2 w-2 rounded-sm bg-brand-500"></i>This week</span><span
                                class="flex items-center gap-2 text-[10px] text-slate-500"><i
                                    class="h-2 w-2 rounded-sm bg-emerald-100"></i>Previous week</span></div>
                    </article>

                    <article class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-soft sm:p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">Inventory alerts</h3>
                                <p class="mt-1 text-xs text-slate-400">Items that need attention</p>
                            </div><span class="rounded-lg bg-rose-50 px-2 py-1 text-[10px] font-bold text-rose-600">12
                                alerts</span>
                        </div>
                        <div class="mt-5 space-y-4">
                            <div class="flex items-start gap-3"><span
                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600">!</span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-semibold text-slate-800">Low stock items</p>
                                    <p class="mt-1 text-[11px] text-slate-400">24 products are below reorder level</p>
                                </div><span class="text-xs font-bold text-amber-600">24</span>
                            </div>
                            <div class="flex items-start gap-3"><span
                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-600">⌛</span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-semibold text-slate-800">Expiring soon</p>
                                    <p class="mt-1 text-[11px] text-slate-400">8 batches expire within 30 days</p>
                                </div><span class="text-xs font-bold text-rose-600">08</span>
                            </div>
                            <div class="flex items-start gap-3"><span
                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">⇄</span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-semibold text-slate-800">Pending transfers</p>
                                    <p class="mt-1 text-[11px] text-slate-400">3 transfers waiting for approval</p>
                                </div><span class="text-xs font-bold text-blue-600">03</span>
                            </div>
                        </div>
                        <a href="#inventory"
                            class="mt-5 block border-t border-slate-100 pt-4 text-center text-xs font-semibold text-brand-600 hover:text-brand-700">View
                            inventory alerts →</a>
                    </article>
                </section>

                <!-- Recent sales table -->
                <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-soft">
                    <div
                        class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-5 sm:px-6">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Recent sales</h3>
                            <p class="mt-1 text-xs text-slate-400">Latest transactions across your branches</p>
                        </div>
                        <a href="#sales"
                            class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">View
                            all sales →</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[720px] text-left">
                            <thead class="bg-slate-50/80">
                                <tr class="text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                    <th class="px-6 py-3">Invoice</th>
                                    <th class="px-6 py-3">Customer</th>
                                    <th class="px-6 py-3">Branch</th>
                                    <th class="px-6 py-3">Date & time</th>
                                    <th class="px-6 py-3">Amount</th>
                                    <th class="px-6 py-3">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-xs">
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-6 py-4 font-semibold text-brand-700">#INV-1048</td>
                                    <td class="px-6 py-4 font-medium text-slate-700">Olivia Bennett</td>
                                    <td class="px-6 py-4 text-slate-500">Downtown Branch</td>
                                    <td class="px-6 py-4 text-slate-500">28 Nov 2026 · 02:35 PM</td>
                                    <td class="px-6 py-4 font-semibold text-slate-800">$48.50</td>
                                    <td class="px-6 py-4"><span
                                            class="rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-semibold text-emerald-700">Completed</span>
                                    </td>
                                </tr>
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-6 py-4 font-semibold text-brand-700">#INV-1047</td>
                                    <td class="px-6 py-4 font-medium text-slate-700">Ethan Carter</td>
                                    <td class="px-6 py-4 text-slate-500">Northside Branch</td>
                                    <td class="px-6 py-4 text-slate-500">28 Nov 2026 · 02:18 PM</td>
                                    <td class="px-6 py-4 font-semibold text-slate-800">$22.50</td>
                                    <td class="px-6 py-4"><span
                                            class="rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-semibold text-emerald-700">Completed</span>
                                    </td>
                                </tr>
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-6 py-4 font-semibold text-brand-700">#INV-1046</td>
                                    <td class="px-6 py-4 font-medium text-slate-700">Walk-in customer</td>
                                    <td class="px-6 py-4 text-slate-500">Westside Branch</td>
                                    <td class="px-6 py-4 text-slate-500">28 Nov 2026 · 01:52 PM</td>
                                    <td class="px-6 py-4 font-semibold text-slate-800">$81.20</td>
                                    <td class="px-6 py-4"><span
                                            class="rounded-full bg-amber-50 px-2.5 py-1 text-[10px] font-semibold text-amber-700">Pending</span>
                                    </td>
                                </tr>
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-6 py-4 font-semibold text-brand-700">#INV-1045</td>
                                    <td class="px-6 py-4 font-medium text-slate-700">Sophia Mitchell</td>
                                    <td class="px-6 py-4 text-slate-500">Downtown Branch</td>
                                    <td class="px-6 py-4 text-slate-500">28 Nov 2026 · 01:26 PM</td>
                                    <td class="px-6 py-4 font-semibold text-slate-800">$17.60</td>
                                    <td class="px-6 py-4"><span
                                            class="rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-semibold text-emerald-700">Completed</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Branch performance -->
                <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-soft sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Branch performance</h3>
                            <p class="mt-1 text-xs text-slate-400">Today's sales by branch</p>
                        </div><a href="#branches"
                            class="text-xs font-semibold text-brand-600 hover:text-brand-700">Manage branches →</a>
                    </div>
                    <div class="mt-5 grid gap-5 md:grid-cols-3">
                        <div>
                            <div class="flex items-center justify-between text-xs"><span
                                    class="font-semibold text-slate-700">Downtown Branch</span><span
                                    class="font-bold text-slate-900">$1,285.00</span></div>
                            <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full w-[82%] rounded-full bg-brand-500"></div>
                            </div>
                            <p class="mt-1.5 text-[10px] text-slate-400">82% of daily target</p>
                        </div>
                        <div>
                            <div class="flex items-center justify-between text-xs"><span
                                    class="font-semibold text-slate-700">Northside Branch</span><span
                                    class="font-bold text-slate-900">$762.50</span></div>
                            <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full w-[64%] rounded-full bg-blue-500"></div>
                            </div>
                            <p class="mt-1.5 text-[10px] text-slate-400">64% of daily target</p>
                        </div>
                        <div>
                            <div class="flex items-center justify-between text-xs"><span
                                    class="font-semibold text-slate-700">Westside Branch</span><span
                                    class="font-bold text-slate-900">$439.00</span></div>
                            <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full w-[48%] rounded-full bg-violet-500"></div>
                            </div>
                            <p class="mt-1.5 text-[10px] text-slate-400">48% of daily target</p>
                        </div>
                    </div>
                </section>

                <footer class="flex flex-col justify-between gap-2 pb-2 text-[10px] text-slate-400 sm:flex-row"><span>©
                        2026 PharmaCare. All rights reserved.</span><span>Pharmacy Management System · Demo
                        dashboard</span></footer>
            </div>
        </main>
    </div>

    <script>
        function toggleSidebar(open) {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            sidebar.classList.toggle('-translate-x-full', !open);
            overlay.classList.toggle('hidden', !open);
        }

        function setActive(link) {
            document.querySelectorAll('.nav-link').forEach(item => item.classList.remove('active'));
            link.classList.add('active');
            if (window.innerWidth < 1024) toggleSidebar(false);
        }
    </script>
</body>

</html>
