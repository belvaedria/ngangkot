import csv
import json
import os
import re
import joblib
import matplotlib
matplotlib.use("Agg")
import matplotlib.pyplot as plt
import numpy as np
import pandas as pd
from Sastrawi.Stemmer.StemmerFactory import StemmerFactory
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics import (
    accuracy_score,
    classification_report,
    confusion_matrix,
    precision_recall_fscore_support,
)
from sklearn.model_selection import StratifiedKFold, cross_validate, train_test_split
from sklearn.naive_bayes import MultinomialNB
from sklearn.pipeline import Pipeline

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
DATASET_PATH = os.path.join(BASE_DIR, "dataset_keluhan_real.csv")
MODELS_DIR = os.path.join(BASE_DIR, "models")
OUTPUTS_DIR = os.path.join(BASE_DIR, "outputs")
LARAVEL_MODEL_PATH = os.path.abspath(
    os.path.join(BASE_DIR, "..", "storage", "app", "ml", "naive_bayes_model.json")
)

CATEGORIES_ORDER = [
    "tarif",
    "perilaku_pengemudi",
    "waktu_ngetem",
    "kondisi_kendaraan",
]

CATEGORY_LABELS = {
    "tarif": "Tarif",
    "perilaku_pengemudi": "Perilaku Pengemudi",
    "waktu_ngetem": "Waktu Ngetem",
    "kondisi_kendaraan": "Kondisi Kendaraan",
}

INDONESIAN_STOPWORDS = sorted({
    "ada", "adalah", "adanya", "agar", "aja", "akan", "aku", "amat", "anda", "antar",
    "antara", "apa", "apabila", "apalagi", "atau", "bagai", "bagaimana", "bagi", "bahkan",
    "bahwa", "banyak", "baru", "bawah", "beberapa", "begini", "begitu", "belum", "benar",
    "berapa", "bersama", "besok", "biar", "bila", "bisa", "boleh", "buat", "bukan", "cuma",
    "dalam", "dan", "dapat", "dari", "daripada", "dengan", "di", "dia", "diri", "dll", "dulu",
    "emang", "gak", "ga", "enggak", "nggak", "gk", "gini", "gitu", "gua", "gue", "gw", "hanya",
    "harus", "hingga", "ia", "ini", "itu", "jadi", "jika", "juga", "kalo", "kalau", "kami",
    "kamu", "karena", "kata", "ke", "kemudian", "kenapa", "kepada", "ketika",
    "khusus", "kita", "kok", "lagi", "lain", "lalu", "lebih", "lewat", "masih", "mau",
    "melalui", "memang", "menjadi", "mereka", "meski", "minta", "mohon", "mungkin", "namun",
    "nanti", "nih", "nya", "oleh", "orang", "pada", "padahal", "paling", "para", "pas",
    "pasti", "perlu", "pernah", "punya", "saat", "saja", "sama", "sampai", "sangat", "saya",
    "sebagai", "sebab", "sebelum", "secara", "sedang", "sehingga", "sejak", "sekali",
    "sekarang", "sekitar", "selain", "selalu", "selama", "semua", "sendiri", "seperti",
    "sering", "setelah", "setiap", "si", "sih", "silakan", "soal", "sudah", "supaya", "sy",
    "tadi", "tahu", "tanpa", "tapi", "telah", "tentang", "terhadap", "terjadi", "terlalu",
    "tersebut", "tetap", "tetapi", "tidak", "tolong", "tp", "trs", "terus", "tuh", "udah",
    "untuk", "utk", "via", "waktu", "walau", "warga", "ya", "yah", "yang", "yg", "yuk",
    "makasih", "terima", "kasih", "pengalaman", "perjalanan", "informasi", "masalah",
    "lanjut", "periksa", "tinjau", "laporan", "lapor", "ingin", "sampaikan", "menyampaikan",
})

