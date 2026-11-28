<?php

declare(strict_types=1);

namespace App\Modules\Booking\Support;

use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Settings\BookingPolicySettings;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Settings\IdentitySettings;
use App\Modules\Membership\Contracts\MembershipSummaries;
use App\Modules\Membership\Contracts\MembershipSummary;
use App\Shared\BusinessTime;
use App\Shared\Clock;
use Carbon\CarbonImmutable;

/**
 * CI-02: for a scanned customer, today's bookings, the one to check in now (the next
 * confirmed class whose check-in window is open), balances and warnings.
 */
final readonly class CheckinLookup
{
    public function __construct(
        private MembershipSummaries $memberships,
        private BookingPolicySettings $policy,
        private IdentitySettings $identity,
        private BusinessTime $time,
        private Clock $clock,
    ) {}

    public function for(User $customer): CheckinCard
    {
        $today = $this->todaysBookings($customer->id);
        $memberships = $this->memberships->activeFor($customer->id, $this->time->today(), app()->getLocale());

        return new CheckinCard(
            customer: $customer,
            current: $this->current($today),
            today: $today,
            memberships: $memberships,
            warnings: $this->warnings($customer, $memberships, $today),
        );
    }

    /**
     * @return list<Booking>
     */
    private function todaysBookings(int $userId): array
    {
        $from = $this->time->toUtc($this->time->today(), '00:00');

        return array_values(Booking::query()->with('session.service')->where('user_id', $userId)
            ->whereIn('status', [BookingStatus::Confirmed, BookingStatus::Attended, BookingStatus::PendingCredits])
            ->whereHas('session', fn ($q) => $q->where('starts_at', '>=', $from)->where('starts_at', '<', $from->addDay()))
            ->get()
            ->sortBy(fn (Booking $b): int => $b->session->starts_at->getTimestamp())
            ->all());
    }

    /**
     * @param  list<Booking>  $today
     */
    private function current(array $today): ?Booking
    {
        $now = $this->clock->now();

        foreach ($today as $booking) {
            $opens = $booking->session->starts_at->subMinutes($this->policy->checkin_opens_minutes_before);

            if ($booking->status === BookingStatus::Confirmed && $now->gte($opens) && $now->lt($booking->session->ends_at)) {
                return $booking;
            }
        }

        return null;
    }

    /**
     * @param  list<MembershipSummary>  $memberships
     * @param  list<Booking>  $today
     * @return list<string>
     */
    private function warnings(User $customer, array $memberships, array $today): array
    {
        $warnings = [];

        if ($customer->terms_accepted_version !== $this->identity->terms_version) {
            $warnings[] = __('booking.checkin.warnings.terms');
        }

        if ($memberships === []) {
            $warnings[] = __('booking.checkin.warnings.no_membership');
        }

        $soon = CarbonImmutable::parse($this->time->today())->addDays($this->policy->membership_expiry_warning_days);

        foreach ($memberships as $membership) {
            if ($membership->endsOn->lte($soon)) {
                $warnings[] = __('booking.checkin.warnings.expiring', ['package' => $membership->packageName, 'date' => $membership->endsOn->format('d/m/Y')]);
            }
        }

        foreach ($today as $booking) {
            if ($booking->status === BookingStatus::PendingCredits) {
                $warnings[] = __('booking.checkin.warnings.pending_credits', ['service' => $booking->session->service->name]);
            }
        }

        return $warnings;
    }
}
