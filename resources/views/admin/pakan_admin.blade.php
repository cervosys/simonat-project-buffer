@extends('layouts.admin')

@section('title', 'Manajemen Penjadwalan Pakan')

@section('content')
<div x-data="pakanApp()" class="space-y-6">

    <!-- Toast Notification -->
    <div x-show="showToast" x-cloak
        class="fixed bottom-4 right-5 z-[60] bg-slate-900 text-white px-5 py-3 rounded-xl shadow-2xl flex items-center gap-3 border border-slate-700">
        <i class="fa-solid fa-circle-check text-emerald-400 text-lg shrink-0"></i>
        <span x-text="toastMessage" class="text-sm font-medium"></span>
    </div>

    <div class="mb-6 text-center">
        <h2 class="text-2xl font-bold text-slate-800">Manajemen dan Penjadwalan Pakan</h2>
    </div>

    <!-- Section 1: Manajemen Pemberian Pakan -->
    <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 mb-6">
        <div class="text-center mb-6">
            <h3 class="font-bold text-slate-800 text-lg">Manajemen Pemberian Pakan</h3>
            <p class="text-xs text-slate-400">Sesuaikan manajemen pemberian pakan sesuai kondisi ikan pada kolam budidaya.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Form Inputs -->
            <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">Jumlah Ikan pada Kolam</label>
                    <div class="relative">
                        <input type="number" x-model.number="jumlahIkan" placeholder="Masukkan jumlah ikan" class="w-full bg-slate-50/80 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm font-semibold text-slate-800 focus:outline-none focus:border-blue-500">
                        <span class="absolute right-3.5 top-2.5 text-xs text-slate-400 font-medium">ekor</span>
                    </div>
                    <p class="text-[10px] text-slate-400 mt-1">Masukkan jumlah ikan yang ada di kolam</p>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">Jenis Ikan</label>
                    <select x-model="jenisIkan" class="w-full bg-slate-50/80 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm font-semibold text-slate-800 focus:outline-none focus:border-blue-500">
                        <option value="nila_hitam">Ikan Nila Hitam</option>
                        <option value="nila_merah">Ikan Nila Merah</option>
                    </select>
                    <p class="text-[10px] text-slate-400 mt-1">Jenis ikan yang dibudidaya</p>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">Tahap Pertumbuhan Ikan</label>
                    <select x-model="fasePertumbuhan" class="w-full bg-slate-50/80 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm font-semibold text-slate-800 focus:outline-none focus:border-blue-500">
                        <option value="benih">Benih</option>
                        <option value="pembesaran">Pembesaran</option>
                    </select>
                    <p class="text-[10px] text-slate-400 mt-1">Pilih tahap pertumbuhan ikan saat ini</p>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">Rata-rata Berat Ikan di Kolam</label>
                    <div class="relative">
                        <input type="number" x-model.number="beratRataRata" placeholder="Masukkan berat ikan" class="w-full bg-slate-50/80 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm font-semibold text-slate-800 focus:outline-none focus:border-blue-500">
                        <span class="absolute right-3.5 top-2.5 text-xs text-slate-400 font-medium">gram/ekor</span>
                    </div>
                    <p class="text-[10px] text-slate-400 mt-1">Masukkan berat rata-rata ikan berdasarkan hasil penimbangan sampel</p>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">Frekuensi Pemberian Pakan</label>
                    <input type="text" :value="jadwalSesi.length + ' kali sehari'" readonly class="w-full bg-slate-100 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm font-semibold text-slate-600 cursor-not-allowed">
                    <p class="text-[10px] text-slate-400 mt-1">Otomatis disesuaikan dari jumlah sesi di tabel jadwal</p>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">Pilih Device</label>
                    <select class="w-full bg-slate-50/80 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm font-semibold text-slate-800 focus:outline-none focus:border-blue-500">
                        @foreach($devices as $dev)
                        <option value="{{ $dev->id }}">{{ $dev->device_label }} - {{ $dev->name }}</option>
                        @endforeach
                    </select>
                    <p class="text-[10px] text-slate-400 mt-1">Pilih device yang terhubung dengan kolam budidaya</p>
                </div>
            </div>

            <!-- Rekomendasi Pakan Box -->
            <div class="bg-slate-50/80 border border-slate-200/80 rounded-2xl p-5 flex flex-col justify-between">
                <div>
                    <div class="flex justify-between items-center mb-1">
                        <span class="text-[11px] font-bold text-blue-900 uppercase tracking-wider">Rekomendasi Pemberian Pakan</span>
                        <i class="fa-solid fa-calculator text-blue-900/40 text-xs"></i>
                    </div>
                    <p class="text-[10px] text-slate-400 mb-4">Rekomendasi berdasarkan data ikan yang Anda masukkan</p>

                    <div class="space-y-3 text-xs">
                        <div class="flex justify-between items-center">
                            <span class="text-slate-600 font-medium">Estimasi Total Biomassa:</span>
                            <span class="font-extrabold text-slate-800" x-text="totalBiomassKg + ' kg'"></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-slate-600 font-medium">Rekomendasi Pakan Harian:</span>
                            <span class="font-extrabold text-emerald-600" x-text="targetHarianGram + ' gram/hari'"></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-slate-600 font-medium">Pakan per Pemberian:</span>
                            <span class="font-extrabold text-blue-900" x-text="targetPorsiGram + ' gram'"></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-slate-600 font-medium">Frekuensi Pemberian:</span>
                            <span class="font-extrabold text-slate-800" x-text="jadwalSesi.length + ' kali sehari'"></span>
                        </div>
                    </div>
                </div>

                <button @click="saveFeedingConfig()" class="mt-6 w-full bg-emerald-600 text-white py-2.5 rounded-xl text-xs font-semibold hover:bg-emerald-700 transition-all flex items-center justify-center gap-2 shadow-sm">
                    <i class="fa-solid fa-floppy-disk"></i> Simpan Data
                </button>
            </div>
        </div>
    </div>

    <!-- Section 2: Stok & Feeder -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <!-- Stok Pakan Wadah -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex flex-col justify-between">
            <div>
                <div class="flex justify-between items-center mb-4">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-bucket text-blue-900 text-base"></i>
                        <h3 class="font-bold text-slate-800 text-sm">Stok Pakan Wadah</h3>
                    </div>
                    <span class="text-[10px] text-slate-400">Sensor Ultrasonik</span>
                </div>

                <div class="flex items-center gap-4 my-2">
                    <div class="w-8 h-16 bg-blue-900/10 rounded-lg overflow-hidden relative flex items-end p-0.5 border border-blue-900/20">
                        <div class="w-full bg-blue-600 rounded-md transition-all duration-500" :style="'height: ' + stokPakanPersen + '%'"></div>
                    </div>
                    <div>
                        <p class="text-3xl font-black text-slate-800" x-text="stokPakanPersen + '%'"></p>
                        <p class="text-xs text-slate-500 font-medium mt-0.5">Sisa pakan ± <span x-text="stokPakanKg"></span> kg</p>
                        <span class="inline-block mt-2 px-2.5 py-0.5 bg-emerald-50 text-emerald-600 text-[10px] font-bold rounded-full border border-emerald-200">● Stok Cukup</span>
                    </div>
                </div>
            </div>

            <div class="flex justify-between items-center pt-4 border-t border-slate-100 text-[10px] text-slate-400">
                <span>Daya Tampung Maks: 10 kg</span>
                <button class="text-blue-600 font-bold hover:underline"><i class="fa-solid fa-sliders"></i> Kalibrasi</button>
            </div>
        </div>

        <!-- Pengaturan Otomatisasi Feeder -->
        <div class="lg:col-span-2 bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex flex-col justify-between">
            <div>
                <div class="flex items-center gap-2 mb-4">
                    <i class="fa-solid fa-gear text-blue-900 text-base"></i>
                    <h3 class="font-bold text-slate-800 text-sm">Pengaturan Otomatisasi Feeder</h3>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="bg-slate-50/80 p-4 rounded-xl border border-slate-200/80 flex items-center justify-between">
                        <div>
                            <h4 class="font-bold text-slate-800 text-xs">Pemberian Pakan Otomatis</h4>
                            <p class="text-[10px] text-slate-400 mt-0.5">Menjalankan motor auger untuk mengeluarkan pakan sesuai jadwal.</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer shrink-0 ml-3">
                            <input type="checkbox" x-model="autoFeedingEnabled" class="sr-only peer">
                            <div class="w-11 h-6 bg-slate-300 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-900"></div>
                        </label>
                    </div>

                    <div class="bg-slate-50/80 p-4 rounded-xl border border-slate-200/80 flex flex-col justify-between">
                        <div>
                            <h4 class="font-bold text-slate-800 text-xs">Beri Pakan Manual</h4>
                            <p class="text-[10px] text-slate-400 mt-0.5">Lontarkan pakan instan sebesar <span class="font-bold text-slate-700" x-text="targetPorsiGram + 'g'"></span> ke kolam saat ini.</p>
                        </div>
                        <button @click="triggerFeedNow()" :disabled="isDispensing" class="mt-3 w-full bg-blue-900 text-white py-2 rounded-xl text-xs font-semibold hover:bg-blue-800 transition-all flex items-center justify-center gap-2 disabled:opacity-50">
                            <i class="fa-solid fa-paper-plane text-[10px]"></i>
                            <span x-text="isDispensing ? 'Melontarkan Pakan...' : 'Beri Pakan Sekarang'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Section 3: Tabel Jadwal & Grafik Konsumsi -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white p-4 sm:p-6 rounded-2xl shadow-sm border border-slate-100">
            <div class="flex items-start sm:items-center justify-between gap-3 mb-4">
                <div class="min-w-0">
                    <h3 class="font-bold text-slate-800 text-sm sm:text-base leading-snug">Jadwal Pemberian Pakan Harian</h3>
                    <p class="text-[11px] text-slate-400 mt-0.5">Pakan dikeluarkan otomatis oleh auger sesuai jadwal.</p>
                </div>
                <button @click="inputWaktuBaru = '08:00'; showModalTambah = true"
                    class="shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 bg-blue-900 text-white text-xs px-3 py-2 rounded-xl font-semibold hover:bg-blue-800 transition-all shadow-sm">
                    <i class="fa-solid fa-plus text-[10px]"></i> Tambah Sesi
                </button>
            </div>

            <!-- Tampilan HP: daftar kartu -->
            <div class="sm:hidden space-y-2.5">
                <template x-if="!jadwalSesi || jadwalSesi.length === 0">
                    <div class="py-6 px-3 text-center text-xs text-slate-400 font-medium bg-slate-50 rounded-xl">
                        Belum ada jadwal pakan. Ketuk <strong>Tambah Sesi</strong> untuk menambahkan.
                    </div>
                </template>

                <template x-for="(item, index) in jadwalSesi" :key="'m-' + (item.id || index)">
                    <div class="flex items-center gap-3 p-3 rounded-xl border border-slate-100 bg-slate-50/60">
                        <div class="w-11 h-11 rounded-xl bg-blue-100 text-blue-900 flex flex-col items-center justify-center shrink-0">
                            <span class="text-[9px] font-semibold uppercase leading-none">Sesi</span>
                            <span class="text-base font-extrabold leading-none mt-0.5" x-text="index + 1"></span>
                        </div>

                        <div class="flex-1 min-w-0">
                            <p class="text-base font-bold text-slate-800 leading-tight" x-text="getWaktu(item) + ' WIB'"></p>
                            <div class="flex items-center gap-2 mt-1 flex-wrap">
                                <span class="text-[11px] text-slate-500">Dosis <b class="text-slate-700" x-text="targetPorsiGram + ' g'"></b></span>
                                <span class="whitespace-nowrap px-2 py-0.5 rounded-full text-[10px] font-bold border"
                                    :class="getStatusSesi(getWaktu(item)) === 'Selesai' ? 'bg-emerald-50 text-emerald-600 border-emerald-200' : 'bg-amber-50 text-amber-600 border-amber-200'"
                                    x-text="getStatusSesi(getWaktu(item)) === 'Selesai' ? '✓ Selesai' : '⏱ Mendatang'">
                                </span>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0">
                            <button @click="openEditModal(item)" aria-label="Edit sesi"
                                class="w-9 h-9 rounded-lg text-blue-600 bg-blue-50 active:bg-blue-100 flex items-center justify-center">
                                <i class="fa-solid fa-pen-to-square text-sm"></i>
                            </button>
                            <button @click="hapusSesi(item.id)" aria-label="Hapus sesi"
                                class="w-9 h-9 rounded-lg text-red-500 bg-red-50 active:bg-red-100 flex items-center justify-center">
                                <i class="fa-solid fa-trash text-sm"></i>
                            </button>
                        </div>
                    </div>
                </template>
            </div>

            <!-- Tampilan tablet & desktop: tabel -->
            <div class="hidden sm:block overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50/80 text-[10px] uppercase tracking-wider text-slate-400 border-b border-slate-100">
                        <tr>
                            <th class="py-3 px-4">Sesi</th>
                            <th class="py-3 px-4">Waktu</th>
                            <th class="py-3 px-4 whitespace-nowrap">Target Dosis</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-if="!jadwalSesi || jadwalSesi.length === 0">
                            <tr>
                                <td colspan="5" class="py-6 text-center text-slate-400 font-medium">
                                    Belum ada jadwal pakan. Silakan klik <strong>Tambah Sesi</strong> untuk menambahkan.
                                </td>
                            </tr>
                        </template>

                        <template x-for="(item, index) in jadwalSesi" :key="item.id || index">
                            <tr>
                                <td class="py-3.5 px-4 font-bold text-slate-800 whitespace-nowrap" x-text="'Sesi ' + (index + 1)"></td>
                                <td class="py-3.5 px-4 font-semibold text-slate-700 whitespace-nowrap" x-text="getWaktu(item) + ' WIB'"></td>
                                <td class="py-3.5 px-4 font-bold text-slate-800 whitespace-nowrap" x-text="targetPorsiGram + ' g'"></td>
                                <td class="py-3.5 px-4">
                                    <span class="whitespace-nowrap px-2.5 py-1 rounded-full text-[10px] font-bold border"
                                        :class="getStatusSesi(getWaktu(item)) === 'Selesai' ? 'bg-emerald-50 text-emerald-600 border-emerald-200' : 'bg-amber-50 text-amber-600 border-amber-200'"
                                        x-text="getStatusSesi(getWaktu(item)) === 'Selesai' ? '✓ Selesai' : '⏱ Mendatang'">
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <button @click="openEditModal(item)" class="p-1.5 rounded-lg text-blue-600 bg-blue-50 hover:bg-blue-100 transition-colors"><i class="fa-solid fa-pen-to-square text-xs"></i></button>
                                        <button @click="hapusSesi(item.id)" class="p-1.5 rounded-lg text-red-500 bg-red-50 hover:bg-red-100 transition-colors"><i class="fa-solid fa-trash text-xs"></i></button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex flex-col justify-between">
            <div>
                <h3 class="font-bold text-slate-800 text-sm mb-0.5">Riwayat Konsumsi Pakan</h3>
                <p class="text-[10px] text-slate-400 mb-4">Total pakan terdistribusi 7 hari terakhir (kg).</p>
                <div class="h-44 w-full">
                    <canvas id="pakanChart"></canvas>
                </div>
            </div>
            <div class="pt-3 border-t border-slate-100 text-center">
                <span class="text-[11px] text-slate-500 font-medium">Rata-rata konsumsi harian: <strong class="text-slate-800">{{ $riwayatPakan['rataRata'] ?? 0 }} kg</strong></span>
            </div>
        </div>
    </div>

    <!-- Modal Tambah Sesi -->
    <div x-show="showModalTambah" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4" x-cloak>
        <div class="bg-white rounded-2xl p-6 w-full max-w-sm shadow-xl">
            <h3 class="text-base font-bold text-slate-800 mb-4">Tambah Sesi Pakan Baru</h3>
            <input type="time" x-model="inputWaktuBaru" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-sm font-semibold mb-5 focus:outline-none focus:border-blue-500">
            <div class="flex justify-end gap-2">
                <button @click="showModalTambah = false" class="px-4 py-2 text-xs font-semibold text-slate-500 hover:bg-slate-100 rounded-xl">Batal</button>
                <button @click="tambahSesi()" class="px-4 py-2 text-xs font-semibold bg-blue-900 text-white rounded-xl hover:bg-blue-800">Simpan</button>
            </div>
        </div>
    </div>

    <!-- Modal Edit Sesi -->
    <div x-show="showModalEdit" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4" x-cloak>
        <div class="bg-white rounded-2xl p-6 w-full max-w-sm shadow-xl">
            <h3 class="text-base font-bold text-slate-800 mb-4">Ubah Jam Sesi</h3>
            <input type="time" x-model="inputWaktuBaru" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-sm font-semibold mb-5 focus:outline-none focus:border-blue-500">
            <div class="flex justify-end gap-2">
                <button @click="showModalEdit = false" class="px-4 py-2 text-xs font-semibold text-slate-500 hover:bg-slate-100 rounded-xl">Batal</button>
                <button @click="simpanEditSesi()" class="px-4 py-2 text-xs font-semibold bg-blue-900 text-white rounded-xl hover:bg-blue-800">Perbarui</button>
            </div>
        </div>
    </div>

