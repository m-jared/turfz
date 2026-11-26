<?php

namespace App\Console\Commands;

use App\Services\RecommendationEngine;
use Illuminate\Console\Command;

/**
 * FR-12: nightly recommendation job. Use --evaluate for Precision@5 / Recall@5 (Table 5.7).
 */
class BuildRecommendations extends Command
{
    protected $signature = 'turfz:recommendations {--evaluate : Report Precision@5 and Recall@5 on held-out bookings instead}';

    protected $description = 'Rebuild personalised turf recommendations for every player';

    public function handle(RecommendationEngine $engine): int
    {
        if ($this->option('evaluate')) {
            $r = $engine->evaluate();
            $this->info("Held-out evaluation (K = {$r['k']}, each player's most recent booking at a new turf held out)");
            $this->table(
                ['Group', 'Players', 'CF Precision@K', 'CF Recall@K', 'Popularity Precision@K', 'Popularity Recall@K'],
                collect(['all' => 'All players', 'with_history' => '≥ 3 earlier bookings', 'cold_start' => '< 3 earlier bookings'])
                    ->map(fn ($label, $key) => [$label, $r[$key]['players'], $r[$key]['cf_precision'] ?? '–', $r[$key]['cf_recall'] ?? '–', $r[$key]['pop_precision'] ?? '–', $r[$key]['pop_recall'] ?? '–'])
                    ->values()->all()
            );

            return self::SUCCESS;
        }

        $this->info('Recommendations rebuilt for '.$engine->rebuildAll().' player(s).');

        return self::SUCCESS;
    }
}
