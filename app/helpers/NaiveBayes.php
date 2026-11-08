<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Naive Bayes multinomial (Laplace smoothing) untuk teks, ditulis native tanpa library.
 * Fitur: unigram (+ bigram opsional). Dipakai sebagai METODE PEMBANDING terhadap detektor aturan.
 */
final class NaiveBayes
{
    /** @var array<string, array<string, int>> */
    private array $tokenCount = [];
    /** @var array<string, int> */
    private array $tokenTotal = [];
    /** @var array<string, int> */
    private array $docCount = [];
    /** @var array<string, true> */
    private array $vocab = [];

    public function __construct(private float $alpha = 1.0, private bool $bigrams = true)
    {
    }

    /** @return array<int, string> */
    public static function tokenize(string $text, bool $bigrams = true): array
    {
        $text = mb_strtolower($text, 'UTF-8');
        $text = preg_replace('~https?://\S+|www\.\S+~u', ' tautan ', $text) ?? $text;
        $text = preg_replace('~\d+(?:[.,]\d+)*~u', ' angka ', $text) ?? $text;
        $words = preg_split('~[^\p{L}\p{N}]+~u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $tokens = $words;
        if ($bigrams) {
            for ($i = 0, $n = count($words) - 1; $i < $n; $i++) {
                $tokens[] = $words[$i] . '_' . $words[$i + 1];
            }
        }
        return $tokens;
    }

    /** @param array<int, array{text:string,label:string}> $samples */
    public function train(array $samples): void
    {
        $this->tokenCount = $this->tokenTotal = $this->docCount = $this->vocab = [];
        foreach ($samples as $s) {
            $label = $s['label'];
            $this->docCount[$label] = ($this->docCount[$label] ?? 0) + 1;
            foreach (self::tokenize($s['text'], $this->bigrams) as $t) {
                $this->tokenCount[$label][$t] = ($this->tokenCount[$label][$t] ?? 0) + 1;
                $this->tokenTotal[$label] = ($this->tokenTotal[$label] ?? 0) + 1;
                $this->vocab[$t] = true;
            }
        }
    }

    /**
     * @return array{label:string, prob_scam:float}
     */
    public function predict(string $text): array
    {
        $labels = array_keys($this->docCount);
        $totalDocs = array_sum($this->docCount);
        $v = count($this->vocab);
        $tokens = array_filter(self::tokenize($text, $this->bigrams), fn (string $t): bool => isset($this->vocab[$t]));

        $scores = [];
        foreach ($labels as $label) {
            $logp = log($this->docCount[$label] / $totalDocs);
            $den = ($this->tokenTotal[$label] ?? 0) + $this->alpha * $v;
            foreach ($tokens as $t) {
                $logp += log((($this->tokenCount[$label][$t] ?? 0) + $this->alpha) / $den);
            }
            $scores[$label] = $logp;
        }

        arsort($scores);
        $best = (string) array_key_first($scores);

        // probabilitas posterior kelas "scam" (softmax stabil)
        $probScam = 0.0;
        if (isset($scores['scam'])) {
            $max = max($scores);
            $sum = 0.0;
            foreach ($scores as $s) {
                $sum += exp($s - $max);
            }
            $probScam = exp($scores['scam'] - $max) / $sum;
        }

        return ['label' => $best, 'prob_scam' => $probScam];
    }

    /**
     * Ambil instance NaiveBayes yang sudah dilatih dari korpus dev (di-cache di storage/nb.cache.php).
     */
    public static function cached(): ?self
    {
        static $instance = null;
        if ($instance instanceof self) {
            return $instance;
        }

        $cacheFile = BASE_PATH . '/storage/nb.cache.php';
        $devCsv = BASE_PATH . '/tests/dataset.real_indo_sms_v3.dev.csv';
        if (!is_file($devCsv)) {
            $devCsv = BASE_PATH . '/tests/dataset.real_indo_sms_v2.dev.csv';
        }
        if (!is_file($devCsv)) {
            $devCsv = BASE_PATH . '/tests/dataset.real_indo_sms.dev.csv';
        }
        if (!is_file($devCsv)) {
            $devCsv = BASE_PATH . '/tests/dataset.sample.csv';
        }
        if (!is_file($devCsv)) {
            return null;
        }

        if (is_file($cacheFile) && filemtime($cacheFile) >= filemtime($devCsv)) {
            $data = @include $cacheFile;
            if (is_array($data) && isset($data['tokenCount'], $data['tokenTotal'], $data['docCount'], $data['vocab'])) {
                $nb = new self();
                $nb->tokenCount = $data['tokenCount'];
                $nb->tokenTotal = $data['tokenTotal'];
                $nb->docCount = $data['docCount'];
                $nb->vocab = $data['vocab'];
                return $instance = $nb;
            }
        }

        $fh = @fopen($devCsv, 'rb');
        if ($fh === false) {
            return null;
        }
        $header = fgetcsv($fh, 0, ',', '"', '') ?: [];
        $tIdx = array_search('text', $header, true);
        $lIdx = array_search('label', $header, true);
        $samples = [];
        if ($tIdx !== false && $lIdx !== false) {
            while (($r = fgetcsv($fh, 0, ',', '"', '')) !== false) {
                if (isset($r[$tIdx], $r[$lIdx]) && in_array($r[$lIdx], ['scam', 'bukan_scam'], true)) {
                    $samples[] = ['text' => (string) $r[$tIdx], 'label' => (string) $r[$lIdx]];
                }
            }
        }
        fclose($fh);

        if (!$samples) {
            return null;
        }

        $nb = new self();
        $nb->train($samples);
        $tmpFile = $cacheFile . '.' . uniqid('tmp_', true);
        $payload = "<?php\nreturn " . var_export([
            'tokenCount' => $nb->tokenCount,
            'tokenTotal' => $nb->tokenTotal,
            'docCount'   => $nb->docCount,
            'vocab'      => $nb->vocab,
        ], true) . ";\n";
        if (@file_put_contents($tmpFile, $payload, LOCK_EX) !== false) {
            @rename($tmpFile, $cacheFile);
        } else {
            @unlink($tmpFile);
        }

        return $instance = $nb;
    }
}