# Common angkot-domain surface forms to pre-seed into stem_map for PHP inference parity
DOMAIN_SURFACE_WORDS = [
    "tarif", "tarifnya", "ongkos", "ongkosnya", "kembalian", "kembaliannya", "uang",
    "biaya", "mahal", "kemahalan", "bayar", "membayar", "argo", "harga",
    "sopir", "sopirnya", "supir", "supirnya", "pengemudi", "pengemudinya", "driver",
    "ugal", "ugalan", "ngebut", "mengebut", "kasar", "membentak", "bentak", "marah",
    "merokok", "rokok", "berhenti", "mengerem", "mendadak", "sopan", "ramah", "arogan",
    "ngetem", "mengantre", "mangkal", "menunggu", "nunggu", "tunggu", "lama", "kelamaan",
    "terlambat", "telat", "ngaret", "datang", "datangnya", "penuh", "jam", "menit",
    "kendaraan", "mobil", "mobilnya", "angkot", "angkotnya", "bus", "busnya", "armada",
    "kabin", "kabinnya", "jok", "joknya", "kursi", "kursinya", "bangku", "bangkunya",
    "pintu", "pintunya", "atap", "jendela", "sampah", "kotor", "kebersihan", "bau",
    "rusak", "bocor", "mogok", "panas", "pengap", "asap", "knalpot", "sobek", "copot",
    "macet", "berkarat", "berdebu", "pecah", "layak", "fasilitas", "ac", "dingin",
    "nyaman", "ketidaknyamanan", "hujan", "jalan", "paksa", "penumpang", "bagus",
]

_stemmer = StemmerFactory().create_stemmer()
_stem_cache = {}


def stem_word(token: str) -> str:
    if token not in _stem_cache:
        _stem_cache[token] = _stemmer.stem(token)
    return _stem_cache[token]


def preprocess_text(text: str) -> str:
    text = text.lower()
    text = re.sub(r"[^a-z\s]", " ", text)
    tokens = [t for t in text.split() if len(t) > 1 and t not in INDONESIAN_STOPWORDS]
    stemmed = [stem_word(t) for t in tokens]
    stemmed = [t for t in stemmed if len(t) > 1 and t not in INDONESIAN_STOPWORDS]
    return " ".join(stemmed)


def build_pipeline() -> Pipeline:
    return Pipeline([
        ("tfidf", TfidfVectorizer(
            ngram_range=(1, 2),
            min_df=2,
            norm="l2",
            use_idf=True,
            smooth_idf=True,
            sublinear_tf=False,
        )),
        ("clf", MultinomialNB(alpha=1.0)),
    ])


def save_confusion_matrix_plot(cm: np.ndarray, out_path: str) -> None:
    labels = [CATEGORY_LABELS[c] for c in CATEGORIES_ORDER]
    fig, ax = plt.subplots(figsize=(7.2, 5.8), dpi=220)
    fig.patch.set_facecolor("white")
    ax.set_facecolor("white")

    im = ax.imshow(cm, interpolation="nearest", cmap="Blues")
    cbar = fig.colorbar(im, ax=ax, fraction=0.046, pad=0.04)
    cbar.ax.tick_params(labelsize=9)

    ax.set(
        xticks=np.arange(len(labels)),
        yticks=np.arange(len(labels)),
        xticklabels=labels,
        yticklabels=labels,
        ylabel="Kategori Aktual",
        xlabel="Kategori Prediksi Model",
        title="Confusion Matrix Multinomial Naive Bayes & TF-IDF (Data Uji 20%)",
    )
    plt.setp(ax.get_xticklabels(), rotation=20, ha="right", rotation_mode="anchor", fontsize=9)
    plt.setp(ax.get_yticklabels(), fontsize=9)
    ax.title.set_fontsize(11)
    ax.title.set_fontweight("bold")

    thresh = cm.max() / 2.0
    for i in range(cm.shape[0]):
        for j in range(cm.shape[1]):
            ax.text(
                j, i, f"{cm[i, j]}",
                ha="center", va="center",
                color="white" if cm[i, j] > thresh else "#0f172a",
                fontsize=11, fontweight="bold",
            )

    fig.tight_layout()
    fig.savefig(out_path, facecolor="white", bbox_inches="tight")
    plt.close(fig)


