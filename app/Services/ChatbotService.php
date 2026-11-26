<?php

namespace App\Services;

use App\Models\Arena;
use App\Models\Booking;
use App\Models\ChatbotInteraction;
use App\Models\TimeSlot;
use App\Models\User;
use App\Support\Geo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;


class ChatbotService
{
    public const INTENTS = [
        'check_availability', 'get_price', 'how_to_book', 'cancel_booking',
        'opening_hours', 'location', 'greeting', 'out_of_scope',
    ];

    public const SUGGESTIONS = [
        'Which turfs are free tonight at 8pm?',
        'How much does a turf cost per hour?',
        'How do I book a slot?',
        'How do I cancel my booking?',
    ];


    private const KEYWORDS = [
        'cancel_booking' => ['cancel', 'cancellation', 'refund', 'ghairi', 'futa booking', 'sitaweza kuja', 'remove my booking'],
        'how_to_book' => ['how do i book', 'how to book', 'how can i book', 'make a booking', 'reserve', 'booking steps', 'nabook aje', 'jinsi ya ku', 'naweza book', 'book vipi'],
        'get_price' => ['price', 'cost', 'how much', 'charge', 'rate', 'fee', 'cheap', 'expensive', 'bei', 'pesa ngapi', 'ni ngapi', 'kes', 'bob'],
        'check_availability' => ['available', 'availability', 'free', 'open slot', 'slots', 'vacant', 'is there space', 'iko free', 'ziko', 'nafasi', 'can i play', 'tonight', 'tomorrow', 'kesho', 'leo'],
        'opening_hours' => ['opening hours', 'open at', 'what time', 'close', 'closing', 'hours', 'inafunguliwa', 'saa ngapi', 'mpaka saa'],
        'location' => ['where is', 'location', 'located', 'directions', 'address', 'near me', 'iko wapi', 'wapi', 'map'],
        'greeting' => ['hello', 'hi', 'hey', 'habari', 'sasa', 'niaje', 'mambo', 'good morning', 'good evening', 'vipi'],
    ];

    /**
     * @return array{reply:string, intent:string, confidence:float|null, source:string, answered:bool, actions:array<int, array{label:string,url:string}>, suggestions:array<int,string>}
     */
    public function handle(string $message, ?User $user = null): array
    {
        $message = trim(Str::limit($message, 500, ''));
        [$intent, $confidence, $source] = $this->classify($message);

        $threshold = config('turfz.chatbot.confidence_threshold');
        if ($intent !== 'out_of_scope' && $confidence !== null && $confidence < $threshold) {
            $intent = 'out_of_scope';
        }

        $response = $this->respond($intent, $message, $user);
        $response += ['intent' => $intent, 'confidence' => $confidence, 'source' => $source];

        ChatbotInteraction::create([
            'user_id' => $user?->id,
            'message' => $message,
            'intent' => $intent,
            'confidence' => $confidence,
            'source' => $source,
            'answered' => $response['answered'],
            'response' => $response['reply'],
        ]);

        return $response;
    }

    /** @return array{0:string, 1:float|null, 2:string} intent, confidence, source */
    public function classify(string $message): array
    {
        if (config('turfz.chatbot.classifier_enabled')) {
            try {
                $timeout = config('turfz.chatbot.timeout_seconds');
                $response = Http::timeout($timeout)->connectTimeout($timeout)->acceptJson()
                    ->post(config('turfz.chatbot.classifier_url'), ['text' => $message]);

                if ($response->successful() && in_array($response->json('intent'), self::INTENTS, true)) {
                    return [$response->json('intent'), (float) $response->json('confidence'), 'classifier'];
                }
            } catch (Throwable $e) {
                Log::info('Chatbot classifier unavailable, using keyword fallback: '.$e->getMessage());
            }
        }

        return [...$this->keywordIntent($message), 'keyword'];
    }

