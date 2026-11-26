<?php

namespace App\Console\Commands;

use App\Services\SchedulingAssistant;
use Illuminate\Console\Command;

/**
 * FR-14: nightly forecasting job. Use --evaluate for MAE against the last-week baseline (Table 5.7).
 */
class ForecastDemand extends Command
{
    protected $signature = 'turfz:forecast-demand {--evaluate : Report MAE on the final two weeks instead}';

    protected $description = 'Update demand forecasts and scheduling suggestions for every turf';

    public function handle(SchedulingAssistant $assistant): int
    {
        if ($this->option('evaluate')) {
            $r = $assistant->evaluate();
            $this->info('Test period: final two weeks; forecasts trained on the weeks before.');
            $this->table(
                ['Test observations', 'Smoothed MAE', 'Last-week MAE', 'Smoothed RMSE', 'Last-week RMSE'],
                [[$r['cells'], $r['model_mae'] ?? '–', $r['baseline_mae'] ?? '–', $r['model_rmse'] ?? '–', $r['baseline_rmse'] ?? '–']]
            );

            return self::SUCCESS;
        }

        $t = $assistant->refreshAll();
        $this->info("Forecast updated for {$t['turfs']} turf(s): {$t['cells']} weekday-hour cells, {$t['suggestions']} suggestion(s).");

        return self::SUCCESS;
    }
}
