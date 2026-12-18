<header class="mb-6 flex items-center justify-between gap-3">
    <!-- Tombol Toggle Sidebar -->
    <button type="button"
        @click="sidebarOpen = !sidebarOpen"
        aria-label="Buka atau tutup menu navigasi"
        class="shrink-0 rounded-lg p-2 text-2xl text-slate-600 transition hover:bg-slate-200 hover:text-blue-900 focus:outline-none focus:ring-2 focus:ring-blue-500">
        <i class="fa-solid fa-bars"></i>
    </button>

    <!-- Profil Dropdown -->
    <div x-data="{ open: false }" class="relative">
        <button type="button"
            @click="open = !open"
            :aria-expanded="open"
            class="flex items-center gap-2 rounded-xl p-1 transition hover:bg-slate-200 sm:gap-3">

            <!-- Avatar / Foto Profil Dinamis -->
            <div class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-full bg-blue-100 font-bold text-blue-900">
                @if (auth()->check() && auth()->user()->avatar_url)
                <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" class="h-full w-full object-cover">
                @else
                <i class="fa-solid fa-user"></i>
                @endif
            </div>

            <!-- Nama & Role -->
            <div class="hidden text-left sm:block">
                <p class="text-sm font-bold leading-tight text-slate-800">
                    {{ auth()->user()->name ?? 'Pengguna' }}
                </p>
                <p class="text-xs text-slate-500 capitalize">
                    @if (auth()->user()->role === 'admin')
                    Admin
                    @elseif (auth()->user()->role === 'user')
                    Pembudidaya
                    @else
                    {{ auth()->user()->role ?? 'User' }}
                    @endif
                </p>
            </div>
            <i class="fa-solid fa-chevron-down ml-1 text-xs text-slate-400"></i>
        </button>

        <!-- Dropdown Menu -->
        <div x-show="open"
            @click.outside="open = false"
            @keydown.escape.window="open = false"
            x-transition:enter="transition ease-out duration-100"
            x-transition:enter-start="transform opacity-0 scale-95"
            x-transition:enter-end="transform opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-75"
            x-transition:leave-start="transform opacity-100 scale-100"
            x-transition:leave-end="transform opacity-0 scale-95"
            class="absolute right-0 z-50 mt-2 w-48 rounded-xl border border-slate-100 bg-white py-2 shadow-lg"
            x-cloak>

            <!-- Tautan ke halaman profil -->
            <a href="{{ route('profile.show') }}" class="flex items-center gap-2 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">
                <i class="fa-regular fa-id-badge text-slate-400"></i>
                Lihat Profil
            </a>

            <div class="my-1 border-t border-slate-100"></div>

            <!-- Form Logout -->
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex w-full items-center gap-2 px-4 py-2 text-left text-sm font-medium text-red-600 hover:bg-red-50">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    Keluar / Logout
                </button>
            </form>
        </div>
    </div>
</header>
