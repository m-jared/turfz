<?php

namespace App\Services;

use App\Models\Arena;
use App\Models\Booking;
use App\Models\Recommendation;
use App\Models\Review;
use App\Models\User;
use App\Support\Geo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;


class RecommendationEngine
{
    /**
     * Player × turf interaction matrix.
     *
     * @param  Collection<int, object>|null  $bookings  rows with user_id, arena_id (defaults to the database)
     * @return array<int, array<int, float>> [user_id => [arena_id => value]]
     */
    public function buildMatrix(?Collection $bookings = null): array
    {
        $bookings ??= Booking::query()
            ->whereIn('status', [Booking::CONFIRMED, Booking::COMPLETED])
            ->get(['user_id', 'arena_id']);

        $ratings = Review::query()->get(['user_id', 'arena_id', 'rating'])
            ->mapWithKeys(fn ($r) => [$r->user_id.':'.$r->arena_id => (float) $r->rating]);

        $matrix = [];
        foreach ($bookings as $b) {
            if ($b->user_id === null) {
                continue;
            }
            $matrix[$b->user_id][$b->arena_id] = $ratings[$b->user_id.':'.$b->arena_id] ?? 1.0;
        }

        return $matrix;
    }

    /** @param array<int, float> $a  @param array<int, float> $b */
    public static function cosine(array $a, array $b): float
    {
        $dot = 0.0;
        foreach ($a as $item => $value) {
            if (isset($b[$item])) {
                $dot += $value * $b[$item];
            }
        }
        if ($dot == 0.0) {
            return 0.0;
        }

        $normA = sqrt(array_sum(array_map(fn ($v) => $v * $v, $a)));
        $normB = sqrt(array_sum(array_map(fn ($v) => $v * $v, $b)));

        return ($normA && $normB) ? $dot / ($normA * $normB) : 0.0;
    }

    /**
     * Collaborative-filtering scores for one player.
     *
     * @param  array<int, array<int, float>>  $matrix
     * @param  array<int>  $candidateArenaIds  turfs that may be recommended
     * @return array<int, float> arena_id => score, best first
     */
    public function collaborativeScores(int $userId, array $matrix, array $candidateArenaIds): array
    {
        $mine = $matrix[$userId] ?? [];
        if (! $mine) {
            return [];
        }

        $similarities = [];
        foreach ($matrix as $otherId => $theirs) {
            if ($otherId === $userId) {
                continue;
            }
            $sim = self::cosine($mine, $theirs);
            if ($sim > 0) {
                $similarities[$otherId] = $sim;
            }
        }

        arsort($similarities);
        $neighbours = array_slice($similarities, 0, config('turfz.recommender.neighbours'), true);

        $candidates = array_flip($candidateArenaIds);
        $weighted = [];
        $weights = [];
        foreach ($neighbours as $otherId => $sim) {
            foreach ($matrix[$otherId] as $arenaId => $value) {
                if (isset($mine[$arenaId]) || ! isset($candidates[$arenaId])) {
                    continue; // only unbooked turfs
                }
                $weighted[$arenaId] = ($weighted[$arenaId] ?? 0) + $sim * $value;
                $weights[$arenaId] = ($weights[$arenaId] ?? 0) + $sim;
            }
        }

        // Similarity-weighted rating, nudged by how much neighbour support it has.
        $scores = [];
        foreach ($weighted as $arenaId => $sum) {
            $scores[$arenaId] = ($sum / $weights[$arenaId]) * (1 - 1 / (1 + $weights[$arenaId]));
        }
        arsort($scores);

        return $scores;
    }

    /**
     * Popularity baseline / cold-start fallback: most-booked turfs within
     * N km of the given point, then most-booked overall.
     *
     * @param  array<int, int>  $bookingCounts  arena_id => bookings
     * @param  array<int>  $exclude
     * @return array<int, float> arena_id => score
     */
    public function popularScores(array $bookingCounts, Collection $arenas, ?array $origin, array $exclude = []): array
    {
        $radius = config('turfz.nearby_km');
        $scores = [];

        foreach ($arenas as $arena) {
            if (in_array($arena->id, $exclude, true)) {
                continue;
            }
            $count = $bookingCounts[$arena->id] ?? 0;
            $near = $origin && $arena->hasCoordinates()
                && Geo::haversine($origin[0], $origin[1], $arena->latitude, $arena->longitude) <= $radius;

            // Nearby turfs always rank above distant ones; ties broken by bookings then id.
            $scores[$arena->id] = ($near ? 1_000_000 : 0) + $count * 10 + 1 / (1 + $arena->id);
        }
        arsort($scores);

        return $scores;
    }

