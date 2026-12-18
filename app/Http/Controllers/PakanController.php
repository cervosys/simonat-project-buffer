<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Device;
use App\Models\JadwalPakan;
use App\Models\LogPakan;
use App\Models\ManajemenPakan;

class PakanController extends Controller
{
    public function index()
    {
        // 1. Inisialisasi Device Default
        $device = Device::firstOrCreate(
            ['device_code' => 'SIMONAT-001'],
            [
                'name'              => 'SIMONAT',
                'device_label'      => 'Device 001',
                'lokasi'            => 'Kolam ATP IPB',
                'status'            => true,
                'stok_pakan_kg'     => 0.0,
                'kapasitas_maks_kg' => 10.0,
                'stok_pakan_persen' => 0,
                'auto_feeder'       => false,
            ]
        );

        Device::firstOrCreate(
            ['device_code' => 'SIMONAT-002'],
            [
                'name'              => 'SIMONAT',
                'device_label'      => 'Device 002',
                'lokasi'            => 'Kolam ATP IPB',
                'status'            => false,
                'stok_pakan_kg'     => 0.0,
                'kapasitas_maks_kg' => 10.0,
                'stok_pakan_persen' => 0,
                'auto_feeder'       => false,
            ]
        );

        // 2. Ambil data Manajemen Pakan (Jika baru, isi angka 0 di DB)
        $config = ManajemenPakan::firstOrCreate(
            ['device_id' => $device->id],
            [
                'jumlah_ikan'      => 0,
                'jenis_ikan'       => 'nila_hitam',
                'fase_pertumbuhan' => 'pembesaran',
                'berat_rata_rata'  => 0,
            ]
        );

        // 3. Susun Data Pakan (Konversi angka 0 menjadi NULL agar UI tampil KOSONG/placeholder)
        $dataPakan = [
            'jumlah_ikan'       => ($config->jumlah_ikan > 0) ? $config->jumlah_ikan : null,
            'jenis_ikan'        => $config->jenis_ikan ?? 'nila_hitam',
            'fase'              => $config->fase_pertumbuhan ?? 'pembesaran',
            'berat_ikan'        => ($config->berat_rata_rata > 0) ? $config->berat_rata_rata : null,
            'sisa_pakan_kg'     => $device->stok_pakan_kg,
            'kapasitas_maks_kg' => $device->kapasitas_maks_kg,
            'persentase_stok'   => $device->stok_pakan_persen,
            'auto_feeder'       => (bool) $device->auto_feeder,
        ];

        // 4. Ambil Daftar Device & Jadwal Sesi
        $devices = Device::orderBy('id', 'asc')->get();

        $jadwalSesi = JadwalPakan::where('device_id', $device->id)
            ->orderBy('waktu', 'asc')
            ->get(['id', 'waktu']);

        // 5. Ambil Log Pakan Murni dari Database
        $logs = LogPakan::where('device_id', $device->id)
            ->orderBy('created_at', 'asc')
            ->take(7)
            ->get();

        $totalRataRata = $logs->isNotEmpty() ? round($logs->avg('total_kg'), 2) : 0;

        $riwayatPakan = [
            'labels'   => $logs->isNotEmpty() ? $logs->pluck('hari')->toArray() : [],
            'data'     => $logs->isNotEmpty() ? $logs->pluck('total_kg')->toArray() : [],
            'rataRata' => $totalRataRata,
        ];

        return view('pengguna.pakan', compact('dataPakan', 'jadwalSesi', 'riwayatPakan', 'devices'));
    }

    // Endpoint simpan/perbarui parameter ikan & status auto_feeder
    public function storeThreshold(Request $request)
    {
        $request->validate([
            'device_id'   => 'nullable|exists:devices,id',
            'jumlah_ikan' => 'required|numeric',
            'jenis_ikan'  => 'required|string',
            'fase'        => 'required|string',
            'berat_ikan'  => 'required|numeric',
        ]);

        $deviceId = $request->device_id ?? 1;

        ManajemenPakan::updateOrCreate(
            ['device_id' => $deviceId],
            [
                'jumlah_ikan'      => $request->jumlah_ikan,
                'jenis_ikan'       => $request->jenis_ikan,
                'fase_pertumbuhan' => $request->fase,
                'berat_rata_rata'  => $request->berat_ikan,
            ]
        );

        // Simpan status toggle auto_feeder ke tabel devices
        if ($request->has('auto_feeder')) {
            Device::where('id', $deviceId)->update([
                'auto_feeder' => (bool) $request->auto_feeder,
            ]);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Data manajemen pakan berhasil diperbarui!'
        ]);
    }

    // Endpoint Tambah Sesi Pakan
    public function storeSesi(Request $request)
    {
        $request->validate([
            'waktu' => 'required',
        ]);

        $deviceId = $request->device_id ?? 1;

        $sesi = JadwalPakan::create([
            'device_id' => $deviceId,
            'waktu'     => $request->waktu,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Sesi pakan berhasil ditambahkan!',
            'data'    => $sesi
        ]);
    }

    // Endpoint Update Sesi Pakan
    public function updateSesi(Request $request, $id)
    {
        $request->validate([
            'waktu' => 'required',
        ]);

        $sesi = JadwalPakan::findOrFail($id);
        $sesi->update(['waktu' => $request->waktu]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Sesi pakan berhasil diperbarui!'
        ]);
    }

    // Endpoint Hapus Sesi Pakan
    public function destroySesi($id)
    {
        $sesi = JadwalPakan::findOrFail($id);
        $sesi->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Sesi pakan berhasil dihapus!'
        ]);
    }

    // Endpoint Pakan Manual (Mengirim perintah ke ESP32 via database)
    public function feedNow(Request $request)
    {
        $deviceId = $request->device_id ?? 1;

        Device::where('id', $deviceId)->update([
            'trigger_feed'      => true,
            'target_porsi_gram' => $request->porsi_gram ?? 50,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Perintah pakan berhasil dikirim ke alat IoT!'
        ]);
    }
}