    /** @return array{0:string, 1:float} */
    public function keywordIntent(string $message): array
    {
        $text = ' '.Str::lower(preg_replace('/[^\p{L}\p{N}:\s]/u', ' ', $message)).' ';
        $scores = [];

        foreach (self::KEYWORDS as $intent => $words) {
            foreach ($words as $word) {
                if (str_contains($text, ' '.$word.' ') || (strlen($word) > 4 && str_contains($text, $word))) {
                    $scores[$intent] = ($scores[$intent] ?? 0) + strlen($word);
                }
            }
        }

        if (! $scores) {
            // A turf name or a time on its own most likely means "is it free?".
            if ($this->findArena($message) || $this->parseTime($message)) {
                return ['check_availability', 0.65];
            }

            return ['out_of_scope', 0.0];
        }

        // Greeting only wins when nothing more specific matched.
        if (count($scores) > 1) {
            unset($scores['greeting']);
        }
        // "how much …" style questions beat availability words like "tonight".
        arsort($scores);
        $intent = array_key_first($scores);

        return [$intent, 0.75];
    }

    /** @return array{reply:string, answered:bool, actions:array, suggestions:array} */
    private function respond(string $intent, string $message, ?User $user): array
    {
        $arena = $this->findArena($message);
        $date = $this->parseDate($message);
        $time = $this->parseTime($message);
        $area = $this->findArea($message);

        return match ($intent) {
            'check_availability' => $this->availability($arena, $date, $time, $area),
            'get_price' => $this->price($arena, $area),
            'how_to_book' => $this->reply(
                "Booking takes three steps:\n1. Search for a turf by area, date, time or budget.\n2. Open the turf and pick a green (open) slot on its calendar.\n3. Press Confirm booking. You'll get a reference number and a confirmation email right away.",
                [['label' => 'Find a turf', 'url' => route('showArenas')]]
            ),
            'cancel_booking' => $this->cancellation($user),
            'opening_hours' => $this->hours($arena),
            'location' => $this->location($arena, $area),
            'greeting' => $this->reply(
                'Hi! I\'m the Turfz assistant. I can check free slots, prices, opening hours and help you book or cancel. What would you like to know?',
                [],
                self::SUGGESTIONS
            ),
            default => $this->reply(
                'Sorry, I can only help with turf availability, prices, opening hours, locations, booking and cancellations. Payments are made directly to the turf, not on Turfz. Try one of these:',
                [],
                self::SUGGESTIONS,
                false
            ),
        };
    }

