<?php

namespace App\Exceptions;

use App\Models\TimeSlot;
use RuntimeException;

/**
 * Thrown inside the booking transaction when the locked slot is no longer open.
 * Rendered as HTTP 409 with nearby alternatives (Figure 4.3 / Figure 5.4).
 */
class SlotUnavailableException extends RuntimeException
{
    public function __construct(public readonly TimeSlot $slot, string $reason = 'taken')
    {
        $message = match ($reason) {
            'past' => 'That slot has already started, so it can no longer be booked.',
            'blocked' => 'The owner has closed that slot.',
            default => 'Sorry, someone has just booked that slot.',
        };

        parent::__construct($message);
    }
}
