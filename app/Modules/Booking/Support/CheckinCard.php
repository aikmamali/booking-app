<?php

declare(strict_types=1);

namespace App\Modules\Booking\Support;

use App\Modules\Booking\Models\Booking;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Contracts\MembershipSummary;

/**
 * What the door screen shows for a scanned card (CI-02).
 */
final readonly class CheckinCard
{
    /**
     * @param  list<Booking>  $today  today's bookings, by start time
     * @param  list<MembershipSummary>  $memberships
     * @param  list<string>  $warnings  translated
     */
    public function __construct(
        public User $customer,
        public ?Booking $current,
        public array $today,
        public array $memberships,
        public array $warnings,
    ) {}
}
