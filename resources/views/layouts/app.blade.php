<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'GCM Printing Tracking')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-slate-100 text-slate-800 min-h-screen" x-data="{ sidebarOpen: false }">

    <div class="flex min-h-screen">
        <!-- Sidebar Desktop & Mobile -->
        <aside
            class="fixed inset-y-0 left-0 z-30 w-64 bg-linear-to-b from-indigo-900 via-slate-900 to-cyan-950 text-slate-200 flex flex-col transition-transform duration-200 lg:sticky lg:top-0 lg:h-screen shrink-0 lg:translate-x-0 border-r border-white/10"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">

            <div class="h-16 shrink-0 flex items-center justify-between px-6 border-b border-white/10">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                    <span
                        class="inline-flex items-center justify-center w-9 h-9 rounded-lg bg-blue-600 text-white font-bold text-sm">
                        DNP
                    </span>
                    <span class="font-bold text-white tracking-tight">GCM Tracking</span>
                </a>
                <button @click="sidebarOpen = false" class="lg:hidden text-slate-400 hover:text-white">
                    ✕
                </button>
            </div>

            <nav class="flex-1 px-4 py-5 space-y-1.5 overflow-y-auto">
                <p class="px-3 text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Menu Utama</p>

                <a href="{{ route('dashboard') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <x-icon name="dashboard" class="w-5 h-5 shrink-0" />
                    <span>Dashboard Rekap</span>
                </a>

                <a href="{{ route('naskah.index') }}"
                    class="flex items-center justify-between px-3 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('naskah.*') ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="flex items-center gap-3">
                        <x-icon name="naskah" class="w-5 h-5 shrink-0" />
                        <span>Perputaran Naskah</span>
                    </span>
                    <!-- <span
                        class="text-[10px] font-semibold uppercase tracking-wide px-1.5 py-0.5 rounded {{ request()->routeIs('naskah.*') ? 'bg-white/20 text-white' : 'bg-slate-700 text-slate-300' }}">
                        Pre
                    </span> -->
                </a>

                <a href="{{ Route::has('orders.index') ? route('orders.index') : '#' }}"
                    class="flex items-center justify-between px-3 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('orders.*') ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="flex items-center gap-3">
                        <x-icon name="orders" class="w-5 h-5 shrink-0" />
                        <span>Daftar Order GCM</span>
                    </span>
                </a>

                @if (auth()->user()->isAdmin())
                    <div class="pt-5">
                        <p class="px-3 text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Administrator</p>
                        <a href="{{ Route::has('admin.users.index') ? route('admin.users.index') : '#' }}"
                            class="flex items-center justify-between px-3 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.users.*') ? 'bg-blue-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <span class="flex items-center gap-3">
                                <x-icon name="users" class="w-5 h-5 shrink-0" />
                                <span>Manajemen User & Akses</span>
                            </span>
                        </a>
                        <a href="{{ route('admin.customers.index') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.customers.*') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                            <x-icon name="building" class="w-5 h-5 shrink-0" />
                            <span>Master Customer</span>
                        </a>

                        <a href="{{ route('admin.sales.index') }}"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.sales.*') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                            <x-icon name="briefcase" class="w-5 h-5 shrink-0" />
                            <span>Master Sales</span>
                        </a>
                    </div>
                @endif
            </nav>

            <!-- Info Akun & Logout -->
            <div class="shrink-0 p-4 border-t border-white/10 bg-black/20">
                <div class="mb-3">
                    <p class="text-sm font-semibold text-white truncate">{{ auth()->user()->name }}</p>
                    <p class="text-xs text-slate-400 truncate">
                        {{ auth()->user()->department ?? 'Operasional' }}
                        &bull;
                        <span class="text-blue-400">{{ auth()->user()->isAdmin() ? 'Admin' : 'User' }}</span>
                    </p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="w-full py-2 px-3 rounded-lg bg-slate-800 hover:bg-red-600 text-slate-200 hover:text-white text-xs font-semibold inline-flex items-center justify-center gap-2 transition cursor-pointer">
                        <x-icon name="logout" class="w-4 h-4" />
                        <span>Logout</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Overlay mobile -->
        <div x-show="sidebarOpen" @click="sidebarOpen = false" x-cloak class="fixed inset-0 z-20 bg-black/50 lg:hidden">
        </div>

        <!-- Konten Utama -->
        <div class="flex-1 flex flex-col min-w-0">
            <header
                class="sticky top-0 z-10 h-16 bg-white border-b border-slate-200 flex items-center justify-between px-6">
                <div class="flex items-center gap-3">
                    <button @click="sidebarOpen = true"
                        class="lg:hidden p-2 rounded-lg text-slate-600 hover:bg-slate-100">
                        ☰
                    </button>
                    <h1 class="text-lg font-bold text-slate-800">@yield('header', 'Dashboard')</h1>
                </div>
                <div class="text-xs text-slate-500">
                    {{ now()->translatedFormat('d F Y') }}
                </div>
            </header>

            <main class="flex-1 p-6">
                @if (session('success'))
                    <div class="mb-5 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">
                        {{ session('success') }}
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-5 p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm">
                        {{ session('error') }}
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

</body>

</html>