def save_metrics_plot(per_class: dict, accuracy: float, cv_mean: float, cv_std: float, out_path: str) -> None:
    labels = [CATEGORY_LABELS[c] for c in CATEGORIES_ORDER]
    precision = [per_class[c]["precision"] * 100 for c in CATEGORIES_ORDER]
    recall = [per_class[c]["recall"] * 100 for c in CATEGORIES_ORDER]
    f1 = [per_class[c]["f1_score"] * 100 for c in CATEGORIES_ORDER]

    x = np.arange(len(labels))
    width = 0.25

    fig, ax = plt.subplots(figsize=(8.2, 5.0), dpi=220)
    fig.patch.set_facecolor("white")
    ax.set_facecolor("white")

    b1 = ax.bar(x - width, precision, width, label="Precision (%)", color="#2563EB")
    b2 = ax.bar(x, recall, width, label="Recall (%)", color="#0EA5E9")
    b3 = ax.bar(x + width, f1, width, label="F1-Score (%)", color="#10B981")

    ax.set_ylabel("Skor (%)", fontsize=10)
    ax.set_ylim(0, 114)
    ax.set_xticks(x)
    ax.set_xticklabels(labels, fontsize=9)
    ax.set_title(
        f"Evaluasi Kinerja TF-IDF & Multinomial Naive Bayes\n"
        f"Accuracy Uji: {accuracy*100:.2f}%  |  5-Fold CV Accuracy: {cv_mean*100:.2f}% ± {cv_std*100:.2f}%",
        fontsize=11, fontweight="bold", pad=12,
    )
    ax.grid(axis="y", linestyle="--", alpha=0.4)
    ax.set_axisbelow(True)
    ax.legend(loc="lower right", frameon=True, facecolor="white")

    for bars in (b1, b2, b3):
        for bar in bars:
            h = bar.get_height()
            ax.annotate(
                f"{h:.1f}%",
                xy=(bar.get_x() + bar.get_width() / 2, h),
                xytext=(0, 3),
                textcoords="offset points",
                ha="center", va="bottom", fontsize=8,
            )

    fig.tight_layout()
    fig.savefig(out_path, facecolor="white", bbox_inches="tight")
    plt.close(fig)


