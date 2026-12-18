# Machine Learning SIMONAT (Random Forest + Regresi)

Model memprediksi dari riwayat sensor 6 jam terakhir (suhu, pH, TDS):

| Model | Tugas | Keluaran di web |
|---|---|---|
| **Random Forest** (60 pohon) | Klasifikasi kondisi air 6 jam ke depan: Bersih / Waspada / Kotor | label, skor risiko, "Voting Model" (suara tiap pohon) |
| **Regresi Ridge** | Estimasi jam sampai air berstatus Kotor | "Estimasi Air Harus Dibersihkan", `prediksi_sisa_hari` di tabel `monitorings` |

Alurnya: **latih di Python → ekspor `ml/models/simonat_model.json` → PHP membaca JSON** (`app/Services/ML`).
Saat web berjalan tidak ada Python; tidak ada paket Composer baru.

## PENTING: model bawaan dilatih dari data SIMULASI
`ml/models/simonat_model.json` (versi `rf-reg-sim-...`) dilatih dari data buatan (`generate_data.py`),
bukan dari kolam sungguhan. Angka akurasi di bawah hanya membuktikan pipeline bekerja, **bukan** akurasi di lapangan.
Untuk laporan/skripsi, latih ulang dengan data sensor asli (langkah di bawah).

## Melatih ulang dengan data asli
```bash
php artisan simonat:export-training            # -> storage/app/monitorings_training.csv
pip install -r ml/requirements.txt
cd ml && python train.py --csv ../storage/app/monitorings_training.csv
php parity_check.php                           # harus "LULUS"
```
Butuh minimal beberapa minggu data yang memuat ketiga kondisi (Bersih/Waspada/Kotor) dan beberapa kali penggantian air.
Skrip akan berhenti dengan pesan jelas jika data belum cukup. Versi model tersimpan otomatis di kolom `versi_model`.

## Definisi label (ubah di `simonat_ml.py` → `THRESHOLDS`, lalu latih ulang)
- **Kotor**: TDS > 500, pH < 6.0 atau > 8.8, suhu > 32 atau < 23
- **Waspada**: TDS > 350, pH < 6.5 atau > 8.5, suhu > 30 atau < 25
- Kelas RF = kondisi terburuk dalam 6 jam ke depan; target regresi = jam sampai pembacaan Kotor pertama (maks. 168 jam).
- Catatan: `Monitoring::getStatusAttribute()` memakai ambang lain (TDS 600/1000). Samakan bila ingin konsisten.

## Hasil evaluasi model bawaan (data simulasi, validasi silang per perangkat)
| | Akurasi | F1-macro | Recall Kotor |
|---|---|---|---|
| Random Forest | 86,6% | 0,866 | 80,1% |
| Aturan ambang (kondisi saat ini) | 80,5% | 0,809 | 71,1% |

| Regresi (sisa jam) | MAE | R² |
|---|---|---|
| Ridge Regression | 31,5 jam | 0,23 |
| Random Forest Regressor (pembanding) | 33,1 jam | 0,26 |
| Ekstrapolasi linier TDS (baseline) | 43,0 jam | -0,38 |

Regresi sengaja dilaporkan apa adanya: waktu sampai kotor sangat bergantung pada kapan petani mengganti air,
yang tidak terukur sensor, sehingga galat puluhan jam wajar. Perlakukan angkanya sebagai perkiraan kasar.

## Data uji & pembacaan tidak valid
- Pembacaan dengan TDS < 10 ppm (probe kering/terlepas, mis. 4.82 konstan) diabaikan oleh model; bila pembacaan **terkini**
  seperti itu, web menampilkan "Sensor Tidak Terbaca" dan tidak menyimpan prediksi.
- Data uji bangku (bukan data kolam) tidak boleh dipakai melatih. Pisahkan dulu dengan `database/patch_arsipkan_data_uji.sql`
  sebelum `php artisan simonat:export-training`.

## Jika model gagal dimuat
`WaterQualityRandomForest` otomatis memakai aturan lama (`predictByRules`), dan menulis peringatan ke `storage/logs`.
Data sensor dari ESP32 tetap tersimpan.

## Berkas
- `simonat_ml.py` fitur, label, ambang (dipakai bersama) · `generate_data.py` simulator · `train.py` latih + evaluasi + ekspor
- `parity_check.php` + `tests/parity_fixture.json` memastikan PHP == scikit-learn (ubah fitur → latih ulang → jalankan ini)
