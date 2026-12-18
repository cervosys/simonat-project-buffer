<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIMONAT - Dashboard Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>
</head>

<body x-data="{ sidebarOpen: window.innerWidth >= 768 }"
    class="bg-slate-100 h-screen flex font-sans antialiased overflow-x-hidden">

    <!-- Backdrop gelap untuk sidebar di HP -->
    <div x-show="sidebarOpen"
        @click="sidebarOpen = false"
        x-transition.opacity
        class="fixed inset-0 z-30 bg-slate-900/50 md:hidden"
        x-cloak></div>

    <!-- 1. MEMANGGIL SIDEBAR -->
    @include('layouts.partials.sidebar')

    <!-- Konten Utama -->
    <main class="flex-1 min-w-0 p-4 sm:p-6 lg:p-8 overflow-y-auto">

        <!-- 2. MEMANGGIL NAVBAR / HEADER -->
        @include('layouts.partials.navbar')

        <!-- Greeting & Quick Action -->
        <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl sm:text-2xl font-bold text-slate-800">
                    Selamat Datang, {{ auth()->user()->name ?? 'Admin' }}! 👋
                </h2>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.crud_akun.index') }}"
                   class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs sm:text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">
                    <i class="fa-solid fa-users text-blue-900"></i>
                    <span>Kelola Pengguna</span>
                </a>
                <a href="{{ route('admin.crud_device.index') }}"
                   class="inline-flex items-center gap-2 rounded-xl bg-blue-900 px-4 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800">
                    <i class="fa-solid fa-microchip"></i>
                    <span>Kelola Device</span>
                </a>
            </div>
        </div>

        @php
            // ==========================================
            // 1. LOGIKA PARAMETER AIR (SINKRON MONITORING)
            // ==========================================
            $suhu = $latestSensor->suhu_air ?? null;
            $ph   = $latestSensor->ph_air ?? null;
            $tds  = $latestSensor->tds_air ?? null;

            if (is_null($suhu)) {
                $suhuStatus = ['label' => 'Menunggu Data', 'bg' => 'bg-slate-100', 'text' => 'text-slate-500', 'border' => 'border-slate-200', 'dot' => 'bg-slate-400'];
            } elseif ($suhu >= 25 && $suhu <= 30) {
                $suhuStatus = ['label' => 'Normal', 'bg' => 'bg-emerald-50', 'text' => 'text-emerald-700', 'border' => 'border-emerald-200/60', 'dot' => 'bg-emerald-500'];
            } else {
                $suhuStatus = ['label' => 'Waspada', 'bg' => 'bg-amber-50', 'text' => 'text-amber-700', 'border' => 'border-amber-200/60', 'dot' => 'bg-amber-500'];
            }

            if (is_null($ph)) {
                $phStatus = ['label' => 'Menunggu Data', 'bg' => 'bg-slate-100', 'text' => 'text-slate-500', 'border' => 'border-slate-200', 'dot' => 'bg-slate-400'];
            } elseif ($ph >= 6.5 && $ph <= 8.5) {
                $phStatus = ['label' => 'Normal', 'bg' => 'bg-emerald-50', 'text' => 'text-emerald-700', 'border' => 'border-emerald-200/60', 'dot' => 'bg-emerald-500'];
            } else {
                $phStatus = ['label' => 'Waspada', 'bg' => 'bg-amber-50', 'text' => 'text-amber-700', 'border' => 'border-amber-200/60', 'dot' => 'bg-amber-500'];
            }

            if (is_null($tds)) {
                $tdsStatus = ['label' => 'Menunggu Data', 'bg' => 'bg-slate-100', 'text' => 'text-slate-500', 'border' => 'border-slate-200', 'dot' => 'bg-slate-400'];
            } elseif ($tds <= 500) {
                $tdsStatus = ['label' => 'Normal', 'bg' => 'bg-emerald-50', 'text' => 'text-emerald-700', 'border' => 'border-emerald-200/60', 'dot' => 'bg-emerald-500'];
            } else {
                $tdsStatus = ['label' => 'Darurat', 'bg' => 'bg-rose-50', 'text' => 'text-rose-700', 'border' => 'border-rose-200/60', 'dot' => 'bg-rose-500'];
            }

            // ==========================================
            // 2. LOGIKA DATA PAKAN (SINKRON HALAMAN PAKAN)
            // ==========================================
            $jumlahIkan     = $dataPakan['jumlah_ikan'] ?? 0;
            $beratIkan      = $dataPakan['berat_ikan'] ?? 0;
            $fase           = $dataPakan['fase'] ?? 'pembesaran';
            $stokPersen     = $dataPakan['persentase_stok'] ?? null;
            $stokKg         = $dataPakan['sisa_pakan_kg'] ?? null;
            $autoFeeder     = $dataPakan['auto_feeder'] ?? false;

            $feedingRate      = $fase === 'benih' ? 0.05 : ($fase === 'pembesaran' ? 0.03 : 0.02);
            $targetHarianGram = ($jumlahIkan && $beratIkan)
                ? round(($jumlahIkan * ($beratIkan / 1000)) * $feedingRate * 1000)
                : 0;
            $totalPakanKg     = number_format($targetHarianGram / 1000, 2);

            $jumlahSesi       = count($jadwalSesi ?? []);
            $targetPorsiGram  = $targetHarianGram > 0
                ? round($targetHarianGram / ($jumlahSesi ?: 1))
                : 0;
        @endphp

        {{-- RINGKASAN AKUN PENGGUNA (SAMA DENGAN MANAJEMEN PENGGUNA) --}}
        <div class="mb-6">
            <div class="flex items-center justify-between mb-3">
                <h3 class="font-bold text-slate-800 text-sm sm:text-base flex items-center gap-2">
                    <i class="fa-solid fa-user-shield text-blue-900"></i>
                    Ringkasan Akun Pengguna
                </h3>
                <a href="{{ route('admin.crud_akun.create') }}"
                   class="text-xs font-semibold text-blue-900 hover:text-blue-700 flex items-center gap-1">
                    <i class="fa-solid fa-user-plus"></i> Tambah Pengguna
                </a>
            </div>

            <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                <a href="{{ route('admin.crud_akun.index') }}" class="rounded-2xl border border-slate-100 bg-white p-4 sm:p-5 shadow-sm transition hover:border-blue-200">
                    <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-slate-400">Total Akun</p>
                    <p class="mt-1 sm:mt-2 text-2xl sm:text-3xl font-extrabold text-slate-800">{{ $total ?? 0 }}</p>
                </a>
                <a href="{{ route('admin.crud_akun.index', ['role' => 'admin']) }}" class="rounded-2xl border border-slate-100 bg-white p-4 sm:p-5 shadow-sm transition hover:border-blue-200">
                    <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-slate-400">Admin</p>
                    <p class="mt-1 sm:mt-2 text-2xl sm:text-3xl font-extrabold text-blue-900">{{ $totalAdmin ?? 0 }}</p>
                </a>
                <a href="{{ route('admin.crud_akun.index') }}" class="rounded-2xl border border-slate-100 bg-white p-4 sm:p-5 shadow-sm transition hover:border-emerald-200">
                    <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-slate-400">Akun Aktif</p>
                    <p class="mt-1 sm:mt-2 text-2xl sm:text-3xl font-extrabold text-emerald-600">{{ $totalActive ?? 0 }}</p>
                </a>
                <a href="{{ route('admin.crud_akun.index') }}" class="rounded-2xl border border-slate-100 bg-white p-4 sm:p-5 shadow-sm transition hover:border-green-200">
                    <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-slate-400">Sedang Online</p>
                    <p id="online-total" class="mt-1 sm:mt-2 text-2xl sm:text-3xl font-extrabold text-green-600">{{ $totalOnline ?? 0 }}</p>
                </a>
            </div>
        </div>

        <!-- Konten Utama -->
        <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 sm:gap-6">

            <!-- Kolom Kiri & Tengah: Status Air + Grafik + Ringkasan Pakan + Jadwal -->
            <div class="xl:col-span-2 min-w-0 space-y-4 sm:space-y-6">

                <!-- Status Parameter Air -->
                <div class="bg-white p-4 sm:p-6 rounded-2xl shadow-sm border border-slate-100">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                        <div>
                            <h3 class="font-bold text-slate-800 text-base sm:text-lg">
                                Kondisi Air Kolam
                            </h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Update terakhir:
                                <span class="font-medium text-slate-700">
                                    {{ isset($latestSensor) && $latestSensor->waktu_baca ? \Carbon\Carbon::parse($latestSensor->waktu_baca)->diffForHumans() : 'Belum ada data' }}
                                </span>
                            </p>
                        </div>
                        <a href="{{ route('monitoring') }}"
                            class="text-xs font-semibold text-blue-900 hover:text-blue-700 flex items-center gap-1 w-fit shrink-0">
                            Detail Monitoring
                            <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </div>

                    <div class="grid grid-cols-3 gap-2 sm:gap-4">

                        <!-- Card 1: Suhu -->
                        <div class="bg-slate-50/80 border border-slate-200/60 rounded-xl p-2.5 sm:p-4 flex flex-col justify-between hover:border-blue-200 transition">
                            <div class="flex items-start justify-between gap-1 mb-2 sm:mb-3">
                                <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wide sm:tracking-wider leading-tight">
                                    Suhu Air
                                </span>
                                <div class="hidden sm:flex w-8 h-8 rounded-lg bg-blue-100 text-blue-900 items-center justify-center">
                                    <i class="fa-solid fa-temperature-three-quarters text-sm"></i>
                                </div>
                            </div>
                            <div>
                                <p class="text-xl sm:text-3xl font-extrabold text-slate-800 tracking-tight mb-2">
                                    {{ !is_null($suhu) ? number_format($suhu, 1) : '--' }}
                                    <span class="text-xs sm:text-lg font-semibold text-slate-500">°C</span>
                                </p>
                                <div class="inline-flex items-center gap-1.5 px-1.5 py-0.5 sm:px-2.5 sm:py-1 rounded-full {{ $suhuStatus['bg'] }} {{ $suhuStatus['text'] }} border {{ $suhuStatus['border'] }} text-[10px] sm:text-xs font-medium whitespace-nowrap">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $suhuStatus['dot'] }}"></span>
                                    {{ $suhuStatus['label'] }}
                                </div>
                            </div>
                        </div>

                        <!-- Card 2: pH -->
                        <div class="bg-slate-50/80 border border-slate-200/60 rounded-xl p-2.5 sm:p-4 flex flex-col justify-between hover:border-blue-200 transition">
                            <div class="flex items-start justify-between gap-1 mb-2 sm:mb-3">
                                <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wide sm:tracking-wider leading-tight">
                                    Tingkat pH
                                </span>
                                <div class="hidden sm:flex w-8 h-8 rounded-lg bg-blue-100 text-blue-900 items-center justify-center">
                                    <i class="fa-solid fa-droplet text-sm"></i>
                                </div>
                            </div>
                            <div>
                                <p class="text-xl sm:text-3xl font-extrabold text-slate-800 tracking-tight mb-2">
                                    {{ !is_null($ph) ? number_format($ph, 1) : '--' }}
                                </p>
                                <div class="inline-flex items-center gap-1.5 px-1.5 py-0.5 sm:px-2.5 sm:py-1 rounded-full {{ $phStatus['bg'] }} {{ $phStatus['text'] }} border {{ $phStatus['border'] }} text-[10px] sm:text-xs font-medium whitespace-nowrap">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $phStatus['dot'] }}"></span>
                                    {{ $phStatus['label'] }}
                                </div>
                            </div>
                        </div>

                        <!-- Card 3: TDS Air -->
                        <div class="bg-slate-50/80 border border-slate-200/60 rounded-xl p-2.5 sm:p-4 flex flex-col justify-between hover:border-blue-200 transition">
                            <div class="flex items-start justify-between gap-1 mb-2 sm:mb-3">
                                <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wide sm:tracking-wider leading-tight">
                                    TDS Air
                                </span>
                                <div class="hidden sm:flex w-8 h-8 rounded-lg bg-blue-100 text-blue-900 items-center justify-center">
                                    <i class="fa-solid fa-water text-sm"></i>
                                </div>
                            </div>
                            <div>
                                <p class="text-xl sm:text-3xl font-extrabold text-slate-800 tracking-tight mb-2">
                                    {{ !is_null($tds) ? round($tds) : '--' }}
                                    <span class="text-xs sm:text-lg font-semibold text-slate-500">ppm</span>
                                </p>
                                <div class="inline-flex items-center gap-1.5 px-1.5 py-0.5 sm:px-2.5 sm:py-1 rounded-full {{ $tdsStatus['bg'] }} {{ $tdsStatus['text'] }} border {{ $tdsStatus['border'] }} text-[10px] sm:text-xs font-medium whitespace-nowrap">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $tdsStatus['dot'] }}"></span>
                                    {{ $tdsStatus['label'] }}
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- Grafik Air Kolam Dashboard -->
                <div class="bg-white p-4 sm:p-6 rounded-2xl shadow-sm border border-slate-100">
                    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 mb-4">
                        <h3 class="font-bold text-slate-800 text-base sm:text-lg">
                            Grafik Kondisi Air Kolam
                        </h3>
                        <select id="chartRange" class="w-full sm:w-auto border border-slate-200 rounded-lg text-sm px-3 py-1.5 text-slate-600 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                            <option value="day">1 Hari</option>
                            <option value="week">1 Minggu</option>
                            <option value="month">1 Bulan</option>
                        </select>
                    </div>

                    <div class="h-64 w-full relative">
                        @if(empty($chartLabels) || count($chartLabels) === 0)
                            <div class="h-full w-full flex flex-col items-center justify-center bg-slate-50/70 rounded-xl border border-dashed border-slate-200 text-center p-4">
                                <div class="w-10 h-10 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mb-2">
                                    <i class="fa-solid fa-chart-line"></i>
                                </div>
                                <p class="text-sm font-medium text-slate-600">Belum ada data grafik sensor</p>
                                <p class="text-xs text-slate-400 mt-1">Grafik akan muncul otomatis setelah perangkat IoT mengirim data.</p>
                            </div>
                        @else
                            <canvas id="dashboardAdminChart"></canvas>
                        @endif
                    </div>
                </div>

                <!-- Ringkasan Pakan Dashboard -->
                <div class="bg-white p-4 sm:p-6 rounded-2xl shadow-sm border border-slate-100">
                    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-2 sm:gap-3 mb-4">
                        <div>
                            <h3 class="font-bold text-slate-800 text-base sm:text-lg flex items-center gap-2">
                                <i class="fa-solid fa-fish text-blue-900"></i>
                                Ringkasan Pakan
                            </h3>
                            <p class="text-xs text-slate-500 mt-1">
                                Informasi pakan kolam saat ini.
                            </p>
                        </div>

                        <a href="{{ route('pakan.index') }}"
                            class="text-xs font-semibold text-blue-900 hover:text-blue-700 flex items-center gap-1 w-fit shrink-0">
                            Lihat Detail
                            <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </div>

                    <div class="grid grid-cols-3 gap-2 sm:gap-4">

                        <!-- Stok Pakan -->
                        <div class="bg-slate-50/80 border border-slate-200/60 rounded-xl p-2.5 sm:p-4">
                            <div class="flex items-start justify-between gap-1 mb-2 sm:mb-3">
                                <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wide sm:tracking-wider leading-tight">
                                    Stok Pakan
                                </span>
                                <div class="hidden sm:flex w-8 h-8 rounded-lg bg-blue-100 text-blue-900 items-center justify-center">
                                    <i class="fa-solid fa-boxes-stacked text-sm"></i>
                                </div>
                            </div>

                            <p class="text-xl sm:text-3xl font-extrabold text-slate-800 tracking-tight">
                                {{ !is_null($stokPersen) ? $stokPersen : '--' }}<span class="text-xs sm:text-lg text-slate-500">%</span>
                            </p>

                            <p class="text-[10px] sm:text-xs text-slate-500 mt-1 leading-tight">
                                {{ !is_null($stokKg) ? "Sisa pakan ± {$stokKg} kg" : 'Menunggu pembacaan sensor' }}
                            </p>

                            @if(is_null($stokPersen) || $stokPersen == 0)
                                <div class="mt-2 sm:mt-3 inline-flex items-center gap-1.5 px-1.5 py-0.5 sm:px-2.5 sm:py-1 rounded-full bg-slate-100 text-slate-500 border border-slate-200 text-[10px] sm:text-xs font-medium whitespace-nowrap">
                                    <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                                    Belum Terbaca
                                </div>
                            @elseif($stokPersen <= 20)
                                <div class="mt-2 sm:mt-3 inline-flex items-center gap-1.5 px-1.5 py-0.5 sm:px-2.5 sm:py-1 rounded-full bg-rose-50 text-rose-700 border border-rose-200/60 text-[10px] sm:text-xs font-medium whitespace-nowrap">
                                    <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                                    Stok Menipis
                                </div>
                            @else
                                <div class="mt-2 sm:mt-3 inline-flex items-center gap-1.5 px-1.5 py-0.5 sm:px-2.5 sm:py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/60 text-[10px] sm:text-xs font-medium whitespace-nowrap">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                    Stok Cukup
                                </div>
                            @endif
                        </div>

                        <!-- Kebutuhan Pakan -->
                        <div class="bg-slate-50/80 border border-slate-200/60 rounded-xl p-2.5 sm:p-4">
                            <div class="flex items-start justify-between gap-1 mb-2 sm:mb-3">
                                <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wide sm:tracking-wider leading-tight">
                                    Pakan Hari Ini
                                </span>
                                <div class="hidden sm:flex w-8 h-8 rounded-lg bg-blue-100 text-blue-900 items-center justify-center">
                                    <i class="fa-solid fa-scale-balanced text-sm"></i>
                                </div>
                            </div>

                            <p class="text-xl sm:text-3xl font-extrabold text-slate-800 tracking-tight">
                                {{ $targetHarianGram > 0 ? $totalPakanKg : '0' }} <span class="text-xs sm:text-lg text-slate-500">kg</span>
                            </p>

                            <p class="text-[10px] sm:text-xs text-slate-500 mt-1 leading-tight">
                                {{ $targetHarianGram > 0 ? "Total {$targetHarianGram} gram/hari" : 'Data ikan belum diatur' }}
                            </p>

                            <div class="mt-2 sm:mt-3 inline-flex items-center gap-1.5 px-1.5 py-0.5 sm:px-2.5 sm:py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-200/60 text-[10px] sm:text-xs font-medium whitespace-nowrap">
                                <span class="h-1.5 w-1.5 rounded-full bg-blue-500"></span>
                                {{ $jumlahSesi }}× Pemberian
                            </div>
                        </div>

                        <!-- Status Feeder -->
                        <div class="bg-slate-50/80 border border-slate-200/60 rounded-xl p-2.5 sm:p-4">
                            <div class="flex items-start justify-between gap-1 mb-2 sm:mb-3">
                                <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wide sm:tracking-wider leading-tight">
                                    Status Feeder
                                </span>
                                <div class="hidden sm:flex w-8 h-8 rounded-lg bg-blue-100 text-blue-900 items-center justify-center">
                                    <i class="fa-solid fa-gears text-sm"></i>
                                </div>
                            </div>

                            <p class="text-sm sm:text-2xl font-extrabold leading-tight sm:leading-normal text-slate-800 tracking-tight">
                                {{ $autoFeeder ? 'Otomatis' : 'Nonaktif' }}
                            </p>

                            <p class="text-[10px] sm:text-xs text-slate-500 mt-1 leading-tight">
                                {{ $autoFeeder ? 'Sistem pemberian pakan aktif' : 'Otomatisasi feeder dimatikan' }}
                            </p>

                            <div class="mt-2 sm:mt-3 inline-flex items-center gap-1.5 px-1.5 py-0.5 sm:px-2.5 sm:py-1 rounded-full {{ $autoFeeder ? 'bg-emerald-50 text-emerald-700 border-emerald-200/60' : 'bg-slate-100 text-slate-500 border-slate-200' }} border text-[10px] sm:text-xs font-medium whitespace-nowrap">
                                <span class="h-1.5 w-1.5 rounded-full {{ $autoFeeder ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                {{ $autoFeeder ? 'Feeder Aktif' : 'Feeder Mati' }}
                            </div>
                        </div>

                    </div>
                </div>

                <!-- Jadwal Pakan Hari Ini -->
                <div class="bg-white p-4 sm:p-6 rounded-2xl shadow-sm border border-slate-100">
                    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-2 sm:gap-3 mb-4">
                        <div>
                            <h3 class="font-bold text-slate-800 text-base sm:text-lg flex items-center gap-2">
                                <i class="fa-regular fa-clock text-blue-900"></i>
                                Jadwal Pakan Hari Ini
                            </h3>
                            <p class="text-xs text-slate-500 mt-1">
                                Ringkasan jadwal pemberian pakan.
                            </p>
                        </div>

                        <a href="{{ route('pakan.index') }}"
                            class="text-xs font-semibold text-blue-900 hover:text-blue-700 flex items-center gap-1 w-fit shrink-0">
                            Kelola Pakan
                            <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </div>

                    {{-- Tampilan HP: daftar kartu jadwal --}}
                    <div class="sm:hidden space-y-2">
                        @forelse($jadwalSesi ?? [] as $index => $item)
                            @php
                                $rawWaktuM  = $item->waktu ?? $item->jam ?? $item->waktu_pakan ?? $item->waktu_pemberian ?? '00:00';
                                $jamSesiM   = substr($rawWaktuM, 0, 5);
                                $isSelesaiM = \Carbon\Carbon::now('Asia/Jakarta')->format('H:i') >= $jamSesiM;
                            @endphp
                            <div class="flex items-center gap-3 p-3 rounded-xl border border-slate-100 bg-slate-50/60">
                                <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-900 flex flex-col items-center justify-center shrink-0">
                                    <span class="text-[8px] font-semibold uppercase leading-none">Sesi</span>
                                    <span class="text-sm font-extrabold leading-none mt-0.5">{{ $index + 1 }}</span>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-bold text-slate-800 leading-tight">{{ $jamSesiM }} WIB</p>
                                    <p class="text-[11px] text-slate-500 mt-0.5">Dosis <b class="text-blue-900">{{ $targetPorsiGram }} g</b></p>
                                </div>
                                @if($isSelesaiM)
                                    <span class="shrink-0 whitespace-nowrap px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-600 border border-emerald-200">✓ Selesai</span>
                                @else
                                    <span class="shrink-0 whitespace-nowrap px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-600 border border-amber-200">⏱ Mendatang</span>
                                @endif
                            </div>
                        @empty
                            <p class="py-6 text-center text-slate-400 text-xs italic">Belum ada jadwal pakan yang dikonfigurasi.</p>
                        @endforelse
                    </div>

                    <div class="hidden sm:block overflow-x-auto">
                        <table class="w-full text-left text-sm text-slate-600 min-w-[500px]">
                            <thead class="bg-slate-50 text-slate-500 text-xs uppercase font-semibold border-b border-slate-100">
                                <tr>
                                    <th class="py-3 px-4">Sesi</th>
                                    <th class="py-3 px-4">Waktu</th>
                                    <th class="py-3 px-4">Target Dosis</th>
                                    <th class="py-3 px-4">Status</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100">
                                @forelse($jadwalSesi ?? [] as $index => $item)
                                @php
                                    $rawWaktu  = $item->waktu ?? $item->jam ?? $item->waktu_pakan ?? $item->waktu_pemberian ?? '00:00';
                                    $jamSesi   = substr($rawWaktu, 0, 5);
                                    $nowWib    = \Carbon\Carbon::now('Asia/Jakarta');
                                    $waktuSesi = \Carbon\Carbon::createFromFormat('H:i', $jamSesi, 'Asia/Jakarta');
                                    $isSelesai = $nowWib->greaterThanOrEqualTo($waktuSesi);
                                @endphp
                                <tr class="hover:bg-slate-50/80 transition">
                                    <td class="py-3.5 px-4 font-bold text-slate-800 whitespace-nowrap">
                                        Sesi {{ $index + 1 }}
                                    </td>
                                    <td class="py-3.5 px-4 font-medium text-slate-700 whitespace-nowrap">
                                        {{ $jamSesi }} WIB
                                    </td>
                                    <td class="py-3.5 px-4 font-semibold text-blue-900 whitespace-nowrap">
                                        {{ $targetPorsiGram }} g
                                    </td>
                                    <td class="py-3.5 px-4">
                                        @if($isSelesai)
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-600 border border-emerald-200">
                                            ✓ Selesai
                                        </span>
                                        @else
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-600 border border-amber-200">
                                            ⏱ Mendatang
                                        </span>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="py-6 text-center text-slate-400 text-xs italic">
                                        Belum ada jadwal pakan yang dikonfigurasi.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>

            <!-- Kolom Kanan: Notifikasi -->
            <div class="min-w-0 bg-white p-4 sm:p-6 rounded-2xl shadow-sm border border-slate-100 h-fit">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <h3 class="font-bold text-slate-800 text-base sm:text-lg flex items-center gap-2">
                        <i class="fa-regular fa-bell text-blue-900"></i> Notifikasi Terbaru
                    </h3>
                </div>

                @php
                    $notifColorMap = [
                        'danger'  => 'text-rose-600',
                        'info'    => 'text-blue-600',
                        'warning' => 'text-amber-600',
                        'success' => 'text-emerald-600',
                    ];
                @endphp

                <div id="notif-list" class="space-y-4 text-sm">
                    @forelse($notifikasi ?? [] as $notif)
                        @php
                            $titleColor = $notifColorMap[$notif['type'] ?? 'info'] ?? ($notif['color'] ?? 'text-blue-600');
                        @endphp
                        <div class="border-b border-slate-100 pb-3 last:border-b-0 last:pb-0">
                            <p class="font-semibold {{ $titleColor }}">
                                {{ $notif['title'] }}
                            </p>
                            <p class="text-xs text-slate-600 mt-1">
                                {{ $notif['message'] }}
                            </p>
                        </div>
                    @empty
                        <div class="py-6 text-center">
                            <p class="text-xs text-slate-400 italic">
                                Belum ada notifikasi terbaru. Sistem menunggu data dari sensor IoT.
                            </p>
                        </div>
                    @endforelse
                </div>
            </div>

        </div>

    </main>

    <!-- Container Popup Toast Melayang (HP & Desktop) -->
    <div id="simonat-toast-container" class="fixed top-5 right-5 z-50 flex flex-col gap-3 max-w-sm w-full pointer-events-none px-4 sm:px-0"></div>

    <!-- Script Auto-Refresh Online Total & Chart.js -->
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            // 1. Perbarui angka Sedang Online tiap 30 detik (sinkron dengan crud_akun)
            const onlineUrl = @json(route('admin.crud_akun.status'));
            setInterval(function() {
                fetch(onlineUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                    .then(r => r.ok ? r.json() : null)
                    .then(data => {
                        if (!data) return;
                        const totalEl = document.getElementById('online-total');
                        if (totalEl && typeof data.online_total !== 'undefined') {
                            totalEl.textContent = data.online_total;
                        }
                    })
                    .catch(() => {});
            }, 30000);

            // 2. Render Grafik Sensor jika data tersedia
            @if(!empty($chartLabels) && count($chartLabels) > 0)
            const ctx = document.getElementById('dashboardAdminChart');
            if (ctx) {
                new Chart(ctx.getContext('2d'), {
                    type: 'line',
                    data: {
                        labels: @json($chartLabels),
                        datasets: [{
                                label: 'Suhu (°C)',
                                data: @json($chartSuhu ?? []),
                                borderColor: '#3b82f6',
                                backgroundColor: 'rgba(59, 130, 246, 0.08)',
                                tension: 0.4,
                                fill: true
                            },
                            {
                                label: 'pH Air',
                                data: @json($chartPh ?? []),
                                borderColor: '#f59e0b',
                                backgroundColor: 'transparent',
                                tension: 0.4
                            },
                            {
                                label: 'TDS Air (ppm)',
                                data: @json($chartTds ?? []),
                                borderColor: '#f43f5e',
                                backgroundColor: 'transparent',
                                tension: 0.4
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'top',
                                labels: {
                                    usePointStyle: true,
                                    boxWidth: 8
                                }
                            }
                        },
                        scales: {
                            y: {
                                grid: {
                                    color: '#f1f5f9'
                                }
                            },
                            x: {
                                grid: {
                                    display: false
                                }
                            }
                        }
                    }
                });
            }
            @endif
        });
    </script>

    <!-- ========================================================= -->
