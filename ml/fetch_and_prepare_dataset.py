import csv
import os
import re
import openpyxl
from google_play_scraper import Sort, reviews

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
RAW_CACHE_PATH = os.path.join(BASE_DIR, "raw_reviews_complaints.csv")
OUT_CSV_PATH = os.path.join(BASE_DIR, "dataset_keluhan_real.csv")
QUESTIONNAIRE_PATH = (
    r"C:\Users\Sabil\Documents\ChatGPT\Proyek Inovasi Kota Cerdas II"
    r"\Kuesioner User Experience Aplikasi Ngangkot (Responses).xlsx"
)

APPS = [
    ("MitraDarat", "ngi.muchi.hubdat"),
    ("MetroJabarTrans", "ngi.muchi.mjt"),
    ("TransMetroDewata", "ngi.muchi.bali"),
    ("JakLingko", "com.jaklingkoindonesia.app"),
    ("Transjakarta", "com.transjakmobile"),
    ("DAMRI", "com.simadamri.damriapps"),
    ("KRL_CAccess", "com.kci.access"),
    ("AccessByKAI", "com.kai.kaiticketing"),
    ("RedBus", "in.redbus.android"),
    ("MyBluebird", "com.seatech.bluebird"),
    ("Maxim", "com.taxsee.taxsee"),
    ("inDrive", "sinet.startup.inDriver"),
    ("Grab", "com.grabtaxi.passenger"),
    ("Gojek", "com.gojek.app"),
]

PRIORITY_ORDER = {
    "Kuesioner Awal Ngangkot": 0,
    "Play Store (MetroJabarTrans)": 1,
    "Play Store (MitraDarat)": 2,
    "Play Store (JakLingko)": 3,
    "Play Store (Transjakarta)": 4,
    "Play Store (DAMRI)": 5,
    "Play Store (TransMetroDewata)": 6,
    "Play Store (RedBus)": 7,
    "Play Store (KRL_CAccess)": 8,
    "Play Store (AccessByKAI)": 9,
    "Play Store (MyBluebird)": 10,
    "Play Store (Maxim)": 11,
    "Play Store (inDrive)": 12,
    "Play Store (Grab)": 13,
    "Play Store (Gojek)": 14,
}

# Filter out app/technical bugs, promos, food delivery, ticketing/refund chatter, and PII
NOISE_RE = re.compile(
    r"\b(otp|login|log in|daftar|register|password|kata sandi|force close|crash|bug|error|server|"
    r"update|versi baru|instal|uninstall|download|unduh|sinyal|jaringan|loading|lemot|lag|freeze|stuck|"
    r"akun|verifikasi|email|nomor hp|no hp|ganti nomor|blokir|suspend|banned|voucher|promo|diskon|"
    r"poin|reward|makanan|food|grabfood|gofood|paket|kurir|barang|belanja|mart|toko|merchant|"
    r"top\s?up|gopay|ovo|dana|shopeepay|linkaja|bca|bri|mandiri|virtual account|refund|saldo|"
    r"scan|qr|qris|barcode|nfc|bluetooth|gps|peta|maps|rute di aplikasi|tampilan aplikasi|ui|iklan|"
    r"booking|reschedule|batal tiket|beli tiket|pesan tiket|tiket online|snack|bantal|selimut|"
    r"atas nama|nik\s+[a-z0-9]+|plat\s+[a-z0-9]+|08\d{7,}|gratis ongkos|ga punya ongkos|tidak punya ongkos|"
    r"aplikasi\w*\s+(sampah|rusak|jelek|buruk)|apk\w*\s+(sampah|rusak|jelek|buruk)|"
    r"motor\s+saya\s+mogok|motor\s+mogok|jalan\s+rusak|tolong\s+dishub)\b",
    re.I,
)

# Reject texts that contain mostly irrelevant praise or non-complaint requests
PRAISE_OR_OFFTOPIC_RE = re.compile(
    r"\b(semoga|sukses terus|terima kasih|makasih|mudik gratis|bintang lima|sangat membantu|bagus banget)\b",
    re.I,
)

