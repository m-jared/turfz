<?php

namespace App\Services;

use App\Models\Arena;
use App\Models\DemandForecast;
use App\Models\SchedulingSuggestion;
use App\Models\TimeSlot;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * FR-14: predictive scheduling assistant (Section 5.3.4).
 *
 * Past slots are grouped into a 7 × 24 grid of weekday and hour. Each cell
 * keeps a smoothed occupancy rate using simple exponential smoothing
 * (α = 0.3). Cells forecast at ≥ 0.8 are flagged as high demand; cells that
 * stay below 0.1 for four weeks suggest shortening opening hours.
 * Suggestions are advice only (NFR-08): nothing changes until the owner acts.
 */
class SchedulingAssistant
{
    public const DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    /** Simple exponential smoothing; returns the final level (the one-step-ahead forecast). */
    public static function smooth(array $series, float $alpha): ?float
    {
        $series = array_values($series);
        if (! $series) {
            return null;
        }

        $level = (float) $series[0];
        for ($i = 1, $n = count($series); $i < $n; $i++) {
            $level = $alpha * $series[$i] + (1 - $alpha) * $level;
        }

        return $level;
    }

    /**
     * Hourly occupancy history: [weekday][hour] => list of weekly occupancy values, oldest first.
     * Occupancy for one date and hour = booked slots / offered (open + booked) slots.
     *
     * @return array<int, array<int, array<int, float>>>
     */
    public function history(Arena $arena, Carbon $from, Carbon $to): array
    {
        $rows = TimeSlot::query()
            ->where('arena_id', $arena->id)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->whereIn('status', [TimeSlot::OPEN, TimeSlot::BOOKED])
            ->orderBy('date')->orderBy('start_time')
            ->get(['date', 'start_time', 'status']);

        $cells = [];
        foreach ($rows as $row) {
            $date = Carbon::parse($row->date);
            $hour = (int) substr($row->start_time, 0, 2);
            $key = $date->toDateString();
            $cells[$date->dayOfWeek][$hour][$key]['offered'] = ($cells[$date->dayOfWeek][$hour][$key]['offered'] ?? 0) + 1;
            $cells[$date->dayOfWeek][$hour][$key]['booked'] = ($cells[$date->dayOfWeek][$hour][$key]['booked'] ?? 0)
                + ($row->status === TimeSlot::BOOKED ? 1 : 0);
        }

        $history = [];
        foreach ($cells as $weekday => $hours) {
            foreach ($hours as $hour => $dates) {
                ksort($dates);
                $history[$weekday][$hour] = array_values(array_map(
                    fn ($c) => $c['booked'] / max(1, $c['offered']),
                    $dates
                ));
            }
        }

        return $history;
    }

    /**
     * Recompute the forecast grid and suggestions for one turf.
     *
     * @return array{cells:int, suggestions:int}
     */
    public function refresh(Arena $arena): array
    {
        $cfg = config('turfz.scheduler');
        $yesterday = now()->subDay()->endOfDay();
        $history = $this->history($arena, now()->subWeeks($cfg['history_weeks'])->startOfDay(), $yesterday);

        $cells = 0;
        $flagged = [];

        DB::transaction(function () use ($arena, $history, $cfg, &$cells, &$flagged) {
            DemandForecast::where('arena_id', $arena->id)->delete();

            foreach ($history as $weekday => $hours) {
                foreach ($hours as $hour => $series) {
                    $forecast = self::smooth($series, $cfg['alpha']);
                    DemandForecast::create([
                        'arena_id' => $arena->id,
                        'weekday' => $weekday,
                        'hour' => $hour,
                        'occupancy' => round($forecast, 4),
                        'weeks_observed' => count($series),
                    ]);
                    $cells++;

                    if ($forecast >= $cfg['high_demand']) {
                        $flagged[] = [SchedulingSuggestion::OPEN_EXTRA_SLOT, $weekday, $hour, $forecast];
                    } elseif (count($series) >= $cfg['low_demand_weeks']
                        && max(array_slice($series, -$cfg['low_demand_weeks'])) < $cfg['low_demand']) {
                        $flagged[] = [SchedulingSuggestion::SHORTEN_HOURS, $weekday, $hour, $forecast];
                    }
                }
            }

            // Every flagged cell shows on the heat map; only the strongest become suggestions.
            $high = collect($flagged)->where(0, SchedulingSuggestion::OPEN_EXTRA_SLOT)->sortByDesc(3)->take($cfg['max_high_suggestions']);
            $low = collect($flagged)->where(0, SchedulingSuggestion::SHORTEN_HOURS)->sortBy(3)->take($cfg['max_low_suggestions']);
            $flagged = $high->concat($low)->values()->all();

            $this->syncSuggestions($arena, $flagged);
        });

        return ['cells' => $cells, 'suggestions' => count($flagged)];
    }

