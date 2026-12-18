"""
Latih model SIMONAT: Random Forest (klasifikasi kondisi air 6 jam ke depan)
dan Regresi (prediksi sisa jam sebelum air berstatus Kotor), lalu ekspor ke JSON
yang dibaca PHP (app/Services/ML).

Pemakaian:
    python train.py --simulate                 # data simulasi (tanpa data asli)
    python train.py --csv monitorings.csv      # data asli hasil `php artisan simonat:export-training`
"""
import argparse
import datetime as dt
import json
import sys
from pathlib import Path

import numpy as np
import pandas as pd
from sklearn.ensemble import RandomForestClassifier, RandomForestRegressor
from sklearn.linear_model import Ridge
from sklearn.metrics import accuracy_score, confusion_matrix, f1_score, mean_absolute_error, r2_score
from sklearn.model_selection import GroupKFold
from sklearn.preprocessing import StandardScaler

import simonat_ml as m

HERE = Path(__file__).resolve().parent
RF_PARAMS = dict(n_estimators=60, max_depth=8, min_samples_leaf=10,
                 class_weight="balanced_subsample", random_state=42, n_jobs=-1)
RFREG_PARAMS = dict(n_estimators=60, max_depth=8, min_samples_leaf=10, random_state=42, n_jobs=-1)
RIDGE_ALPHA = 1.0


# ------------------------------------------------------------------ dataset
def build_dataset(df, stride):
    """Satu baris latih per anchor (bin 10 menit). Mengembalikan X, y_kelas, y_jam, grup, waktu."""
    X, yc, yh, grp, tt = [], [], [], [], []
    horizon_bins = m.HORIZON_HOURS * 3600 // m.BIN_SECONDS
    cap_bins = m.REGRESSION_CAP_HOURS * 3600 // m.BIN_SECONDS

    for dev, g in df.groupby("device_id"):
        bins = m.to_bins(g.waktu_baca.values, g.suhu_air.values, g.ph_air.values, g.tds_air.values)
        ids = sorted(bins)
        last = ids[-1]
        sev = {b: m.severity(*bins[b]) for b in ids}
        # waktu bin kotor pertama setelah tiap bin (dihitung mundur)
        for k, b0 in enumerate(ids):
            if k % stride:
                continue
            # label kelas: kondisi terburuk dalam horizon (b0 .. b0+36)
            if b0 + horizon_bins > last:
                continue
            worst = max(sev[b] for b in ids[k:] if b <= b0 + horizon_bins)
            # label regresi: jam sampai bin Kotor pertama
            first_bad = next((b for b in ids[k:] if sev[b] == 2), None)
            if first_bad is not None:
                hours = (first_bad - b0) * m.BIN_SECONDS / 3600.0
            elif b0 + cap_bins <= last:
                hours = float(m.REGRESSION_CAP_HOURS)       # tersensor: tidak kotor sampai batas
            else:
                continue
            hours = min(hours, float(m.REGRESSION_CAP_HOURS))
            X.append(m.features_at(bins, b0))
            yc.append(worst)
            yh.append(hours)
            grp.append(dev)
            tt.append(b0)
    return np.array(X), np.array(yc), np.array(yh), np.array(grp), np.array(tt)


# ------------------------------------------------------------------ evaluasi
def reg_matrix(X):
    return np.array([m.reg_features(r) for r in X])


def fit_reg(X, yh):
    """Regresi Ridge pada akar kuadrat jam (data jam condong ke kanan)."""
    R = reg_matrix(X)
    sc = StandardScaler().fit(R)
    ridge = Ridge(alpha=RIDGE_ALPHA).fit(sc.transform(R), np.sqrt(yh))
    return sc, ridge


def ridge_hours(sc, ridge, X):
    p = np.maximum(ridge.predict(sc.transform(reg_matrix(X))), 0) ** 2
    return np.clip(p, 0, m.REGRESSION_CAP_HOURS)


