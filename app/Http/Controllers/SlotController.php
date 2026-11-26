<?php

namespace App\Http\Controllers;

use App\Models\Arena;
use App\Models\TimeSlot;
use App\Services\SlotGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * FR-04: owners create, edit, block and delete time slots and set a price per slot.
 */
class SlotController extends Controller
{
    public function index(Request $request, Arena $arena): View
    {
        $this->authorize('manageSlots', $arena);

        $from = $request->date('from') ?? today();
        $from = $from->lt(today()->subMonths(3)) ? today() : $from->startOfDay();
        $to = $from->copy()->addDays(6);

        $slots = $arena->timeSlots()->with('booking.user')
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('date')->orderBy('start_time')->get()
            ->groupBy('date');

        return view('admin.slots', compact('arena', 'slots', 'from', 'to'));
    }

    /** Bulk generation from opening hours. */
    public function generate(Request $request, Arena $arena, SlotGenerator $generator): RedirectResponse
    {
        $this->authorize('manageSlots', $arena);

        $data = $request->validate([
            'from' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'weeks' => ['required', 'integer', 'between:1,12'],
            'minutes' => ['required', 'in:30,60,90,120'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'opens_at' => ['nullable', 'date_format:H:i'],
            'closes_at' => ['nullable', 'date_format:H:i'],
            'weekdays' => ['nullable', 'array'],
            'weekdays.*' => ['integer', 'between:0,6'],
        ]);

        $from = Carbon::parse($data['from']);
        $created = $generator->generate(
            $arena,
            $from,
            $from->copy()->addWeeks((int) $data['weeks'])->subDay(),
            (int) $data['minutes'],
            isset($data['price']) ? (float) $data['price'] : null,
            isset($data['weekdays']) ? array_map('intval', $data['weekdays']) : null,
            $data['opens_at'] ?? null,
            $data['closes_at'] ?? null,
        );

        return redirect()->route('slots.index', [$arena, 'from' => $data['from']])
            ->with('success', $created ? "Created {$created} new slot(s). Existing slots were left unchanged." : 'No new slots were needed: those times already exist.');
    }

    /** Create a single slot. */
    public function store(Request $request, Arena $arena): RedirectResponse
    {
        $this->authorize('manageSlots', $arena);
        $data = $this->validateSlot($request, $arena);

        TimeSlot::create($data + ['arena_id' => $arena->id, 'status' => TimeSlot::OPEN]);

        return redirect()->route('slots.index', [$arena, 'from' => $data['date']])->with('success', 'Slot created.');
    }

    public function update(Request $request, TimeSlot $slot): RedirectResponse
    {
        $this->authorize('update', $slot);

        if ($slot->status === TimeSlot::BOOKED) {
            return back()->with('failed', 'A booked slot cannot be edited. Cancel the booking first.');
        }

        $data = $this->validateSlot($request, $slot->arena, $slot);
        $slot->update($data);

        return back()->with('success', 'Slot updated.');
    }

    public function block(TimeSlot $slot): RedirectResponse
    {
        $this->authorize('update', $slot);
        if ($slot->status === TimeSlot::BOOKED) {
            return back()->with('failed', 'This slot is booked. Cancel the booking before blocking it.');
        }
        $slot->update(['status' => TimeSlot::BLOCKED]);

        return back()->with('success', 'Slot blocked. Players will see it as unavailable.');
    }

    public function unblock(TimeSlot $slot): RedirectResponse
    {
        $this->authorize('update', $slot);
        if ($slot->status === TimeSlot::BLOCKED) {
            $slot->update(['status' => TimeSlot::OPEN]);
        }

        return back()->with('success', 'Slot reopened.');
    }

    public function destroy(TimeSlot $slot): RedirectResponse
    {
        $this->authorize('delete', $slot);
        if ($slot->status === TimeSlot::BOOKED || $slot->booking()->exists()) {
            return back()->with('failed', 'A booked slot cannot be deleted.');
        }
        $slot->delete();

        return back()->with('success', 'Slot deleted.');
    }

    /** @return array{date:string,start_time:string,end_time:string,price:float} */
    private function validateSlot(Request $request, Arena $arena, ?TimeSlot $ignore = null): array
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'], // DR-02
            'price' => ['required', 'numeric', 'min:0', 'max:100000'],
        ]);

        $start = $data['start_time'].':00';
        $end = $data['end_time'].':00';

        $clash = $arena->timeSlots()
            ->where('date', $data['date'])
            ->when($ignore, fn ($q) => $q->whereKeyNot($ignore->id))
            ->where('start_time', '<', $end)
            ->where('end_time', '>', $start)
            ->exists();

        if ($clash) {
            throw ValidationException::withMessages([
                'start_time' => 'This slot overlaps an existing slot on the same day.',
            ]);
        }

        return ['date' => $data['date'], 'start_time' => $start, 'end_time' => $end, 'price' => (float) $data['price']];
    }
}
