@extends('layouts.admin')

@section('title', 'Profil Saya')

@section('content')
    <div class="max-w-3xl space-y-6">
        <div>
            <h2 class="text-xl sm:text-2xl font-bold text-slate-800">Profil Saya</h2>
        </div>

        @if (session('success'))
            <div class="flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-800">
                <i class="fa-solid fa-circle-check text-xl text-emerald-600"></i>
                <span class="text-sm font-medium">{{ session('success') }}</span>
            </div>
        @endif

        <!-- Card Kartu Profil Ringkas (Header Avatar & Nama) -->
        <div class="bg-white p-5 sm:p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-5">
            <div class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-full bg-blue-100 font-bold text-blue-900 text-3xl ring-4 ring-blue-50">
                @if (auth()->user()->avatar_url)
                    <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" class="h-full w-full object-cover">
                @else
                    <i class="fa-solid fa-user"></i>
                @endif
            </div>
            <div>
                <h3 class="text-lg font-bold text-slate-800">{{ auth()->user()->name }}</h3>
                <p class="text-sm text-slate-500">{{ auth()->user()->username }}</p>
                <span class="inline-block mt-2 text-xs font-semibold px-2.5 py-0.5 rounded-full {{ auth()->user()->role === 'admin' ? 'bg-blue-100 text-blue-800' : 'bg-slate-100 text-slate-700' }}">
                    {{ auth()->user()->role === 'admin' ? 'Admin' : (auth()->user()->role === 'user' ? 'Pembudidaya' : ucfirst(auth()->user()->role)) }}
                </span>
            </div>
        </div>

        <!-- Form Pengelolaan Foto Profil -->
        <div x-data="{ preview: null }" class="bg-white p-5 sm:p-6 rounded-2xl shadow-sm border border-slate-100">
            <h3 class="font-bold text-slate-800 mb-4 border-b border-slate-100 pb-3">Foto Profil</h3>

            <div class="flex flex-col sm:flex-row sm:items-center gap-5">
                <!-- Pratinjau (Preview) Foto Baru/Lama -->
                <div class="shrink-0">
                    <template x-if="preview">
                        <img :src="preview" alt="Pratinjau Foto" class="w-24 h-24 rounded-full object-cover ring-4 ring-blue-50">
                    </template>
                    <div x-show="!preview">
                        @if (auth()->user()->avatar_url)
                            <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" class="w-24 h-24 rounded-full object-cover ring-4 ring-blue-50">
                        @else
                            <div class="w-24 h-24 rounded-full bg-blue-100 flex items-center justify-center text-blue-900 text-3xl ring-4 ring-blue-50">
                                <i class="fa-solid fa-user"></i>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="flex-1 min-w-0">
                    <form method="POST" action="{{ route('profile.avatar.update') }}" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        <label class="block">
                            <span class="sr-only">Pilih foto</span>
                            <input type="file" name="avatar" accept="image/png,image/jpeg,image/webp" required
                                @change="const f = $event.target.files[0]; preview = f ? URL.createObjectURL(f) : null"
                                class="block w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-blue-50 file:text-blue-900 hover:file:bg-blue-100 cursor-pointer">
                        </label>
                        <p class="text-xs text-slate-400">Format JPG, PNG, atau WEBP. Maksimal 2 MB.</p>

                        @error('avatar')
                            <p class="text-xs text-red-600">{{ $message }}</p>
                        @enderror

                        <div class="flex flex-wrap gap-2">
                            <button type="submit" x-bind:disabled="!preview"
                                class="bg-blue-900 hover:bg-blue-950 disabled:opacity-40 disabled:cursor-not-allowed text-white text-sm font-bold px-4 py-2 rounded-xl shadow-sm transition">
                                <i class="fa-solid fa-upload mr-1"></i> Simpan Foto
                            </button>
                        </div>
                    </form>

                    @if (auth()->user()->avatar_url)
                        <form method="POST" action="{{ route('profile.avatar.destroy') }}" class="mt-2" data-confirm="Apakah Anda yakin ingin menghapus foto profil?" data-confirm-title="Hapus Foto Profil">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-sm text-red-600 hover:text-red-800 font-medium">
                                <i class="fa-solid fa-trash mr-1"></i> Hapus foto
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <!-- Data Akun Detail -->
        <div class="bg-white p-5 sm:p-6 rounded-2xl shadow-sm border border-slate-100">
            <h3 class="font-bold text-slate-800 mb-4 border-b border-slate-100 pb-3">Rincian Akun</h3>

            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 text-sm">
                <div>
                    <dt class="text-xs text-slate-500">Nama Lengkap</dt>
                    <dd class="font-medium text-slate-800 break-words">{{ auth()->user()->name }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Username</dt>
                    <dd class="font-medium text-slate-800 break-words">{{ auth()->user()->username }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Email</dt>
                    <dd class="font-medium text-slate-800 break-words">{{ auth()->user()->email ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Peran / Role</dt>
                    <dd class="font-medium text-slate-800 capitalize">
                        {{ auth()->user()->role === 'admin' ? 'Admin' : (auth()->user()->role === 'user' ? 'Pembudidaya' : auth()->user()->role) }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Status Akun</dt>
                    <dd>
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-full {{ auth()->user()->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ auth()->user()->is_active ? 'bg-emerald-500' : 'bg-red-500' }}"></span>
                            {{ auth()->user()->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Terdaftar Sejak</dt>
                    <dd class="font-medium text-slate-800">
                        {{ auth()->user()->created_at ? auth()->user()->created_at->translatedFormat('d F Y') : '-' }}
                    </dd>
                </div>
            </dl>

            <div class="mt-6 rounded-xl bg-slate-50 p-3 text-xs text-slate-500 flex items-center gap-2">
                <i class="fa-solid fa-circle-info text-blue-600"></i>
                <span>Untuk mengubah nama, username, email, atau kata sandi, silakan hubungi Administrator.</span>
            </div>
        </div>
    </div>
@endsection