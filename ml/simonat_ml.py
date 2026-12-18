"""
Logika bersama SIMONAT ML: ambang batas, fitur, dan label.

PENTING: fungsi fitur di sini HARUS identik dengan
app/Services/ML/FeatureExtractor.php (PHP). Uji paritasnya dengan
`php ml/parity_check.php` setiap kali fitur diubah.
"""
import numpy as np

# ---------------------------------------------------------------- konfigurasi
BIN_SECONDS = 600            # data mentah dirata-ratakan per 10 menit
WINDOW_BINS = 36             # jendela riwayat 6 jam
SHORT_BINS = 6               # jendela 1 jam
MIN_POINTS = 3               # minimal bin berisi data untuk menghitung laju
HORIZON_HOURS = 6            # kelas dilabeli dari kondisi terburuk dalam 6 jam ke depan
REGRESSION_CAP_HOURS = 168   # batas atas prediksi sisa waktu (7 hari)
TDS_LIMIT = 500.0
PH_IDEAL = 7.3

CLASSES = ["Bersih", "Waspada", "Kotor"]   # indeks = tingkat keparahan

FEATURES = [
    "suhu", "ph", "tds", "ph_drift",
    "tds_rate_1h", "tds_rate_6h", "ph_rate_6h", "suhu_rate_6h",
    "tds_eta_h",
]

THRESHOLDS = {
    "kotor":   {"tds_gt": 500, "ph_lt": 6.0, "ph_gt": 8.8, "suhu_gt": 32, "suhu_lt": 23},
    "waspada": {"tds_gt": 350, "ph_lt": 6.5, "ph_gt": 8.5, "suhu_gt": 30, "suhu_lt": 25},
}


def is_valid(suhu, ph, tds):
    """Pembacaan masuk akal? TDS < 10 ppm = probe kering/terlepas dari air (mis. 4.82 konstan).
    Harus sama dengan FeatureExtractor::isValid (PHP)."""
    return tds >= 10 and 0 < ph < 14 and 5 <= suhu <= 50


def severity(suhu, ph, tds):
    """0 = Bersih, 1 = Waspada, 2 = Kotor (sama dengan ambang di dashboard)."""
    k, w = THRESHOLDS["kotor"], THRESHOLDS["waspada"]
    if tds > k["tds_gt"] or ph < k["ph_lt"] or ph > k["ph_gt"] or suhu > k["suhu_gt"] or suhu < k["suhu_lt"]:
        return 2
    if tds > w["tds_gt"] or ph < w["ph_lt"] or ph > w["ph_gt"] or suhu > w["suhu_gt"] or suhu < w["suhu_lt"]:
        return 1
    return 0


# ---------------------------------------------------------------- resampling
def to_bins(ts, suhu, ph, tds):
    """Rata-rata per bin 10 menit pada grid absolut (floor(ts/600)).
    ts = detik unix. Return dict {bin_id: (suhu, ph, tds)}."""
    acc = {}
    for t, s, p, d in zip(ts, suhu, ph, tds):
        if not is_valid(s, p, d):
            continue
        b = int(t) // BIN_SECONDS
        a = acc.setdefault(b, [0.0, 0.0, 0.0, 0])
        a[0] += s
        a[1] += p
        a[2] += d
        a[3] += 1
    return {b: (a[0] / a[3], a[1] / a[3], a[2] / a[3]) for b, a in acc.items()}


def slope(xs, ys):
    """Kemiringan regresi linear kuadrat terkecil (satuan y per jam)."""
    n = len(xs)
    if n < MIN_POINTS:
        return 0.0
    mx = sum(xs) / n
    my = sum(ys) / n
    sxx = sum((x - mx) ** 2 for x in xs)
    if sxx == 0:
        return 0.0
    sxy = sum((x - mx) * (y - my) for x, y in zip(xs, ys))
    return sxy / sxx


def features_at(bins, b0):
    """Vektor fitur untuk bin terbaru b0, memakai bin b0-35 .. b0."""
    suhu, ph, tds = bins[b0]
    xs, s_, p_, d_ = [], [], [], []
    short_xs, short_d = [], []
    for b in range(b0 - WINDOW_BINS + 1, b0 + 1):
        if b in bins:
            x = (b - b0) * BIN_SECONDS / 3600.0
            xs.append(x)
            s_.append(bins[b][0])
            p_.append(bins[b][1])
            d_.append(bins[b][2])
            if b > b0 - SHORT_BINS:          # 6 bin terakhir = 1 jam
                short_xs.append(x)
                short_d.append(bins[b][2])

    tds_rate_1h = slope(short_xs, short_d)
    tds_rate_6h = slope(xs, d_)
    ph_rate_6h = slope(xs, p_)
    suhu_rate_6h = slope(xs, s_)

    gap = max(0.0, TDS_LIMIT - tds)
    tds_eta = min(float(REGRESSION_CAP_HOURS), gap / max(tds_rate_6h, 0.5))

    return [suhu, ph, tds, abs(ph - PH_IDEAL),
            tds_rate_1h, tds_rate_6h, ph_rate_6h, suhu_rate_6h, tds_eta]


REG_EXTRA = ["log1p_eta", "tds_gap", "tds_over", "log1p_rate_pos"]


def reg_features(x):
    """Fitur regresi = 9 fitur dasar + 4 turunan (harus sama dengan PHP FeatureExtractor::regression)."""
    i = FEATURES.index
    tds, eta, rate6 = x[i("tds")], x[i("tds_eta_h")], x[i("tds_rate_6h")]
    return list(x) + [
        float(np.log1p(eta)),
        max(0.0, TDS_LIMIT - tds),
        1.0 if tds > TDS_LIMIT else 0.0,
        float(np.log1p(max(0.0, rate6))),
    ]


def f32(v):
    """sklearn membandingkan fitur sebagai float32."""
    return float(np.float32(v))