    private function availability(?Arena $arena, Carbon $date, ?string $time, ?string $area): array
    {
        $dayLabel = $this->dayLabel($date);

        if ($arena) {
            $slots = $arena->timeSlots()->where('date', $date->toDateString())->open()->upcoming()->orderBy('start_time')->get();
            $url = route('showOneArena', ['arena' => $arena->id, 'date' => $date->toDateString()]);

            if ($time) {
                $match = $slots->first(fn (TimeSlot $s) => $s->start_time <= $time && $s->end_time > $time);
                if ($match) {
                    return $this->reply(
                        "Yes! {$arena->name} is free {$dayLabel} at ".substr($time, 0, 5)." ({$match->label()}, KES ".number_format((float) $match->price).').',
                        [['label' => 'Book now', 'url' => $url]]
                    );
                }
                $wanted = strtotime($time);
                $others = $slots->sortBy(fn (TimeSlot $s) => abs(strtotime($s->start_time) - $wanted))
                    ->take(4)->sortBy('start_time')->map->label()->implode(', ');

                return $this->reply(
                    "{$arena->name} is not free {$dayLabel} at ".substr($time, 0, 5).'.'.($others ? " Open slots that day: {$others}." : ' There are no other open slots that day.'),
                    [['label' => 'See calendar', 'url' => $url]]
                );
            }

            if ($slots->isEmpty()) {
                return $this->reply("{$arena->name} has no open slots {$dayLabel}.", [['label' => 'See other days', 'url' => $url]]);
            }

            return $this->reply(
                "{$arena->name} has {$slots->count()} open slot(s) {$dayLabel}: ".$slots->take(6)->map->label()->implode(', ').($slots->count() > 6 ? ' …' : '').'.',
                [['label' => 'Book now', 'url' => $url]]
            );
        }

        $query = TimeSlot::with('arena')->where('date', $date->toDateString())->open()->upcoming()
            ->whereHas('arena', fn ($q) => $q->active());
        if ($time) {
            $query->where('start_time', '<=', $time)->where('end_time', '>', $time);
        }
        $slots = $query->orderBy('start_time')->get();

        if ($area && ($origin = Geo::area($area))) {
            $slots = $slots->filter(fn ($s) => $s->arena->hasCoordinates()
                && Geo::haversine($origin[0], $origin[1], $s->arena->latitude, $s->arena->longitude) <= config('turfz.nearby_km'));
        }

        $turfs = $slots->groupBy('arena_id')->take(5);
        $where = $area ? " near {$area}" : '';
        $at = $time ? ' at '.substr($time, 0, 5) : '';
        $search = route('showArenas', array_filter(['date' => $date->toDateString(), 'time' => $time ? substr($time, 0, 5) : null, 'area' => $area]));

        if ($turfs->isEmpty()) {
            return $this->reply("I couldn't find any open turfs{$where} {$dayLabel}{$at}. Try another time or day.", [['label' => 'Search turfs', 'url' => $search]]);
        }

        $lines = $turfs->map(function (Collection $s) {
            $first = $s->first();

            return "• {$first->arena->name} ({$first->arena->location}) – ".$s->take(3)->map->label()->implode(', ');
        })->implode("\n");

        return $this->reply("Turfs with open slots{$where} {$dayLabel}{$at}:\n{$lines}", [['label' => 'See all results', 'url' => $search]]);
    }

    private function price(?Arena $arena, ?string $area): array
    {
        if ($arena) {
            $cheapest = $arena->timeSlots()->open()->upcoming()->min('price');
            $extra = $cheapest !== null && (float) $cheapest !== (float) $arena->price_per_hour
                ? ' The cheapest open slot right now is KES '.number_format((float) $cheapest).'.' : '';

            return $this->reply(
                "{$arena->name} charges KES ".number_format((float) $arena->price_per_hour)." per hour.{$extra}",
                [['label' => 'View '.$arena->name, 'url' => route('showOneArena', $arena->id)]]
            );
        }

        $arenas = Arena::active()->get();
        if ($area && ($origin = Geo::area($area))) {
            $arenas = $arenas->filter(fn ($a) => $a->hasCoordinates()
                && Geo::haversine($origin[0], $origin[1], $a->latitude, $a->longitude) <= config('turfz.nearby_km'));
        }
        if ($arenas->isEmpty()) {
            return $this->reply('There are no turfs listed'.($area ? " near {$area}" : '').' yet.', [['label' => 'Browse turfs', 'url' => route('showArenas')]]);
        }

        $min = $arenas->min('price_per_hour');
        $max = $arenas->max('price_per_hour');
        $cheap = $arenas->sortBy('price_per_hour')->take(3)
            ->map(fn ($a) => "• {$a->name} – KES ".number_format((float) $a->price_per_hour).'/hr')->implode("\n");

        return $this->reply(
            'Turf prices'.($area ? " near {$area}" : '').' range from KES '.number_format((float) $min).' to KES '.number_format((float) $max)." per hour. Cheapest options:\n{$cheap}",
            [['label' => 'Sort by price', 'url' => route('showArenas', array_filter(['sort' => 'price', 'area' => $area]))]]
        );
    }