def evaluate(X, yc, yh, grp, tt):
    """Validasi silang per perangkat (tidak ada kebocoran antar-baris dari kolam yang sama).
    Jika perangkat < 3, pakai pemisahan kronologis 80/20."""
    devs = np.unique(grp)
    if len(devs) >= 3:
        folds = list(GroupKFold(n_splits=min(4, len(devs))).split(X, yc, grp))
        how = f"GroupKFold {len(folds)}-lipatan per perangkat"
    else:
        cut = np.quantile(tt, 0.8)
        folds = [(np.where(tt <= cut)[0], np.where(tt > cut)[0])]
        how = "kronologis 80% awal latih / 20% akhir uji"

    pc = np.zeros(len(yc), int)
    base_c = np.zeros(len(yc), int)
    ph_ridge = np.zeros(len(yh))
    ph_rf = np.zeros(len(yh))
    tested = np.zeros(len(yc), bool)
    for tr, te in folds:
        rf = RandomForestClassifier(**RF_PARAMS).fit(X[tr], yc[tr])
        pc[te] = rf.predict(X[te])
        sc, rg = fit_reg(X[tr], yh[tr])
        ph_ridge[te] = ridge_hours(sc, rg, X[te])
        ph_rf[te] = np.clip(RandomForestRegressor(**RFREG_PARAMS).fit(X[tr], yh[tr]).predict(X[te]), 0, m.REGRESSION_CAP_HOURS)
        tested[te] = True
    base_c = np.array([m.severity(r[0], r[1], r[2]) for r in X])   # aturan: kondisi saat ini
    base_h = X[:, m.FEATURES.index("tds_eta_h")]                  # ekstrapolasi linier TDS

    t = tested
    def clf_row(pred):
        return {
            "accuracy": round(float(accuracy_score(yc[t], pred[t])), 4),
            "f1_macro": round(float(f1_score(yc[t], pred[t], average="macro")), 4),
            "recall_per_kelas": {m.CLASSES[c]: round(float(((pred[t] == c) & (yc[t] == c)).sum() / max(1, (yc[t] == c).sum())), 4) for c in range(3)},
        }
    def reg_row(pred):
        unc = t & (yh < m.REGRESSION_CAP_HOURS)
        return {
            "mae_jam": round(float(mean_absolute_error(yh[t], pred[t])), 2),
            "r2": round(float(r2_score(yh[t], pred[t])), 4),
            "mae_jam_data_tak_tersensor": round(float(mean_absolute_error(yh[unc], pred[unc])), 2),
        }
    return {
        "metode_validasi": how,
        "jumlah_sampel_uji": int(t.sum()),
        "klasifikasi": {
            "random_forest": clf_row(pc),
            "baseline_aturan_kondisi_saat_ini": clf_row(base_c),
            "matriks_konfusi_rf": confusion_matrix(yc[t], pc[t], labels=[0, 1, 2]).tolist(),
        },
        "regresi": {
            "ridge_regression": reg_row(ph_ridge),
            "random_forest_regressor": reg_row(ph_rf),
            "baseline_ekstrapolasi_tds": reg_row(base_h),
        },
    }


# ------------------------------------------------------------------ ekspor
def export_tree(est, n_classes=None):
    t = est.tree_
    leaf_vals = []
    f, th, l, r = [], [], [], []
    for i in range(t.node_count):
        if t.children_left[i] == -1:
            v = t.value[i][0]
            leaf_vals.append([round(float(x), 5) for x in (v / v.sum())] if n_classes else round(float(v[0]), 4))
            f.append(-1); th.append(0); l.append(-1); r.append(len(leaf_vals) - 1)
        else:
            f.append(int(t.feature[i])); th.append(float(t.threshold[i]))
            l.append(int(t.children_left[i])); r.append(int(t.children_right[i]))
    return {"f": f, "t": th, "l": l, "r": r, "v": leaf_vals}


