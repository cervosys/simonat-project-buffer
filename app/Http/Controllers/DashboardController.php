<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Device;
use App\Models\JadwalPakan;
use App\Models\ManajemenPakan;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Helper internal untuk mengambil data sensor & pakan secara konsisten
     * untuk kedua dashboard (Pembudidaya & Admin).
     */
    private function getMonitoringAndPakanData(): array
    {
        // 1. Ambil device aktif (jika user biasa, prioritaskan device miliknya; jika admin, ambil SIMONAT-001)
        $user = auth()->user();
        if ($user && !$user->isAdmin()) {
            $device = Device::where('user_id', $user->id)->first()
                ?? Device::where('device_code', 'SIMONAT-001')->first()
                ?? Device::first();
        } else {
            $device = Device::where('device_code', 'SIMONAT-001')->first()
                ?? Device::first();
        }

        $deviceId = $device ? $device->id : 1;

        // 2. Ambil data konfigurasi pakan dari DB
        $config = ManajemenPakan::where('device_id', $deviceId)->first();

        // 3. Ambil jadwal pakan dari DB
        $jadwalSesi = JadwalPakan::where('device_id', $deviceId)
            ->orderBy('waktu', 'asc')
            ->get();

        // 4. Susun array $dataPakan (gabungan manajemen_pakans + stok/status dari tabel devices)
        $jumlahIkan = $config->jumlah_ikan ?? 0;
        $beratIkan  = $config->berat_rata_rata ?? 0;
        $fase       = $config->fase_pertumbuhan ?? 'pembesaran';

        $dataPakan = [
            'jumlah_ikan'     => $jumlahIkan,
            'jenis_ikan'      => $config->jenis_ikan ?? 'nila_hitam',
            'fase'            => $fase,
            'berat_ikan'      => $beratIkan,
            'persentase_stok' => $device ? $device->stok_pakan_persen : null,
            'sisa_pakan_kg'   => $device ? $device->stok_pakan_kg : null,
            'auto_feeder'     => $device ? (bool) $device->auto_feeder : false,
        ];

        // 5. Hitung target dosis porsi (gram)
        $feedingRate      = ($fase === 'benih') ? 0.05 : (($fase === 'pembesaran') ? 0.03 : 0.02);
        $targetHarianGram = ($jumlahIkan && $beratIkan)
            ? round(($jumlahIkan * ($beratIkan / 1000)) * $feedingRate * 1000)
            : 0;

        $jumlahSesi      = $jadwalSesi->count() > 0 ? $jadwalSesi->count() : 1;
        $targetPorsiGram = $targetHarianGram > 0 ? round($targetHarianGram / $jumlahSesi) : 0;

        // 6. Ambil data sensor air terbaru & riwayat grafik dari tabel monitorings
        $latestSensor = DB::table('monitorings')
            ->where('device_id', $deviceId)
            ->orderByDesc('waktu_baca')
            ->first();

        $logsGrafik = DB::table('monitorings')
            ->where('device_id', $deviceId)
            ->orderByDesc('waktu_baca')
            ->limit(15)
            ->get()
            ->reverse()
            ->values();

        $chartLabels = [];
        $chartSuhu   = [];
        $chartPh     = [];
        $chartTds    = [];

        foreach ($logsGrafik as $row) {
            $chartLabels[] = Carbon::parse($row->waktu_baca)->format('H:i');
            $chartSuhu[]   = (float) $row->suhu_air;
            $chartPh[]     = (float) $row->ph_air;
            $chartTds[]    = (float) $row->tds_air;
        }

        // 7. Notifikasi dinamis (gabungan kondisi IoT + Jadwal Pakan aktif)
        $notifikasi = [];

        // A. Notifikasi kondisi sensor IoT (gunakan suhu_air, ph_air, tds_air)
        if ($latestSensor) {
            if (($latestSensor->tds_air ?? 0) > 500) {
                $notifikasi[] = [
                    'type'    => 'danger',
                    'key'     => 'sensor-tds',
                    'title'   => 'TDS Air Tinggi',
                    'message' => 'Nilai TDS melebihi ambang batas normal (> 500 ppm).',
                    'color'   => 'text-rose-600',
                ];
            }
            if (($latestSensor->ph_air ?? 7) < 6.5 || ($latestSensor->ph_air ?? 7) > 8.5) {
                $notifikasi[] = [
                    'type'    => 'warning',
                    'key'     => 'sensor-ph',
                    'title'   => 'pH Tingkat Waspada',
                    'message' => 'Periksa kualitas sirkulasi air kolam.',
                    'color'   => 'text-amber-600',
                ];
            }
            if (($latestSensor->suhu_air ?? 27) < 25 || ($latestSensor->suhu_air ?? 27) > 30) {
                $notifikasi[] = [
                    'type'    => 'warning',
                    'key'     => 'sensor-suhu',
                    'title'   => 'Suhu Air Waspada',
                    'message' => "Suhu air terbaca {$latestSensor->suhu_air}°C (di luar rentang ideal 25–30°C).",
                    'color'   => 'text-amber-600',
                ];
            }
        } else {
            $notifikasi[] = [
                'type'    => 'info',
                'key'     => 'sensor-none',
                'title'   => 'Menunggu Koneksi Sensor',
                'message' => 'Perangkat ' . ($device->device_code ?? 'SIMONAT-001') . ' belum mengirimkan data air.',
                'color'   => 'text-slate-600',
            ];
        }

        // B. Notifikasi jadwal pakan:
        //    - 15 menit sebelum sesi  -> "Jadwal Pakan Sebentar Lagi" (warning, berbunyi)
        //    - 0-10 menit setelah sesi -> "Waktunya Pemberian Pakan!" (danger, berbunyi)
        //    - selain itu              -> info jadwal berikutnya
        $nowWib     = Carbon::now('Asia/Jakarta');
        $tanggal    = $nowWib->format('Y-m-d');
        $autoAktif  = (bool) $dataPakan['auto_feeder'];
        $porsiText  = $targetPorsiGram > 0 ? " ({$targetPorsiGram} gram)" : '';
        $notifPakan = null;
        $sesiBerikutnya = null;

        foreach ($jadwalSesi as $sesi) {
            $jam = substr(trim($sesi->waktu), 0, 5);
            try {
                $waktuSesi = Carbon::createFromFormat('Y-m-d H:i', "{$tanggal} {$jam}", 'Asia/Jakarta');
            } catch (\Throwable $e) {
                continue;
            }

            $selisihDetik = $waktuSesi->timestamp - $nowWib->timestamp;

            if ($selisihDetik > 0 && $selisihDetik <= 15 * 60) {
                $menit = (int) ceil($selisihDetik / 60);
                $notifPakan = [
                    'key'     => "pakan-segera-{$tanggal}-{$jam}",
                    'type'    => 'warning',
                    'title'   => 'Jadwal Pakan Sebentar Lagi',
                    'message' => "Sesi pakan pukul {$jam} WIB dimulai {$menit} menit lagi{$porsiText}. "
                        . ($autoAktif ? 'Feeder otomatis akan berjalan.' : 'Auto feeder nonaktif, siapkan pemberian pakan.'),
                    'color'   => 'text-amber-600',
                ];
                break;
            }

            if ($selisihDetik <= 0 && $selisihDetik > -10 * 60) {
                $notifPakan = [
                    'key'     => "pakan-waktunya-{$tanggal}-{$jam}",
                    'type'    => 'danger',
                    'title'   => 'Waktunya Pemberian Pakan!',
                    'message' => $autoAktif
                        ? "Sesi pukul {$jam} WIB: feeder otomatis sedang memberi pakan{$porsiText}. Pastikan pakan keluar."
                        : "Sesi pukul {$jam} WIB: auto feeder nonaktif. Segera beri pakan{$porsiText} lewat tombol Beri Pakan Sekarang.",
                    'color'   => 'text-rose-600',
                ];
                break;
            }

            if ($selisihDetik > 0 && !$sesiBerikutnya) {
                $sesiBerikutnya = $jam;
            }
        }

        if ($notifPakan) {
            array_unshift($notifikasi, $notifPakan); // tampil paling atas
        } elseif ($sesiBerikutnya) {
            $notifikasi[] = [
                'key'     => "pakan-next-{$tanggal}-{$sesiBerikutnya}",
                'type'    => 'info',
                'title'   => 'Jadwal Pakan Berikutnya',
                'message' => "Pemberian pakan dijadwalkan pukul {$sesiBerikutnya} WIB{$porsiText}.",
                'color'   => 'text-blue-600',
            ];
        } elseif ($jadwalSesi->count() > 0) {
            $jamBesok = substr(trim($jadwalSesi->first()->waktu), 0, 5);
            $notifikasi[] = [
                'key'     => "pakan-besok-{$tanggal}-{$jamBesok}",
                'type'    => 'info',
                'title'   => 'Jadwal Pakan Berikutnya',
                'message' => "Sesi pakan hari ini sudah selesai. Jadwal berikutnya besok pukul {$jamBesok} WIB{$porsiText}.",
                'color'   => 'text-blue-600',
            ];
        }

        // C. Notifikasi status stok pakan
        if (!is_null($dataPakan['persentase_stok']) && $dataPakan['persentase_stok'] > 0 && $dataPakan['persentase_stok'] <= 20) {
            $notifikasi[] = [
                'type'    => 'warning',
                'key'     => 'stok-menipis',
                'title'   => 'Stok Pakan Menipis',
                'message' => "Sisa pakan tersisa {$dataPakan['sisa_pakan_kg']} kg ({$dataPakan['persentase_stok']}%). Segera isi ulang.",
                'color'   => 'text-amber-600',
            ];
        }

        // D. Mode uji coba notifikasi via URL: ?simulasi=1
        if (request()->boolean('simulasi')) {
            $notifikasi = [
                [
                    'type'    => 'danger',
                    'title'   => 'TDS Air Tinggi (Simulasi)',
                    'message' => 'Nilai TDS terbaca 620 ppm, melebihi ambang batas normal (> 500 ppm).',
                    'color'   => 'text-rose-600',
                ],
                [
                    'type'    => 'warning',
                    'title'   => 'pH Tingkat Waspada (Simulasi)',
                    'message' => 'Nilai pH terbaca 8.8. Periksa kualitas sirkulasi air kolam.',
                    'color'   => 'text-amber-600',
                ],
                [
                    'type'    => 'info',
                    'title'   => 'Jadwal Pakan Otomatis',
                    'message' => "Feeder aktif dengan target porsi {$targetPorsiGram} gram per sesi.",
                    'color'   => 'text-blue-600',
                ],
            ];
        }

        return compact(
            'device',
            'jadwalSesi',
            'targetPorsiGram',
            'dataPakan',
            'latestSensor',
            'chartLabels',
            'chartSuhu',
            'chartPh',
            'chartTds',
            'notifikasi'
        );
    }

    /**
     * Endpoint polling notifikasi dashboard (dipanggil JS tiap 30 detik)
     * GET /dashboard/notifikasi
     */
    public function notifikasiJson()
    {
        $data = $this->getMonitoringAndPakanData();

        return response()->json([
            'notifikasi'  => array_values($data['notifikasi']),
            'server_time' => Carbon::now('Asia/Jakarta')->format('H:i:s'),
        ]);
    }

    /**
     * Dashboard Pembudidaya (/pembudidaya/dashboard)
     */
    public function index()
    {
        $data = $this->getMonitoringAndPakanData();

        return view('pengguna.dashboard', $data);
    }

    /**
     * Dashboard Admin (/admin/dashboard)
     */
    public function adminIndex()
    {
        $data = $this->getMonitoringAndPakanData();

        // Statistik Akun Pengguna Dinamis (sinkron dengan CrudAkunController)
        $allUsers    = User::all();
        $total       = $allUsers->count();
        $totalAdmin  = $allUsers->filter(fn ($u) => $u->isAdmin())->count();
        $totalActive = $allUsers->filter(fn ($u) => (bool) ($u->is_active ?? true))->count();
        $totalOnline = $allUsers->filter(fn ($u) => $u->isOnline())->count();

        return view('admin.dashboard_admin', array_merge($data, compact(
            'total',
            'totalAdmin',
            'totalActive',
            'totalOnline'
        )));
    }
}