    /** Keep one pending suggestion per flagged cell; drop pending ones that no longer apply. */
    private function syncSuggestions(Arena $arena, array $flagged): void
    {
        $keep = [];
        foreach ($flagged as [$type, $weekday, $hour, $occupancy]) {
            $suggestion = SchedulingSuggestion::firstOrNew([
                'arena_id' => $arena->id, 'type' => $type, 'weekday' => $weekday, 'hour' => $hour, 'status' => 'pending',
            ]);
            $suggestion->fill(['occupancy' => round($occupancy, 4), 'message' => $this->message($type, $weekday, $hour, $occupancy)])->save();
            $keep[] = $suggestion->id;
        }

        SchedulingSuggestion::where('arena_id', $arena->id)->where('status', 'pending')
            ->whereNotIn('id', $keep ?: [0])->delete();
    }

    public function message(string $type, int $weekday, int $hour, float $occupancy): string
    {
        $day = self::DAYS[$weekday].'s';
        $time = sprintf('%02d:00', $hour);
        $pct = round($occupancy * 100);

        return $type === SchedulingSuggestion::OPEN_EXTRA_SLOT
            ? "{$day} at {$time} are usually full ({$pct}% expected). Open an extra slot around this time."
            : "{$day} at {$time} have been almost empty for four weeks ({$pct}% expected). Consider shortening your hours.";
    }

    /** Nightly job across all active turfs. */
    public function refreshAll(): array
    {
        $totals = ['turfs' => 0, 'cells' => 0, 'suggestions' => 0];
        foreach (Arena::active()->get() as $arena) {
            $r = $this->refresh($arena);
            $totals['turfs']++;
            $totals['cells'] += $r['cells'];
            $totals['suggestions'] += $r['suggestions'];
        }

        return $totals;
    }

    /**
     * Seven-day hourly forecast for the dashboard heat map.
     *
     * @return array<string, array<int, float|null>> 'Y-m-d' => [hour => occupancy|null]
     */
    public function nextSevenDays(Arena $arena): array
    {
        $grid = DemandForecast::where('arena_id', $arena->id)->get()
            ->groupBy('weekday')->map(fn ($rows) => $rows->pluck('occupancy', 'hour'));

        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $date = now()->startOfDay()->addDays($i);
            foreach (range(0, 23) as $hour) {
                $days[$date->toDateString()][$hour] = $grid[$date->dayOfWeek][$hour] ?? null;
            }
        }

