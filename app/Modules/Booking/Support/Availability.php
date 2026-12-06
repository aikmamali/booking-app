<?php

declare(strict_types=1);

namespace App\Modules\Booking\Support;

use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Models\WaitlistEntry;
use App\Modules\Booking\Settings\BookingPolicySettings;
use App\Modules\Catalog\Models\Service;
use App\Modules\Scheduling\Enums\SessionStatus;
use App\Modules\Scheduling\Models\ClassSession;
use App\Shared\BusinessTime;
use App\Shared\Clock;
use App\View\Format;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * BK-01: what the customer sees in the schedule (all classes of a day, or one service). Read-only; the
 * booking itself re-checks everything under a row lock.
 */
final readonly class Availability
{
    public const string AVAILABLE = 'available';

    public const string FULL = 'full';

    public const string CLOSED = 'closed';

    public const string PAST = 'past';

    public function __construct(
        private Clock $clock,
        private BusinessTime $time,
        private BookingPolicySettings $settings,
    ) {}

    /**
     * @return Collection<int, Service>
     */
    public function services(): Collection
    {
        return Service::query()->where('is_active', true)->orderBy('position')->get();
    }

    /**
     * Status of every day of the month that has sessions, keyed by Y-m-d.
     *
     * @return array<string, string>
     */
    public function month(Service $service, string $month): array
    {
        $first = CarbonImmutable::parse($month.'-01');
        $days = [];

        foreach ($this->slotsBetween($service, $first, $first->addMonth()) as $slot) {
            $days[$slot['date']] = $this->better($days[$slot['date']] ?? null, $slot['state']);
        }

        return $days;
    }

    /**
     * @return list<array{public_id: string, date: string, time: string, ends: string, free: int, capacity: int, instructor: string, service_id: int, service: string, duration: int, credits: string, state: string, mine: bool, waiting: int, my_position: ?int, waitlist_open: bool}>
     */
    public function day(?Service $service, string $date, ?int $userId = null): array
    {
        $from = CarbonImmutable::parse($date);

        return $this->slotsBetween($service, $from, $from->addDay(), $userId);
    }

    /**
     * The week strip of the schedule: the best state of each day from $from for $days days,
     * for one service or all of them. Days without classes are left out.
     *
     * @return array<string, string>
     */
    public function strip(?Service $service, string $from, int $days): array
    {
        $first = CarbonImmutable::parse($from);
        $states = [];

        foreach ($this->slotsBetween($service, $first, $first->addDays($days)) as $slot) {
            $states[$slot['date']] = $this->better($states[$slot['date']] ?? null, $slot['state']);
        }

        return $states;
    }

    /**
     * @return list<array{public_id: string, date: string, time: string, ends: string, free: int, capacity: int, instructor: string, service_id: int, service: string, duration: int, credits: string, state: string, mine: bool, waiting: int, my_position: ?int, waitlist_open: bool}>
     */
    private function slotsBetween(?Service $service, CarbonImmutable $fromDate, CarbonImmutable $toDate, ?int $userId = null): array
    {
        $sessions = ClassSession::query()
            ->with(['instructor', 'service'])
            ->when($service instanceof Service, fn ($q) => $q->where('service_id', $service?->id))
            ->whereHas('service', fn ($q) => $q->where('is_active', true))
            ->where('starts_at', '>=', $this->time->toUtc($fromDate->format('Y-m-d'), '00:00'))
            ->where('starts_at', '<', $this->time->toUtc($toDate->format('Y-m-d'), '00:00'))
            ->orderBy('starts_at')
            ->get();

        $ids = array_map(intval(...), $sessions->modelKeys());
        $taken = $this->takenSeats($ids);
        $mine = $userId === null ? [] : $this->bookedBy($userId, $ids);
        $queues = $this->queues($ids, $userId);
        $policies = [];
        $policy = function (ClassSession $s) use (&$policies): EffectivePolicy {
            return $policies[$s->service_id] ??= EffectivePolicy::for($s->service, $this->settings);
        };

        return array_values($sessions->map(fn (ClassSession $s): array => [
            'public_id' => $s->public_id,
            'date' => $this->time->toLocal($s->starts_at)->format('Y-m-d'),
            'time' => $this->time->toLocal($s->starts_at)->format('H:i'),
            'ends' => $this->time->toLocal($s->ends_at)->format('H:i'),
            'free' => max(0, $s->capacity - ($taken[$s->id] ?? 0)),
            'capacity' => $s->capacity,
            'instructor' => $s->instructor->fullName(),
            'service_id' => $s->service_id,
            'service' => $s->service->name,
            'duration' => $s->service->duration_minutes,
            'credits' => Format::credits($s->service->credit_cost),
            'state' => $this->state($s, $taken[$s->id] ?? 0, $policy($s)),
            'mine' => in_array($s->id, $mine, true),
            'waiting' => $queues[$s->id]['size'] ?? 0,
            'my_position' => $queues[$s->id]['mine'] ?? null,
            'waitlist_open' => $policy($s)->waitlistEnabled
                && ($queues[$s->id]['size'] ?? 0) < $policy($s)->waitlistMaxSize
                && $this->clock->now()->lt($s->starts_at->subMinutes($this->settings->waitlist_cutoff_minutes)),
        ])->all());
    }

    private function state(ClassSession $session, int $taken, EffectivePolicy $policy): string
    {
        $now = $this->clock->now();

        return match (true) {
            $session->starts_at->lte($now) => self::PAST,
            $session->status === SessionStatus::Cancelled,
            $now->lt($session->starts_at->subDays($policy->opensDaysAhead)),
            $now->gte($session->starts_at->subMinutes($policy->closesMinutesBefore)) => self::CLOSED,
            $taken >= $session->capacity => self::FULL,
            default => self::AVAILABLE,
        };
    }

    /**
     * A day shows the best state among its sessions.
     */
    private function better(?string $current, string $candidate): string
    {
        $rank = [self::AVAILABLE => 4, self::FULL => 3, self::CLOSED => 2, self::PAST => 1];

        return $current === null || $rank[$candidate] > $rank[$current] ? $candidate : $current;
    }

    /**
     * @param  array<int, int>  $sessionIds
     * @return array<int, int>
     */
    private function takenSeats(array $sessionIds): array
    {
        $taken = Booking::query()->active()->whereIn('class_session_id', $sessionIds)
            ->selectRaw('class_session_id, count(*) as taken')->groupBy('class_session_id')
            ->toBase()->pluck('taken', 'class_session_id')->map(fn (mixed $n): int => (int) $n)->all();

        foreach ($sessionIds as $id) {
            $taken[$id] = ($taken[$id] ?? 0) + SeatCounter::heldByOffers($id);
        }

        return $taken;
    }

    /**
     * Queue size per session and the customer's 1-based place in it.
     *
     * @param  array<int, int>  $sessionIds
     * @return array<int, array{size: int, mine: ?int}>
     */
    private function queues(array $sessionIds, ?int $userId): array
    {
        $queues = [];

        foreach (WaitlistEntry::query()->live()->whereIn('class_session_id', $sessionIds)->orderBy('id')->get(['class_session_id', 'user_id']) as $entry) {
            $queue = $queues[$entry->class_session_id] ?? ['size' => 0, 'mine' => null];
            $queue['size']++;
            $queue['mine'] ??= $entry->user_id === $userId ? $queue['size'] : null;
            $queues[$entry->class_session_id] = $queue;
        }

        return $queues;
    }

    /**
     * @param  array<int, int>  $sessionIds
     * @return array<int, int>
     */
    private function bookedBy(int $userId, array $sessionIds): array
    {
        return Booking::query()->where('user_id', $userId)->whereIn('status', BookingStatus::active())
            ->whereIn('class_session_id', $sessionIds)->pluck('class_session_id')->map(fn (mixed $id): int => (int) $id)->values()->all();
    }
}