    /**
     * Top-N recommendations for a player, computed live.
     *
     * @return Collection<int, array{arena_id:int, score:float, source:string}>
     */
    public function recommendFor(User $user, ?array $matrix = null, ?Collection $arenas = null, ?array $bookingCounts = null): Collection
    {
        $topN = config('turfz.recommender.top_n');
        $matrix ??= $this->buildMatrix();
        $arenas ??= Arena::active()->get();
        $bookingCounts ??= $this->bookingCounts();

        $mine = $matrix[$user->id] ?? [];
        $candidateIds = $arenas->pluck('id')->all();
        $results = collect();

        if (count($mine) >= 1 && $this->bookingTotal($user) >= config('turfz.recommender.cold_start_min_bookings')) {
            foreach (array_slice($this->collaborativeScores($user->id, $matrix, $candidateIds), 0, $topN, true) as $id => $score) {
                $results->push(['arena_id' => $id, 'score' => $score, 'source' => 'collaborative']);
            }
        }

        if ($results->count() < $topN) {
            $origin = Geo::area($user->preferred_location);
            $exclude = array_merge(array_keys($mine), $results->pluck('arena_id')->all());
            foreach ($this->popularScores($bookingCounts, $arenas, $origin, $exclude) as $id => $score) {
                if ($results->count() >= $topN) {
                    break;
                }
                $results->push(['arena_id' => $id, 'score' => 0.0, 'source' => 'popular']);
            }
        }

        return $results;
    }

    /** Nightly job: recompute and store recommendations for every player. */
    public function rebuildAll(): int
    {
        $matrix = $this->buildMatrix();
        $arenas = Arena::active()->get();
        $counts = $this->bookingCounts();
        $players = User::where('role', User::ROLE_PLAYER)->get();

        foreach ($players as $player) {
            $this->store($player, $this->recommendFor($player, $matrix, $arenas, $counts));
        }

        return $players->count();
    }

    /**
     * Recommendations to show a player: precomputed rows if present,
     * otherwise computed and stored on the fly (first visit / new player).
     *
     * @return Collection<int, Arena>
     */
    public function forUser(User $user): Collection
    {
        $stored = $user->recommendations()->with(['arena' => fn ($q) => $q->withAvg('reviews', 'rating')])->get()
            ->filter(fn ($r) => $r->arena && $r->arena->is_active);

        if ($stored->isEmpty()) {
            $this->store($user, $this->recommendFor($user));
            $stored = $user->recommendations()->with(['arena' => fn ($q) => $q->withAvg('reviews', 'rating')])->get()
                ->filter(fn ($r) => $r->arena && $r->arena->is_active);
        }

        return $stored->map(function ($r) {
            $r->arena->recommendation_source = $r->source;

            return $r->arena;
        })->values();
    }

    /** @param Collection<int, array{arena_id:int, score:float, source:string}> $items */
    private function store(User $user, Collection $items): void
    {
        DB::transaction(function () use ($user, $items) {
            Recommendation::where('user_id', $user->id)->delete();
            foreach ($items->values() as $i => $item) {
                Recommendation::create([
                    'user_id' => $user->id,
                    'arena_id' => $item['arena_id'],
                    'score' => round($item['score'], 6),
                    'source' => $item['source'],
                    'rank' => $i + 1,
                ]);
            }
        });
    }

    /** @return array<int, int> arena_id => number of non-cancelled bookings */
    public function bookingCounts(?Collection $bookings = null): array
    {
        if ($bookings) {
            return $bookings->countBy('arena_id')->all();
        }

        return Booking::query()
            ->whereIn('status', [Booking::CONFIRMED, Booking::COMPLETED])
            ->selectRaw('arena_id, count(*) as c')->groupBy('arena_id')
            ->pluck('c', 'arena_id')->map(fn ($c) => (int) $c)->all();
    }

