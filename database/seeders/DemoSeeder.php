<?php

namespace Database\Seeders;

use App\Models\Arena;
use App\Models\Booking;
use App\Models\Review;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\RecommendationEngine;
use App\Services\SchedulingAssistant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Demo / pilot data: turfs across Nairobi, players with area preferences and
 * ~13 weeks of slots and bookings with realistic peaks (weekday evenings,
 * weekend days), so the recommender and scheduling assistant have data.
 *
 *   php artisan db:seed --class=DemoSeeder
 *
 * Log in with owner@turfz.test or player@turfz.test (password: password).
 */
class DemoSeeder extends Seeder
{
    private const TURFS = [
        // name, area, price, popularity, cluster — ordered so any first N cover all parts of town
        ['Westlands Sports Arena', 'Westlands', 4000, 1.00, 'west'],
        ['Kasarani Football Hub', 'Kasarani', 2500, 0.95, 'east'],
        ['Madaraka Turf', 'Madaraka', 2200, 0.80, 'south'],
        ['Kilimani Turf Club', 'Kilimani', 3500, 0.85, 'west'],
        ['Roysambu Turf Park', 'Roysambu', 2000, 0.75, 'east'],
        ['South B Sports Ground', 'South B', 2500, 0.65, 'south'],
        ['Lavington Five-a-Side', 'Lavington', 3000, 0.70, 'west'],
        ['TRM Rooftop Turf', 'Thika Road (TRM)', 3000, 0.85, 'east'],
        ['Langata Football Park', 'Langata', 2800, 0.55, 'south'],
        ['Karen Green Field', 'Karen', 4500, 0.55, 'west'],
        ['Embakasi Arena', 'Embakasi', 2000, 0.60, 'east'],
        ['South C Arena', 'South C', 2400, 0.60, 'south'],
        ['Kileleshwa Sports Centre', 'Kileleshwa', 3800, 0.60, 'west'],
        ['Donholm Community Turf', 'Donholm', 1800, 0.70, 'east'],
    ];

    /** Size of the generated data set (PilotSeeder overrides these with smaller values). */
    protected int $turfCount = 14;

    protected int $playerCount = 120;

    protected int $weeksBack = 10;

    protected int $weeksAhead = 3;

    public function run(): void
    {
        mt_srand(42);
        $password = Hash::make('password');

        $owners = collect([
            ['Demo Owner', 'owner@turfz.test'], ['Grace Wanjiru', 'grace.owner@turfz.test'], ['Peter Otieno', 'peter.owner@turfz.test'],
        ])->map(fn ($o, $i) => User::updateOrCreate(['email' => $o[1]], [
            'name' => $o[0], 'role' => User::ROLE_OWNER, 'phone' => '+25471100000'.$i,
            'password' => $password, 'email_verified_at' => now(),
        ]));

        $clusterAreas = ['west' => ['Westlands', 'Kilimani', 'Lavington', 'Karen', 'Kileleshwa'], 'east' => ['Kasarani', 'Roysambu', 'Embakasi', 'Donholm'], 'south' => ['South B', 'South C', 'Madaraka', 'Langata']];
        $players = collect();
        $players->push(User::updateOrCreate(['email' => 'player@turfz.test'], [
            'name' => 'Demo Player', 'role' => User::ROLE_PLAYER, 'phone' => '+254722000000',
            'preferred_location' => 'Westlands', 'password' => $password, 'email_verified_at' => now(),
        ]));
        $firstNames = ['Brian', 'Kevin', 'Mercy', 'Dennis', 'Faith', 'Collins', 'Ian', 'Sharon', 'Victor', 'Joy', 'Allan', 'Esther', 'Felix', 'Wanjiku', 'Otieno', 'Mutua', 'Achieng', 'Kiprop', 'Njeri', 'Omondi', 'Kamau', 'Akinyi', 'Barasa', 'Chebet', 'Ndungu', 'Wafula', 'Atieno', 'Musyoka', 'Jeptoo', 'Kariuki'];
        $lastNames = ['Kimani', 'Ochieng', 'Mwangi', 'Njoroge', 'Wekesa', 'Kiptoo', 'Omondi', 'Muthoni'];
        for ($i = 0; $i < $this->playerCount; $i++) {
            $cluster = ['west', 'east', 'south'][$i % 3];
            $first = $firstNames[$i % count($firstNames)];
            $players->push(User::updateOrCreate(['email' => Str::lower($first).".player{$i}@turfz.test"], [
                'name' => $first.' '.$lastNames[($i * 7) % count($lastNames)],
                'role' => User::ROLE_PLAYER, 'phone' => '+2547'.str_pad((string) (20000000 + $i), 8, '0', STR_PAD_LEFT),
                'preferred_location' => $clusterAreas[$cluster][$i % count($clusterAreas[$cluster])],
                'password' => $password, 'email_verified_at' => now(),
            ]));
        }

        $arenas = collect();
        foreach (array_slice(self::TURFS, 0, $this->turfCount) as $i => [$name, $area, $price, $pop, $cluster]) {
            $coords = config("turfz.areas.$area");
            $arena = Arena::updateOrCreate(['name' => $name], [
                'user_id' => $owners[$i % 3]->id, 'phone' => '+2547330000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'email' => Str::slug($name).'@turfz.test', 'location' => "{$area}, Nairobi",
                'latitude' => $coords[0] + (mt_rand(-50, 50) / 10000), 'longitude' => $coords[1] + (mt_rand(-50, 50) / 10000),
                'description' => "Floodlit artificial grass pitch in {$area}. Changing rooms, parking and bibs available.",
                'capacity' => 14, 'price_per_hour' => $price, 'opens_at' => '06:00:00', 'closes_at' => '23:00:00',
                'headlights' => 'yes', 'is_active' => true, 'main_image' => $this->coverImage($name, $i),
            ]);
            $arena->setAttribute('popularity', $pop);
            $arena->setAttribute('cluster', $cluster);
            $arenas->push($arena);
        }

        // Slots: weeks back/ahead as configured, hourly 06:00–23:00. Only this seeder's turfs are touched.
        $from = now()->startOfWeek()->subWeeks($this->weeksBack);
        $to = now()->addWeeks($this->weeksAhead);
        $now = now();
        foreach ($arenas as $arena) {
            $rows = [];
            for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
                for ($h = 6; $h < 23; $h++) {
                    $rows[] = ['arena_id' => $arena->id, 'date' => $d->toDateString(), 'start_time' => sprintf('%02d:00:00', $h),
                        'end_time' => sprintf('%02d:00:00', $h + 1), 'price' => $arena->price_per_hour, 'status' => 'open',
                        'created_at' => $now, 'updated_at' => $now];
                }
            }
            foreach (array_chunk($rows, 500) as $chunk) {
                TimeSlot::insertOrIgnore($chunk);
            }
        }

