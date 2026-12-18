<?php
/**
 * Uji paritas: PHP harus menghasilkan fitur & prediksi yang sama dengan scikit-learn.
 * Jalankan dari folder proyek:  php ml/parity_check.php
 * (tidak butuh Laravel/composer)
 */
require __DIR__ . '/../app/Services/ML/FeatureExtractor.php';
require __DIR__ . '/../app/Services/ML/ModelRunner.php';

use App\Services\ML\ModelRunner;

$model = ModelRunner::load($argv[1] ?? __DIR__ . '/models/simonat_model.json');
$cases = json_decode(file_get_contents($argv[2] ?? __DIR__ . '/tests/parity_fixture.json'), true);

$worstFeat = $worstProba = $worstHours = 0.0;
$voteMismatch = 0;
foreach ($cases as $i => $c) {
    $out = $model->predict($c['rows']);
    foreach ($c['features'] as $k => $v) {
        $worstFeat = max($worstFeat, abs($v - $out['features'][$k]) / max(1.0, abs($v)));
    }
    foreach ($c['proba'] as $k => $v) {
        $worstProba = max($worstProba, abs($v - $out['proba'][$k]));
    }
    $worstHours = max($worstHours, abs($c['hours_ridge'] - $out['hours']));
    if ($c['votes'] !== $out['votes']) {
        $voteMismatch++;
    }
}

printf("Kasus           : %d\n", count($cases));
printf("Selisih fitur   : %.2e (relatif)\n", $worstFeat);
printf("Selisih proba RF: %.2e\n", $worstProba);
printf("Selisih jam     : %.2e\n", $worstHours);
printf("Voting beda     : %d kasus\n", $voteMismatch);

$ok = $worstFeat < 1e-9 && $worstProba < 1e-4 && $worstHours < 1e-3 && $voteMismatch === 0;
echo $ok ? "LULUS: PHP identik dengan scikit-learn\n" : "GAGAL: ada perbedaan, cek FeatureExtractor/ModelRunner\n";
exit($ok ? 0 : 1);