    private function bookingTotal(User $user): int
    {
        return Booking::where('user_id', $user->id)
            ->whereIn('status', [Booking::CONFIRMED, Booking::COMPLETED])->count();
    }

    /**
     * Offline evaluation (Section 5.4.3 / Table 5.7), split by time (DR-05).
     *
     * The engine recommends turfs a player has not booked before, so the test
     * item for each player is their most recent booking at a turf that was new
     * to them; only bookings made before it are used for training. Reports
     * Precision@5 and Recall@5 for CF and for the popularity baseline.
     *
     * @return array<string, mixed>
     */
    public function evaluate(): array
    {
        $k = config('turfz.recommender.top_n');
        $all = Booking::query()
            ->whereIn('status', [Booking::CONFIRMED, Booking::COMPLETED])
            ->whereNotNull('user_id')
            ->orderBy('date')->orderBy('start_time')->orderBy('id')
            ->get(['id', 'user_id', 'arena_id', 'date', 'start_time']);

        // For each player: the latest booking at a turf they had not booked before (not their very first booking).
        $tests = [];
        foreach ($all->groupBy('user_id') as $userId => $rows) {
            $seen = [];
            $candidate = null;
            foreach ($rows->values() as $i => $b) {
                if (! isset($seen[$b->arena_id]) && $i > 0) {
                    $candidate = $b;
                }
                $seen[$b->arena_id] = true;
            }
            if ($candidate) {
                $tests[$userId] = $candidate;
            }
        }

        $arenas = Arena::all();
        $users = User::whereIn('id', array_keys($tests))->get()->keyBy('id');
        $minHistory = config('turfz.recommender.cold_start_min_bookings');
        $rows = [];

        foreach ($tests as $userId => $test) {
            $cutoff = $test->date.' '.$test->start_time;
            $train = $all->filter(fn ($b) => ($b->date.' '.$b->start_time) < $cutoff)->values();
            $matrix = $this->buildMatrix($train);
            $counts = $this->bookingCounts($train);
            $user = $users[$userId];
            $trainCount = $train->where('user_id', $userId)->count();
            $seen = array_keys($matrix[$userId] ?? []);
            $origin = Geo::area($user->preferred_location);

            $cf = $trainCount >= $minHistory
                ? array_keys(array_slice($this->collaborativeScores($userId, $matrix, $arenas->pluck('id')->all()), 0, $k, true))
                : [];
            if (count($cf) < $k) {
                $pad = array_keys($this->popularScores($counts, $arenas, $origin, array_merge($seen, $cf)));
                $cf = array_merge($cf, array_slice($pad, 0, $k - count($cf)));
            }
            $pop = array_slice(array_keys($this->popularScores($counts, $arenas, $origin, $seen)), 0, $k);

            $rows[] = [
                'history' => $trainCount,
                'cf_hit' => in_array($test->arena_id, $cf, true) ? 1 : 0,
                'pop_hit' => in_array($test->arena_id, $pop, true) ? 1 : 0,
            ];
        }

        $summarise = function (array $rows) use ($k) {
            $n = count($rows);
            if ($n === 0) {
                return ['players' => 0, 'cf_precision' => null, 'cf_recall' => null, 'pop_precision' => null, 'pop_recall' => null];
            }
            $cfHits = array_sum(array_column($rows, 'cf_hit'));
            $popHits = array_sum(array_column($rows, 'pop_hit'));

            // One held-out item per player: Precision@K = hits / K, Recall@K = hits / 1.
            return [
                'players' => $n,
                'cf_precision' => round($cfHits / ($n * $k), 4),
                'cf_recall' => round($cfHits / $n, 4),
                'pop_precision' => round($popHits / ($n * $k), 4),
                'pop_recall' => round($popHits / $n, 4),
            ];
        };

        return [
            'k' => $k,
            'all' => $summarise($rows),
            'with_history' => $summarise(array_values(array_filter($rows, fn ($r) => $r['history'] >= $minHistory))),
            'cold_start' => $summarise(array_values(array_filter($rows, fn ($r) => $r['history'] < $minHistory))),
        ];
    }
}
