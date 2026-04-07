<?php

namespace App\Services;

use App\Models\AprioriResult;
use App\Models\OrderLog;
use Illuminate\Support\Collection;

class AprioriService
{
    private float $minSupport;
    private float $minConfidence;

    public function __construct(float $minSupport = 0.2, float $minConfidence = 0.5)
    {
        $this->minSupport    = $minSupport;
        $this->minConfidence = $minConfidence;
    }

    /**
     * Entry point: ambil data dari order_logs, jalankan Apriori,
     * simpan hasilnya ke tabel apriori_results.
     */
    public function run(?string $startDate = null, ?string $endDate = null): int
    {
        // 1. Ambil transaksi confirmed dari order_logs
        $transactions = $this->fetchTransactions($startDate, $endDate);

        if ($transactions->count() < 5) {
            return 0; // Data terlalu sedikit
        }

        $totalTransactions = $transactions->count();

        // 2. Hitung frequent itemsets
        $frequentItemsets = $this->findFrequentItemsets($transactions, $totalTransactions);

        // 3. Bentuk association rules
        $rules = $this->generateRules($frequentItemsets, $transactions, $totalTransactions);

        if (empty($rules)) {
            return 0;
        }

        // 4. Simpan ke DB (hapus hasil lama, masukkan yang baru)
        AprioriResult::query()->delete();

        foreach ($rules as $rule) {
            AprioriResult::create([
                'antecedent'          => $rule['antecedent'],
                'consequent'          => $rule['consequent'],
                'support'             => $rule['support'],
                'confidence'          => $rule['confidence'],
                'lift'                => $rule['lift'],
                'transaction_count'   => $totalTransactions,
                'min_support_used'    => $this->minSupport,
                'min_confidence_used' => $this->minConfidence,
                'period_start'        => $startDate,
                'period_end'          => $endDate,
            ]);
        }

        return count($rules);
    }

    /** Ambil list transaksi dari order_logs yang eligible */
    private function fetchTransactions(?string $start, ?string $end): Collection
    {
        $query = OrderLog::analyticsEligible()->confirmedOnly();

        if ($start) $query->whereDate('created_at', '>=', $start);
        if ($end)   $query->whereDate('created_at', '<=', $end);

        return $query->get()
            ->map(fn ($log) => $log->getMenuNamesFromSnapshot())
            ->filter(fn ($items) => count($items) > 0);
    }

    /** Temukan frequent itemsets dengan minimum support */
    private function findFrequentItemsets(Collection $transactions, int $total): array
    {
        $frequentItemsets = [];
        $currentLevel     = $this->getCandidates1($transactions, $total);

        while (! empty($currentLevel)) {
            $frequentItemsets = array_merge($frequentItemsets, $currentLevel);
            $currentLevel     = $this->generateNextLevel($currentLevel, $transactions, $total);
        }

        return $frequentItemsets;
    }

    /** Level 1: hitung support tiap item tunggal */
    private function getCandidates1(Collection $transactions, int $total): array
    {
        $counts = [];

        foreach ($transactions as $items) {
            foreach (array_unique($items) as $item) {
                $counts[$item] = ($counts[$item] ?? 0) + 1;
            }
        }

        $frequent = [];
        foreach ($counts as $item => $count) {
            $support = $count / $total;
            if ($support >= $this->minSupport) {
                $frequent[] = [
                    'itemset' => [$item],
                    'support' => $support,
                    'count'   => $count,
                ];
            }
        }

        return $frequent;
    }

    /** Generate level berikutnya dari frequent itemsets sebelumnya */
    private function generateNextLevel(array $prevLevel, Collection $transactions, int $total): array
    {
        $candidates = [];

        for ($i = 0; $i < count($prevLevel); $i++) {
            for ($j = $i + 1; $j < count($prevLevel); $j++) {
                $a = $prevLevel[$i]['itemset'];
                $b = $prevLevel[$j]['itemset'];

                // Gabungkan hanya jika semua item kecuali terakhir sama
                $merged = array_unique(array_merge($a, $b));
                sort($merged);

                $key = implode('|', $merged);
                if (! isset($candidates[$key]) && count($merged) === count($a) + 1) {
                    $candidates[$key] = $merged;
                }
            }
        }

        $frequent = [];
        foreach ($candidates as $itemset) {
            $count = $transactions->filter(
                fn ($t) => count(array_intersect($itemset, $t)) === count($itemset)
            )->count();

            $support = $count / $total;
            if ($support >= $this->minSupport) {
                $frequent[] = [
                    'itemset' => $itemset,
                    'support' => $support,
                    'count'   => $count,
                ];
            }
        }

        return $frequent;
    }

    /** Bentuk association rules dari frequent itemsets */
    private function generateRules(array $itemsets, Collection $transactions, int $total): array
    {
        $rules = [];

        foreach ($itemsets as $set) {
            if (count($set['itemset']) < 2) continue;

            $subsets = $this->getSubsets($set['itemset']);

            foreach ($subsets as $antecedent) {
                $consequent = array_values(array_diff($set['itemset'], $antecedent));
                if (empty($consequent)) continue;

                $antCount = $transactions->filter(
                    fn ($t) => count(array_intersect($antecedent, $t)) === count($antecedent)
                )->count();

                if ($antCount === 0) continue;

                $confidence = $set['count'] / $antCount;

                if ($confidence < $this->minConfidence) continue;

                // Hitung lift
                $consSupport = $transactions->filter(
                    fn ($t) => count(array_intersect($consequent, $t)) === count($consequent)
                )->count() / $total;

                $lift = $consSupport > 0 ? $confidence / $consSupport : 0;

                $rules[] = [
                    'antecedent' => $antecedent,
                    'consequent' => $consequent,
                    'support'    => $set['support'],
                    'confidence' => $confidence,
                    'lift'       => $lift,
                ];
            }
        }

        usort($rules, fn ($a, $b) => $b['lift'] <=> $a['lift']);

        return $rules;
    }

    /** Ambil semua non-empty proper subsets dari sebuah itemset */
    private function getSubsets(array $items): array
    {
        $subsets = [[]];

        foreach ($items as $item) {
            $newSubsets = [];
            foreach ($subsets as $subset) {
                $newSubsets[] = array_merge($subset, [$item]);
            }
            $subsets = array_merge($subsets, $newSubsets);
        }

        return array_filter($subsets, fn ($s) => count($s) > 0 && count($s) < count($items));
    }
}