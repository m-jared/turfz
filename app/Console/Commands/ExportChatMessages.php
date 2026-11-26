<?php

namespace App\Console\Commands;

use App\Models\ChatbotInteraction;
use Illuminate\Console\Command;

/**
 * Recommendation iv (Chapter 6): exports real chat messages that fell back to
 * suggestions or keywords, with personal details removed, so they can be
 * labelled and added to classifier/data/intents.csv before retraining.
 */
class ExportChatMessages extends Command
{
    protected $signature = 'turfz:export-chat-messages {--since=30 : Days to look back} {--file= : Output CSV path}';

    protected $description = 'Export anonymised chatbot messages for labelling and retraining';

    public function handle(): int
    {
        $file = $this->option('file') ?: base_path('classifier/data/to_label.csv');
        $rows = ChatbotInteraction::where('created_at', '>=', now()->subDays((int) $this->option('since')))
            ->where(fn ($q) => $q->where('answered', false)->orWhere('source', 'keyword'))
            ->orderBy('id')->get(['message', 'intent']);

        $out = fopen($file, 'w');
        fputcsv($out, ['text', 'intent', 'group', 'predicted']);
        $seen = [];
        foreach ($rows as $row) {
            $text = $this->scrub($row->message);
            if ($text === '' || isset($seen[strtolower($text)])) {
                continue;
            }
            $seen[strtolower($text)] = true;
            fputcsv($out, [$text, '', '', $row->intent]); // fill in "intent" by hand
        }
        fclose($out);

        $this->info(count($seen)." message(s) written to {$file}. Label the intent column, then append them to intents.csv.");

        return self::SUCCESS;
    }

    /** Removes emails, phone numbers and booking references. */
    private function scrub(string $text): string
    {
        $text = preg_replace('/[\w.+-]+@[\w-]+\.[\w.]+/', '[email]', $text);
        $text = preg_replace('/(\+?\d[\d\s-]{7,}\d)/', '[phone]', $text);
        $text = preg_replace('/\b[A-Z0-9]{10}\b/', '[ref]', $text);

        return trim(preg_replace('/\s+/', ' ', $text));
    }
}
