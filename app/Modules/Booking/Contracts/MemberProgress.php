<?php

declare(strict_types=1);

namespace App\Modules\Booking\Contracts;

/**
 * A customer's training at a glance, for the home screen: classes this month, weeks in a
 * row with at least one class, all classes so far, and the class they book most.
 */
final readonly class MemberProgress
{
    public function __construct(
        public int $thisMonth,
        public int $weekStreak,
        public int $total,
        public ?int $favouriteServiceId,
        public ?string $favouriteServiceName,
    ) {}
}
