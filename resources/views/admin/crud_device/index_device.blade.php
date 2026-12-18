@extends('layouts.admin')

@section('title', 'Manajemen Device')

@section('content')
<div class="space-y-6">

    {{-- HEADER & NOTIFIKASI --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Manajemen Device</h1>
        </div>
        <div>
            <a href="{{ route('admin.crud_device.create') }}" 
               class="inline-flex items-center gap-2 rounded-xl bg-blue-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800">
                <i class="fa-solid fa-plus"></i>
                <span>Tambah Device</span>
            </a>
        </div>
    </div>

    {{-- ALERT SUCCESS --}}
    @if (session('success'))
        <div class="flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-800">
            <i class="fa-solid fa-circle-check text-xl text-emerald-600"></i>
            <span class="text-sm font-medium">{{ session('success') }}</span>
        </div>
    @endif

    {{-- ALERT ERRORS --}}
    @if ($errors->any())
        <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-rose-800">
            <div class="flex items-center gap-2 font-semibold mb-1">
                <i class="fa-solid fa-circle-exclamation text-rose-600"></i>
                <span>Terjadi Kesalahan:</span>
            </div>
            <ul class="list-disc list-inside text-sm space-y-1 text-rose-700">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- RINGKASAN STOK / STATISTIK --}}
    <div class="grid grid-cols-3 gap-2 sm:gap-4">
        <div class="flex items-center justify-between rounded-2xl border border-slate-100 bg-white p-3 sm:p-5 shadow-sm">
            <div>
                <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wide sm:tracking-wider text-slate-400 leading-tight">Total Device</p>
                <p class="mt-1 sm:mt-2 text-2xl sm:text-3xl font-extrabold text-slate-800">{{ $totalDevice }}</p>
            </div>
            <div class="hidden sm:flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50 text-blue-900">
                <i class="fa-solid fa-microchip text-xl"></i>
            </div>
        </div>

        <div class="flex items-center justify-between rounded-2xl border border-slate-100 bg-white p-3 sm:p-5 shadow-sm">
            <div>
                <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wide sm:tracking-wider text-slate-400 leading-tight">Perangkat Aktif</p>
                <p class="mt-1 sm:mt-2 text-2xl sm:text-3xl font-extrabold text-emerald-600">{{ $deviceHidup }}</p>
            </div>
            <div class="hidden sm:flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                <i class="fa-solid fa-wifi text-xl"></i>
            </div>
        </div>

        <div class="flex items-center justify-between rounded-2xl border border-slate-100 bg-white p-3 sm:p-5 shadow-sm">
            <div>
                <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wide sm:tracking-wider text-slate-400 leading-tight">Perangkat Mati</p>
                <p class="mt-1 sm:mt-2 text-2xl sm:text-3xl font-extrabold text-slate-400">{{ $deviceMati }}</p>
            </div>
            <div class="hidden sm:flex h-12 w-12 items-center justify-center rounded-xl bg-slate-100 text-slate-400">
                <i class="fa-solid fa-signal-slash text-xl"></i>
            </div>
        </div>
    </div>

    {{-- TABEL DATA DEVICE --}}
    <div class="rounded-2xl border border-slate-100 bg-white shadow-sm">
        
        {{-- PENCARIAN & FILTER --}}
        <div class="border-b border-slate-100 p-4 sm:p-6">
            <form method="GET" action="{{ route('admin.crud_device.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <div class="relative flex-1">
                    <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama device, ID, atau lokasi..." 
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-10 pr-4 text-sm text-slate-700 focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-500">
                </div>

                <div class="w-full sm:w-48">
                    <select name="status" class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 px-3 text-sm text-slate-700 focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-500">
                        <option value="semua">Semua Status</option>
                        <option value="1" {{ request('status') == '1' ? 'selected' : '' }}>Aktif</option>
                        <option value="0" {{ request('status') == '0' ? 'selected' : '' }}>Mati</option>
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-slate-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-700">
                        <i class="fa-solid fa-filter"></i>
                        <span>Cari</span>
                    </button>
                    @if (request('search') || (request('status') && request('status') !== 'semua'))
                        <a href="{{ route('admin.crud_device.index') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- TABEL --}}
        {{-- Tampilan HP: daftar kartu device --}}
        <div class="sm:hidden divide-y divide-slate-100">
            @forelse ($devices as $device)
                <div class="px-4 py-3.5">
                    <div class="flex items-start gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-900">
                            <i class="fa-solid fa-microchip"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-slate-800 text-sm truncate">{{ $device->name }} <span class="font-normal text-slate-400 text-xs">· {{ $device->device_label ?? '-' }}</span></span>
                                @if($device->status == 1)
                                    <span class="shrink-0 inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Aktif</span>
                                @else
                                    <span class="shrink-0 inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-500"><span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span> Mati</span>
                                @endif
                            </div>
                            <p class="font-mono text-[11px] font-semibold text-slate-600">{{ $device->device_code }}</p>
                            <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-slate-500">
                                <span><i class="fa-regular fa-user text-slate-400"></i> {{ $device->user->name ?? 'Belum ditautkan' }}</span>
                                <span><i class="fa-solid fa-location-dot text-rose-500"></i> {{ $device->lokasi }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="mt-2.5 flex items-center gap-3">
                        <div class="flex-1">
                            <div class="flex justify-between text-[11px] mb-1">
                                <span class="text-slate-500">Stok pakan</span>
                                <span class="font-semibold text-slate-700">{{ number_format($device->stok_pakan_kg, 2, ',', '.') }} / {{ number_format($device->kapasitas_maks_kg, 2, ',', '.') }} kg</span>
                            </div>
                            <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full bg-blue-900 rounded-full" style="width: {{ min(100, max(0, $device->stok_pakan_persen ?? 0)) }}%"></div>
                            </div>
                        </div>
                        <a href="{{ route('admin.crud_device.edit', $device->id) }}" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600" title="Edit">
                            <i class="fa-solid fa-pen-to-square text-sm"></i>
                        </a>
                        <form action="{{ route('admin.crud_device.destroy', $device->id) }}" method="POST" data-confirm="Apakah Anda yakin ingin menghapus device ini? Tindakan ini tidak dapat dibatalkan." data-confirm-title="Hapus Device">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="flex h-9 w-9 items-center justify-center rounded-lg bg-rose-50 text-rose-600" title="Hapus">
                                <i class="fa-solid fa-trash-can text-sm"></i>
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="px-4 py-10 text-center text-slate-400">
                    <i class="fa-solid fa-box-open text-3xl mb-2 text-slate-300"></i>
                    <p class="text-sm font-medium">Tidak ada data device ditemukan.</p>
                </div>
            @endforelse
        </div>

        <div class="hidden sm:block overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-6 py-4 font-semibold">Perangkat</th>
                        <th class="px-6 py-4 font-semibold">ID Device</th>
                        <th class="px-6 py-4 font-semibold">Pembudidaya</th>
                        <th class="px-6 py-4 font-semibold">Lokasi</th>
                        <th class="px-6 py-4 font-semibold">Stok Pakan</th>
                        <th class="px-6 py-4 font-semibold">Status</th>
                        <th class="px-6 py-4 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($devices as $device)
                        <tr class="hover:bg-slate-50/50">
                            {{-- PERANGKAT --}}
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-900">
                                        <i class="fa-solid fa-microchip text-lg"></i>
                                    </div>
                                    <div>
                                        <div class="font-bold text-slate-800">{{ $device->name }}</div>
                                        <div class="text-xs text-slate-400">{{ $device->device_label ?? '-' }}</div>
                                    </div>
                                </div>
                            </td>

                            {{-- ID DEVICE --}}
                            <td class="px-6 py-4 font-mono text-xs font-semibold text-slate-700">
                                {{ $device->device_code }}
                            </td>

                            {{-- PEMBUDIDAYA --}}
                            <td class="px-6 py-4">
                                @if($device->user)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700">
                                        <i class="fa-regular fa-user text-slate-400"></i>
                                        {{ $device->user->name }}
                                    </span>
                                @else
                                    <span class="text-xs text-slate-400 italic">Belum ditautkan</span>
                                @endif
                            </td>

                            {{-- LOKASI --}}
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-1.5 text-slate-600">
                                    <i class="fa-solid fa-location-dot text-rose-500"></i>
                                    <span>{{ $device->lokasi }}</span>
                                </div>
                            </td>

                            {{-- STOK PAKAN --}}
                            <td class="px-6 py-4 min-w-[160px]">
                                <div class="font-bold text-slate-800">
                                    {{ number_format($device->stok_pakan_kg, 2, ',', '.') }} kg
                                </div>
                                <div class="text-xs text-slate-400 mb-1.5">
                                    dari {{ number_format($device->kapasitas_maks_kg, 2, ',', '.') }} kg
                                </div>
                                <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full bg-blue-900 rounded-full" style="width: {{ min(100, max(0, $device->stok_pakan_persen ?? 0)) }}%"></div>
                                </div>
                            </td>

                            {{-- STATUS --}}
                            <td class="px-6 py-4">
                                @if($device->status == 1)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-500">
                                        <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span> Mati
                                    </span>
                                @endif
                            </td>

                            {{-- AKSI --}}
                            <td class="px-6 py-4 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.crud_device.edit', $device->id) }}" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-blue-600" title="Edit">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </a>

                                    <form action="{{ route('admin.crud_device.destroy', $device->id) }}" method="POST" data-confirm="Apakah Anda yakin ingin menghapus device ini? Tindakan ini tidak dapat dibatalkan." data-confirm-title="Hapus Device">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg p-2 text-slate-400 hover:bg-rose-50 hover:text-rose-600" title="Hapus">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-slate-400">
                                <i class="fa-solid fa-box-open text-4xl mb-3 text-slate-300"></i>
                                <p class="text-base font-medium">Tidak ada data device ditemukan.</p>
                            </td>
                        </tr>
                    @endempty
                </tbody>
            </table>
        </div>

        @if (method_exists($devices, 'hasPages') && $devices->hasPages())
            <div class="p-4 border-t border-slate-100">{{ $devices->links() }}</div>
        @endif
    </div>

</div>
@endsection