        // Each player plays mostly at two favourite turfs in their part of town, sometimes tries
        // another, and joined the platform at some point during the pilot (so some are new).
        $arenasByCluster = $arenas->groupBy('cluster');
        $profiles = [];
        foreach ($players as $p) {
            $cluster = collect($clusterAreas)->search(fn ($areas) => in_array($p->preferred_location, $areas, true)) ?: 'west';
            $local = ($arenasByCluster[$cluster] ?? $arenas)->pluck('id')->shuffle()->values();
            $favourites = [$local[0] => 6];
            if (isset($local[1])) {
                $favourites[$local[1]] = 3;
            }
            $profiles[$p->id] = [
                'favourites' => $favourites,
                'cluster' => $cluster,
                'joined' => now()->subWeeks(mt_rand(0, $this->weeksBack + 1))->startOfDay(),
                'activity' => mt_rand(5, 20) / 10,
            ];
        }
        $profiles[$players[0]->id]['joined'] = now()->subWeeks($this->weeksBack);

        DB::transaction(function () use ($arenas, $players, $profiles, $now) {
            foreach ($arenas as $arena) {
                if (Booking::where('arena_id', $arena->id)->exists()) {
                    continue; // already seeded: running the seeder again adds nothing
                }
                $slots = TimeSlot::where('arena_id', $arena->id)->where('status', 'open')->get();
                foreach ($slots as $slot) {
                    $start = $slot->startsAt();
                    $p = $this->demand((int) $start->dayOfWeek, (int) substr($slot->start_time, 0, 2)) * $arena->popularity;
                    if ($start->isFuture()) {
                        $p *= max(0.15, 0.7 - $now->diffInDays($start) * 0.03); // fewer bookings further ahead
                    }
                    if (mt_rand() / mt_getrandmax() > $p) {
                        continue;
                    }

                    // Weighted choice of a player who had joined by then.
                    $weights = [];
                    foreach ($players as $pl) {
                        $prof = $profiles[$pl->id];
                        if ($prof['joined']->gt($start)) {
                            continue;
                        }
                        $w = $prof['favourites'][$arena->id] ?? ($prof['cluster'] === $arena->cluster ? 0.6 : 0.08);
                        $weights[$pl->id] = $w * $prof['activity'];
                    }
                    if (! $weights) {
                        continue;
                    }
                    $player = $this->weightedPick($weights);
                    $past = $start->isPast();
                    $cancelled = mt_rand(1, 100) <= 5;

                    Booking::create([
                        'reference' => Str::upper(Str::random(10)), 'arena_id' => $arena->id, 'user_id' => $player,
                        'time_slot_id' => $cancelled ? null : $slot->id, 'date' => $slot->date,
                        'start_time' => $slot->start_time, 'end_time' => $slot->end_time, 'amount' => $slot->price,
                        'status' => $cancelled ? 'cancelled' : ($past ? 'completed' : 'confirmed'),
                        'cancelled_at' => $cancelled ? $start->copy()->subDay() : null,
                        'created_at' => $start->copy()->subDays(mt_rand(1, 6)),
                    ]);
                    if (! $cancelled) {
                        $slot->update(['status' => 'booked']);
                    }
                }
            }

            // A few owner-blocked maintenance slots.
            TimeSlot::where('status', 'open')->where('start_time', '06:00:00')->where('date', '>', now()->toDateString())
                ->inRandomOrder()->limit(10)->update(['status' => 'blocked']);
        });