PATTERNS = {
    "tarif": re.compile(
        r"\b(tarifnya\s+(mahal|naik|tidak sesuai|gak sesuai|beda)|"
        r"ongkos(nya)?\s+(mahal|kemahalan|naik|tidak sesuai|gak sesuai|nggak sesuai|seenaknya|beda|lebih mahal)|"
        r"kembalian(nya)?\s+(tidak|gak|nggak|kurang|belum|susah|ga)|"
        r"(harga|biaya|tarif|ongkos)\s*(nya)?\s*(terlalu\s+mahal|kemahalan|mahal\s+banget|naik\s+\d+x|naik\s+drastis|tidak\s+masuk\s+akal|selangit|gila|cekik)|"
        r"minta\s+(tambahan|uang\s+lebih|ongkos\s+lebih|tarif\s+lebih)|"
        r"ditagih\s+lebih|bayar\s+lebih|nembak\s+harga|getok\s+harga|mark\s?up|tidak\s+sesuai\s+argo|double\s+charge|kelebihan\s+bayar)\b",
        re.I,
    ),
    "perilaku_pengemudi": re.compile(
        r"(?:\b(?:sopir|supir|driver|pengemudi|pramudi|kondektur)(?:nya)?\b.{0,65}\b(?:"
        r"ugal|ugal-ugalan|ngebut|mengebut|kasar|membentak|bentak|marah|marah-marah|tidak ramah|gak ramah|nggak ramah|"
        r"kurang ramah|cuek|jutek|sombong|merokok|rokok|main hp|seenaknya|arogan|berbahaya|nyelip|rem mendadak|"
        r"berhenti mendadak|tidak sopan|kurang sopan|etika|attitude|sikap|judes|ngomel|maki|ancam|"
        r"tidak berhenti|gak berhenti|nggak berhenti|menolak penumpang|tolak penumpang|suka minum)\b)"
        r"|\b(?:ugal-ugalan|ugal ugalan|berhenti mendadak|mengerem mendadak|rem mendadak|rem dadakan)\b",
        re.I,
    ),
    "waktu_ngetem": re.compile(
        r"\b(ngetem|mangkal|menunggu\s+terlalu\s+lama|nunggu\s+terlalu\s+lama|tunggu\s+terlalu\s+lama|"
        r"berhenti\s+terlalu\s+lama|lama\s+banget\s+nunggu|nunggu\s+lama|menunggu\s+lama|"
        r"nunggu\s+(?:bus|bis|angkot|driver|mobil|kereta)\s+(?:lama|berjam|setengah jam|sejam)|"
        r"datang(?:nya)?\s+(?:telat|lama|ngaret)|selalu\s+telat|sering\s+telat|terlambat\s+\d+\s*(?:menit|jam)|"
        r"jarang\s+lewat|headway|ngaret|kelamaan\s+nunggu|sejam\s+nunggu|setengah\s+jam\s+nunggu)\b",
        re.I,
    ),
    "kondisi_kendaraan": re.compile(
        r"(?:\b(?:ac|air conditioner|pendingin)(?:nya)?\b.{0,25}\b(?:mati|panas|rusak|tidak dingin|gak dingin|nggak dingin|kurang dingin|bocor|netes)\b)|"
        r"(?:\b(?:mobil|armada|bus|bis|angkot|kendaraan|taksi|taxi|shuttle|gerbong|kereta)(?:nya)?\b.{0,35}\b(?:bau|kotor|jorok|panas|pengap|gerah|tua|jelek|mogok|bocor|reyot|kurang layak|tidak layak|kumuh|berisik|bobrok|rusak|berkarat|usang|apek|pesing|tidak terawat|kurang terawat)\b)|"
        r"(?:\b(?:jok|kursi|bangku|pintu|jendela|kaca|atap|kabin|lantai|fasilitas|toilet|wc|interior)(?:nya)?\b.{0,30}\b(?:rusak|kotor|bau|sobek|patah|bocor|macet|jebol|berkarat|copot|mati|apek|jorok|pecah|keras|sempit|tidak nyaman|kurang nyaman|berdebu)\b)|"
        r"(?:\b(?:bau rokok|bau apek|bau pesing|bau menyengat|bau tidak sedap|asap knalpot|asap solar|kebersihan armada|kebersihan mobil|kebersihan bus|kebersihan kendaraan|kebersihan kabin|banyak sampah|sampah berserakan|atap bocor|pintu rusak|kursi rusak|jok rusak|bus mogok|bis mogok|mobil mogok|tidak layak jalan|tidak layak pakai|armada tua)\b)",
        re.I,
    ),
}


def load_questionnaire_items():
    if not os.path.exists(QUESTIONNAIRE_PATH):
        return []
    wb = openpyxl.load_workbook(QUESTIONNAIRE_PATH, data_only=True)
    ws = wb.active
    items = []
    for row in list(ws.iter_rows(values_only=True))[1:]:
        saran = (row[19] or "").strip() if len(row) > 19 and row[19] else ""
        if len(saran) >= 20:
            clean_txt = re.sub(r"\s+", " ", saran)
            items.append(("Kuesioner Awal Ngangkot", "2026-10-01", clean_txt))
    return items


