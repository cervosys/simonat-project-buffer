<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Mengekspor seluruh tabel monitorings ke CSV untuk melatih ulang model ML:
 *   php artisan simonat:export-training
 *   python ml/train.py --csv storage/app/monitorings_training.csv
 */
class ExportTrainingData extends Command
{
    protected $signature = 'simonat:export-training {--out=storage/app/monitorings_training.csv : Lokasi file CSV (relatif ke folder proyek)}';

    protected $description = 'Ekspor data sensor (suhu, pH, TDS) ke CSV untuk melatih model ML';

    public function handle(): int
    {
        $path = base_path($this->option('out'));
        @mkdir(dirname($path), 0775, true);

        $fh = fopen($path, 'w');
        fputcsv($fh, ['device_id', 'waktu_baca', 'suhu_air', 'ph_air', 'tds_air']);

        $n = 0;
        DB::table('monitorings')
            ->select('id', 'device_id', 'waktu_baca', 'suhu_air', 'ph_air', 'tds_air')
            ->chunkById(5000, function ($rows) use ($fh, &$n) {
                foreach ($rows as $r) {
                    // Sama dengan cast 'datetime' pada model Monitoring (zona waktu aplikasi)
                    $ts = Carbon::parse($r->waktu_baca, config('app.timezone'))->getTimestamp();
                    fputcsv($fh, [$r->device_id, $ts, $r->suhu_air, $r->ph_air, $r->tds_air]);
                    $n++;
                }
            });
        fclose($fh);

        $this->info("{$n} baris diekspor ke {$path}");
        if ($n < 2000) {
            $this->warn('Data masih sedikit. Idealnya minimal 2-4 minggu data sensor yang mencakup beberapa kali penggantian air.');
        }

        return self::SUCCESS;
    }
}
