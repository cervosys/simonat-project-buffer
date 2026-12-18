@extends('layouts.admin')

@section('title', 'Edit Device')

@section('content')
<div class="space-y-6 max-w-4xl">

    {{-- HEADER & BUTTON KEMBALI --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Edit Device</h1>
        </div>
        <div>
            <a href="{{ route('admin.crud_device.index') }}"
                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Kembali</span>
            </a>
        </div>
    </div>

    {{-- ALERT ERRORS --}}
    @if ($errors->any())
    <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-rose-800">
        <div class="flex items-center gap-2 font-semibold mb-1">
            <i class="fa-solid fa-circle-exclamation text-rose-600"></i>
            <span>Terdapat kesalahan pengisian:</span>
        </div>
        <ul class="list-disc list-inside text-sm space-y-1 text-rose-700">
            @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    {{-- FORM CONTAINER --}}
    <div class="rounded-2xl border border-slate-100 bg-white shadow-sm">
        <form action="{{ route('admin.crud_device.update', $device->id) }}" method="POST" class="p-6 space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

                {{-- NAMA DEVICE --}}
                <div class="space-y-2">
                    <label for="name" class="block text-sm font-semibold text-slate-700">
                        Nama Device <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <i class="fa-solid fa-microchip absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="text"
                            name="name"
                            id="name"
                            value="{{ old('name', $device->name) }}"
                            placeholder="Contoh: SIMONAT Device 001"
                            required
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-10 pr-4 text-sm text-slate-700 focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-500 @error('name') border-rose-400 bg-rose-50/50 @enderror">
                    </div>
                </div>

                {{-- KODE / ID DEVICE --}}
                <div class="space-y-2">
                    <label for="device_code" class="block text-sm font-semibold text-slate-700">
                        ID Device <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <i class="fa-solid fa-barcode absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="text"
                            name="device_code"
                            id="device_code"
                            value="{{ old('device_code', $device->device_code) }}"
                            placeholder="Contoh: SIMONAT-001"
                            required
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-10 pr-4 text-sm font-mono text-slate-700 focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-500 @error('device_code') border-rose-400 bg-rose-50/50 @enderror">
                    </div>
                </div>

                {{-- LABEL / DESKRIPSI SINGKAT --}}
                <div class="space-y-2">
                    <label for="device_label" class="block text-sm font-semibold text-slate-700">
                        Label Device <span class="text-xs font-normal text-slate-400">(Opsional)</span>
                    </label>
                    <div class="relative">
                        <i class="fa-solid fa-tag absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="text"
                            name="device_label"
                            id="device_label"
                            value="{{ old('device_label', $device->device_label) }}"
                            placeholder="Contoh: Device 001"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-10 pr-4 text-sm text-slate-700 focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-500">
                    </div>
                </div>

                {{-- PEMBUDIDAYA --}}
                <div class="space-y-2">
                    <label for="user_id" class="block text-sm font-semibold text-slate-700">
                        Pembudidaya <span class="text-xs font-normal text-slate-400">(Opsional)</span>
                    </label>
                    <div class="relative">
                        <i class="fa-solid fa-user absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none"></i>
                        <select name="user_id"
                            id="user_id"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-10 pr-4 text-sm text-slate-700 focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-500">

                            <option value="">-- Belum ditautkan / Pilih Pembudidaya --</option>

                            @if(isset($users) && count($users) > 0)
                            @foreach ($users as $u)
                            <option value="{{ $u->id }}" {{ old('user_id', $device->user_id ?? '') == $u->id ? 'selected' : '' }}>
                                {{ $u->name }} ({{ $u->role == 'admin' ? 'Admin' : 'Pembudidaya' }})
                            </option>
                            @endforeach
                            @endif

                        </select>
                    </div>
                </div>

                {{-- LOKASI --}}
                <div class="space-y-2">
                    <label for="lokasi" class="block text-sm font-semibold text-slate-700">
                        Lokasi <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <i class="fa-solid fa-location-dot absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="text"
                            name="lokasi"
                            id="lokasi"
                            value="{{ old('lokasi', $device->lokasi) }}"
                            placeholder="Contoh: Kolam ATP IPB"
                            required
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-10 pr-4 text-sm text-slate-700 focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-500">
                    </div>
                </div>

                {{-- STATUS DEVICE --}}
                <div class="space-y-2">
                    <label for="status" class="block text-sm font-semibold text-slate-700">
                        Status <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <i class="fa-solid fa-signal absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none"></i>
                        <select name="status"
                            id="status"
                            required
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-10 pr-4 text-sm text-slate-700 focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-500">
                            <option value="1" {{ old('status', $device->status) == '1' ? 'selected' : '' }}>Aktif</option>
                            <option value="0" {{ old('status', $device->status) == '0' ? 'selected' : '' }}>Mati</option>
                        </select>
                    </div>
                </div>

                {{-- KAPASITAS MAKSIMAL PAKAN (KG) --}}
                <div class="space-y-2">
                    <label for="kapasitas_maks_kg" class="block text-sm font-semibold text-slate-700">
                        Kapasitas Maksimal Pakan (kg) <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <i class="fa-solid fa-weight-hanging absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="number"
                            step="0.01"
                            name="kapasitas_maks_kg"
                            id="kapasitas_maks_kg"
                            value="{{ old('kapasitas_maks_kg', $device->kapasitas_maks_kg) }}"
                            placeholder="10.00"
                            required
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-10 pr-4 text-sm text-slate-700 focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-500">
                    </div>
                </div>

                {{-- STOK PAKAN (KG) --}}
                <div class="space-y-2">
                    <label for="stok_pakan_kg" class="block text-sm font-semibold text-slate-700">
                        Stok Pakan Saat Ini (kg)
                    </label>
                    <div class="relative">
                        <i class="fa-solid fa-box-archive absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="number"
                            step="0.01"
                            name="stok_pakan_kg"
                            id="stok_pakan_kg"
                            value="{{ old('stok_pakan_kg', $device->stok_pakan_kg) }}"
                            placeholder="0.00"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-10 pr-4 text-sm text-slate-700 focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-500">
                    </div>
                </div>

            </div>

            {{-- TOMBOL AKSI --}}
            <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-6">
                <a href="{{ route('admin.crud_device.index') }}"
                    class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 transition">
                    Batal
                </a>
                <button type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-blue-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800">
                    <i class="fa-solid fa-pen-to-square"></i>
                    <span>Perbarui Device</span>
                </button>
            </div>

        </form>
    </div>

</div>
@endsection