def load_or_fetch_reviews():
    if os.path.exists(RAW_CACHE_PATH):
        with open(RAW_CACHE_PATH, encoding="utf-8") as f:
            return list(csv.DictReader(f))
    rows = []
    seen = set()
    for name, app_id in APPS:
        for star in [1, 2, 3]:
            token = None
            for _ in range(5):
                res, token = reviews(
                    app_id,
                    lang="id",
                    country="id",
                    sort=Sort.NEWEST,
                    count=200,
                    filter_score_with=star,
                    continuation_token=token,
                )
                if not res:
                    break
                for r in res:
                    txt = re.sub(r"\s+", " ", r.get("content") or "").strip()
                    if len(txt) < 25 or len(txt) > 500:
                        continue
                    low = txt.lower()
                    if low in seen:
                        continue
                    seen.add(low)
                    at = r.get("at")
                    rows.append({
                        "sumber": f"Play Store ({name})",
                        "app_id": app_id,
                        "score": r.get("score"),
                        "tanggal": at.strftime("%Y-%m-%d") if at else "",
                        "teks": txt,
                    })
                if not token:
                    break
    with open(RAW_CACHE_PATH, "w", newline="", encoding="utf-8") as f:
        w = csv.DictWriter(f, fieldnames=["sumber", "app_id", "score", "tanggal", "teks"])
        w.writeheader()
        w.writerows(rows)
    return rows


def main():
    q_items = load_questionnaire_items()
    raw_reviews = load_or_fetch_reviews()

    candidates = q_items + [
        (r["sumber"], r["tanggal"], re.sub(r"\s+", " ", r["teks"]).strip())
        for r in sorted(raw_reviews, key=lambda x: PRIORITY_ORDER.get(x["sumber"], 99))
    ]

    buckets = {k: [] for k in PATTERNS}
    seen_texts = set()

    for src, tgl, txt in candidates:
        low = txt.lower()
        if len(txt) < 25 or len(txt) > 450:
            continue
        if low in seen_texts:
            continue
        if NOISE_RE.search(low) or PRAISE_OR_OFFTOPIC_RE.search(low):
            continue
        hits = [k for k, pat in PATTERNS.items() if pat.search(low)]
        if len(hits) == 1:
            seen_texts.add(low)
            buckets[hits[0]].append((src, tgl, txt))

    print("Clean candidate counts per category:")
    for k, items in buckets.items():
        print(f"  {k}: {len(items)}")

    min_count = min(len(items) for items in buckets.values())
    per_class = min(80, min_count)
    if per_class < 40:
        raise RuntimeError(f"Insufficient balanced samples per class: {per_class}")

    final_rows = []
    idx = 1
    for cat in ["tarif", "perilaku_pengemudi", "waktu_ngetem", "kondisi_kendaraan"]:
        for src, tgl, txt in buckets[cat][:per_class]:
            final_rows.append({
                "id": f"REAL-{idx:03d}",
                "sumber": src,
                "tanggal": tgl,
                "teks": txt,
                "kategori": cat,
            })
            idx += 1

    with open(OUT_CSV_PATH, "w", newline="", encoding="utf-8") as f:
        w = csv.DictWriter(f, fieldnames=["id", "sumber", "tanggal", "teks", "kategori"])
        w.writeheader()
        w.writerows(final_rows)

    print(f"\nSaved balanced real dataset: {OUT_CSV_PATH}")
    print(f"Total rows: {len(final_rows)} ({per_class} per category)")

    src_counts = {}
    for row in final_rows:
        src_counts[row["sumber"]] = src_counts.get(row["sumber"], 0) + 1
    print("\nBreakdown by source:")
    for src, cnt in sorted(src_counts.items(), key=lambda x: -x[1]):
        print(f"  {src}: {cnt}")

    print("\nSample texts per category (first 4):")
    for cat in ["tarif", "perilaku_pengemudi", "waktu_ngetem", "kondisi_kendaraan"]:
        print(f"\n--- {cat} ---")
        cat_rows = [r for r in final_rows if r["kategori"] == cat]
        for r in cat_rows[:4]:
            print(f"  [{r['id']} | {r['sumber']} | {r['tanggal']}] {r['teks'][:160]}")


if __name__ == "__main__":
    main()
