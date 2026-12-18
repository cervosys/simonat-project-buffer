@extends('layouts.admin')

@section('title', 'Manajemen Pengguna')

@section('content')
<div class="space-y-6">

    {{-- HEADER & NOTIFIKASI --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Manajemen Pengguna</h1>
        </div>
        <div>
            <a href="{{ route('admin.crud_akun.create') }}" 
               class="inline-flex items-center gap-2 rounded-xl bg-blue-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800">
                <i class="fa-solid fa-user-plus"></i>
                <span>Tambah Pengguna</span>
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-800">
            <i class="fa-solid fa-circle-check text-xl text-emerald-600"></i>
            <span class="text-sm font-medium">{{ session('success') }}</span>
        </div>
    @endif

    {{-- RINGKASAN AKUN --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-100 bg-white p-4 sm:p-5 shadow-sm">
            <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-slate-400">Total Akun</p>
            <p class="mt-1 sm:mt-2 text-2xl sm:text-3xl font-extrabold text-slate-800">{{ $total }}</p>
        </div>
        <div class="rounded-2xl border border-slate-100 bg-white p-4 sm:p-5 shadow-sm">
            <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-slate-400">Admin</p>
            <p class="mt-1 sm:mt-2 text-2xl sm:text-3xl font-extrabold text-blue-900">{{ $totalAdmin }}</p>
        </div>
        <div class="rounded-2xl border border-slate-100 bg-white p-4 sm:p-5 shadow-sm">
            <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-slate-400">Akun Aktif</p>
            <p class="mt-1 sm:mt-2 text-2xl sm:text-3xl font-extrabold text-emerald-600">{{ $totalActive }}</p>
        </div>
        <div class="rounded-2xl border border-slate-100 bg-white p-4 sm:p-5 shadow-sm">
            <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-slate-400">Sedang Online</p>
            <p id="online-total" class="mt-1 sm:mt-2 text-2xl sm:text-3xl font-extrabold text-green-600">{{ $totalOnline }}</p>
        </div>
    </div>

    {{-- TABEL DATA PENGGUNA --}}
    <div class="rounded-2xl border border-slate-100 bg-white shadow-sm">
        
        {{-- PENCARIAN --}}
        <div class="border-b border-slate-100 p-4 sm:p-6">
            <form method="GET" action="{{ route('admin.crud_akun.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <div class="relative flex-1">
                    <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama, username, atau email..." 
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-10 pr-4 text-sm text-slate-700 focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-500">
                </div>

                <div class="w-full sm:w-48">
                    <select name="role" class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 px-3 text-sm text-slate-700 focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-500">
                        <option value="">Semua Peran</option>
                        <option value="admin" {{ $role === 'admin' ? 'selected' : '' }}>Admin</option>
                        <option value="user" {{ $role === 'user' ? 'selected' : '' }}>Pembudidaya</option>
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-slate-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-700">
                        <i class="fa-solid fa-filter"></i>
                        <span>Cari</span>
                    </button>
                    @if ($search || $role)
                        <a href="{{ route('admin.crud_akun.index') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- TABEL DENGAN KOLOM FOTO PROFIL TERPISAH --}}
        {{-- Tampilan HP: daftar kartu pengguna --}}
        <div class="sm:hidden divide-y divide-slate-100">
            @forelse ($users as $u)
                <div class="flex items-center gap-3 px-4 py-3">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-full bg-blue-100 font-bold text-blue-900 ring-2 ring-slate-100">
                        @if ($u->avatar_url)
                            <img src="{{ $u->avatar_url }}" alt="{{ $u->name }}" class="h-full w-full object-cover">
                        @else
                            <i class="fa-solid fa-user"></i>
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="font-bold text-slate-800 text-sm truncate">{{ $u->name }}</span>
                            @if ($u->isAdmin())
                                <span class="rounded-full bg-blue-50 px-2 py-0.5 text-[10px] font-semibold text-blue-700">Admin</span>
                            @else
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600">Pembudidaya</span>
                            @endif
                        </div>
                        <p class="font-mono text-[11px] text-slate-500 truncate">{{ '@' . $u->username }}</p>
                        <div class="mt-1 flex items-center gap-1.5" data-presence="{{ $u->id }}">
                            <span class="presence-dot h-2 w-2 shrink-0 rounded-full {{ $u->isOnline() ? 'bg-green-500 ring-4 ring-green-100' : 'bg-slate-300' }}"></span>
                            <span class="presence-label text-[11px] font-semibold {{ $u->isOnline() ? 'text-green-700' : 'text-slate-600' }}">{{ $u->presence_label }}</span>
                            <span class="presence-detail text-[10px] text-slate-400 truncate {{ $u->presence_detail ? '' : 'hidden' }}">{{ $u->presence_detail }}</span>
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center gap-1">
                        <a href="{{ route('admin.crud_akun.edit', $u) }}" class="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-50 text-blue-600" title="Edit">
                            <i class="fa-solid fa-pen-to-square text-sm"></i>
                        </a>
                        @if ($u->id !== auth()->id())
                            <form method="POST" action="{{ route('admin.crud_akun.destroy', $u) }}" data-confirm="Apakah Anda yakin ingin menghapus akun ini? Tindakan ini tidak dapat dibatalkan." data-confirm-title="Hapus Akun">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="flex h-9 w-9 items-center justify-center rounded-lg bg-rose-50 text-rose-600" title="Hapus">
                                    <i class="fa-solid fa-trash-can text-sm"></i>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="px-4 py-10 text-center text-slate-400">
                    <i class="fa-solid fa-users-slash text-3xl mb-2 text-slate-300"></i>
                    <p class="text-sm font-medium">Tidak ada data pengguna ditemukan.</p>
                </div>
            @endforelse
        </div>

        <div class="hidden sm:block overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-6 py-4 font-semibold text-center w-24">Foto Profil</th>
                        <th class="px-6 py-4 font-semibold">Pengguna</th>
                        <th class="px-6 py-4 font-semibold">Username</th>
                        <th class="px-6 py-4 font-semibold">Peran</th>
                        <th class="px-6 py-4 font-semibold">Status</th>
                        <th class="px-6 py-4 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $u)
                        <tr class="hover:bg-slate-50/50">
                            {{-- KOLOM FOTO PROFIL --}}
                            <td class="px-6 py-4 text-center">
                                <div class="flex justify-center">
                                    <div class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-full bg-blue-100 font-bold text-blue-900 ring-2 ring-slate-100">
                                        @if ($u->avatar_url)
                                            <img src="{{ $u->avatar_url }}" alt="{{ $u->name }}" class="h-full w-full object-cover">
                                        @else
                                            <i class="fa-solid fa-user"></i>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            {{-- KOLOM NAMA & EMAIL --}}
                            <td class="px-6 py-4">
                                <div class="font-bold text-slate-800">{{ $u->name }}</div>
                                <div class="text-xs text-slate-400">{{ $u->email ?? '-' }}</div>
                            </td>

                            <td class="px-6 py-4 font-mono text-xs text-slate-600">{{ $u->username }}</td>
                            <td class="px-6 py-4">
                                @if ($u->isAdmin())
                                    <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700">Admin</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">Pembudidaya</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap" data-presence="{{ $u->id }}">
                                <div class="flex items-center gap-2">
                                    <span class="presence-dot h-2.5 w-2.5 shrink-0 rounded-full {{ $u->isOnline() ? 'bg-green-500 ring-4 ring-green-100' : 'bg-slate-300' }}"></span>
                                    <div class="leading-tight">
                                        <p class="presence-label text-xs font-semibold {{ $u->isOnline() ? 'text-green-700' : 'text-slate-600' }}">{{ $u->presence_label }}</p>
                                        <p class="presence-detail text-[11px] text-slate-400 {{ $u->presence_detail ? '' : 'hidden' }}">{{ $u->presence_detail }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.crud_akun.edit', $u) }}" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-blue-600" title="Edit">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </a>

                                    @if ($u->id !== auth()->id())
                                        <form method="POST" action="{{ route('admin.crud_akun.destroy', $u) }}" data-confirm="Apakah Anda yakin ingin menghapus akun ini? Tindakan ini tidak dapat dibatalkan." data-confirm-title="Hapus Akun">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg p-2 text-slate-400 hover:bg-rose-50 hover:text-rose-600" title="Hapus">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-slate-400">
                                <i class="fa-solid fa-users-slash text-4xl mb-3 text-slate-300"></i>
                                <p class="text-base font-medium">Tidak ada data pengguna ditemukan.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="p-4 border-t border-slate-100">{{ $users->links() }}</div>
        @endif
    </div>

</div>

<script>
    // Perbarui status online/offline tiap 30 detik tanpa memuat ulang halaman.
    (function () {
        var cells = document.querySelectorAll('[data-presence]');
        if (!cells.length) return;

        var ids = Array.prototype.map.call(cells, function (c) { return c.dataset.presence; }).join(',');
        var url = @json(route('admin.crud_akun.status')) + '?ids=' + ids;

        function paint(cell, info) {
            var dot = cell.querySelector('.presence-dot');
            var label = cell.querySelector('.presence-label');
            var detail = cell.querySelector('.presence-detail');
            dot.className = 'presence-dot h-2.5 w-2.5 shrink-0 rounded-full ' + (info.online ? 'bg-green-500 ring-4 ring-green-100' : 'bg-slate-300');
            label.className = 'presence-label text-xs font-semibold ' + (info.online ? 'text-green-700' : 'text-slate-600');
            label.textContent = info.label;
            detail.textContent = info.detail || '';
            detail.classList.toggle('hidden', !info.detail);
        }

        function refresh() {
            fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (data) {
                    if (!data) return;
                    cells.forEach(function (c) {
                        var info = data.users[c.dataset.presence];
                        if (info) paint(c, info);
                    });
                    var total = document.getElementById('online-total');
                    if (total) total.textContent = data.online_total;
                })
                .catch(function () {});
        }

        setInterval(refresh, 30000);
    })();
</script>
@endsection