<?php

namespace App\Services\ML;

/**
 * Mengubah riwayat sensor mentah menjadi vektor fitur untuk model ML.
 *
 * PENTING: logikanya harus IDENTIK dengan ml/simonat_ml.py (fungsi to_bins,
 * slope, features_at, reg_features). Jika salah satu diubah, latih ulang model
 * dan jalankan `php ml/parity_check.php`.
 *
 * Masukan  : $rows = [[unix_detik, suhu, ph, tds], ...] (urutan bebas)
 * Keluaran : array 9 fitur dasar (urutan = "features" di simonat_model.json)
 */
class FeatureExtractor
{
    /** @return array<int,float>|null null bila $rows kosong */
    public static function base(array $rows, array $cfg): ?array
    {
        if (!$rows) {
            return null;
        }

        $binSec = (int) $cfg['bin_seconds'];

        // 1. Rata-rata per bin 10 menit pada grid absolut
        $acc = [];
        foreach ($rows as [$ts, $suhu, $ph, $tds]) {
            if (!self::isValid($suhu, $ph, $tds)) {
                continue; // probe kering/terlepas: abaikan pembacaan
            }
            $b = intdiv((int) $ts, $binSec);
            if (!isset($acc[$b])) {
                $acc[$b] = [0.0, 0.0, 0.0, 0];
            }
            $acc[$b][0] += $suhu;
            $acc[$b][1] += $ph;
            $acc[$b][2] += $tds;
            $acc[$b][3]++;
        }
        $bins = [];
        foreach ($acc as $b => $a) {
            $bins[$b] = [$a[0] / $a[3], $a[1] / $a[3], $a[2] / $a[3]];
        }

        if (!$bins) {
            return null; // semua pembacaan tidak valid
        }

        $b0 = max(array_keys($bins));
        [$suhu, $ph, $tds] = $bins[$b0];

        // 2. Laju perubahan (kemiringan) pada jendela 1 jam & 6 jam
        $xs = $ss = $ps = $ds = $sx = $sd = [];
        for ($b = $b0 - $cfg['window_bins'] + 1; $b <= $b0; $b++) {
            if (!isset($bins[$b])) {
                continue;
            }
            $x = ($b - $b0) * $binSec / 3600.0;
            $xs[] = $x;
            $ss[] = $bins[$b][0];
            $ps[] = $bins[$b][1];
            $ds[] = $bins[$b][2];
            if ($b > $b0 - $cfg['short_bins']) {
                $sx[] = $x;
                $sd[] = $bins[$b][2];
            }
        }
        $minPts = (int) $cfg['min_points'];

        $tdsRate1h = self::slope($sx, $sd, $minPts);
        $tdsRate6h = self::slope($xs, $ds, $minPts);
        $phRate6h  = self::slope($xs, $ps, $minPts);
        $suhuRate  = self::slope($xs, $ss, $minPts);

        $gap = max(0.0, $cfg['tds_limit'] - $tds);
        $eta = min((float) $cfg['cap_hours'], $gap / max($tdsRate6h, 0.5));

        return [
            (float) $suhu, (float) $ph, (float) $tds, abs($ph - $cfg['ph_ideal']),
            $tdsRate1h, $tdsRate6h, $phRate6h, $suhuRate, $eta,
        ];
    }

    /** 9 fitur dasar + 4 turunan untuk regresi (lihat reg_features di Python). */
    public static function regression(array $x, array $cfg): array
    {
        [$tds, $eta, $rate6] = [$x[2], $x[8], $x[5]];

        return array_merge($x, [
            log1p($eta),
            max(0.0, $cfg['tds_limit'] - $tds),
            $tds > $cfg['tds_limit'] ? 1.0 : 0.0,
            log1p(max(0.0, $rate6)),
        ]);
    }

    /** TDS < 10 ppm = probe kering/terlepas. Harus sama dengan is_valid() di ml/simonat_ml.py. */
    public static function isValid(float $suhu, float $ph, float $tds): bool
    {
        return $tds >= 10 && $ph > 0 && $ph < 14 && $suhu >= 5 && $suhu <= 50;
    }

    /** Tingkat keparahan dari ambang batas: 0 Bersih, 1 Waspada, 2 Kotor. */
    public static function severity(float $suhu, float $ph, float $tds, array $cfg): int
    {
        $k = $cfg['thresholds']['kotor'];
        $w = $cfg['thresholds']['waspada'];
        if ($tds > $k['tds_gt'] || $ph < $k['ph_lt'] || $ph > $k['ph_gt'] || $suhu > $k['suhu_gt'] || $suhu < $k['suhu_lt']) {
            return 2;
        }
        if ($tds > $w['tds_gt'] || $ph < $w['ph_lt'] || $ph > $w['ph_gt'] || $suhu > $w['suhu_gt'] || $suhu < $w['suhu_lt']) {
            return 1;
        }

        return 0;
    }

    private static function slope(array $xs, array $ys, int $minPts): float
    {
        $n = count($xs);
        if ($n < $minPts) {
            return 0.0;
        }
        $mx = array_sum($xs) / $n;
        $my = array_sum($ys) / $n;
        $sxx = $sxy = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $sxx += ($xs[$i] - $mx) ** 2;
            $sxy += ($xs[$i] - $mx) * ($ys[$i] - $my);
        }

        return $sxx == 0.0 ? 0.0 : $sxy / $sxx;
    }
}
