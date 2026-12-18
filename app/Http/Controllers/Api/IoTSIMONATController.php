<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Models\Monitoring;
use App\Services\WaterQualityRandomForest;

class IoTSIMONATController extends Controller
{
    /**
     * Cek API key dari header X-API-KEY atau field api_key di body.
     */
    private function apiKeyValid(Request $request): bool
    {
        $key = $request->header('X-API-KEY') ?? $request->input('api_key');
        $serverKey = config('services.iot.key') ?? env('IOT_API_KEY');

        return $key !== null && $serverKey !== null && hash_equals((string) $serverKey, (string) $key);
    }

    /**
     * 1. Menerima data Suhu, pH, TDS (dan opsional sisa stok pakan) dari ESP32
     * Endpoint: POST /api/iot/sensor
     */
    public function storeSensor(Request $request)
    {
        if (!$this->apiKeyValid($request)) {
            return response()->json(['message' => 'API Key tidak valid'], 401);
        }

        $validated = $request->validate([
            'device_code'   => 'required|string',
            'suhu_air'      => 'required|numeric',
            'ph_air'        => 'required|numeric',
            'tds_air'       => 'required|numeric',
            'stok_pakan_kg' => 'nullable|numeric',
        ]);

        $device = DB::table('devices')
            ->where('device_code', $validated['device_code'])
            ->first();

        if (!$device) {
            return response()->json(['message' => 'Device code tidak terdaftar di SIMONAT'], 404);
        }

        $now = Carbon::now('Asia/Jakarta');

        $deviceUpdate = [
            'status'     => 1,
            'updated_at' => $now,
        ];

        if (isset($validated['stok_pakan_kg'])) {
            $maks = $device->kapasitas_maks_kg > 0 ? $device->kapasitas_maks_kg : 10;
            $persen = (int) round(($validated['stok_pakan_kg'] / $maks) * 100);
            $deviceUpdate['stok_pakan_kg'] = $validated['stok_pakan_kg'];
            $deviceUpdate['stok_pakan_persen'] = max(0, min(100, $persen));
        }

        DB::table('devices')->where('id', $device->id)->update($deviceUpdate);

        $id = DB::table('monitorings')->insertGetId([
            'device_id'  => $device->id,
            'suhu_air'   => $validated['suhu_air'],
            'ph_air'     => $validated['ph_air'],
            'tds_air'    => $validated['tds_air'],
            'waktu_baca' => $now,
        ]);

        // Jalankan prediksi ML (Random Forest + Regresi) & simpan ke kolom prediksi di monitorings.
        // Dibungkus try/catch supaya kalau ML error, data sensor dari ESP32 tetap tersimpan.
        try {
            $terbaru  = Monitoring::find($id);
            $riwayat  = WaterQualityRandomForest::history($device->id, $terbaru);
            $prediksi = (new WaterQualityRandomForest())->predict($terbaru, $riwayat);

            if (!empty($prediksi['has_data']) && $prediksi['estimated_hours'] !== null) {
                $jam = (int) $prediksi['estimated_hours'];
                DB::table('monitorings')->where('id', $id)->update([
                    'prediksi_sisa_hari'     => round($jam / 24, 1),
                    'tanggal_prediksi_ganti' => $now->copy()->addHours($jam)->toDateString(),
                    'waktu_prediksi'         => $now,
                    'versi_model'            => $prediksi['model_version'] ?? 'rf-ensemble-v1',
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Prediksi Random Forest gagal: ' . $e->getMessage());
        }

        return response()->json([
            'status'        => 'success',
            'message'       => 'Data sensor berhasil disimpan ke monitorings',
            'monitoring_id' => $id,
            'device_code'   => $device->device_code,
        ], 201);
    }

    /**
     * 2. ESP32 mengambil jadwal pakan, status auto feeder, dan perintah "Beri Pakan Sekarang"
     * Endpoint: GET /api/iot/sync/{device_code}
     */
    public function getSync(Request $request, $device_code)
    {
        if (!$this->apiKeyValid($request)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $device = DB::table('devices')
            ->where('device_code', $device_code)
            ->first();

        if (!$device) {
            return response()->json(['message' => 'Device tidak ditemukan'], 404);
        }

        $jadwal = DB::table('jadwal_pakans')
            ->where('device_id', $device->id)
            ->orderBy('waktu', 'asc')
            ->pluck('waktu');

        $triggerFeed = (bool) ($device->trigger_feed ?? false);
        $porsi = (float) ($device->target_porsi_gram ?? 0);

        // Perintah pakan manual hanya dikirim sekali, lalu langsung di-reset
        if ($triggerFeed) {
            DB::table('devices')->where('id', $device->id)->update([
                'trigger_feed' => 0,
            ]);
        }

        // Tandai device online
        DB::table('devices')->where('id', $device->id)->update([
            'status'     => 1,
            'updated_at' => Carbon::now('Asia/Jakarta'),
        ]);

        return response()->json([
            'device_code'       => $device->device_code,
            'auto_feeder'       => (bool) $device->auto_feeder,
            'trigger_feed'      => $triggerFeed,
            'target_porsi_gram' => $porsi,
            'jadwal_pakan'      => $jadwal,
            'server_time'       => Carbon::now('Asia/Jakarta')->format('H:i'),
            'server_datetime'   => Carbon::now('Asia/Jakarta')->format('Y-m-d H:i:s'),
        ]);
    }

    /**
     * 3. ESP32 melapor setelah pakan selesai keluar
     * Endpoint: POST /api/iot/feed-done
     */
    public function feedDone(Request $request)
    {
        if (!$this->apiKeyValid($request)) {
            return response()->json(['message' => 'API Key tidak valid'], 401);
        }

        $validated = $request->validate([
            'device_code' => 'required|string',
            'gram_keluar' => 'required|numeric|min:0',
        ]);

        $device = DB::table('devices')
            ->where('device_code', $validated['device_code'])
            ->first();

        if (!$device) {
            return response()->json(['message' => 'Device tidak ditemukan'], 404);
        }

        $now = Carbon::now('Asia/Jakarta');
        $hari = $now->format('Y-m-d');
        $kg = round($validated['gram_keluar'] / 1000, 3);

        // Akumulasi total pakan per hari di tabel log_pakans
        $log = DB::table('log_pakans')
            ->where('device_id', $device->id)
            ->where('hari', $hari)
            ->first();

        if ($log) {
            DB::table('log_pakans')->where('id', $log->id)->update([
                'total_kg'   => round($log->total_kg + $kg, 3),
                'updated_at' => $now,
            ]);
        } else {
            DB::table('log_pakans')->insert([
                'device_id'  => $device->id,
                'hari'       => $hari,
                'total_kg'   => $kg,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Pakan tercatat',
            'hari'    => $hari,
            'kg'      => $kg,
        ]);
    }

    /**
     * (Lama) Konfigurasi device — dipertahankan untuk kompatibilitas
     * Endpoint: GET /api/iot/config/{device_code} (jika route-nya ditambahkan)
     */
    public function getConfig(Request $request, $device_code)
    {
        return $this->getSync($request, $device_code);
    }
}