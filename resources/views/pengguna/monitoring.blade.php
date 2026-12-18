<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIMONAT - Monitoring Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>

<body x-data="{ sidebarOpen: window.innerWidth >= 768 }"
    class="bg-slate-100 h-screen flex font-sans antialiased overflow-x-hidden">

    @include('layouts.partials.sidebar')

    <main class="flex-1 min-w-0 p-4 sm:p-6 lg:p-8 overflow-y-auto">

        @include('layouts.partials.navbar')

        <!-- Title Section -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-6 gap-4">
            <div>
                <h2 class="text-xl sm:text-2xl font-bold text-slate-800">
                    Monitoring Kualitas Air 
                </h2>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <!-- Dropdown Pilih Semua Perangkat -->
                @if($devices->count() > 0)
                    <form method="GET" action="{{ route('monitoring') }}">
                        <input type="hidden" name="range" value="{{ $range }}">
                        <select name="device_id" onchange="this.form.submit()"
                            class="border border-slate-200 bg-white rounded-lg text-xs font-semibold px-3 py-2 text-slate-700 shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                            @foreach($devices as $dev)
                                <option value="{{ $dev->id }}" {{ $selectedDevice?->id == $dev->id ? 'selected' : '' }}>
                                    {{ $dev->device_code }} ({{ $dev->device_label }}) — Pemilik: {{ $dev->user->name ?? 'Belum di-assign' }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                @endif

                @if($selectedDevice && $selectedDevice->status)
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-lg text-xs font-semibold w-fit">
                        <span class="relative flex h-2.5 w-2.5 shrink-0">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
                        </span>
                        Sensor Terhubung ({{ $selectedDevice->device_code }})
                    </div>
                @else
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 bg-slate-200 text-slate-600 rounded-lg text-xs font-semibold w-fit">
                        <span class="h-2.5 w-2.5 rounded-full bg-slate-500"></span>
                        Perangkat Nonaktif
                    </div>
                @endif
            </div>
        </div>

        @if(!$selectedDevice)
            <div class="bg-amber-50 border border-amber-200 text-amber-800 p-4 rounded-2xl text-sm">
                Belum ada perangkat terdaftar di sistem.
            </div>
        @else
            <!-- Card Parameter Air -->
            <div data-live="kondisi" class="bg-white p-4 sm:p-6 rounded-2xl shadow-sm border border-slate-100 mb-4 sm:mb-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 sm:gap-3 mb-4">
                    <div>
                        <h3 class="font-bold text-slate-800 text-base sm:text-lg">
                            Kondisi Air Kolam — {{ $selectedDevice->device_label }} ({{ $selectedDevice->lokasi ?? 'Tanpa Lokasi' }})
                        </h3>
                        <p class="text-xs text-slate-500 mt-1">
                            Pemilik: <span class="font-semibold text-slate-700">{{ $selectedDevice->user->name ?? 'Belum di-assign' }}</span>
                        </p>
                    </div>

                    <span class="text-xs text-slate-400 shrink-0">
                        Update terakhir: {{ $currentStatus ? $currentStatus->waktu_baca->format('d M Y, H:i') . ' WIB' : 'Belum ada data' }}
                    </span>
                </div>

                @php
                    $badgeStyles = [
                        'Normal'  => ['bg' => 'bg-emerald-50 text-emerald-700 border-emerald-200/60', 'dot' => 'bg-emerald-500'],
                        'Waspada' => ['bg' => 'bg-amber-50 text-amber-700 border-amber-200/60', 'dot' => 'bg-amber-500'],
                        'Darurat' => ['bg' => 'bg-rose-50 text-rose-700 border-rose-200/60', 'dot' => 'bg-rose-500'],
                    ];
                @endphp

                <div class="grid grid-cols-3 gap-2 sm:gap-4">
                    <!-- Card 1: Suhu -->
                    <div class="bg-slate-50/80 border border-slate-200/60 rounded-xl p-2.5 sm:p-4 flex flex-col justify-between hover:border-blue-200 hover:shadow-sm transition">
                        <div class="flex items-start justify-between gap-1 mb-2 sm:mb-3">
                            <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wide sm:tracking-wider leading-tight">Suhu Air</span>
                            <div class="hidden sm:flex w-8 h-8 rounded-lg bg-blue-100 text-blue-900 items-center justify-center">
                                <i class="fa-solid fa-temperature-three-quarters text-sm"></i>
                            </div>
                        </div>
                        <div>
                            <p class="text-xl sm:text-3xl font-extrabold text-slate-800 tracking-tight mb-2">
                                {{ $currentStatus ? $currentStatus->suhu_air : '--' }}
                                <span class="text-xs sm:text-lg font-semibold text-slate-500">°C</span>
                            </p>
                            @if($currentStatus)
                                @php $st = $currentStatus->status_suhu; @endphp
                                <div class="inline-flex items-center gap-1.5 px-1.5 py-0.5 sm:px-2.5 sm:py-1 rounded-full border text-[10px] sm:text-xs font-medium whitespace-nowrap {{ $badgeStyles[$st]['bg'] }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $badgeStyles[$st]['dot'] }}"></span>
                                    {{ $st }}
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Card 2: pH -->
                    <div class="bg-slate-50/80 border border-slate-200/60 rounded-xl p-2.5 sm:p-4 flex flex-col justify-between hover:border-blue-200 hover:shadow-sm transition">
                        <div class="flex items-start justify-between gap-1 mb-2 sm:mb-3">
                            <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wide sm:tracking-wider leading-tight">Tingkat pH</span>
                            <div class="hidden sm:flex w-8 h-8 rounded-lg bg-blue-100 text-blue-900 items-center justify-center">
                                <i class="fa-solid fa-droplet text-sm"></i>
                            </div>
                        </div>
                        <div>
                            <p class="text-xl sm:text-3xl font-extrabold text-slate-800 tracking-tight mb-2">
                                {{ $currentStatus ? $currentStatus->ph_air : '--' }}
                            </p>
                            @if($currentStatus)
                                @php $st = $currentStatus->status_ph; @endphp
                                <div class="inline-flex items-center gap-1.5 px-1.5 py-0.5 sm:px-2.5 sm:py-1 rounded-full border text-[10px] sm:text-xs font-medium whitespace-nowrap {{ $badgeStyles[$st]['bg'] }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $badgeStyles[$st]['dot'] }}"></span>
                                    {{ $st }}
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Card 3: TDS Air -->
                    <div class="bg-slate-50/80 border border-slate-200/60 rounded-xl p-2.5 sm:p-4 flex flex-col justify-between hover:border-blue-200 hover:shadow-sm transition">
                        <div class="flex items-start justify-between gap-1 mb-2 sm:mb-3">
                            <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wide sm:tracking-wider leading-tight">TDS Air</span>
                            <div class="hidden sm:flex w-8 h-8 rounded-lg bg-blue-100 text-blue-900 items-center justify-center">
                                <i class="fa-solid fa-water text-sm"></i>
                            </div>
                        </div>
                        <div>
                            <p class="text-xl sm:text-3xl font-extrabold text-slate-800 tracking-tight mb-2">
                                {{ $currentStatus ? $currentStatus->tds_air : '--' }}
                                <span class="text-xs sm:text-lg font-semibold text-slate-500">ppm</span>
                            </p>
                            @if($currentStatus)
                                @php $st = $currentStatus->status_tds; @endphp
                                <div class="inline-flex items-center gap-1.5 px-1.5 py-0.5 sm:px-2.5 sm:py-1 rounded-full border text-[10px] sm:text-xs font-medium whitespace-nowrap {{ $badgeStyles[$st]['bg'] }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $badgeStyles[$st]['dot'] }}"></span>
                                    {{ $st }}
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Panel Prediksi Machine Learning (Random Forest) -->
            @php
                $ml = $mlPrediction ?? [
                    'has_data'       => false,
                    'risk_score'     => 0,
                    'label'          => 'Menunggu Data Sensor',
                    'badge_color'    => 'slate',
                    'estimated_text' => 'Belum dapat diprediksi',
                    'recommendation' => 'Sistem menunggu pembacaan sensor untuk memprediksi jadwal pembersihan air kolam.',
                    'tds_rate'       => 0,
                    'tree_votes'     => ['Bersih' => 0, 'Waspada' => 0, 'Kotor' => 0],
                    'notifications'  => [],
                ];

                $mlCardStyle = match($ml['badge_color']) {
                    'danger'  => ['border' => 'border-rose-200', 'bg' => 'bg-rose-50/40', 'badge' => 'bg-rose-50 text-rose-700 border-rose-200', 'bar' => 'bg-rose-500', 'text' => 'text-rose-700'],
                    'warning' => ['border' => 'border-amber-200', 'bg' => 'bg-amber-50/40', 'badge' => 'bg-amber-50 text-amber-700 border-amber-200', 'bar' => 'bg-amber-500', 'text' => 'text-amber-700'],
                    'success' => ['border' => 'border-emerald-200', 'bg' => 'bg-emerald-50/30', 'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'bar' => 'bg-emerald-500', 'text' => 'text-emerald-700'],
                    default   => ['border' => 'border-slate-100', 'bg' => 'bg-slate-50/80', 'badge' => 'bg-slate-100 text-slate-600 border-slate-200', 'bar' => 'bg-slate-400', 'text' => 'text-slate-700'],
                };
            @endphp

            <div data-live="ml" class="bg-white p-4 sm:p-6 rounded-2xl shadow-sm border {{ $mlCardStyle['border'] }} mb-4 sm:mb-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
                    <div>
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <h3 class="font-bold text-slate-800 text-base sm:text-lg">
                                Prediksi Pembersihan Kolam (Random Forest)
                            </h3>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $mlCardStyle['badge'] }}">
                                {{ $ml['label'] }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">
                            Estimasi waktu air kolam perlu dibersihkan berdasarkan pola Suhu, pH, dan TDS.
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <!-- Estimasi Waktu Pembersihan -->
                    <div class="rounded-xl border border-slate-200/60 {{ $mlCardStyle['bg'] }} p-4 flex flex-col justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Estimasi Air Harus Dibersihkan
                        </span>
                        <p class="text-2xl font-extrabold {{ $mlCardStyle['text'] }} my-2">
                            {{ $ml['estimated_text'] }}
                        </p>
                        <p class="text-xs text-slate-500">
                            Laju akumulasi TDS: <span class="font-semibold text-slate-700">{{ $ml['tds_rate'] ?? 0 }} ppm/jam</span>
                        </p>
                    </div>

                    <!-- Indeks Risiko Air Kotor -->
                    <div class="rounded-xl border border-slate-200/60 bg-slate-50/80 p-4 flex flex-col justify-between">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                Skor Risiko Kotor
                            </span>
                            <span class="text-sm font-extrabold {{ $mlCardStyle['text'] }}">
                                {{ $ml['risk_score'] }}%
                            </span>
                        </div>

                        <div class="w-full bg-slate-200 rounded-full h-2.5 my-3 overflow-hidden">
                            <div class="{{ $mlCardStyle['bar'] }} h-2.5 rounded-full transition-all duration-500"
                                 style="width: {{ min(100, max(4, $ml['risk_score'])) }}%"></div>
                        </div>

                        <p class="text-xs text-slate-500">
                            Voting Model: Bersih ({{ $ml['tree_votes']['Bersih'] ?? 0 }}) · Waspada ({{ $ml['tree_votes']['Waspada'] ?? 0 }}) · Kotor ({{ $ml['tree_votes']['Kotor'] ?? 0 }})
                        </p>
                    </div>

                    <!-- Rekomendasi Tindakan -->
                    <div class="rounded-xl border border-slate-200/60 bg-slate-50/80 p-4 flex flex-col justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">
                            Rekomendasi Pemeliharaan
                        </span>
                        <p class="text-xs sm:text-sm text-slate-700 leading-relaxed">
                            {{ $ml['recommendation'] }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Section Grafik Utama -->
            <div class="bg-white p-4 sm:p-6 rounded-2xl shadow-sm border border-slate-100 mb-4 sm:mb-6">
                <div class="flex flex-col xl:flex-row xl:justify-between xl:items-center mb-6 gap-4">
                    <div>
                        <h3 class="font-bold text-slate-800 text-base sm:text-lg">Grafik Tren Parameter Air</h3>
                        <p class="text-xs text-slate-500 mt-1">Perubahan nilai parameter air berdasarkan waktu.</p>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center gap-3 w-full xl:w-auto">
                        <select id="parameterFilter" class="w-full sm:w-auto border border-slate-200 rounded-lg text-sm px-3 py-1.5 text-slate-600 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                            <option value="all">Semua Parameter</option>
                            <option value="0">Suhu (°C)</option>
                            <option value="1">pH Air</option>
                            <option value="2">TDS Air (ppm)</option>
                        </select>

                        <div class="flex w-full sm:w-auto bg-slate-100 p-1 rounded-lg text-xs font-semibold text-slate-600">
                            <a href="{{ route('monitoring', ['device_id' => $selectedDevice->id, 'range' => '1hari']) }}"
                               class="flex-1 sm:flex-none text-center px-3 py-1 rounded-md whitespace-nowrap {{ $range === '1hari' ? 'bg-white shadow-sm text-blue-900' : 'hover:text-slate-900' }}">
                                1 Hari
                            </a>
                            <a href="{{ route('monitoring', ['device_id' => $selectedDevice->id, 'range' => '1minggu']) }}"
                               class="flex-1 sm:flex-none text-center px-3 py-1 rounded-md whitespace-nowrap {{ $range === '1minggu' ? 'bg-white shadow-sm text-blue-900' : 'hover:text-slate-900' }}">
                                1 Minggu
                            </a>
                            <a href="{{ route('monitoring', ['device_id' => $selectedDevice->id, 'range' => '1bulan']) }}"
                               class="flex-1 sm:flex-none text-center px-3 py-1 rounded-md whitespace-nowrap {{ $range === '1bulan' ? 'bg-white shadow-sm text-blue-900' : 'hover:text-slate-900' }}">
                                1 Bulan
                            </a>
                        </div>
                    </div>
                </div>

                <div class="h-64 sm:h-80 w-full relative">
                    <canvas id="monitoringChart"></canvas>
                </div>
            </div>

            <!-- Tabel Riwayat Data Log Sensor -->
            <div data-live="riwayat" class="bg-white p-4 sm:p-6 rounded-2xl shadow-sm border border-slate-100">
                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 mb-4">
                    <div>
                        <h3 class="font-bold text-slate-800 text-base sm:text-lg">Riwayat Pembacaan Sensor</h3>
                        <p class="text-xs text-slate-500 mt-1">Data hasil pembacaan sensor yang tersimpan.</p>
                    </div>

                    <a href="{{ route('monitoring.export', ['device_id' => $selectedDevice->id]) }}"
                       class="text-xs font-semibold text-blue-900 hover:underline flex items-center gap-1 w-fit">
                        <i class="fa-solid fa-download"></i>
                        Unduh Data Log
                    </a>
                </div>


                <div data-riwayat-swipe class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm text-slate-600">
                        <thead class="bg-slate-50 text-slate-500 text-[10px] sm:text-xs uppercase font-semibold border-b border-slate-100">
                            <tr>
                                <th class="py-2.5 px-1.5 sm:py-3 sm:px-4">Waktu</th>
                                <th class="py-2.5 px-1.5 sm:py-3 sm:px-4 whitespace-nowrap">Suhu <span class="normal-case">(°C)</span></th>
                                <th class="py-2.5 px-1.5 sm:py-3 sm:px-4"><span class="sm:hidden">pH</span><span class="hidden sm:inline">Tingkat pH</span></th>
                                <th class="py-2.5 px-1.5 sm:py-3 sm:px-4 whitespace-nowrap">TDS <span class="normal-case">(ppm)</span></th>
                                <th class="py-2.5 px-1.5 sm:py-3 sm:px-4">Status</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            @forelse(($tableLogs ?? $historyLogs) as $log)
                                <tr data-riwayat-row class="hover:bg-slate-50/80 transition">
                                    <td class="py-2.5 px-1.5 sm:py-3 sm:px-4 font-medium text-slate-800 whitespace-nowrap">
                                        <span class="sm:hidden leading-tight block"><span class="text-[10px] text-slate-400 font-normal">{{ $log->waktu_baca->format('d/m') }}</span><br>{{ $log->waktu_baca->format('H:i') }}</span><span class="hidden sm:inline">{{ $log->waktu_baca->format('d/m/Y H:i') }}</span>
                                    </td>
                                    <td class="py-2.5 px-1.5 sm:py-3 sm:px-4 whitespace-nowrap">{{ $log->suhu_air }}<span class="hidden sm:inline"> °C</span></td>
                                    <td class="py-2.5 px-1.5 sm:py-3 sm:px-4">{{ $log->ph_air }}</td>
                                    <td class="py-2.5 px-1.5 sm:py-3 sm:px-4 whitespace-nowrap">{{ $log->tds_air }}<span class="hidden sm:inline"> ppm</span></td>
                                    <td class="py-2.5 px-1.5 sm:py-3 sm:px-4">
                                        @if($log->status == 'Normal')
                                            <span class="px-1.5 sm:px-2.5 py-0.5 rounded-full text-[10px] sm:text-xs font-semibold whitespace-nowrap bg-emerald-50 text-emerald-600 border border-emerald-200">Normal</span>
                                        @elseif($log->status == 'Waspada')
                                            <span class="px-1.5 sm:px-2.5 py-0.5 rounded-full text-[10px] sm:text-xs font-semibold whitespace-nowrap bg-amber-50 text-amber-600 border border-amber-200">Waspada</span>
                                        @else
                                            <span class="px-1.5 sm:px-2.5 py-0.5 rounded-full text-[10px] sm:text-xs font-semibold whitespace-nowrap bg-rose-50 text-rose-600 border border-rose-200">Darurat</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-6 px-4 text-center text-slate-400">
                                        Belum ada data riwayat sensor pada rentang waktu ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Navigasi halaman riwayat (10 data per halaman) -->
                <div data-riwayat-pager class="hidden mt-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs text-slate-500">
                    <span data-pager-info></span>
                    <div class="flex items-center justify-center gap-2">
                        <button type="button" data-pager-prev aria-label="Halaman sebelumnya"
                            class="h-9 w-9 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed">
                            <i class="fa-solid fa-chevron-left"></i>
                        </button>
                        <span data-pager-page class="min-w-[64px] text-center font-semibold text-slate-700"></span>
                        <button type="button" data-pager-next aria-label="Halaman berikutnya"
                            class="h-9 w-9 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed">
                            <i class="fa-solid fa-chevron-right"></i>
                        </button>
                        <button type="button" data-pager-all
                            class="ml-1 h-9 px-3 rounded-lg bg-blue-900 text-white font-semibold hover:bg-blue-800 whitespace-nowrap"></button>
                    </div>
                </div>
                <p data-pager-hint class="hidden sm:!hidden mt-2 text-center text-[10px] text-slate-400">
                    <i class="fa-solid fa-hand-pointer"></i> Geser kiri / kanan untuk pindah halaman
                </p>
            </div>
        @endif
    </main>

    <!-- Data grafik terbaru (dibaca saat update realtime) -->
    <script type="application/json" id="chart-data-json">@json($chartData)</script>

    <!-- Container Popup Notifikasi Otomatis (Hanya muncul saat parameter melewati ambang batas) -->
    <div id="simonat-toast-container" class="fixed top-5 right-5 z-50 flex flex-col gap-3 max-w-sm w-full pointer-events-none px-4 sm:px-0"></div>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const chartData = @json($chartData);
            const canvas = document.getElementById('monitoringChart');
            if (!canvas) return;

            const ctx = canvas.getContext('2d');
            const monitoringChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: chartData.labels,
                    datasets: [
                        {
                            label: 'Suhu (°C)',
                            data: chartData.suhu,
                            borderColor: '#3b82f6',
                            backgroundColor: 'rgba(59, 130, 246, 0.05)',
                            tension: 0.4,
                            fill: true
                        },
                        {
                            label: 'pH Air',
                            data: chartData.ph,
                            borderColor: '#f59e0b',
                            backgroundColor: 'transparent',
                            tension: 0.4
                        },
                        {
                            label: 'TDS Air (ppm)',
                            data: chartData.tds,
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
                            labels: { usePointStyle: true, boxWidth: 8 }
                        }
                    },
                    scales: {
                        y: { grid: { color: '#f1f5f9' } },
                        x: { grid: { display: false } }
                    }
                }
            });

            window.monitoringChart = monitoringChart; // dipakai update realtime tanpa reload

            document.getElementById('parameterFilter').addEventListener('change', function() {
                const val = this.value;
                monitoringChart.data.datasets.forEach((dataset, index) => {
                    dataset.hidden = (val !== 'all' && parseInt(val) !== index);
                });
                monitoringChart.update();
            });
        });
    </script>

    <!-- Notifikasi Popup & Suara Otomatis Saat Ambang Batas Terdeteksi -->
    <script>
    document.addEventListener("DOMContentLoaded", function () {
        const notifications = @json($ml['notifications'] ?? []);
        if (!notifications || notifications.length === 0) return;

        const toastContainer = document.getElementById('simonat-toast-container');

        function createKringWavUrl() {
            const sampleRate = 22050;
            const duration = 0.90;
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
                let env = t < 0.18 ? Math.exp(-t * 14) : (t >= 0.23 ? Math.exp(-(t - 0.23) * 4.8) : 0);
                const tremolo = 0.65 + 0.35 * Math.sin(2 * Math.PI * 32 * t);
                const wave = Math.sin(2 * Math.PI * 1568 * t) * 0.6 + Math.sin(2 * Math.PI * 2349 * t) * 0.4;
                const sample = Math.max(-1, Math.min(1, wave * env * tremolo * 0.85));
                view.setInt16(44 + i * 2, sample * 0x7FFF, true);
            }
            return URL.createObjectURL(new Blob([buffer], { type: 'audio/wav' }));
        }

        const kringWavUrl = createKringWavUrl();
        let pendingRingCount = 0;

        function playSingleKring() {
            const audio = new Audio(kringWavUrl);
            audio.volume = 1.0;
            audio.play().catch(() => { pendingRingCount++; });
        }

        ['pointerdown', 'click', 'touchstart', 'keydown'].forEach(evt => {
            document.addEventListener(evt, function () {
                if (pendingRingCount > 0) {
                    const count = pendingRingCount;
                    pendingRingCount = 0;
                    for (let i = 0; i < count; i++) {
                        setTimeout(() => playSingleKring(), i * 1050);
                    }
                }
            });
        });

        const styleMap = {
            danger:  { border: 'border-rose-500', iconBg: 'bg-rose-100 text-rose-600', icon: 'fa-triangle-exclamation', titleColor: 'text-rose-700' },
            warning: { border: 'border-amber-500', iconBg: 'bg-amber-100 text-amber-600', icon: 'fa-circle-exclamation', titleColor: 'text-amber-700' },
            info:    { border: 'border-blue-500', iconBg: 'bg-blue-100 text-blue-600', icon: 'fa-bell', titleColor: 'text-blue-700' },
            success: { border: 'border-emerald-500', iconBg: 'bg-emerald-100 text-emerald-600', icon: 'fa-circle-check', titleColor: 'text-emerald-700' }
        };

        notifications.forEach((notif, idx) => {
            const st = styleMap[notif.type] || styleMap.warning;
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
                requestAnimationFrame(() => toast.classList.remove('translate-x-full', 'opacity-0'));

                playSingleKring();

                if ("Notification" in window && Notification.permission === "granted") {
                    new Notification("SIMONAT - " + notif.title, {
                        body: notif.message,
                        icon: "/favicon.ico",
                        tag: "simonat-ml-" + idx + "-" + Date.now(),
                    });
                }

                setTimeout(() => {
                    toast.classList.add('translate-x-full', 'opacity-0');
                    setTimeout(() => toast.remove(), 300);
                }, 9000);
            }, idx * 1050);
        });
    });