    private function cancellation(?User $user): array
    {
        $hours = config('turfz.cancellation_cutoff_hours');
        $text = "You can cancel a booking from My Bookings up to {$hours} hours before kick-off. The slot is released straight away and both you and the owner get an email.";

        if ($user?->isPlayer()) {
            $next = Booking::with('arena')->where('user_id', $user->id)->where('status', Booking::CONFIRMED)
                ->get()->filter(fn ($b) => $b->startsAt()->isFuture())->sortBy(fn ($b) => $b->startsAt())->first();
            if ($next) {
                $text .= "\nYour next booking is {$next->arena->name} on ".Carbon::parse($next->date)->format('D d M').' at '.substr($next->start_time, 0, 5).'. '
                    .($next->canBeCancelled() ? 'It can still be cancelled.' : 'It is too close to kick-off to cancel online, so please call the turf.');
            }
        }

        return $this->reply($text, [['label' => 'My Bookings', 'url' => route('viewUserBookings')]]);
    }

    private function hours(?Arena $arena): array
    {
        if ($arena) {
            return $this->reply(
                "{$arena->name} is open from ".substr($arena->opens_at, 0, 5).' to '.substr($arena->closes_at, 0, 5).'.'.($arena->hasLights() ? ' It has floodlights for evening games.' : ''),
                [['label' => 'See free slots', 'url' => route('showOneArena', $arena->id)]]
            );
        }

        $list = Arena::active()->orderBy('name')->take(4)->get()
            ->map(fn ($a) => "• {$a->name}: ".substr($a->opens_at, 0, 5).'–'.substr($a->closes_at, 0, 5))->implode("\n");

        return $this->reply("Which turf do you mean? Here are some opening hours:\n{$list}", [['label' => 'Browse turfs', 'url' => route('showArenas')]]);
    }

    private function location(?Arena $arena, ?string $area): array
    {
        if ($arena) {
            $actions = [['label' => 'View turf', 'url' => route('showOneArena', $arena->id)]];
            if ($arena->hasCoordinates()) {
                $actions[] = ['label' => 'Open in Maps', 'url' => "https://www.google.com/maps/search/?api=1&query={$arena->latitude},{$arena->longitude}"];
            }

            return $this->reply("{$arena->name} is located at {$arena->location}.", $actions);
        }

        return $this->reply(
            'Turfz lists turfs across Nairobi'.($area ? ", including around {$area}" : '').'. Search by area to see the closest ones first.',
            [['label' => 'Search by area', 'url' => route('showArenas', array_filter(['area' => $area]))]]
        );
    }

    private function reply(string $text, array $actions = [], array $suggestions = [], bool $answered = true): array
    {
        return ['reply' => $text, 'answered' => $answered, 'actions' => $actions, 'suggestions' => $suggestions];
    }

    /* ----------------------------------------------------------------- entities */

    public function findArena(string $message): ?Arena
    {
        $text = Str::lower($message);
        $best = null;
        $bestLen = 0;

        foreach (Arena::active()->get(['id', 'name', 'location', 'latitude', 'longitude', 'price_per_hour', 'opens_at', 'closes_at', 'headlights', 'is_active']) as $arena) {
            $name = Str::lower($arena->name);
            if (str_contains($text, $name) && strlen($name) > $bestLen) {
                [$best, $bestLen] = [$arena, strlen($name)];

                continue;
            }
            // Match on a distinctive word of the name ("Rooftop" in "TRM Rooftop Turf"). A word that is
            // also an area name ("Kilimani") is treated as the area unless the full turf name is used.
            $areaWords = array_map(fn ($a) => Str::lower($a), array_keys(config('turfz.areas')));
            foreach (preg_split('/\s+/', $name) as $word) {
                if (strlen($word) >= 5 && ! in_array($word, $areaWords, true)
                    && ! in_array($word, ['arena', 'turf', 'turfs', 'sports', 'field', 'ground', 'pitch', 'football', 'centre', 'center', 'community', 'rooftop', 'green', 'park', 'club'], true)
                    && preg_match('/\b'.preg_quote($word, '/').'\b/u', $text) && strlen($word) > $bestLen) {
                    [$best, $bestLen] = [$arena, strlen($word)];
                }
            }
        }

        return $best;
    }

