<!-- Overlay Sidebar untuk HP -->
<div x-show="sidebarOpen"
    x-transition.opacity
    @click="sidebarOpen = false"
    class="fixed inset-0 z-30 bg-black/40 md:hidden"
    style="display: none;"
    x-cloak>
</div>

<!-- Sidebar Kiri -->
<aside
    :class="sidebarOpen
        ? 'fixed inset-y-0 left-0 z-40 w-64 p-4 translate-x-0 md:static md:p-6'
        : 'fixed inset-y-0 left-0 z-40 w-64 p-4 -translate-x-full md:static md:w-20 md:p-4 md:translate-x-0'"
    class="flex shrink-0 flex-col justify-between overflow-hidden bg-blue-900 text-white transition-all duration-300 ease-in-out">

    <div>
        <!-- Logo Header Sidebar -->
        <div class="mb-8 flex items-center gap-3 overflow-hidden whitespace-nowrap px-2">
            <img src="{{ asset('img/logo-putih.png') }}" alt="Logo SIMONAT" class="h-9 w-9 shrink-0 object-contain">
            <h1 x-show="sidebarOpen" x-transition.opacity class="text-2xl font-bold tracking-wider text-white">
                SIMONAT
            </h1>
        </div>

        <!-- Menu Navigasi -->
        <nav class="space-y-2">

            @if (auth()->check())
                {{-- MENU DASHBOARD (ADMIN & PEMBUDIDAYA) --}}
                @if (auth()->user()->role === 'admin')
                    @if (Route::has('admin.dashboard'))
                    <a href="{{ route('admin.dashboard') }}"
                        @click="if (window.innerWidth < 768) sidebarOpen = false"
                        :class="sidebarOpen ? 'justify-start' : 'justify-center'"
                        class="flex items-center gap-3 rounded-xl p-3 font-medium transition-all {{ request()->routeIs('admin.dashboard') ? 'bg-blue-800 text-white shadow-sm' : 'text-blue-100 hover:bg-blue-800/60 hover:text-white' }}"
                        title="Dashboard Admin">
                        <i class="fa-solid fa-house shrink-0 text-lg"></i>
                        <span x-show="sidebarOpen" x-transition.opacity class="whitespace-nowrap">
                            Dashboard Admin
                        </span>
                    </a>
                    @endif
                @elseif (auth()->user()->role === 'user')
                    @if (Route::has('pembudidaya.dashboard'))
                    <a href="{{ route('pembudidaya.dashboard') }}"
                        @click="if (window.innerWidth < 768) sidebarOpen = false"
                        :class="sidebarOpen ? 'justify-start' : 'justify-center'"
                        class="flex items-center gap-3 rounded-xl p-3 font-medium transition-all {{ request()->routeIs('pembudidaya.dashboard') ? 'bg-blue-800 text-white shadow-sm' : 'text-blue-100 hover:bg-blue-800/60 hover:text-white' }}"
                        title="Dashboard">
                        <i class="fa-solid fa-house shrink-0 text-lg"></i>
                        <span x-show="sidebarOpen" x-transition.opacity class="whitespace-nowrap">
                            Dashboard
                        </span>
                    </a>
                    @endif
                @endif

                {{-- MENU KHUSUS ADMIN --}}
                @if (auth()->user()->role === 'admin')
                    {{-- Manajemen Pengguna --}}
                    @if (Route::has('admin.crud_akun.index'))
                    <a href="{{ route('admin.crud_akun.index') }}"
                        @click="if (window.innerWidth < 768) sidebarOpen = false"
                        :class="sidebarOpen ? 'justify-start' : 'justify-center'"
                        class="flex items-center gap-3 rounded-xl p-3 font-medium transition-all {{ request()->routeIs('admin.crud_akun.*') ? 'bg-blue-800 text-white shadow-sm' : 'text-blue-100 hover:bg-blue-800/60 hover:text-white' }}"
                        title="Manajemen Pengguna">
                        <i class="fa-solid fa-users shrink-0 text-lg"></i>
                        <span x-show="sidebarOpen" x-transition.opacity class="whitespace-nowrap">
                            Manajemen Pengguna
                        </span>
                    </a>
                    @endif

                    {{-- Manajemen Device (CRUD Device) --}}
                    @if (Route::has('admin.crud_device.index'))
                    <a href="{{ route('admin.crud_device.index') }}"
                        @click="if (window.innerWidth < 768) sidebarOpen = false"
                        :class="sidebarOpen ? 'justify-start' : 'justify-center'"
                        class="flex items-center gap-3 rounded-xl p-3 font-medium transition-all {{ request()->routeIs('admin.crud_device.*') ? 'bg-blue-800 text-white shadow-sm' : 'text-blue-100 hover:bg-blue-800/60 hover:text-white' }}"
                        title="Manajemen Device">
                        <i class="fa-solid fa-microchip shrink-0 text-lg"></i>
                        <span x-show="sidebarOpen" x-transition.opacity class="whitespace-nowrap">
                            Manajemen Device
                        </span>
                    </a>
                    @endif
                @endif

                {{-- MENU UMUM (MONITORING & PAKAN) --}}
                {{-- Monitoring --}}
                @if (Route::has('monitoring'))
                <a href="{{ route('monitoring') }}"
                    @click="if (window.innerWidth < 768) sidebarOpen = false"
                    :class="sidebarOpen ? 'justify-start' : 'justify-center'"
                    class="flex items-center gap-3 rounded-xl p-3 font-medium transition-all {{ request()->routeIs('monitoring') ? 'bg-blue-800 text-white shadow-sm' : 'text-blue-100 hover:bg-blue-800/60 hover:text-white' }}"
                    title="Monitoring">
                    <i class="fa-solid fa-chart-line shrink-0 text-lg"></i>
                    <span x-show="sidebarOpen" x-transition.opacity class="whitespace-nowrap">
                        Monitoring
                    </span>
                </a>
                @endif

                {{-- Pakan --}}
                @if (Route::has('pakan.index'))
                <a href="{{ route('pakan.index') }}"
                    @click="if (window.innerWidth < 768) sidebarOpen = false"
                    :class="sidebarOpen ? 'justify-start' : 'justify-center'"
                    class="flex items-center gap-3 rounded-xl p-3 font-medium transition-all {{ request()->routeIs('pakan.*') ? 'bg-blue-800 text-white shadow-sm' : 'text-blue-100 hover:bg-blue-800/60 hover:text-white' }}"
                    title="Pakan">
                    <i class="fa-solid fa-fish shrink-0 text-lg"></i>
                    <span x-show="sidebarOpen" x-transition.opacity class="whitespace-nowrap">
                        Pakan
                    </span>
                </a>
                @endif

                {{-- Device Khusus Pembudidaya --}}
                @if (auth()->user()->role === 'user' && Route::has('pembudidaya.device.index'))
                <a href="{{ route('pembudidaya.device.index') }}"
                    @click="if (window.innerWidth < 768) sidebarOpen = false"
                    :class="sidebarOpen ? 'justify-start' : 'justify-center'"
                    class="flex items-center gap-3 rounded-xl p-3 font-medium transition-all {{ request()->routeIs('pembudidaya.device.*') ? 'bg-blue-800 text-white shadow-sm' : 'text-blue-100 hover:bg-blue-800/60 hover:text-white' }}"
                    title="Device">
                    <i class="fa-solid fa-hard-drive shrink-0 text-lg"></i>
                    <span x-show="sidebarOpen" x-transition.opacity class="whitespace-nowrap">
                        Device
                    </span>
                </a>
                @endif
            @endif

        </nav>
    </div>
</aside>