</script>

    @include('layouts.partials.heartbeat')
    <!-- Riwayat sensor: 10 data per halaman, geser (HP) atau tombol untuk pindah halaman -->
    <script>
    window.simonatRiwayat = window.simonatRiwayat || { page: 1, all: false, perPage: 10 };
    window.initRiwayatPager = function () {
        const box = document.querySelector('[data-live="riwayat"]');
        if (!box) return;
        const st = window.simonatRiwayat;
        const mobileList = box.querySelector('[data-riwayat-swipe]');   // area geser (HP)
        const lists = [box.querySelectorAll('tbody [data-riwayat-row]')];
        const total = lists[0].length;
        const pages = Math.max(1, Math.ceil(total / st.perPage));
        if (st.page > pages) st.page = pages;

        const pager = box.querySelector('[data-riwayat-pager]');
        const hint = box.querySelector('[data-pager-hint]');
        const info = box.querySelector('[data-pager-info]');
        const pageEl = box.querySelector('[data-pager-page]');
        const prev = box.querySelector('[data-pager-prev]');
        const next = box.querySelector('[data-pager-next]');
        const allBtn = box.querySelector('[data-pager-all]');

        function render() {
            const from = st.all ? 0 : (st.page - 1) * st.perPage;
            const to = st.all ? total : Math.min(total, from + st.perPage);
            lists.forEach(rows => rows.forEach((r, i) => { r.style.display = (i >= from && i < to) ? '' : 'none'; }));
            if (!pager) return;
            const perlu = total > st.perPage;
            pager.classList.toggle('hidden', !perlu);
            if (hint) hint.classList.toggle('hidden', !perlu || st.all);
            info.textContent = total ? `Menampilkan ${from + 1}–${to} dari ${total} data` : '';
            pageEl.textContent = st.all ? 'Semua' : `${st.page} / ${pages}`;
            prev.disabled = st.all || st.page <= 1;
            next.disabled = st.all || st.page >= pages;
            allBtn.textContent = st.all ? 'Tampilkan 10' : 'Tampilkan Semua';
        }

        if (prev) prev.onclick = () => { if (st.page > 1) { st.page--; render(); } };
        if (next) next.onclick = () => { if (st.page < pages) { st.page++; render(); } };
        if (allBtn) allBtn.onclick = () => { st.all = !st.all; if (!st.all) st.page = 1; render(); };

        // Geser kiri/kanan di HP
        if (mobileList) {
            let x0 = null, y0 = null;
            mobileList.addEventListener('touchstart', e => { x0 = e.touches[0].clientX; y0 = e.touches[0].clientY; }, { passive: true });
            mobileList.addEventListener('touchend', e => {
                if (x0 === null || st.all) return;
                const dx = e.changedTouches[0].clientX - x0;
                const dy = e.changedTouches[0].clientY - y0;
                x0 = null;
                if (Math.abs(dx) < 50 || Math.abs(dx) < Math.abs(dy)) return;   // abaikan scroll vertikal
                if (dx < 0 && st.page < pages) { st.page++; render(); }
                else if (dx > 0 && st.page > 1) { st.page--; render(); }
            }, { passive: true });
        }

        render();
    };
    document.addEventListener('DOMContentLoaded', window.initRiwayatPager);
    </script>

    <!-- Update realtime TANPA reload: hanya bagian yang berubah diperbarui saat ESP32 mengirim data baru -->
    @if($selectedDevice)
    <script>
    (function () {
        const latestUrl = "{{ route('monitoring.latest', ['device_id' => $selectedDevice->id]) }}";
        const INTERVAL_MS = 5000;
        let lastId = null;
        let sedangUpdate = false;

        // Ambil versi terbaru halaman ini di belakang layar, lalu tukar bagian [data-live] saja
        async function perbaruiTampilan() {
            const res = await fetch(window.location.href, {
                headers: { 'Accept': 'text/html' },
                credentials: 'same-origin'
            });
            if (!res.ok) throw new Error('HTTP ' + res.status);

            const doc = new DOMParser().parseFromString(await res.text(), 'text/html');

            // 1. Kartu sensor, prediksi Random Forest, tabel riwayat
            document.querySelectorAll('[data-live]').forEach(function (el) {
                const baru = doc.querySelector('[data-live="' + el.dataset.live + '"]');
                if (baru) el.replaceWith(document.importNode(baru, true));
            });
            if (window.initRiwayatPager) window.initRiwayatPager();   // pertahankan halaman tabel

            // 2. Grafik: cukup ganti datanya (tanpa membuat ulang chart)
            const dataEl = doc.getElementById('chart-data-json');
            const chart = window.monitoringChart;
            if (dataEl && chart) {
                const cd = JSON.parse(dataEl.textContent);
                chart.data.labels = cd.labels;
                chart.data.datasets[0].data = cd.suhu;
                chart.data.datasets[1].data = cd.ph;
                chart.data.datasets[2].data = cd.tds;
                chart.update('none');
            }
        }

        async function cekDataBaru() {
            if (document.hidden || sedangUpdate) return;
            sedangUpdate = true;
            try {
                const res = await fetch(latestUrl, {
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin'
                });
                if (!res.ok) return;
                const d = await res.json();

                if (lastId === null) {          // panggilan pertama = patokan awal
                    lastId = d.latest_id ?? 0;
                    return;
                }
                if (d.latest_id && d.latest_id !== lastId) {
                    await perbaruiTampilan();
                    lastId = d.latest_id;
                }
            } catch (e) {
                // server tidak bisa dihubungi, coba lagi di interval berikutnya
            } finally {
                sedangUpdate = false;
            }
        }

        cekDataBaru();
        setInterval(cekDataBaru, INTERVAL_MS);
    })();
    </script>
    @endif
</body>
</html>