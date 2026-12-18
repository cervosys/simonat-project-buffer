<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIMONAT - Device</title>

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>

<body x-data="{ sidebarOpen: window.innerWidth >= 768 }" class="min-h-screen overflow-x-hidden bg-slate-100 font-sans antialiased">

    <!-- Layout Utama -->
    <div class="flex min-h-screen">

        <!-- 1. Panggil Sidebar -->
        @include('layouts.partials.sidebar')

        <!-- Konten Utama -->
        <main class="min-w-0 flex-1 p-4 sm:p-6 lg:p-8 overflow-y-auto">

            <!-- 2. Panggil Navbar / Header -->
            @include('layouts.partials.navbar')

            <!-- Judul Halaman -->
            <section class="mb-6 text-center sm:mb-8">
                <h2 class="text-xl font-bold text-slate-800 sm:text-2xl">
                    Device Saya
                </h2>
            </section>

            <!-- Card Container (Fokus 1 Kolom Terpusat / Max-w-xl) -->
            <section class="mx-auto flex w-full max-w-xl flex-col gap-6">

                @forelse ($devices as $device)
                    <article class="min-w-0 rounded-2xl border border-slate-100 bg-white p-5 shadow-sm sm:p-6 transition hover:shadow-md">
                        
                        <!-- Header Device -->
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-5">
                            <div class="flex min-w-0 items-center gap-3 sm:gap-4">
                                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-100 text-blue-900">
                                    <i class="fa-solid fa-microchip text-xl"></i>
                                </div>
                                <div class="min-w-0">
                                    <h3 class="text-lg font-bold text-slate-800">{{ $device->name }}</h3>
                                    <p class="text-xs text-slate-500">{{ $device->device_label ?? '-' }}</p>
                                </div>
                            </div>

                            <!-- Badge Status -->
                            @if ($device->status == 1)
                                <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                    Hidup
                                </span>
                            @else
                                <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-rose-200 bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-700">
                                    <span class="h-2 w-2 rounded-full bg-rose-500"></span>
                                    Mati
                                </span>
                            @endif
                        </div>

                        <!-- Informasi Device -->
                        <div class="mt-5 space-y-4">
                            <div class="flex justify-between items-center border-b border-slate-50 pb-2">
                                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">ID Device</span>
                                <span class="font-mono font-bold text-slate-800 text-sm">{{ $device->device_code }}</span>
                            </div>

                            <div class="flex justify-between items-center border-b border-slate-50 pb-2">
                                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Nama Device</span>
                                <span class="font-bold text-slate-800 text-sm">{{ $device->name }}</span>
                            </div>

                            <div class="flex justify-between items-start border-b border-slate-50 pb-2">
                                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Lokasi</span>
                                <span class="flex items-center gap-1.5 font-bold text-slate-800 text-sm">
                                    <i class="fa-solid fa-location-dot text-rose-500"></i>
                                    {{ $device->lokasi }}
                                </span>
                            </div>

                            <!-- Stok Pakan -->
                            <div class="pt-1">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Stok Pakan</span>
                                    <span class="text-xs text-slate-500 font-medium">
                                        <b class="text-slate-800 text-sm font-bold">{{ number_format($device->stok_pakan_kg, 2, ',', '.') }} kg</b> / {{ number_format($device->kapasitas_maks_kg, 2, ',', '.') }} kg
                                    </span>
                                </div>
                                <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full bg-blue-900 rounded-full" style="width: {{ min(100, max(0, $device->stok_pakan_persen ?? 0)) }}%"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Status Perangkat Box Footer -->
                        @if ($device->status == 1)
                            <div class="mt-6 flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50/70 p-3.5">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                                    <i class="fa-solid fa-power-off text-base"></i>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs text-slate-500">Status Perangkat</p>
                                    <p class="text-sm font-bold text-emerald-700">Perangkat Hidup & Terkoneksi</p>
                                </div>
                            </div>
                        @else
                            <div class="mt-6 flex items-center gap-3 rounded-xl border border-rose-200 bg-rose-50/70 p-3.5">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-rose-100 text-rose-700">
                                    <i class="fa-solid fa-power-off text-base"></i>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs text-slate-500">Status Perangkat</p>
                                    <p class="text-sm font-bold text-rose-700">Perangkat Offline / Mati</p>
                                </div>
                            </div>
                        @endif

                    </article>
                @empty
                    <div class="rounded-2xl border border-slate-100 bg-white p-12 text-center text-slate-400 shadow-sm">
                        <i class="fa-solid fa-microchip text-4xl mb-3 text-slate-300"></i>
                        <p class="text-base font-medium">Belum ada perangkat yang ditautkan ke akun Anda.</p>
                        <p class="text-xs text-slate-400 mt-1">Silakan hubungi admin untuk menautkan perangkat SIMONAT.</p>
                    </div>
                @endforelse

            </section>

        </main>
    </div>

    @include('layouts.partials.heartbeat')
</body>
</html>