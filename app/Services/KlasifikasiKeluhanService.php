<?php

namespace App\Services;

use RuntimeException;

/**
 * Layanan klasifikasi keluhan otomatis menggunakan TF-IDF dan Multinomial Naive Bayes
 * yang parameternya dilatih dari dataset keluhan layanan transportasi nyata.
 */
class KlasifikasiKeluhanService
{
    private static ?array $cachedModel = null;

    public static function categories(): array
    {
        return [
            'tarif' => ['label' => 'Tarif', 'description' => 'Ongkos tidak sesuai atau tidak jelas.', 'icon' => 'wallet'],
            'perilaku_pengemudi' => ['label' => 'Perilaku Pengemudi', 'description' => 'Cara berkendara atau sikap pengemudi.', 'icon' => 'user-round'],
            'waktu_ngetem' => ['label' => 'Waktu Ngetem', 'description' => 'Waktu tunggu terlalu lama.', 'icon' => 'clock'],
            'kondisi_kendaraan' => ['label' => 'Kondisi Kendaraan', 'description' => 'Kelayakan fisik dan kebersihan kabin angkot.', 'icon' => 'bus'],
        ];
    }

    public function classify(string $judul, string $isi): array
    {
        $model = $this->loadModel();
        $tokens = $this->preprocess($judul.' '.$isi, $model['stopwords'] ?? [], $model['stem_map'] ?? []);

        if ($tokens === []) {
            return [
                'kategori_keluhan' => null,
                'confidence_score' => null,
                'klasifikasi_mode' => 'ml_mnb',
            ];
        }

        $vocabulary = $model['vocabulary'];
        $idf = $model['idf'];

        // Ekstrak frekuensi unigram & bigram sesuai TfidfVectorizer(ngram_range=(1, 2))
        $termCounts = [];
        $tokenCount = count($tokens);
        for ($i = 0; $i < $tokenCount; $i++) {
            $uni = $tokens[$i];
            if (isset($vocabulary[$uni])) {
                $idx = $vocabulary[$uni];
                $termCounts[$idx] = ($termCounts[$idx] ?? 0) + 1;
            }
            if ($i + 1 < $tokenCount) {
                $bi = $uni.' '.$tokens[$i + 1];
                if (isset($vocabulary[$bi])) {
                    $idx = $vocabulary[$bi];
                    $termCounts[$idx] = ($termCounts[$idx] ?? 0) + 1;
                }
            }
        }

        if ($termCounts === []) {
            return [
                'kategori_keluhan' => null,
                'confidence_score' => null,
                'klasifikasi_mode' => 'ml_mnb',
            ];
        }

        // Hitung bobot TF-IDF dan normalisasi L2
        $tfidf = [];
        $normSq = 0.0;
        foreach ($termCounts as $idx => $tf) {
            $weight = $tf * $idf[$idx];
            $tfidf[$idx] = $weight;
            $normSq += $weight * $weight;
        }

        $norm = sqrt($normSq);
        if ($norm <= 0.0) {
            return [
                'kategori_keluhan' => null,
                'confidence_score' => null,
                'klasifikasi_mode' => 'ml_mnb',
            ];
        }

        foreach ($tfidf as $idx => $weight) {
            $tfidf[$idx] = $weight / $norm;
        }

        // Hitung skor log-posterior Multinomial Naive Bayes untuk setiap kelas
        $classes = $model['classes'];
        $priors = $model['class_log_prior'];
        $featureLogProb = $model['feature_log_prob'];

        $logScores = [];
        foreach ($classes as $cIdx => $className) {
            $score = $priors[$cIdx];
            $classLogProb = $featureLogProb[$cIdx];
            foreach ($tfidf as $featIdx => $val) {
                $score += $val * $classLogProb[$featIdx];
            }
            $logScores[$cIdx] = $score;
        }

        $maxLog = max($logScores);
        $expScores = [];
        $expSum = 0.0;
        foreach ($logScores as $cIdx => $score) {
            $e = exp($score - $maxLog);
            $expScores[$cIdx] = $e;
            $expSum += $e;
        }

        $bestIdx = 0;
        $bestProb = -1.0;
        foreach ($expScores as $cIdx => $e) {
            $prob = $expSum > 0.0 ? ($e / $expSum) : 0.0;
            if ($prob > $bestProb) {
                $bestProb = $prob;
                $bestIdx = $cIdx;
            }
        }

        $threshold = (float) ($model['min_confidence_threshold'] ?? 0.35);
        if ($bestProb < $threshold) {
            return [
                'kategori_keluhan' => null,
                'confidence_score' => null,
                'klasifikasi_mode' => 'ml_mnb',
            ];
        }

        return [
            'kategori_keluhan' => $classes[$bestIdx],
            'confidence_score' => round($bestProb, 4),
            'klasifikasi_mode' => 'ml_mnb',
        ];
    }

    private function loadModel(): array
    {
        if (self::$cachedModel !== null) {
            return self::$cachedModel;
        }

        $root = dirname(__DIR__, 2);
        $candidates = [
            $root.DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'ml'.DIRECTORY_SEPARATOR.'naive_bayes_model.json',
            $root.DIRECTORY_SEPARATOR.'ml'.DIRECTORY_SEPARATOR.'models'.DIRECTORY_SEPARATOR.'naive_bayes_model.json',
        ];
        $path = null;
        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                $path = $candidate;
                break;
            }
        }
        if ($path === null) {
            throw new RuntimeException('Berkas model klasifikasi Naive Bayes tidak ditemukan di storage/app/ml/naive_bayes_model.json.');
        }

        $decoded = json_decode((string) file_get_contents($path), true);
        if (! is_array($decoded) || ! isset($decoded['classes'], $decoded['vocabulary'], $decoded['idf'], $decoded['feature_log_prob'])) {
            throw new RuntimeException('Format berkas model klasifikasi Naive Bayes tidak valid.');
        }

        $decoded['stopwords_map'] = array_flip($decoded['stopwords'] ?? []);
        self::$cachedModel = $decoded;

        return self::$cachedModel;
    }

    private function preprocess(string $text, array $stopwords, array $stemMap): array
    {
        $stopMap = self::$cachedModel['stopwords_map'] ?? array_flip($stopwords);
        $lower = mb_strtolower($text, 'UTF-8');
        $clean = trim(preg_replace('/[^a-z\s]+/u', ' ', $lower) ?? '');
        if ($clean === '') {
            return [];
        }

        $rawTokens = preg_split('/\s+/u', $clean, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $result = [];
        foreach ($rawTokens as $token) {
            if (strlen($token) <= 1 || isset($stopMap[$token])) {
                continue;
            }
            $stemmed = $stemMap[$token] ?? $this->fallbackStem($token);
            if (strlen($stemmed) <= 1 || isset($stopMap[$stemmed])) {
                continue;
            }
            $result[] = $stemmed;
        }

        return $result;
    }

    private function fallbackStem(string $token): string
    {
        if (strlen($token) <= 4) {
            return $token;
        }

        $word = preg_replace('/(lah|kah|tah|pun|ku|mu|nya)$/u', '', $token) ?? $token;
        if (strlen($word) > 5) {
            $word = preg_replace('/^(meng|meny|mem|men|me|peng|peny|pem|pen|ber|ter|per|di|ke|se)/u', '', $word) ?? $word;
        }
        if (strlen($word) > 5) {
            $word = preg_replace('/(kan|an|i)$/u', '', $word) ?? $word;
        }

        return strlen($word) >= 2 ? $word : $token;
    }
}
