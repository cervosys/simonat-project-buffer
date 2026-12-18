<?php

namespace App\Services\ML;

use RuntimeException;

/**
 * Menjalankan model hasil ml/train.py (Random Forest + Regresi Ridge)
 * langsung dari simonat_model.json, tanpa Python dan tanpa paket tambahan.
 */
class ModelRunner
{
    /** @var array<string,self> */
    private static array $cache = [];

    private function __construct(private array $m)
    {
    }

    public static function load(string $path): self
    {
        if (isset(self::$cache[$path])) {
            return self::$cache[$path];
        }
        if (!is_file($path)) {
            throw new RuntimeException("Model ML tidak ditemukan: {$path}");
        }
        $m = json_decode((string) file_get_contents($path), true);
        if (!is_array($m) || empty($m['classifier']['trees']) || empty($m['regression'])) {
            throw new RuntimeException('Format model ML tidak valid.');
        }

        return self::$cache[$path] = new self($m);
    }

    public function version(): string
    {
        return (string) $this->m['model_version'];
    }

    public function config(): array
    {
        return $this->m;
    }

    /**
     * @param array $rows [[unix_detik, suhu, ph, tds], ...] riwayat ~6 jam terakhir
     * @return array|null null jika tidak ada data
     */
    public function predict(array $rows): ?array
    {
        $x = FeatureExtractor::base($rows, $this->m);
        if ($x === null) {
            return null;
        }

        // ---- Random Forest: rata-rata probabilitas daun + voting keras per pohon
        $x32 = array_map([self::class, 'f32'], $x);
        $trees = $this->m['classifier']['trees'];
        $proba = [0.0, 0.0, 0.0];
        $votes = [0, 0, 0];
        foreach ($trees as $t) {
            $n = 0;
            while ($t['l'][$n] !== -1) {
                $n = $x32[$t['f'][$n]] <= $t['t'][$n] ? $t['l'][$n] : $t['r'][$n];
            }
            $leaf = $t['v'][$t['r'][$n]];
            $best = 0;
            for ($c = 0; $c < 3; $c++) {
                $proba[$c] += $leaf[$c];
                if ($leaf[$c] > $leaf[$best]) {
                    $best = $c;
                }
            }
            $votes[$best]++;
        }
        $count = count($trees);
        $proba = array_map(fn ($p) => $p / $count, $proba);

        // ---- Regresi Ridge: sisa jam sebelum air berstatus Kotor
        $r = $this->m['regression'];
        $z = FeatureExtractor::regression($x, $this->m);
        $y = $r['intercept'];
        foreach ($z as $i => $v) {
            $y += $r['coef'][$i] * (($v - $r['mean'][$i]) / $r['scale'][$i]);
        }
        $hours = min((float) $this->m['cap_hours'], max($y, 0.0) ** 2);

        return [
            'features' => $x,
            'proba'    => $proba,
            'votes'    => $votes,
            'hours'    => $hours,
        ];
    }

    /** Pembulatan ke float32 agar sama persis dengan perbandingan di scikit-learn. */
    private static function f32(float $v): float
    {
        return unpack('f', pack('f', $v))[1];
    }
}