<!-- POPUP TOAST NOTIFIKASI & SYSTEM NOTIFICATION + SUARA KRING -->
<!-- ========================================================= -->
<div id="simonat-toast-container" class="fixed top-5 right-5 z-50 flex flex-col gap-3 max-w-sm w-full pointer-events-none px-4 sm:px-0"></div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const notifications = @json($notifikasi ?? []);
    const toastContainer = document.getElementById('simonat-toast-container');

    // 1. BUAT FILE AUDIO WAV "KRINGGG" DI MEMORI
    function createKringWavUrl() {
        const sampleRate = 22050;
        const duration = 0.90; // durasi 0.9 detik per 1 kali bunyi
        const numSamples = Math.floor(sampleRate * duration);
        const buffer = new ArrayBuffer(44 + numSamples * 2);
        const view = new DataView(buffer);

        const writeString = (offset, str) => {
            for (let i = 0; i < str.length; i++) view.setUint8(offset + i, str.charCodeAt(i));
        };

        writeString(0, 'RIFF');
        view.setUint32(4, 36 + numSamples * 2, true);
        writeString(8, 'WAVE');
        writeString(12, 'fmt ');
        view.setUint32(16, 16, true);
        view.setUint16(20, 1, true);
        view.setUint16(22, 1, true);
        view.setUint32(24, sampleRate, true);
        view.setUint32(28, sampleRate * 2, true);
        view.setUint16(32, 2, true);
        view.setUint16(34, 16, true);
        writeString(36, 'data');
        view.setUint32(40, numSamples * 2, true);

        for (let i = 0; i < numSamples; i++) {
            const t = i / sampleRate;
            let env = 0;
            if (t < 0.18) {
                env = Math.exp(-t * 14);
            } else if (t >= 0.23) {
                env = Math.exp(-(t - 0.23) * 4.8);
            }

            const tremolo = 0.65 + 0.35 * Math.sin(2 * Math.PI * 32 * t);
            const wave = Math.sin(2 * Math.PI * 1568 * t) * 0.6
                       + Math.sin(2 * Math.PI * 2349 * t) * 0.4;
            const sample = Math.max(-1, Math.min(1, wave * env * tremolo * 0.85));
            view.setInt16(44 + i * 2, sample * 0x7FFF, true);
        }

        const blob = new Blob([buffer], { type: 'audio/wav' });
        return URL.createObjectURL(blob);
    }

    const kringWavUrl = createKringWavUrl();
    let pendingRingCount = 0; // Menyimpan antrean bunyi jika diblokir browser

    // Fungsi memutar 1x suara "kringgg" (membuat instance Audio baru agar tidak saling memotong)
    function playSingleKring() {
        const audio = new Audio(kringWavUrl);
        audio.volume = 1.0;
        const playPromise = audio.play();

        if (playPromise !== undefined) {
            playPromise.catch(() => {
                // Jika diblokir autoplay saat F5, masukkan ke antrean
                pendingRingCount++;
            });
        }
    }

    // Memutar suara berulang sebanyak N kali dengan jeda 1.05 detik antar bunyi
    function playRepeatedKring(count) {
        for (let i = 0; i < count; i++) {
            setTimeout(() => {
                playSingleKring();
            }, i * 1050);
        }
    }

    // Jika sempat terblokir saat F5, putar seluruh antrean bunyi begitu layar diklik/disentuh
    ['pointerdown', 'click', 'touchstart', 'keydown'].forEach(evt => {
        document.addEventListener(evt, function () {
            if (pendingRingCount > 0) {
                const toPlay = pendingRingCount;
                pendingRingCount = 0;
                playRepeatedKring(toPlay);
            }
        });
    });

    // 2. TAMPILKAN POPUP TOAST + BUNYI SEIRAMA DI SETIAP POPUP
    function showFloatingToast(notif, index = 0) {
        const styleMap = {
            danger:  { border: 'border-rose-500', iconBg: 'bg-rose-100 text-rose-600', icon: 'fa-triangle-exclamation', titleColor: 'text-rose-700' },
            warning: { border: 'border-amber-500', iconBg: 'bg-amber-100 text-amber-600', icon: 'fa-circle-exclamation', titleColor: 'text-amber-700' },
            info:    { border: 'border-blue-500', iconBg: 'bg-blue-100 text-blue-600', icon: 'fa-bell', titleColor: 'text-blue-700' },
            success: { border: 'border-emerald-500', iconBg: 'bg-emerald-100 text-emerald-600', icon: 'fa-circle-check', titleColor: 'text-emerald-700' }
        };
        const st = styleMap[notif.type] || styleMap.info;

        // Jeda 1050ms per notifikasi agar suara "kringgg" selesai sebelum notifikasi berikutnya bunyi
        setTimeout(() => {
            const toast = document.createElement('div');
            toast.className = `pointer-events-auto bg-white border-l-4 ${st.border} rounded-xl shadow-lg p-4 flex items-start gap-3 transform transition-all duration-300 translate-x-full opacity-0`;
            toast.innerHTML = `
                <div class="w-9 h-9 rounded-lg ${st.iconBg} flex items-center justify-center shrink-0 mt-0.5">
                    <i class="fa-solid ${st.icon}"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-bold uppercase tracking-wider ${st.titleColor}">${notif.title}</p>
                        <button type="button" class="text-slate-400 hover:text-slate-600 text-xs" onclick="this.closest('.pointer-events-auto').remove()">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">${notif.message}</p>
                </div>
            `;
            toastContainer.appendChild(toast);

            requestAnimationFrame(() => {
                toast.classList.remove('translate-x-full', 'opacity-0');
            });

            // Bunyikan "kringgg" setiap kali popup muncul
            playSingleKring();

            setTimeout(() => {
                toast.classList.add('translate-x-full', 'opacity-0');
                setTimeout(() => toast.remove(), 300);
            }, 8500);
        }, index * 1050);
    }

    // 3. KIRIM POPUP NOTIFIKASI SISTEM (HP & DESKTOP)
    function sendSystemNotification(notif) {
        if (!("Notification" in window)) return;

        if (Notification.permission === "granted") {
            const sysNotif = new Notification("SIMONAT - " + notif.title, {
                body: notif.message,
                icon: "/favicon.ico",
                tag: "simonat-" + notif.title + "-" + Date.now(),
                renotify: true
            });
            sysNotif.onclick = function () {
                window.focus();
                this.close();
            };
        }
    }

    // 4. JALANKAN SEMUA NOTIFIKASI
    // Dipakai juga oleh polling notifikasi realtime
    window.simonatShowToast = showFloatingToast;
    window.simonatSendSystemNotification = sendSystemNotification;

    function triggerAllNotifications() {
        if (!notifications || notifications.length === 0) return;

        notifications.forEach((notif, idx) => {
            showFloatingToast(notif, idx);
            if (notif.type === 'danger' || notif.type === 'warning' || window.location.search.includes('simulasi=1')) {
                setTimeout(() => sendSystemNotification(notif), idx * 1050);
            }
        });
    }

    if ("Notification" in window && Notification.permission === "default") {
        const permBanner = document.createElement('div');
        permBanner.className = "pointer-events-auto bg-blue-900 text-white rounded-xl shadow-lg p-3.5 flex items-center justify-between gap-3 text-xs";
        permBanner.innerHTML = `
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-bell text-amber-300 text-base animate-bounce"></i>
                <span>Aktifkan popup notifikasi HP/Desktop & suara alarm?</span>
            </div>
            <button id="btn-enable-notif" class="bg-white text-blue-900 font-bold px-3 py-1.5 rounded-lg shrink-0 hover:bg-blue-50 transition">
                Aktifkan
            </button>
        `;
        toastContainer.appendChild(permBanner);

        document.getElementById('btn-enable-notif').addEventListener('click', function () {
            Notification.requestPermission().then(permission => {
                permBanner.remove();
                if (permission === "granted") {
                    triggerAllNotifications();
                } else {
                    playRepeatedKring(notifications.length || 1);
                }
            });
        });
    } else {
        triggerAllNotifications();
    }
});
</script>

    @include('layouts.partials.heartbeat')
    <!-- Polling notifikasi realtime (jadwal pakan, sensor, stok) tiap 30 detik -->
    <script>
    (function () {
        const notifUrl = @json(route('dashboard.notifikasi'));
        const INTERVAL_MS = 30000;
        const awal = @json(array_values($notifikasi ?? []));
        const sudahTampil = new Set(awal.map(n => n.key || n.title));
        const listEl = document.getElementById('notif-list');
        const warna = { danger: 'text-rose-600', warning: 'text-amber-600', info: 'text-blue-600', success: 'text-emerald-600' };
        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

        function renderDaftar(items) {
            if (!listEl) return;
            if (!items.length) {
                listEl.innerHTML = '<div class="py-6 text-center"><p class="text-xs text-slate-400 italic">Belum ada notifikasi terbaru. Sistem menunggu data dari sensor IoT.</p></div>';
                return;
            }
            listEl.innerHTML = items.map(n => `
                <div class="border-b border-slate-100 pb-3 last:border-b-0 last:pb-0">
                    <p class="font-semibold ${warna[n.type] || 'text-blue-600'}">${esc(n.title)}</p>
                    <p class="text-xs text-slate-600 mt-1">${esc(n.message)}</p>
                </div>`).join('');
        }

        async function cekNotifikasi() {
            try {
                const res = await fetch(notifUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
                if (!res.ok) return;
                const data = await res.json();
                const items = data.notifikasi || [];
                renderDaftar(items);

                let urutan = 0;
                items.forEach(n => {
                    const key = n.key || n.title;
                    if (sudahTampil.has(key)) return;   // notifikasi yang sama tidak dibunyikan dua kali
                    sudahTampil.add(key);

                    if (window.simonatShowToast) window.simonatShowToast(n, urutan);   // popup + bunyi
                    if ((n.type === 'danger' || n.type === 'warning') && window.simonatSendSystemNotification) {
                        const i = urutan;
                        setTimeout(() => window.simonatSendSystemNotification(n), i * 1050);
                    }
                    urutan++;
                });
            } catch (e) {
                // server tidak terjangkau, coba lagi di interval berikutnya
            }
        }

        setInterval(cekNotifikasi, INTERVAL_MS);
    })();
    </script>
</body>

</html>