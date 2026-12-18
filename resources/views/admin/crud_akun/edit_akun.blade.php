@extends('layouts.admin')

@section('title', 'Edit Pengguna')

@section('content')
    <div class="max-w-3xl space-y-6">

        {{-- TOMBOL KEMBALI --}}
        <a href="{{ route('admin.crud_akun.index') }}" class="inline-flex items-center text-sm text-slate-500 hover:text-blue-900 font-medium">
            <i class="fa-solid fa-arrow-left mr-2"></i> Kembali ke Daftar Pengguna
        </a>

        <div>
            <h1 class="text-2xl font-bold text-slate-800">Edit Pengguna</h1>
        </div>

        {{-- FORM EDIT AKUN --}}
        <form method="POST" action="{{ route('admin.crud_akun.update', $user) }}" enctype="multipart/form-data" class="bg-white p-5 sm:p-6 rounded-2xl shadow-sm border border-slate-100 space-y-5">
            @csrf
            @method('PUT')

            @php
                $field = 'w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-900/30';
            @endphp

            {{-- FOTO PROFIL --}}
            <div x-data="{ preview: null }">
                <label class="block text-xs font-bold text-slate-700 mb-2">Foto Profil <span class="font-normal text-slate-400">(opsional)</span></label>
                
                <div class="flex items-center gap-4 mb-3">
                    <div class="shrink-0">
                        <template x-if="preview">
                            <img :src="preview" class="w-16 h-16 rounded-full object-cover ring-2 ring-blue-100">
                        </template>
                        <div x-show="!preview">
                            @if ($user->avatar_url)
                                <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-16 h-16 rounded-full object-cover ring-2 ring-blue-100">
                            @else
                                <div class="w-16 h-16 rounded-full bg-blue-100 flex items-center justify-center text-blue-900 text-2xl font-bold ring-2 ring-blue-50">
                                    <i class="fa-solid fa-user"></i>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="flex-1">
                        <input
                            type="file"
                            name="avatar"
                            accept=".jpeg,.jpg,.png,.webp"
                            @change="const f = $event.target.files[0]; preview = f ? URL.createObjectURL(f) : null"
                            class="{{ $field }} file:mr-3 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer"
                        >
                        <p class="text-xs text-slate-400 mt-1">Format JPG, PNG, WEBP. Maksimal 2 MB.</p>
                    </div>
                </div>

                @error('avatar')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                {{-- NAMA LENGKAP --}}
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required maxlength="255" class="{{ $field }}">
                    @error('name')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- USERNAME --}}
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Username</label>
                    <input type="text" name="username" value="{{ old('username', $user->username) }}" required maxlength="255" class="{{ $field }}">
                    @error('username')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- EMAIL --}}
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Email <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" maxlength="255" class="{{ $field }}">
                    @error('email')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- PASSWORD --}}
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Password Baru <span class="font-normal text-slate-400">(kosongkan jika tidak diganti)</span></label>
                    <input type="password" name="password" minlength="8" placeholder="••••••••" class="{{ $field }}">
                    @error('password')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- PERAN / ROLE --}}
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Peran</label>
                    <select name="role" required class="{{ $field }}">
                        <option value="admin" @selected(old('role', $user->role) === 'admin')>Admin</option>
                        <option value="user" @selected(old('role', $user->role) === 'user')>Pembudidaya</option>
                    </select>
                    @error('role')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- STATUS AKUN --}}
                <div class="flex items-center pt-2">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" class="rounded border-slate-300" @checked(old('is_active', $user->is_active))>
                        Akun aktif (dapat login)
                    </label>
                </div>
            </div>

            {{-- TOMBOL AKSI --}}
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                <a href="{{ route('admin.crud_akun.index') }}" class="text-sm text-slate-600 hover:text-slate-900 px-4 py-2">
                    Batal
                </a>
                <button type="submit" class="bg-blue-900 hover:bg-blue-950 text-white text-sm font-bold px-5 py-2.5 rounded-xl shadow-sm transition">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
@endsection