<?php

namespace App\Console\Commands;

use App\Models\Arena;
use App\Models\Booking;
use App\Models\TimeSlot;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * TC-10 / NFR-03: two separate PHP processes try to book the same slot at the
 * same moment, repeated N times. Exactly one booking must be confirmed per run.
 * Needs MySQL/MariaDB (InnoDB row locking). Temporary data is removed afterwards.
 */
class ConcurrencyTest extends Command
{
    protected $signature = 'turfz:concurrency-test {--runs=50}';

    protected $description = 'Scripted double-booking test (TC-10)';

    public function handle(): int
    {
        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->error('Run this against MySQL/MariaDB.');

            return self::FAILURE;
        }

        $tag = 'concurrency-'.Str::lower(Str::random(6));
        $owner = User::create(['name' => 'TC-10 owner', 'email' => "$tag-o@test.invalid", 'phone' => '', 'role' => 'owner', 'password' => Hash::make(Str::random(20))]);
        $players = collect([1, 2])->map(fn ($i) => User::create(['name' => "TC-10 player $i", 'email' => "$tag-p$i@test.invalid", 'phone' => '', 'role' => 'player', 'password' => Hash::make(Str::random(20))]));
        $arena = Arena::create(['user_id' => $owner->id, 'name' => "TC-10 $tag", 'phone' => '', 'email' => "$tag@test.invalid", 'location' => 'Test',
            'price_per_hour' => 1000, 'opens_at' => '06:00', 'closes_at' => '23:00', 'headlights' => 'no', 'is_active' => false]);

        $php = (new PhpExecutableFinder())->find();
        $passed = 0;
        $runs = (int) $this->option('runs');
        $bar = $this->output->createProgressBar($runs);

        try {
            for ($run = 0; $run < $runs; $run++) {
                $slot = TimeSlot::create(['arena_id' => $arena->id, 'date' => now()->addDays(30 + intdiv($run, 17))->toDateString(),
                    'start_time' => sprintf('%02d:00:00', 6 + $run % 17), 'end_time' => sprintf('%02d:59:00', 6 + $run % 17), 'price' => 1000, 'status' => 'open']);
                $startAt = microtime(true) + 1.0; // both processes wait for the same instant

                $procs = $players->map(fn ($p) => tap(new Process([$php, base_path('artisan'), 'turfz:book-slot', $p->id, $slot->id, $startAt]))->start());
                $outputs = $procs->map(function (Process $p) {
                    $p->wait();

                    return trim($p->getOutput());
                });

                $ok = $outputs->filter(fn ($o) => str_starts_with($o, 'OK'))->count();
                $conflict = $outputs->filter(fn ($o) => str_starts_with($o, 'CONFLICT'))->count();
                $rows = Booking::where('arena_id', $arena->id)->where('time_slot_id', $slot->id)->count();

                if ($ok === 1 && $conflict === 1 && $rows === 1) {
                    $passed++;
                } else {
                    $this->newLine();
                    $this->warn("Run {$run}: ".$outputs->implode(' | ')." (rows: {$rows})");
                }
                $bar->advance();
            }
        } finally {
            Booking::where('arena_id', $arena->id)->delete();
            $arena->timeSlots()->delete();
            $arena->delete();
            $players->each->delete();
            $owner->delete();
        }

        $bar->finish();
        $this->newLine(2);
        $this->info("{$passed} of {$runs} runs confirmed exactly one booking.");

        return $passed === $runs ? self::SUCCESS : self::FAILURE;
    }
}
