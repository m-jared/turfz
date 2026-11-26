<?php

namespace App\Console\Commands;

use App\Services\ChatbotService;
use Illuminate\Console\Command;

/**
 * Evaluates intent recognition on the held-out test split (Table 5.7).
 * By default it scores whatever ChatbotService::classify uses (the classifier
 * if it is running, else keywords); --keywords forces the keyword baseline.
 */
class EvaluateChatbot extends Command
{
    protected $signature = 'turfz:evaluate-chatbot {--file= : CSV with text,intent columns (default classifier/data/test.csv)} {--keywords : Evaluate the keyword-matching baseline only}';

    protected $description = 'Report accuracy and macro-F1 of the chatbot intent recognition';

    public function handle(ChatbotService $chatbot): int
    {
        $file = $this->option('file') ?: base_path('classifier/data/test.csv');
        if (! is_readable($file)) {
            $this->error("Test file not found: {$file}. Run `python classifier/train.py` first to create the splits.");

            return self::FAILURE;
        }

        $rows = array_map('str_getcsv', file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));
        $header = array_shift($rows);
        $ti = array_search('text', $header, true);
        $li = array_search('intent', $header, true);

        $truth = [];
        $pred = [];
        $sources = [];
        foreach ($rows as $row) {
            [$intent, $confidence, $source] = $this->option('keywords')
                ? [...$chatbot->keywordIntent($row[$ti]), 'keyword']
                : $chatbot->classify($row[$ti]);
            if ($intent !== 'out_of_scope' && $confidence !== null && $confidence < config('turfz.chatbot.confidence_threshold')) {
                $intent = 'out_of_scope';
            }
            $truth[] = $row[$li];
            $pred[] = $intent;
            $sources[$source] = ($sources[$source] ?? 0) + 1;
        }

        $n = count($truth);
        $correct = count(array_filter(range(0, $n - 1), fn ($i) => $truth[$i] === $pred[$i]));
        $labels = array_values(array_unique($truth));
        $f1s = [];
        $tableRows = [];
        foreach ($labels as $label) {
            $tp = $fp = $fn = 0;
            for ($i = 0; $i < $n; $i++) {
                $tp += (int) ($pred[$i] === $label && $truth[$i] === $label);
                $fp += (int) ($pred[$i] === $label && $truth[$i] !== $label);
                $fn += (int) ($pred[$i] !== $label && $truth[$i] === $label);
            }
            $p = $tp + $fp ? $tp / ($tp + $fp) : 0;
            $r = $tp + $fn ? $tp / ($tp + $fn) : 0;
            $f1 = $p + $r ? 2 * $p * $r / ($p + $r) : 0;
            $f1s[] = $f1;
            $tableRows[] = [$label, $tp + $fn, round($p, 3), round($r, 3), round($f1, 3)];
        }

        $this->table(['Intent', 'Support', 'Precision', 'Recall', 'F1'], $tableRows);
        $this->info(sprintf(
            'Examples: %d  |  Accuracy: %.1f%%  |  Macro-F1: %.3f  |  Sources: %s',
            $n,
            $correct / max(1, $n) * 100,
            array_sum($f1s) / max(1, count($f1s)),
            json_encode($sources)
        ));

        return self::SUCCESS;
    }
}
