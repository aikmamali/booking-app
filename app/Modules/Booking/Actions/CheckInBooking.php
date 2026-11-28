<?php

declare(strict_types=1);

namespace App\Modules\Booking\Actions;

use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Exceptions\BookingRejected;
use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Settings\BookingPolicySettings;
use App\Shared\Clock;
use Illuminate\Support\Facades\DB;

/**
 * CI-02: the customer shows their card at the door and the booking becomes attended.
 * Allowed from checkin_opens_minutes_before the start until the class ends.
 */
final readonly class CheckInBooking
{
    public function __construct(
        private MarkAttendance $attendance,
        private BookingPolicySettings $settings,
        private Clock $clock,
    ) {}

    public function handle(Booking $booking, ?int $actorId): Booking
    {
        return DB::transaction(function () use ($booking, $actorId): Booking {
            $locked = Booking::query()->with('session')->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== BookingStatus::Confirmed) {
                throw BookingRejected::because('booking.checkin.not_confirmed');
            }

            $now = $this->clock->now();
            $opens = $locked->session->starts_at->subMinutes($this->settings->checkin_opens_minutes_before);

            if ($now->lt($opens) || $now->gte($locked->session->ends_at)) {
                throw BookingRejected::because('booking.checkin.outside_window');
            }

            $this->attendance->apply($locked, BookingStatus::Attended, $actorId);

            return $locked;
        });
    }
}
