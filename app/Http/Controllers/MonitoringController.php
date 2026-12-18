<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\Monitoring;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\WaterQualityRandomForest;

class MonitoringController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $isAdmin = $user->role === 'admin';

        // Admin melihat semua device beserta pemiliknya; User hanya melihat device miliknya
        $devices = $isAdmin
            ? Device::with('user')->get()
            : Device::where('user_id', $user->id)->get();

        $selectedDeviceId = $request->query('device_id', $devices->first()?->id);
        $selectedDevice = $devices->where('id', $selectedDeviceId)->first();
        $range = $request->query('range', '1hari');

        $currentStatus = null;
        $historyLogs = collect();
        $tableLogs = collect();
        $chartData = ['labels' => [], 'suhu' => [], 'ph' => [], 'tds' => []];
        $mlPrediction = null;

        if ($selectedDevice) {
            // Data pembacaan paling baru untuk 3 Kartu Atas
            $currentStatus = Monitoring::where('device_id', $selectedDevice->id)
                ->orderByDesc('waktu_baca')
                ->first();

            // Filter rentang waktu untuk Grafik & Tabel
            $query = Monitoring::where('device_id', $selectedDevice->id);

            if ($range === '1minggu') {
                $query->where('waktu_baca', '>=', Carbon::now()->subDays(7));
            } elseif ($range === '1bulan') {
                $query->where('waktu_baca', '>=', Carbon::now()->subDays(30));
            } else {
                $query->where('waktu_baca', '>=', Carbon::now()->subDay());
            }

            // Tabel riwayat: data lebih banyak (ditampilkan 10 per halaman di browser)
            $tableLogs = (clone $query)->orderByDesc('waktu_baca')->take(500)->get();

            // Grafik: 50 data terakhir supaya tetap terbaca
            $historyLogs = $query->orderByDesc('waktu_baca')->take(50)->get();

            // Format kronologis (lama ke baru) untuk Chart.js
            $chronological = $historyLogs->reverse()->values();
            $dateFormat = $range === '1hari' ? 'H:i' : 'd/m H:i';

            $chartData = [
                'labels' => $chronological->map(fn($item) => $item->waktu_baca->format($dateFormat)),
                'suhu'   => $chronological->map(fn($item) => (float) $item->suhu_air),
                'ph'     => $chronological->map(fn($item) => (float) $item->ph_air),
                'tds'    => $chronological->map(fn($item) => (float) $item->tds_air),
            ];

            // Prediksi ML (Random Forest + Regresi): kapan kolam perlu dibersihkan.
            // Riwayat 6 jam terakhir dipakai untuk menghitung laju perubahan TDS/pH/suhu.
            $riwayatModel = WaterQualityRandomForest::history($selectedDevice->id, $currentStatus);

            $mlPrediction = (new WaterQualityRandomForest())->predict($currentStatus, $riwayatModel);
        }

        $viewName = $isAdmin ? 'admin.monitoring_admin' : 'pengguna.monitoring';

        return view($viewName, compact(
            'devices',
            'selectedDevice',
            'range',
            'currentStatus',
            'historyLogs',
            'tableLogs',
            'chartData',
            'mlPrediction'
        ));
    }

    /**
     * Endpoint ringan untuk auto-refresh halaman monitoring.
     * Mengembalikan ID data sensor terbaru, dipanggil JS tiap 5 detik.
     */
    public function latest(Request $request)
    {
        $user = Auth::user();
        $device = Device::findOrFail($request->query('device_id'));

        if ($user->role !== 'admin' && $device->user_id != $user->id) {
            abort(403);
        }

        $last = Monitoring::where('device_id', $device->id)
            ->orderByDesc('id')
            ->first(['id', 'waktu_baca']);

        return response()->json([
            'latest_id'  => $last?->id,
            'waktu_baca' => $last?->waktu_baca?->format('Y-m-d H:i:s'),
        ]);
    }

    public function exportCsv(Request $request)
    {
        $device = Device::findOrFail($request->query('device_id'));

        if (Auth::user()->role !== 'admin' && $device->user_id !== Auth::id()) {
            abort(403);
        }

        $logs = Monitoring::where('device_id', $device->id)
            ->orderByDesc('waktu_baca')
            ->take(500)
            ->get();

        $filename = "log_sensor_{$device->device_code}_" . date('Ymd_His') . ".csv";

        return response()->stream(function () use ($logs) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Waktu Baca', 'Suhu Air (C)', 'pH Air', 'TDS Air (ppm)', 'Status']);
            foreach ($logs as $log) {
                fputcsv($file, [
                    $log->waktu_baca->format('Y-m-d H:i:s'),
                    $log->suhu_air,
                    $log->ph_air,
                    $log->tds_air,
                    $log->status
                ]);
            }
            fclose($file);
        }, 200, [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
        ]);
    }
}