        // Reviews from players who have played.
        $comments = [5 => ['Great surface and lighting!', 'Best turf in the area.', 'Well maintained, will book again.'],
            4 => ['Good pitch, parking is a bit tight.', 'Nice turf, friendly staff.'], 3 => ['Okay, but the nets need replacing.', 'Decent for the price.']];
        $played = Booking::where('status', 'completed')->get()->unique(fn ($b) => $b->user_id.'-'.$b->arena_id);
        foreach ($played as $b) {
            if (mt_rand(1, 100) > 35) {
                continue;
            }
            $arena = $arenas->firstWhere('id', $b->arena_id);
            $rating = max(3, min(5, (int) round(3.2 + $arena->popularity * 1.8 + mt_rand(-10, 10) / 10)));
            Review::firstOrCreate(['user_id' => $b->user_id, 'arena_id' => $b->arena_id], [
                'rating' => $rating, 'comment' => $comments[$rating][array_rand($comments[$rating])],
            ]);
        }

        app(RecommendationEngine::class)->rebuildAll();
        app(SchedulingAssistant::class)->refreshAll();

        $this->command?->info('Demo data ready: '.Arena::count().' turfs, '.TimeSlot::count().' slots, '.Booking::count().' bookings.');
        $this->command?->info('Log in as owner@turfz.test or player@turfz.test (password: password).');
    }

    /** @param array<int, float> $weights */
    private function weightedPick(array $weights): int
    {
        $r = mt_rand() / mt_getrandmax() * array_sum($weights);
        foreach ($weights as $id => $w) {
            if (($r -= $w) <= 0) {
                return $id;
            }
        }

        return array_key_last($weights);
    }

    /** Probability that a slot is booked, by weekday and hour. */
    private function demand(int $weekday, int $hour): float
    {
        $weekend = in_array($weekday, [0, 6], true);
        if ($weekend) {
            return match (true) {
                $hour < 8 => 0.10, $hour < 10 => 0.45, $hour < 18 => 0.80, $hour < 21 => 0.70, default => 0.25,
            };
        }

        return match (true) {
            $hour < 7 => 0.15, $hour < 12 => 0.04, $hour < 17 => 0.10,
            $hour < 18 => 0.35, $hour < 21 => 0.92, $hour < 22 => 0.55, default => 0.20,
        };
    }

    /** Generates a simple pitch-style cover image so demo turfs are not blank. */
    private function coverImage(string $name, int $seed): ?string
    {
        // Some PHP builds have GD without JPEG (or without GD at all): fall back to PNG, or no picture.
        $jpeg = function_exists('imagejpeg');
        if (! function_exists('imagecreatetruecolor') || (! $jpeg && ! function_exists('imagepng'))) {
            return null;
        }
        $path = 'ArenaImages/demo-'.Str::slug($name).($jpeg ? '.jpg' : '.png');
        if (Storage::disk('public')->exists($path)) {
            return $path;
        }

        $w = 1200;
        $h = 700;
        $img = imagecreatetruecolor($w, $h);
        $shades = [[20, 110, 60], [26, 128, 70]];
        for ($x = 0; $x < $w; $x += 100) {
            [$r, $g, $b] = $shades[($x / 100) % 2];
            imagefilledrectangle($img, $x, 0, $x + 100, $h, imagecolorallocate($img, $r + $seed * 2, $g, $b));
        }
        $white = imagecolorallocatealpha($img, 255, 255, 255, 40);
        imagesetthickness($img, 6);
        imagerectangle($img, 40, 40, $w - 40, $h - 40, $white);
        imageline($img, $w / 2, 40, $w / 2, $h - 40, $white);
        imageellipse($img, $w / 2, $h / 2, 220, 220, $white);
        imagerectangle($img, 40, $h / 2 - 150, 220, $h / 2 + 150, $white);
        imagerectangle($img, $w - 220, $h / 2 - 150, $w - 40, $h / 2 + 150, $white);

        ob_start();
        $jpeg ? imagejpeg($img, null, 80) : imagepng($img, null, 6);
        Storage::disk('public')->put($path, ob_get_clean());
        imagedestroy($img);

        return $path;
    }
}
