<?php

namespace App\Services;

use App\Models\Monitoring;
use App\Services\ML\FeatureExtractor;
use App\Services\ML\ModelRunner;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class WaterQualityRandomForest
{
    /** Lokasi model hasil pelatihan (python ml/train.py). */
    public static function modelPath(): string
    {
        return base_path('ml/models/simonat_model.json');
    }

    /**
     * Riwayat 6 jam terakhir (terbaru -> terlama) yang dibutuhkan fitur model.
     * Dibatasi 3000 baris supaya ringan walau sensor mengirim sangat sering.
     */
    public static function history(int $deviceId, $latest): Collection
    {
        if (!$latest) {
            return collect();
        }

        return Monitoring::where('device_id', $deviceId)
            ->where('waktu_baca', '>=', $latest->waktu_baca->copy()->subHours(6))
            ->where('waktu_baca', '<=', $latest->waktu_baca)
            ->orderByDesc('waktu_baca')
            ->limit(3000)
            ->get();
    }

    /**
     * Prediksi kondisi air & sisa waktu sebelum kolam kotor.
     *  - Random Forest  : kelas kondisi air dalam 6 jam ke depan (Bersih/Waspada/Kotor)
     *  - Regresi (Ridge): estimasi jam sampai air berstatus Kotor
     * Jika file model tidak ada/rusak, otomatis memakai aturan lama (predictByRules).
     */
    public function predict($currentStatus, Collection $historyLogs): array
    {
        if (!$currentStatus) {
            return $this->predictByRules($currentStatus, $historyLogs);
        }

        try {
            $model = ModelRunner::load(self::modelPath());

            $rows = [];
            foreach ($historyLogs as $r) {
                $rows[] = [$r->waktu_baca->getTimestamp(), (float) $r->suhu_air, (float) $r->ph_air, (float) $r->tds_air];
            }
            if (!$rows) { // pastikan pembacaan terbaru ikut dihitung
                $rows[] = [$currentStatus->waktu_baca->getTimestamp(), (float) $currentStatus->suhu_air, (float) $currentStatus->ph_air, (float) $currentStatus->tds_air];
            }

            // Pembacaan terkini tidak valid (probe kering/terlepas): jangan beri prediksi dari data lama.
            if (!FeatureExtractor::isValid((float) $currentStatus->suhu_air, (float) $currentStatus->ph_air, (float) $currentStatus->tds_air)) {
                return $this->sensorUnreadable();
            }

            $out = $model->predict($rows);
            if ($out === null) {
                return $this->sensorUnreadable();
            }

            return $this->formatMl($out, $model, (float) $currentStatus->suhu_air, (float) $currentStatus->ph_air, (float) $currentStatus->tds_air);
        } catch (\Throwable $e) {
            Log::warning('Model ML gagal, memakai aturan cadangan: ' . $e->getMessage());

            return $this->predictByRules($currentStatus, $historyLogs);
        }
    }

    private function sensorUnreadable(): array
    {
        $r = $this->predictByRules(null, collect());
        $r['label']          = 'Sensor Tidak Terbaca';
        $r['estimated_text'] = 'Data sensor tidak valid';
        $r['recommendation'] = 'Pastikan probe TDS/pH terendam air dan kabel terpasang dengan benar.';

        return $r;
    }

    private function formatMl(array $out, ModelRunner $model, float $suhu, float $ph, float $tds): array
    {
        $cfg   = $model->config();
        $proba = $out['proba'];
        $names = ['Bersih', 'Waspada', 'Kotor'];

        $class = array_search(max($proba), $proba);
        // Pengaman: bila pembacaan SAAT INI sudah melewati ambang Kotor, model tidak boleh menyatakan lebih ringan.
        if (FeatureExtractor::severity($suhu, $ph, $tds, $cfg) === 2) {
            $class = 2;
        }

        $riskScore = (int) round(100 * (0.5 * $proba[1] + $proba[2]));
        if ($class === 2) {
            $riskScore = max($riskScore, 90);
        }

        $horizon = (int) $cfg['horizon_hours'];
        $hours   = $out['hours'];

        if ($class === 2) {
            $estimatedHours = 0;
            $estimatedText  = "Segera (≤ {$horizon} Jam)";
            $label          = 'Segera Bersihkan Kolam';
            $badgeColor     = 'danger';
            $recommendation = 'Model memprediksi air kolam sudah/akan segera kotor. Segera lakukan penyiponan dasar kolam dan penggantian air 20–30%.';
        } elseif ($class === 1) {
            $estimatedHours = (int) max(1, round($hours));
            $estimatedText  = "± {$estimatedHours} Jam Lagi";
            $label          = 'Air Mulai Keruh / Waspada';
            $badgeColor     = 'warning';
            $recommendation = "Kondisi air mulai menurun. Jadwalkan pembersihan filter dan ganti air parsial dalam {$estimatedHours} jam ke depan.";
        } else {
            $estimatedHours = (int) max($horizon, round($hours));
            $hari           = round($estimatedHours / 24, 1);
            $estimatedText  = "± {$estimatedHours} Jam ({$hari} Hari)";
            $label          = 'Kondisi Air Optimal';
            $badgeColor     = 'success';
            $recommendation = 'Kualitas air berada dalam batas ideal budidaya nila. Lanjutkan pemantauan rutin.';
        }

        $votes = ['Bersih' => $out['votes'][0], 'Waspada' => $out['votes'][1], 'Kotor' => $out['votes'][2]];

        return [
            'has_data'        => true,
            'engine'          => 'ml',
            'model_version'   => $model->version(),
            'risk_score'      => min(100, $riskScore),
            'label'           => $label,
            'badge_color'     => $badgeColor,
            'estimated_hours' => $estimatedHours,
            'estimated_text'  => $estimatedText,
            'recommendation'  => $recommendation,
            'tds_rate'        => round($out['features'][5], 1),
            'confidence'      => round(max($proba) * 100),
            'tree_votes'      => $votes,
            'notifications'   => $this->buildThresholdNotifications($suhu, $ph, $tds, $label, $estimatedText, $badgeColor),
        ];
    }

    /**
     * CADANGAN: aturan ensemble 5 pohon yang ditulis tangan (versi lama).
     * Dipakai hanya bila model ML tidak tersedia.
     */
    public function predictByRules($currentStatus, Collection $historyLogs): array
    {
        if (!$currentStatus) {
            return [
                'has_data'          => false,
                'risk_score'        => 0,
                'label'             => 'Menunggu Data Sensor',
                'badge_color'       => 'slate',
                'estimated_hours'   => null,
                'estimated_text'    => 'Belum dapat diprediksi',
                'recommendation'    => 'Menunggu pembacaan awal dari sensor suhu, pH, dan TDS.',
                'tree_votes'        => ['Bersih' => 0, 'Waspada' => 0, 'Kotor' => 0],
                'notifications'     => [],
            ];
        }

        $suhu = (float) $currentStatus->suhu_air;
        $ph   = (float) $currentStatus->ph_air;
        $tds  = (float) $currentStatus->tds_air;

        // Hitung laju perubahan TDS & pH per jam dari log historis (fitur temporal untuk RF)
        $tdsRatePerHour = $this->calculateTdsTrendRate($historyLogs);
        $phDrift        = abs($ph - 7.3); // Jarak dari pH netral ideal ikan nila (7.3)

        // ============================================================
        // ENSEMBLE DECISION TREES (5 Pohon Keputusan Random Forest)
        // ============================================================
        $trees = [
            $this->treeTdsAndTrend($tds, $tdsRatePerHour),
            $this->treePhAndTemp($ph, $suhu),
            $this->treeCombinedStress($suhu, $ph, $tds),
            $this->treeAccumulationVelocity($tds, $phDrift, $tdsRatePerHour),
            $this->treeThresholdBoundary($suhu, $ph, $tds),
        ];

        $votes = ['Bersih' => 0, 'Waspada' => 0, 'Kotor' => 0];
        $totalRisk = 0;

        foreach ($trees as $result) {
            $votes[$result['class']]++;
            $totalRisk += $result['risk'];
        }

        $riskScore = (int) round($totalRisk / count($trees));

        // Tentukan kelas mayoritas (Majority Voting Random Forest)
        arsort($votes);
        $majorityClass = array_key_first($votes);

        // ============================================================
        // ESTIMASI WAKTU AIR HARUS SEGERA DIBERSIHKAN
        // ============================================================
        $tdsThreshold = 500.0; // Ambang batas kotor/darurat TDS (ppm)

        if ($tds >= $tdsThreshold || $majorityClass === 'Kotor') {
            $estimatedHours = 0;
            $estimatedText  = 'Segera Sekarang (< 2 Jam)';
            $label          = 'Segera Bersihkan Kolam';
            $badgeColor     = 'danger';
            $recommendation = 'Parameter air telah melewati ambang batas kotor. Segera lakukan penyiponan dasar kolam dan penggantian air 20–30%.';
        } elseif ($majorityClass === 'Waspada' || $riskScore >= 45) {
            $remainingTds   = max(10, $tdsThreshold - $tds);
            $effectiveRate  = max(4.5, $tdsRatePerHour); // Minimal laju akumulasi alami 4.5 ppm/jam
            $estimatedHours = (int) max(2, min(48, round($remainingTds / $effectiveRate)));
            $estimatedText  = "± {$estimatedHours} Jam Lagi";
            $label          = 'Air Mulai Keruh / Waspada';
            $badgeColor     = 'warning';
            $recommendation = "Akumulasi zat terlarut meningkat. Jadwalkan pembersihan filter dan ganti air parsial dalam {$estimatedHours} jam ke depan.";
        } else {
            $remainingTds   = max(50, $tdsThreshold - $tds);
            $effectiveRate  = max(2.5, $tdsRatePerHour);
            $estimatedHours = (int) max(24, min(120, round($remainingTds / $effectiveRate)));
            $hari           = round($estimatedHours / 24, 1);
            $estimatedText  = "± {$estimatedHours} Jam ({$hari} Hari)";
            $label          = 'Kondisi Air Optimal';
            $badgeColor     = 'success';
            $recommendation = 'Kualitas air berada dalam batas ideal budidaya nila. Lanjutkan pemantauan rutin.';
        }

        // ============================================================
        // GENERATE NOTIFIKASI AMBANG BATAS & PREDIKSI PEMBERSIHAN
        // ============================================================
        $notifications = $this->buildThresholdNotifications($suhu, $ph, $tds, $label, $estimatedText, $badgeColor);

        return [
            'has_data'        => true,
            'engine'          => 'rules',
            'model_version'   => 'rf-ensemble-v1',
            'risk_score'      => $riskScore,
            'label'           => $label,
            'badge_color'     => $badgeColor,
            'estimated_hours' => $estimatedHours,
            'estimated_text'  => $estimatedText,
            'recommendation'  => $recommendation,
            'tds_rate'        => round($tdsRatePerHour, 1),
            'tree_votes'      => $votes,
            'notifications'   => $notifications,
        ];
    }

    private function calculateTdsTrendRate(Collection $logs): float
    {
        if ($logs->count() < 2) {
            return 3.5; // Default laju kenaikan alami
        }

        $latest = $logs->first();
        $oldest = $logs->take(6)->last();

        $hours = max(1, $oldest->waktu_baca->diffInMinutes($latest->waktu_baca) / 60);
        $deltaTds = (float) $latest->tds_air - (float) $oldest->tds_air;

        return $deltaTds > 0 ? ($deltaTds / $hours) : 2.5;
    }

    // Tree 1: Fokus pada TDS & Laju Kenaikannya
    private function treeTdsAndTrend(float $tds, float $rate): array
    {
        if ($tds > 500) return ['class' => 'Kotor', 'risk' => 95];
        if ($tds > 380 && $rate > 8) return ['class' => 'Kotor', 'risk' => 82];
        if ($tds > 320 || $rate > 6) return ['class' => 'Waspada', 'risk' => 58];
        return ['class' => 'Bersih', 'risk' => 15];
    }

    // Tree 2: Fokus pada pH & Suhu
    private function treePhAndTemp(float $ph, float $suhu): array
    {
        if ($ph < 6.0 || $ph > 8.8 || $suhu > 32 || $suhu < 23) return ['class' => 'Kotor', 'risk' => 88];
        if ($ph < 6.5 || $ph > 8.5 || $suhu > 30 || $suhu < 25) return ['class' => 'Waspada', 'risk' => 55];
        return ['class' => 'Bersih', 'risk' => 18];
    }

    // Tree 3: Kombinasi 3 Parameter (Amonia & Oksigen Terlarut proxy)
    private function treeCombinedStress(float $suhu, float $ph, float $tds): array
    {
        // Suhu tinggi + pH basa + TDS tinggi mempercepat toksisitas amonia
        if ($suhu > 29.5 && $ph > 8.0 && $tds > 400) return ['class' => 'Kotor', 'risk' => 92];
        if ($tds > 350 && ($ph > 7.8 || $ph < 6.7)) return ['class' => 'Waspada', 'risk' => 62];
        return ['class' => 'Bersih', 'risk' => 20];
    }

    // Tree 4: Kecepatan Akumulasi Kotoran
    private function treeAccumulationVelocity(float $tds, float $phDrift, float $rate): array
    {
        $velocityScore = ($tds / 500) * 50 + ($phDrift / 1.5) * 30 + min(20, $rate * 2);
        if ($velocityScore >= 75) return ['class' => 'Kotor', 'risk' => 85];
        if ($velocityScore >= 45) return ['class' => 'Waspada', 'risk' => 54];
        return ['class' => 'Bersih', 'risk' => 16];
    }

    // Tree 5: Evaluasi Ambang Batas Ketat
    private function treeThresholdBoundary(float $suhu, float $ph, float $tds): array
    {
        $breaches = 0;
        if ($suhu < 25 || $suhu > 30) $breaches++;
        if ($ph < 6.5 || $ph > 8.5) $breaches++;
        if ($tds > 500) $breaches += 2;
        elseif ($tds > 350) $breaches++;

        if ($breaches >= 2) return ['class' => 'Kotor', 'risk' => 90];
        if ($breaches === 1) return ['class' => 'Waspada', 'risk' => 52];
        return ['class' => 'Bersih', 'risk' => 12];
    }

    private function buildThresholdNotifications(float $suhu, float $ph, float $tds, string $label, string $estimatedText, string $badgeColor): array
    {
        $notifs = [];

        // 1. Cek masing-masing ambang batas parameter
        if ($tds > 500) {
            $notifs[] = [
                'type'    => 'danger',
                'title'   => 'Ambang Batas TDS Terlampaui',
                'message' => "TDS terdeteksi {$tds} ppm (> 500 ppm). Air kolam sudah kotor!",
            ];
        }
        if ($ph < 6.5 || $ph > 8.5) {
            $notifs[] = [
                'type'    => 'warning',
                'title'   => 'Ambang Batas pH Terdeteksi',
                'message' => "Tingkat pH berada di angka {$ph} (batas ideal 6.5 – 8.5).",
            ];
        }
        if ($suhu < 25 || $suhu > 30) {
            $notifs[] = [
                'type'    => 'warning',
                'title'   => 'Ambang Batas Suhu Air',
                'message' => "Suhu air terdeteksi {$suhu}°C (batas ideal 25 – 30°C).",
            ];
        }

        // 2. Selalu sertakan hasil prediksi Random Forest jika berisiko atau saat simulasi
        if ($badgeColor !== 'success') {
            $notifs[] = [
                'type'    => $badgeColor === 'danger' ? 'danger' : 'warning',
                'title'   => "Prediksi ML: {$label}",
                'message' => "Estimasi waktu pembersihan kolam: {$estimatedText}.",
            ];
        }

        return $notifs;
    }
}