</div>

<script>
    const appConfig = {
        csrfToken: "{{ csrf_token() }}",
        routeThreshold: "{{ route('pakan.storeThreshold') }}",
        routeSesiStore: "{{ route('pakan.storeSesi') }}",
        routeSesiBase: "{{ url('pembudidaya/pakan/sesi') }}",
        routeFeedNow: "{{ route('pakan.feedNow') }}",

        jumlahIkan: @json($dataPakan['jumlah_ikan']),
        jenisIkan: @json($dataPakan['jenis_ikan'] ?? 'nila_hitam'),
        fasePertumbuhan: @json($dataPakan['fase'] ?? 'pembesaran'),
        beratRataRata: @json($dataPakan['berat_ikan']),

        stokPakanPersen: @json($dataPakan['persentase_stok'] ?? 0),
        stokPakanKg: @json($dataPakan['sisa_pakan_kg'] ?? 0),
        autoFeedingEnabled: @json($dataPakan['auto_feeder'] ?? false),

        jadwalSesi: @json($jadwalSesi ?? []),

        chartLabels: @json($riwayatPakan['labels'] ?? []),
        chartData: @json($riwayatPakan['data'] ?? []),
    };

    document.addEventListener('alpine:init', () => {
        Alpine.data('pakanApp', () => ({
            jumlahIkan: appConfig.jumlahIkan,
            jenisIkan: appConfig.jenisIkan,
            fasePertumbuhan: appConfig.fasePertumbuhan,
            beratRataRata: appConfig.beratRataRata,

            stokPakanPersen: appConfig.stokPakanPersen,
            stokPakanKg: appConfig.stokPakanKg,
            autoFeedingEnabled: appConfig.autoFeedingEnabled,

            jadwalSesi: Array.isArray(appConfig.jadwalSesi) ? appConfig.jadwalSesi : [],

            showToast: false,
            toastMessage: '',
            showModalTambah: false,
            showModalEdit: false,
            inputWaktuBaru: '08:00',
            editSesiId: null,
            isDispensing: false,

            init() {
                this.initChart();
            },

            getWaktu(item) {
                if (!item) return '00:00';
                return item.waktu || item.jam || item.waktu_pakan || item.waktu_pemberian || '00:00';
            },

            get feedingRate() {
                if (this.fasePertumbuhan === 'benih') return 0.05;
                if (this.fasePertumbuhan === 'pembesaran') return 0.03;
                return 0.02;
            },

            get totalBiomassKg() {
                if (!this.jumlahIkan || !this.beratRataRata) return 0;
                return ((this.jumlahIkan * this.beratRataRata) / 1000).toFixed(1);
            },

            get targetHarianGram() {
                if (!this.jumlahIkan || !this.beratRataRata) return 0;
                return Math.round((this.jumlahIkan * (this.beratRataRata / 1000)) * this.feedingRate * 1000);
            },

            get targetPorsiGram() {
                if (!this.targetHarianGram) return 0;
                return Math.round(this.targetHarianGram / (this.jadwalSesi.length || 1));
            },

            getStatusSesi(waktuStr) {
                if (!waktuStr || waktuStr === '00:00') return 'Mendatang';
                const now = new Date();
                const parts = waktuStr.split(':');
                if (parts.length < 2) return 'Mendatang';
                const hours = parseInt(parts[0], 10);
                const minutes = parseInt(parts[1], 10);
                const target = new Date();
                target.setHours(hours, minutes, 0, 0);
                return now >= target ? 'Selesai' : 'Mendatang';
            },

            async saveFeedingConfig() {
                try {
                    let res = await fetch(appConfig.routeThreshold, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': appConfig.csrfToken
                        },
                        body: JSON.stringify({
                            jenis_ikan: this.jenisIkan,
                            jumlah_ikan: this.jumlahIkan,
                            fase: this.fasePertumbuhan,
                            berat_ikan: this.beratRataRata
                        })
                    });
                    let data = await res.json();
                    this.toastMessage = data.message;
                    this.showToast = true;
                    setTimeout(() => {
                        this.showToast = false;
                    }, 3000);
                } catch (e) {
                    console.error(e);
                }
            },

            async tambahSesi() {
                if (!this.inputWaktuBaru) return;
                try {
                    let res = await fetch(appConfig.routeSesiStore, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': appConfig.csrfToken
                        },
                        body: JSON.stringify({
                            waktu: this.inputWaktuBaru
                        })
                    });
                    let data = await res.json();
                    const newSesi = {
                        id: data.data ? data.data.id : Date.now(),
                        waktu: data.data ? (data.data.waktu || data.data.jam || this.inputWaktuBaru) : this.inputWaktuBaru
                    };
                    this.jadwalSesi.push(newSesi);
                    this.jadwalSesi.sort((a, b) => this.getWaktu(a).localeCompare(this.getWaktu(b)));
                    this.showModalTambah = false;
                    this.toastMessage = data.message || 'Sesi berhasil ditambahkan';
                    this.showToast = true;
                    setTimeout(() => {
                        this.showToast = false;
                    }, 3000);
                } catch (e) {
                    console.error(e);
                }
            },

            openEditModal(item) {
                this.editSesiId = item.id;
                this.inputWaktuBaru = this.getWaktu(item);
                this.showModalEdit = true;
            },

            async simpanEditSesi() {
                try {
                    let url = appConfig.routeSesiBase + '/' + this.editSesiId;
                    let res = await fetch(url, {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': appConfig.csrfToken
                        },
                        body: JSON.stringify({
                            waktu: this.inputWaktuBaru
                        })
                    });
                    let data = await res.json();
                    if (!res.ok) throw new Error(data.message || ('HTTP ' + res.status));
                    const index = this.jadwalSesi.findIndex(s => s.id === this.editSesiId);
                    if (index !== -1) {
                        this.jadwalSesi[index].waktu = this.inputWaktuBaru;
                        this.jadwalSesi.sort((a, b) => this.getWaktu(a).localeCompare(this.getWaktu(b)));
                    }
                    this.showModalEdit = false;
                    this.toastMessage = data.message || 'Sesi berhasil diperbarui';
                    this.showToast = true;
                    setTimeout(() => {
                        this.showToast = false;
                    }, 3000);
                } catch (e) {
                    console.error(e);
                }
            },

            async hapusSesi(id) {
                if (await window.confirmDialog({ title: 'Hapus Sesi', message: 'Apakah Anda yakin ingin menghapus sesi pakan ini?' })) {
                    try {
                        let url = appConfig.routeSesiBase + '/' + id;
                        let res = await fetch(url, {
                            method: 'DELETE',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': appConfig.csrfToken
                            }
                        });
                        let data = await res.json();
                        if (!res.ok) throw new Error(data.message || ('HTTP ' + res.status));
                        this.jadwalSesi = this.jadwalSesi.filter(s => s.id !== id);
                        this.toastMessage = data.message || 'Sesi berhasil dihapus';
                        this.showToast = true;
                        setTimeout(() => {
                            this.showToast = false;
                        }, 3000);
                    } catch (e) {
                        console.error(e);
                    }
                }
            },

            async triggerFeedNow() {
                this.isDispensing = true;
                try {
                    let res = await fetch(appConfig.routeFeedNow, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': appConfig.csrfToken
                        }
                    });
                    let data = await res.json();
                    setTimeout(() => {
                        this.isDispensing = false;
                        this.toastMessage = data.message || 'Pakan berhasil dilontarkan';
                        this.showToast = true;
                        setTimeout(() => {
                            this.showToast = false;
                        }, 3000);
                    }, 1500);
                } catch (e) {
                    this.isDispensing = false;
                    console.error(e);
                }
            },

            initChart() {
                const ctx = document.getElementById('pakanChart');
                if (!ctx) return;
                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: appConfig.chartLabels,
                        datasets: [{
                            data: appConfig.chartData,
                            backgroundColor: '#1e3a8a',
                            borderRadius: 6,
                            barThickness: 18
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false
                            }
                        },
                        scales: {
                            x: {
                                grid: {
                                    display: false
                                }
                            },
                            y: {
                                beginAtZero: true,
                                grid: {
                                    borderDash: [2, 4]
                                }
                            }
                        }
                    }
                });
            }
        }));
    });
</script>
@endsection