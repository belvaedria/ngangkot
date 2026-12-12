import os
import joblib
from flask import Flask, jsonify, request
from train_naive_bayes import preprocess_text

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
PIPELINE_PATH = os.path.join(BASE_DIR, "models", "naive_bayes_pipeline.joblib")

app = Flask(__name__)
_pipeline = None


def get_pipeline():
    global _pipeline
    if _pipeline is None:
        _pipeline = joblib.load(PIPELINE_PATH)
    return _pipeline


@app.get("/health")
def health():
    return jsonify({"status": "ok", "model_loaded": os.path.exists(PIPELINE_PATH)})


@app.post("/predict")
def predict():
    data = request.get_json(silent=True) or {}
    judul = str(data.get("judul", ""))
    isi = str(data.get("isi", ""))
    cleaned = preprocess_text(f"{judul} {isi}".strip())
    if not cleaned:
        return jsonify({"kategori_keluhan": None, "confidence_score": None, "klasifikasi_mode": "ml_mnb"})

    pipe = get_pipeline()
    vec = pipe.named_steps["tfidf"].transform([cleaned])
    if vec.nnz == 0:
        return jsonify({"kategori_keluhan": None, "confidence_score": None, "klasifikasi_mode": "ml_mnb"})

    probs = pipe.named_steps["clf"].predict_proba(vec)[0]
    classes = list(pipe.named_steps["clf"].classes_)
    best_idx = int(probs.argmax())
    return jsonify({
        "kategori_keluhan": str(classes[best_idx]),
        "confidence_score": round(float(probs[best_idx]), 4),
        "klasifikasi_mode": "ml_mnb",
    })


if __name__ == "__main__":
    app.run(host="127.0.0.1", port=5000, debug=False)
