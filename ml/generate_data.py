"""
Pembangkit data SIMULASI kolam nila untuk melatih model SIMONAT.

DATA INI BUATAN (asumsi saya tentang dinamika kolam), BUKAN data lapangan.
Gunanya hanya agar pipeline bisa dijalankan sebelum data sensor asli cukup.
Setelah ESP32 mengumpulkan data minimal 2-4 minggu, ekspor dengan
`php artisan simonat:export-training` lalu latih ulang dengan `--csv`.

Keluaran CSV: device_id, waktu_baca (unix detik), suhu_air, ph_air, tds_air
"""
import argparse
import numpy as np
import pandas as pd


def simulate_pond(rng, device_id, days, step_min=10, t0=1_788_220_800):
    n = days * 24 * 60 // step_min
    dt_h = step_min / 60.0

    base_rate = rng.uniform(0.8, 3.2)          # ppm/jam akumulasi dasar
    feed_pulse = rng.uniform(2, 9)            # lonjakan TDS tiap jam pakan
    fresh_tds = rng.uniform(90, 170)
    trigger0 = rng.uniform(330, 700)           # TDS rata-rata saat petani memutuskan ganti air
    delay_h = rng.uniform(0, 36)               # keterlambatan petani menindaklanjuti
    ph_fresh = rng.uniform(7.2, 7.9)
    ph_per_ppm = rng.uniform(0.0006, 0.0020)   # penurunan pH per ppm TDS
    temp_mean = rng.uniform(26.5, 29.5)
    temp_amp = rng.uniform(0.8, 2.2)
    feed_hours = {7, 12, 17}

    tds = fresh_tds + rng.uniform(0, 80)
    weather = 0.0
    bloom = 0.0
    bloom_target = 0.0
    change_at = None
    trig_jitter = 1.0

    rows = []
    offline_until = -1
    for i in range(n):
        h = (i * step_min / 60.0) % 24
        hour = int(h)
        temp_true = (temp_mean + temp_amp * np.sin(2 * np.pi * (h - 9) / 24)
                     + weather)
        weather = 0.995 * weather + rng.normal(0, 0.06)

        # akumulasi TDS (lebih cepat saat hangat) + pulsa pakan
        tds += base_rate * (1 + 0.06 * (temp_true - 28)) * dt_h + rng.normal(0, 0.4)
        if hour in feed_hours and abs(h - hour) < dt_h / 2 + 1e-9:
            tds += feed_pulse * rng.uniform(0.5, 1.5)
        if rng.random() < 0.0004:              # hujan: pengenceran
            tds *= rng.uniform(0.85, 0.95)

        # keputusan ganti air
        if change_at is None and tds > trigger0 * trig_jitter:
            change_at = i + int(delay_h * rng.uniform(0.5, 1.5) / dt_h)
        if change_at is not None and i >= change_at:
            frac = rng.uniform(0.6, 0.95)           # porsi air yang diganti
            tds = tds * (1 - frac) + fresh_tds * frac
            trig_jitter = rng.uniform(0.85, 1.15)
            change_at = None
            bloom_target *= 0.3

        # blooming alga: pH naik perlahan lalu turun
        if rng.random() < 0.0006 and bloom_target == 0:
            bloom_target = rng.uniform(0.6, 1.4)
        bloom += (bloom_target - bloom) * 0.004
        if bloom_target > 0 and rng.random() < 0.0015:
            bloom_target = 0.0

        ph_true = (ph_fresh - ph_per_ppm * (tds - fresh_tds) + bloom
                   + 0.25 * np.sin(2 * np.pi * (h - 8) / 24))

        # offline ESP32 (gap data)
        if i < offline_until or rng.random() < 0.01:
            continue
        if rng.random() < 0.0008:
            offline_until = i + rng.integers(6, 60)
            continue

        s = temp_true + rng.normal(0, 0.05)
        p = ph_true + rng.normal(0, 0.03)
        d = tds * (1 + rng.normal(0, 0.01))
        if rng.random() < 0.002:               # lonjakan sensor (outlier)
            d *= rng.uniform(1.5, 3.0)
        rows.append((device_id, t0 + i * step_min * 60 + int(rng.integers(0, 120)),
                     round(float(s), 2), round(float(p), 2), round(float(d), 1)))
    return rows


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--devices", type=int, default=12)
    ap.add_argument("--days", type=int, default=60)
    ap.add_argument("--seed", type=int, default=42)
    ap.add_argument("--out", default="simulasi_monitorings.csv")
    a = ap.parse_args()

    rng = np.random.default_rng(a.seed)
    rows = []
    for d in range(1, a.devices + 1):
        rows += simulate_pond(rng, d, a.days)
    df = pd.DataFrame(rows, columns=["device_id", "waktu_baca", "suhu_air", "ph_air", "tds_air"])
    df.to_csv(a.out, index=False)
    print(f"{len(df)} baris, {a.devices} perangkat -> {a.out}")


if __name__ == "__main__":
    main()