def main():
    os.makedirs(MODELS_DIR, exist_ok=True)
    os.makedirs(OUTPUTS_DIR, exist_ok=True)
    os.makedirs(os.path.dirname(LARAVEL_MODEL_PATH), exist_ok=True)

    df = pd.read_csv(DATASET_PATH)
    df["teks_bersih"] = df["teks"].astype(str).apply(preprocess_text)

    # Pre-seed domain words into stem cache so stem_map covers colloquial Indonesian variants
    for w in DOMAIN_SURFACE_WORDS:
        stem_word(w)

    X = df["teks_bersih"].values
    y = df["kategori"].values

    X_train, X_test, y_train, y_test = train_test_split(
        X, y, test_size=0.20, stratify=y, random_state=42
    )

    eval_pipe = build_pipeline()
    eval_pipe.fit(X_train, y_train)
    y_pred = eval_pipe.predict(X_test)

    acc = float(accuracy_score(y_test, y_pred))
    cm = confusion_matrix(y_test, y_pred, labels=CATEGORIES_ORDER)
    p, r, f1, sup = precision_recall_fscore_support(
        y_test, y_pred, labels=CATEGORIES_ORDER, zero_division=0
    )

    per_class = {}
    for idx, cat in enumerate(CATEGORIES_ORDER):
        per_class[cat] = {
            "label": CATEGORY_LABELS[cat],
            "support": int(sup[idx]),
            "precision": round(float(p[idx]), 4),
            "recall": round(float(r[idx]), 4),
            "f1_score": round(float(f1[idx]), 4),
        }

    macro_p = float(np.mean(p))
    macro_r = float(np.mean(r))
    macro_f1 = float(np.mean(f1))

    # 5-Fold Stratified Cross-Validation on all samples
    skf = StratifiedKFold(n_splits=5, shuffle=True, random_state=42)
    cv_res = cross_validate(
        build_pipeline(), X, y, cv=skf,
        scoring={"acc": "accuracy", "f1_macro": "f1_macro"},
    )
    cv_acc_mean = float(np.mean(cv_res["test_acc"]))
    cv_acc_std = float(np.std(cv_res["test_acc"]))
    cv_f1_mean = float(np.mean(cv_res["test_f1_macro"]))

    # Train final production pipeline on full 256 real samples for application inference
    prod_pipe = build_pipeline()
    prod_pipe.fit(X, y)

    vec: TfidfVectorizer = prod_pipe.named_steps["tfidf"]
    clf: MultinomialNB = prod_pipe.named_steps["clf"]

    joblib.dump(prod_pipe, os.path.join(MODELS_DIR, "naive_bayes_pipeline.joblib"))

    # Export mathematical parameters to JSON for zero-dependency Laravel inference
    vocab_items = sorted(vec.vocabulary_.items(), key=lambda x: x[1])
    vocabulary = {term: int(idx) for term, idx in vocab_items}

    # Simpan pemetaan stem Sastrawi lengkap untuk seluruh kosakata korpus & domain (termasuk kata dasar > 4 huruf)
    stem_map = {k: v for k, v in _stem_cache.items() if k != v or len(k) > 4}

    model_json = {
        "model_type": "tfidf_multinomial_nb",
        "alpha": 1.0,
        "ngram_range": [1, 2],
        "classes": [str(c) for c in clf.classes_],
        "class_log_prior": [float(v) for v in clf.class_log_prior_],
        "vocabulary": vocabulary,
        "idf": [float(v) for v in vec.idf_],
        "feature_log_prob": [[float(v) for v in row] for row in clf.feature_log_prob_],
        "stopwords": INDONESIAN_STOPWORDS,
        "stem_map": stem_map,
        "min_confidence_threshold": 0.35,
        "metadata": {
            "dataset": "dataset_keluhan_real.csv",
            "total_samples": int(len(df)),
            "train_samples": int(len(X_train)),
            "test_samples": int(len(X_test)),
            "vocab_size": int(len(vocabulary)),
            "test_accuracy": round(acc, 4),
            "test_macro_f1": round(macro_f1, 4),
            "cv5_accuracy_mean": round(cv_acc_mean, 4),
            "cv5_accuracy_std": round(cv_acc_std, 4),
            "cv5_macro_f1_mean": round(cv_f1_mean, 4),
        },
    }

    model_json_str = json.dumps(model_json, ensure_ascii=False, separators=(",", ":"))
    with open(LARAVEL_MODEL_PATH, "w", encoding="utf-8") as f:
        f.write(model_json_str)
    tracked_model_path = os.path.join(MODELS_DIR, "naive_bayes_model.json")
    with open(tracked_model_path, "w", encoding="utf-8") as f:
        f.write(model_json_str)

    eval_report = {
        "dataset_total": int(len(df)),
        "train_size": int(len(X_train)),
        "test_size": int(len(X_test)),
        "vocab_size": int(len(vocabulary)),
        "categories_order": CATEGORIES_ORDER,
        "confusion_matrix": cm.tolist(),
        "test_accuracy": round(acc, 4),
        "test_macro_precision": round(macro_p, 4),
        "test_macro_recall": round(macro_r, 4),
        "test_macro_f1": round(macro_f1, 4),
        "cv5_accuracy_mean": round(cv_acc_mean, 4),
        "cv5_accuracy_std": round(cv_acc_std, 4),
        "cv5_macro_f1_mean": round(cv_f1_mean, 4),
        "per_class": per_class,
        "sources_breakdown": df["sumber"].value_counts().to_dict(),
    }

    with open(os.path.join(OUTPUTS_DIR, "evaluation_report.json"), "w", encoding="utf-8") as f:
        json.dump(eval_report, f, ensure_ascii=False, indent=2)

    save_confusion_matrix_plot(cm, os.path.join(OUTPUTS_DIR, "confusion_matrix.png"))
    save_metrics_plot(per_class, acc, cv_acc_mean, cv_acc_std, os.path.join(OUTPUTS_DIR, "metrics_per_class.png"))

    print("=== EVALUATION REPORT (80:20 HOLDOUT) ===")
    print(f"Total samples   : {len(df)} (Train: {len(X_train)}, Test: {len(X_test)})")
    print(f"Vocab size      : {len(vocabulary)} TF-IDF features (unigram+bigram, min_df=2)")
    print(f"Test Accuracy   : {acc*100:.2f}%")
    print(f"Macro Precision : {macro_p*100:.2f}%")
    print(f"Macro Recall    : {macro_r*100:.2f}%")
    print(f"Macro F1-Score  : {macro_f1*100:.2f}%")
    print(f"5-Fold CV Acc   : {cv_acc_mean*100:.2f}% +/- {cv_acc_std*100:.2f}% (F1: {cv_f1_mean*100:.2f}%)")
    print("\nConfusion Matrix (rows=actual, cols=pred):")
    print(pd.DataFrame(cm, index=CATEGORIES_ORDER, columns=CATEGORIES_ORDER))
    print("\nClassification Report:")
    print(classification_report(y_test, y_pred, labels=CATEGORIES_ORDER, digits=4))
    print("Exported Laravel model:", LARAVEL_MODEL_PATH, "size:", os.path.getsize(LARAVEL_MODEL_PATH), "bytes")


if __name__ == "__main__":
    main()