    public function findArea(string $message): ?string
    {
        foreach (array_keys(config('turfz.areas')) as $area) {
            if (Str::contains(Str::lower($message), Str::lower($area))) {
                return $area;
            }
        }

        return null;
    }

    public function parseDate(string $message): Carbon
    {
        $text = Str::lower($message);
        $today = now()->startOfDay();

        if (preg_match('/\b(tomorrow|kesho)\b/u', $text)) {
            return $today->addDay();
        }
        if (preg_match('/\b(\d{1,2})[\/\-.](\d{1,2})(?:[\/\-.](\d{2,4}))?\b/', $text, $m)) {
            $year = isset($m[3]) ? (strlen($m[3]) === 2 ? 2000 + (int) $m[3] : (int) $m[3]) : $today->year;
            if (checkdate((int) $m[2], (int) $m[1], $year)) {
                $date = Carbon::create($year, (int) $m[2], (int) $m[1])->startOfDay();

                return $date->lt($today) && ! isset($m[3]) ? $date->addYear() : $date;
            }
        }

        $days = [
            'sunday' => 0, 'jumapili' => 0, 'monday' => 1, 'jumatatu' => 1, 'tuesday' => 2, 'jumanne' => 2,
            'wednesday' => 3, 'jumatano' => 3, 'thursday' => 4, 'alhamisi' => 4, 'friday' => 5, 'ijumaa' => 5,
            'saturday' => 6, 'jumamosi' => 6, 'weekend' => 6,
        ];
        foreach ($days as $word => $dow) {
            if (preg_match('/\b'.$word.'\b/u', $text)) {
                $offset = ($dow - $today->dayOfWeek + 7) % 7;

                return $today->addDays($offset);
            }
        }

        return $today; // today / tonight / leo / default
    }

    /** @return string|null 'HH:MM:00' */
    public function parseTime(string $message): ?string
    {
        $text = Str::lower($message);

        if (preg_match('/\b(\d{1,2})(?::(\d{2}))?\s*(am|pm)\b/', $text, $m)) {
            $h = (int) $m[1] % 12 + ($m[3] === 'pm' ? 12 : 0);

            return sprintf('%02d:%02d:00', $h, (int) ($m[2] ?? 0));
        }
        if (preg_match('/\b([01]?\d|2[0-3]):([0-5]\d)\b/', $text, $m)) {
            return sprintf('%02d:%02d:00', (int) $m[1], (int) $m[2]);
        }
        // Swahili time ("saa mbili usiku" = 8pm) counts hours from 6 o'clock.
        $sw = ['moja' => 1, 'mbili' => 2, 'tatu' => 3, 'nne' => 4, 'tano' => 5, 'sita' => 6, 'saba' => 7, 'nane' => 8, 'tisa' => 9, 'kumi' => 10];
        if (preg_match('/\bsaa\s+(moja|mbili|tatu|nne|tano|sita|saba|nane|tisa|kumi)\b(?:\s+(asubuhi|mchana|jioni|usiku))?/u', $text, $m)) {
            $h = ($sw[$m[1]] + 6) % 12;
            $period = $m[2] ?? 'jioni';
            if (in_array($period, ['jioni', 'usiku'], true) || ($period === 'mchana' && $h < 6)) {
                $h += 12;
            }

            return sprintf('%02d:00:00', $h % 24);
        }
        if (str_contains($text, 'tonight') || str_contains($text, 'usiku')) {
            return null;
        }

        return null;
    }

    private function dayLabel(Carbon $date): string
    {
        return match (true) {
            $date->isToday() => 'today',
            $date->isTomorrow() => 'tomorrow',
            default => 'on '.$date->format('l j M'),
        };
    }
}