        return $days;
    }

    /**
     * Owner accepted a suggestion (the user action required by NFR-08).
     * open_extra_slot: make sure this hour and the next are offered on that weekday for the next 4 weeks.
     * shorten_hours: block unbooked open slots at that weekday/hour for the next 4 weeks.
     */
    public function accept(SchedulingSuggestion $suggestion): string
    {
        $arena = $suggestion->arena;
        $dates = collect(range(0, 27))->map(fn ($d) => now()->startOfDay()->addDays($d))
            ->filter(fn (Carbon $d) => $d->dayOfWeek === $suggestion->weekday);
        $changed = 0;

        DB::transaction(function () use ($suggestion, $arena, $dates, &$changed) {
            foreach ($dates as $date) {
                if ($suggestion->type === SchedulingSuggestion::OPEN_EXTRA_SLOT) {
                    foreach ([$suggestion->hour, $suggestion->hour + 1] as $hour) {
                        if ($hour > 23 || $date->copy()->setHour($hour)->isPast()) {
                            continue;
                        }
                        $start = sprintf('%02d:00:00', $hour);
                        $slot = TimeSlot::where('arena_id', $arena->id)->where('date', $date->toDateString())
                            ->where('start_time', $start)->first();
                        if (! $slot) {
                            TimeSlot::create([
                                'arena_id' => $arena->id, 'date' => $date->toDateString(),
                                'start_time' => $start, 'end_time' => $hour === 23 ? '23:59:00' : sprintf('%02d:00:00', $hour + 1),
                                'price' => $arena->price_per_hour, 'status' => TimeSlot::OPEN,
                            ]);
                            $changed++;
                        } elseif ($slot->status === TimeSlot::BLOCKED) {
                            $slot->update(['status' => TimeSlot::OPEN]);
                            $changed++;
                        }
                    }
                } else {
                    $changed += TimeSlot::where('arena_id', $arena->id)->where('date', $date->toDateString())
                        ->where('start_time', sprintf('%02d:00:00', $suggestion->hour))
                        ->where('status', TimeSlot::OPEN)
                        ->update(['status' => TimeSlot::BLOCKED]);
                }
            }

            $suggestion->update(['status' => 'accepted', 'acted_at' => now()]);
        });

        if ($suggestion->type === SchedulingSuggestion::OPEN_EXTRA_SLOT) {
            return $changed
                ? "Opened {$changed} extra slot(s) over the next four weeks."
                : 'Those times are already fully open for the next four weeks. You could review your price for this period instead.';
        }

        return "Closed {$changed} quiet slot(s) over the next four weeks.";
    }

    /**
     * Offline evaluation (Table 5.7): the final two weeks are the test period.
     * Compares the smoothed profile with the naive "same hour last week" baseline using MAE.
     *
     * @return array{cells:int, model_mae:float|null, baseline_mae:float|null, model_rmse:float|null, baseline_rmse:float|null}
     */
    public function evaluate(?Arena $only = null, int $testWeeks = 2): array
    {
        $alpha = config('turfz.scheduler.alpha');
        $end = now()->subDay()->endOfDay();
        $testStart = $end->copy()->subWeeks($testWeeks)->addDay()->startOfDay();
        $trainStart = $testStart->copy()->subWeeks(config('turfz.scheduler.history_weeks'));

        $modelErrors = [];
        $baselineErrors = [];
        $modelSq = [];
        $baselineSq = [];

        foreach ($only ? collect([$only]) : Arena::all() as $arena) {
            $train = $this->history($arena, $trainStart, $testStart->copy()->subSecond());
            $test = $this->history($arena, $testStart, $end);

            foreach ($test as $weekday => $hours) {
                foreach ($hours as $hour => $actuals) {
                    $series = $train[$weekday][$hour] ?? [];
                    if (! $series) {
                        continue;
                    }
                    $forecast = self::smooth($series, $alpha);
                    $lastWeek = end($series);
                    foreach ($actuals as $actual) {
                        $modelErrors[] = abs($forecast - $actual);
                        $baselineErrors[] = abs($lastWeek - $actual);
                        $modelSq[] = ($forecast - $actual) ** 2;
                        $baselineSq[] = ($lastWeek - $actual) ** 2;
                    }
                }
            }
        }

        $mae = fn (array $e) => $e ? round(array_sum($e) / count($e), 4) : null;
        $rmse = fn (array $e) => $e ? round(sqrt(array_sum($e) / count($e)), 4) : null;

        // On a single pitch each hour is either booked or not (0/1). For such data MAE
        // cannot separate a mean forecast from "same as last week", so RMSE is reported too.
        return [
            'cells' => count($modelErrors),
            'model_mae' => $mae($modelErrors), 'baseline_mae' => $mae($baselineErrors),
            'model_rmse' => $rmse($modelSq), 'baseline_rmse' => $rmse($baselineSq),
        ];
    }
}
