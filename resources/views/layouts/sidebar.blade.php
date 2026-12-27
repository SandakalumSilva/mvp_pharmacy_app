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
             @can('dashboard.view')
                 <a href="{{ route('dashboard') }}"
                     class="nav-link flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm
    {{ request()->routeIs('dashboard') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-blue-900' }}">

                     <span
                         class="nav-icon flex h-8 w-8 items-center justify-center rounded-lg
    {{ request()->routeIs('dashboard') ? 'bg-blue-500 text-white' : 'bg-blue-950 text-slate-300' }}">
                         ▦
                     </span>

                     Dashboard
                 </a>
             @endcan
             <a href="{{ route('branch.all') }}"
                 class="nav-link flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm
    {{ request()->routeIs('branch.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-blue-900' }}">

                 <span
                     class="nav-icon flex h-8 w-8 items-center justify-center rounded-lg
    {{ request()->routeIs('branch.*') ? 'bg-blue-500 text-white' : 'bg-blue-950 text-slate-300' }}">
                     ⌂
                 </span>

                 Branch Management
             </a>
             {{-- Medicines & Products Dropdown --}}
             <details class="group" {{ request()->routeIs('medicine.*', 'category.*', 'product.*', 'unit.*') ? 'open' : '' }}>

                 <summary
                     class="nav-link flex cursor-pointer list-none items-center justify-between rounded-xl px-3 py-2.5 text-sm
        {{ request()->routeIs('medicine.*', 'category.*', 'product.*', 'unit.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-blue-900' }}">

                     <span class="flex items-center gap-3">
                         <span
                             class="nav-icon flex h-8 w-8 items-center justify-center rounded-lg
                {{ request()->routeIs('medicine.*', 'category.*', 'product.*', 'unit.*') ? 'bg-blue-500 text-white' : 'bg-blue-950 text-slate-300' }}">
                             ▤
                         </span>

                         Medicines & Products
                     </span>

                     <i
                         class="fa-solid fa-chevron-down text-xs transition-transform duration-200 group-open:rotate-180"></i>
                 </summary>

                 {{-- Submenu --}}
                 <div class="ml-7 mt-2 space-y-1 border-l border-blue-800 pl-4">

                     {{-- Categories --}}
                     <a href="{{ route('category.all') }}"
                         class="block rounded-lg px-3 py-2 text-sm
            {{ request()->routeIs('category.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-400 hover:bg-blue-900 hover:text-white' }}">
                         Categories
                     </a>

                     {{-- Products --}}
                     <a href="{{ route('product.all') }}"
                         class="block rounded-lg px-3 py-2 text-sm
            {{ request()->routeIs('product.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-400 hover:bg-blue-900 hover:text-white' }}">
                         Products
                     </a>

                     {{-- Units --}}
                     {{-- @can('units.view') --}}
                         <a href="{{ route('unit.all') }}"
                             class="block rounded-lg px-3 py-2 text-sm
                {{ request()->routeIs('unit.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-400 hover:bg-blue-900 hover:text-white' }}">
                             Unit Management
                         </a>
                     {{-- @endcan --}}

                 </div>
             </details>
             @can('customers.view')
                <a href="{{ route('customer.all') }}"
                    class="nav-link flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm
    {{ request()->routeIs('customer.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-blue-900' }}">

                    <span
                        class="nav-icon flex h-8 w-8 items-center justify-center rounded-lg
    {{ request()->routeIs('customer.*') ? 'bg-blue-500 text-white' : 'bg-blue-950 text-slate-300' }}">
                        ♙
                    </span>

                    Customer Management
                </a>
            @endcan
            @can('suppliers.view')
                 <a href="{{ route('supplier.all') }}"
                     class="nav-link flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm
     {{ request()->routeIs('supplier.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-blue-900' }}">

                     <span
                         class="nav-icon flex h-8 w-8 items-center justify-center rounded-lg
     {{ request()->routeIs('supplier.*') ? 'bg-blue-500 text-white' : 'bg-blue-950 text-slate-300' }}">
                         ♧
                     </span>

                     Supplier Management
                 </a>
             @endcan
             {{-- Purchase Dropdown --}}
             <details class="group" {{ request()->routeIs('purchase.*', 'product_batch.*') ? 'open' : '' }}>
                 <summary
                     class="nav-link flex cursor-pointer list-none items-center justify-between rounded-xl px-3 py-2.5 text-sm
         {{ request()->routeIs('purchase.*', 'product_batch.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-blue-900' }}">
                     <span class="flex items-center gap-3">
                         <span
                             class="nav-icon flex h-8 w-8 items-center justify-center rounded-lg
                 {{ request()->routeIs('purchase.*', 'product_batch.*') ? 'bg-blue-500 text-white' : 'bg-blue-950 text-slate-300' }}">
                             P
                         </span>
                         Purchase
                     </span>
                     <i class="fa-solid fa-chevron-down text-xs transition-transform duration-200 group-open:rotate-180"></i>
                 </summary>
                 <div class="ml-7 mt-2 space-y-1 border-l border-blue-800 pl-4">
                     <a href="{{ route('purchase.all') }}"
                         class="block rounded-lg px-3 py-2 text-sm
             {{ request()->routeIs('purchase.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-400 hover:bg-blue-900 hover:text-white' }}">
                         Purchase
                     </a>
                     <a href="{{ route('product_batch.all') }}"
                         class="block rounded-lg px-3 py-2 text-sm
             {{ request()->routeIs('product_batch.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-400 hover:bg-blue-900 hover:text-white' }}">
                         Batch Purchase
                     </a>
                 </div>
             </details>
             <a href="#inventory"
                 class="nav-link flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-slate-600 hover:bg-slate-50"
                 onclick="setActive(this)"><span
                     class="nav-icon flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-500">▥</span>Inventory</a>
             <a href="#sales"
                 class="nav-link flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-slate-600 hover:bg-slate-50"
                 onclick="setActive(this)"><span
                     class="nav-icon flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-500">▣</span>POS
                 / Sales</a>
             {{-- <a href="#customers"
                 class="nav-link flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-slate-600 hover:bg-slate-50"
                 onclick="setActive(this)"><span
                     class="nav-icon flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-500">♙</span>Customers</a> --}}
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
             <a href="{{ route('role.all') }}"
                 class="nav-link flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm
                {{ request()->routeIs('role.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-blue-900' }}">

                 <span
                     class="nav-icon flex h-8 w-8 items-center justify-center rounded-lg
                {{ request()->routeIs('role.*') ? 'bg-blue-500 text-white' : 'bg-blue-950 text-slate-300' }}">
                     ⚙
                 </span>

                 Role
             </a>
             <a href="{{ route('user.all') }}"
                 class="nav-link flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm
                {{ request()->routeIs('user.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-blue-900' }}">

                 <span
                     class="nav-icon flex h-8 w-8 items-center justify-center rounded-lg
                {{ request()->routeIs('user.*') ? 'bg-blue-500 text-white' : 'bg-blue-950 text-slate-300' }}">
                     ⚙
                 </span>

                 Users
             </a>
             <a href="#"
                 class="nav-link flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm
                {{ request()->routeIs('activitylog.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-blue-900' }}">

                 <span
                     class="nav-icon flex h-8 w-8 items-center justify-center rounded-lg
                {{ request()->routeIs('activitylog.*') ? 'bg-blue-500 text-white' : 'bg-blue-950 text-slate-300' }}">
                     ⚙
                 </span>

                Activity Log
             </a>
         </nav>
     </div>




 </aside>