def write_fixture(path, df, rf, sc, ridge, n=25, seed=7):
    """Kasus uji paritas untuk parity_check.php: baris mentah + keluaran yang diharapkan."""
    rng = np.random.default_rng(seed)
    cases = []
    df = df.sort_values(["device_id", "waktu_baca"]).reset_index(drop=True)
    for idx in rng.choice(len(df), size=min(n * 3, len(df)), replace=False):
        row = df.iloc[idx]
        dev = df[df.device_id == row.device_id]
        t_last = int(row.waktu_baca)
        b0 = t_last // m.BIN_SECONDS
        win = dev[(dev.waktu_baca <= t_last) & (dev.waktu_baca // m.BIN_SECONDS >= b0 - m.WINDOW_BINS + 1)]
        if len(win) < 5:
            continue
        bins = m.to_bins(win.waktu_baca.values, win.suhu_air.values, win.ph_air.values, win.tds_air.values)
        x = np.array([m.features_at(bins, b0)])
        x32 = x.astype(np.float32)
        proba = rf.predict_proba(x32)[0]
        votes = np.bincount([int(e.predict(x32)[0]) for e in rf.estimators_], minlength=3)
        cases.append({
            "rows": [[int(a), float(b), float(c), float(d)] for a, b, c, d in
                     zip(win.waktu_baca, win.suhu_air, win.ph_air, win.tds_air)],
            "features": [float(v) for v in x[0]],
            "proba": [float(p) for p in proba],
            "votes": [int(v) for v in votes],
            "hours_ridge": float(ridge_hours(sc, ridge, x)[0]),
        })
        if len(cases) >= n:
            break
    path.parent.mkdir(parents=True, exist_ok=True)
    path.write_text(json.dumps(cases))
    return len(cases)


def main():
    ap = argparse.ArgumentParser()
    src = ap.add_mutually_exclusive_group(required=True)
    src.add_argument("--csv", help="CSV: device_id,waktu_baca(unix),suhu_air,ph_air,tds_air")
    src.add_argument("--simulate", action="store_true", help="pakai data simulasi (bukan data lapangan)")
    ap.add_argument("--stride", type=int, default=3, help="ambil 1 anchor tiap N bin (default 3 = 30 menit)")
    ap.add_argument("--out", default=str(HERE / "models" / "simonat_model.json"))
    ap.add_argument("--fixture", default=str(HERE / "tests" / "parity_fixture.json"))
    a = ap.parse_args()

    if a.simulate:
        import generate_data as gd
        rng = np.random.default_rng(42)
        rows = []
        for d in range(1, 13):
            rows += gd.simulate_pond(rng, d, 60)
        df = pd.DataFrame(rows, columns=["device_id", "waktu_baca", "suhu_air", "ph_air", "tds_air"])
        source = "sim"
    else:
        df = pd.read_csv(a.csv)
        source = "real"
    df = df.dropna().sort_values(["device_id", "waktu_baca"])
    print(f"Data mentah: {len(df)} baris, {df.device_id.nunique()} perangkat")

    X, yc, yh, grp, tt = build_dataset(df, a.stride)
    if len(X) < 200:
        sys.exit(f"Sampel terlalu sedikit ({len(X)}). Kumpulkan lebih banyak data sensor dulu (min. beberapa hari).")
    print(f"Sampel latih: {len(X)}  | sebaran kelas: " +
          ", ".join(f"{m.CLASSES[c]}={int((yc == c).sum())}" for c in range(3)))
    if len(np.unique(yc)) < 3:
        sys.exit("Data belum memuat ketiga kelas (Bersih/Waspada/Kotor); RF belum bisa dilatih bermakna.")

    metrics = evaluate(X, yc, yh, grp, tt)

    rf = RandomForestClassifier(**RF_PARAMS).fit(X, yc)
    sc, ridge = fit_reg(X, yh)
    assert list(rf.classes_) == [0, 1, 2]

    today = dt.date.today().strftime("%Y%m%d")
    model = {
        "model_version": f"rf-reg-{source}-{today}",
        "trained_on": "simulasi" if source == "sim" else "data_sensor_asli",
        "trained_at": dt.datetime.now().isoformat(timespec="seconds"),
        "n_samples": int(len(X)),
        "classes": m.CLASSES,
        "features": m.FEATURES,
        "bin_seconds": m.BIN_SECONDS,
        "window_bins": m.WINDOW_BINS,
        "short_bins": m.SHORT_BINS,
        "min_points": m.MIN_POINTS,
        "horizon_hours": m.HORIZON_HOURS,
        "tds_limit": m.TDS_LIMIT,
        "ph_ideal": m.PH_IDEAL,
        "cap_hours": m.REGRESSION_CAP_HOURS,
        "thresholds": m.THRESHOLDS,
        "classifier": {"trees": [export_tree(e, n_classes=3) for e in rf.estimators_]},
        "regression": {
            "type": "ridge_sqrt",
            "features": m.FEATURES + m.REG_EXTRA,
            "mean": [float(v) for v in sc.mean_],
            "scale": [float(v) for v in sc.scale_],
            "coef": [float(v) for v in ridge.coef_],
            "intercept": float(ridge.intercept_),
        },
        "metrics": metrics,
        "feature_importance": {n: round(float(v), 4) for n, v in zip(m.FEATURES, rf.feature_importances_)},
    }
    out = Path(a.out)
    out.parent.mkdir(parents=True, exist_ok=True)
    out.write_text(json.dumps(model, separators=(",", ":")))
    print(f"Model -> {out} ({out.stat().st_size / 1024:.0f} KB)")

    n_fix = write_fixture(Path(a.fixture), df, rf, sc, ridge)
    print(f"Fixture paritas -> {a.fixture} ({n_fix} kasus)")
    print(json.dumps(metrics, indent=2, ensure_ascii=False))
    print("Fitur penting:", model["feature_importance"])


if __name__ == "__main__":
    main()
