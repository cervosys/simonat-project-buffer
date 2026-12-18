
@extends('layouts.admin')

{{-- Mengatur judul halaman pada layout utama. --}}
@section('title', 'Tambah Pengguna')

@section('content')
    {{-- Membatasi lebar konten agar form tidak terlalu lebar. --}}
    <div class="max-w-3xl">

        {{-- Tombol untuk kembali ke halaman daftar pengguna. --}}
        <a href="{{ route('admin.crud_akun.index') }}" class="text-sm text-slate-500 hover:text-blue-900">
            <i class="fa-solid fa-arrow-left mr-1"></i> Kembali
        </a>

        {{-- Judul halaman tambah pengguna. --}}
        <h2 class="text-xl sm:text-2xl font-bold text-slate-800 mt-2 mb-6">Tambah Pengguna</h2>

        {{-- Form untuk mengirim data akun baru ke controller, termasuk file avatar. --}}
        <form method="POST" action="{{ route('admin.crud_akun.store') }}" enctype="multipart/form-data" class="bg-white p-5 sm:p-6 rounded-2xl shadow-sm border border-slate-100">

            {{-- Token CSRF untuk membantu melindungi form dari permintaan tidak sah. --}}
            @csrf

            {{-- Menyimpan kumpulan class Tailwind agar dapat digunakan berulang kali pada input. --}}
            @php
                $field = 'w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-900/30';
            @endphp

            {{-- Membuat form menjadi dua kolom pada layar berukuran sedang atau lebih besar. --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                {{-- BAGIAN FOTO PROFIL (OPSIONAL) --}}
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                        Foto Profil <span class="font-normal text-slate-400">(opsional)</span>
                    </label>

                    <input
                        type="file"
                        name="avatar"
                        accept=".jpeg,.jpg,.png,.webp"
                        class="{{ $field }} file:mr-3 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer"
                    >

                    @error('avatar')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- BAGIAN NAMA LENGKAP --}}
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap</label>

                    <input
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        required
                        maxlength="255"
                        class="{{ $field }}"
                    >

                    @error('name')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- BAGIAN USERNAME --}}
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Username</label>

                    <input
                        type="text"
                        name="username"
                        value="{{ old('username') }}"
                        required
                        maxlength="255"
                        autocomplete="username"
                        class="{{ $field }}"
                    >

                    @error('username')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- BAGIAN EMAIL --}}
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                        Email <span class="font-normal text-slate-400">(opsional)</span>
                    </label>

                    <input
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        maxlength="255"
                        class="{{ $field }}"
                    >

                    @error('email')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- BAGIAN PASSWORD --}}
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Password</label>

                    <input
                        type="password"
                        name="password"
                        autocomplete="new-password"
                        required
                        minlength="8"
                        class="{{ $field }}"
                    >

                    @error('password')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- BAGIAN PERAN AKUN --}}
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Peran</label>

                    <select name="role" required class="{{ $field }}">
                        <option value="admin" @selected(old('role', \App\Models\User::ROLE_ADMIN) === 'admin')>
                            Admin
                        </option>

                        <option value="user" @selected(old('role', \App\Models\User::ROLE_ADMIN) === 'user')>
                            Pembudidaya
                        </option>
                    </select>

                    @error('role')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- BAGIAN STATUS AKUN --}}
                <div class="flex items-end">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700 pb-2">
                        <input type="hidden" name="is_active" value="0">

                        <input
                            type="checkbox"
                            name="is_active"
                            value="1"
                            class="rounded border-slate-300"
                            @checked(old('is_active', '1') == '1')
                        >

                        Akun aktif (dapat login)
                    </label>
                </div>
            </div>

            {{-- BAGIAN TOMBOL FORM --}}
            <div class="flex items-center justify-end gap-3 mt-6">
                <a href="{{ route('admin.crud_akun.index') }}" class="text-sm text-slate-600 hover:text-slate-900 px-4 py-2">
                    Batal
                </a>

                <button type="submit" class="bg-blue-900 hover:bg-blue-950 text-white text-sm font-bold px-5 py-2.5 rounded-xl shadow-sm">
                    Buat Akun
                </button>
            </div>
        </form>
    </div>
@endsection
