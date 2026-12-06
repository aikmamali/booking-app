<?php

declare(strict_types=1);

namespace App\Modules\Booking\Livewire;

use App\Modules\Booking\Actions\BookSession;
use App\Modules\Booking\Actions\JoinWaitlist;
use App\Modules\Booking\Actions\LeaveWaitlist;
use App\Modules\Booking\Data\BookingRequest;
use App\Modules\Booking\Exceptions\BookingRejected;
use App\Modules\Booking\Models\WaitlistEntry;
use App\Modules\Booking\Settings\BookingPolicySettings;
use App\Modules\Booking\Support\Availability;
use App\Modules\Booking\Support\EffectivePolicy;
use App\Modules\Catalog\Models\Service;
use App\Modules\Membership\Contracts\MembershipSelector;
use App\Modules\Scheduling\Models\ClassSession;
use App\Shared\BusinessTime;
use App\View\Format;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * BK-01 / BK-02: the schedule. A strip of days, every class of the chosen day (optionally
 * one service), and a confirmation sheet: three taps from the schedule to a booking.
 */
#[Layout('components.layouts.app')]
final class BookClass extends Component
{
    #[Url(as: 'service')]
    public ?int $serviceId = null;

    #[Url]
    public ?string $date = null;

    public ?string $sessionId = null;

    public bool $remind = true;

    public ?string $error = null;

    public function mount(BusinessTime $time): void
    {
        $this->date ??= $time->today();
    }

    /**
     * Filters the schedule by service; null shows every class.
     */
    public function chooseService(?int $serviceId): void
    {
        $this->serviceId = $serviceId;
        $this->reset(['sessionId', 'error']);
    }

    public function chooseDate(string $date): void
    {
        $this->date = $date;
        $this->reset(['sessionId', 'error']);
    }

    public function chooseSession(string $publicId): void
    {
        $this->sessionId = $publicId;
        $this->error = null;
    }

    public function back(): void
    {
        $this->reset(['sessionId', 'error']);
    }

    public function joinWaitlist(string $publicId, JoinWaitlist $join): void
    {
        $session = ClassSession::query()->where('public_id', $publicId)->first();

        try {
            $join->handle((int) auth()->id(), (int) $session?->id);
        } catch (BookingRejected $e) {
            $this->error = $e->translated();

            return;
        }

        $this->error = null;
        session()->flash('status', __('booking.waitlist.joined'));
    }

    public function leaveWaitlist(string $publicId, LeaveWaitlist $leave): void
    {
        $entry = WaitlistEntry::query()->live()->where('user_id', auth()->id())
            ->whereHas('session', fn ($q) => $q->where('public_id', $publicId))->first();

        if ($entry !== null) {
            $leave->handle($entry);
            session()->flash('status', __('booking.waitlist.left'));
        }
    }

    public function confirm(BookSession $book): void
    {
        $session = $this->selectedSession();
        $key = 'book|'.auth()->id();

        if (! $session instanceof ClassSession || RateLimiter::tooManyAttempts($key, 10)) {
            $this->error = __('booking.session_closed');

            return;
        }

        RateLimiter::hit($key, 60);

        try {
            $booking = $book->handle(new BookingRequest(user_id: (int) auth()->id(), session_id: $session->id, remind: $this->remind));
        } catch (BookingRejected $e) {
            $this->error = $e->translated();

            return;
        }

        session()->flash('status', __('booking.notices.booked'));
        $this->redirectRoute('app.bookings.show', $booking->public_id);
    }

    public function render(Availability $availability, BusinessTime $time, BookingPolicySettings $settings): View
    {
        $service = $this->serviceId === null ? null : Service::query()->where('is_active', true)->find($this->serviceId);
        $today = $time->today();
        $days = max(7, $settings->booking_opens_days_ahead + 1);

        return view('livewire.booking.book-class', [
            'services' => $availability->services(),
            'service' => $service,
            'strip' => $this->strip($today, $days),
            'days' => $availability->strip($service, $today, $days),
            'slots' => $availability->day($service, (string) $this->date, (int) auth()->id()),
            'today' => $today,
            'summary' => $this->summary($time),
        ])->title(__('booking.book.title'));
    }

    /**
     * @return list<CarbonImmutable>
     */
    private function strip(string $today, int $days): array
    {
        $first = CarbonImmutable::parse($today);

        return array_map(fn (int $i): CarbonImmutable => $first->addDays($i), range(0, $days - 1));
    }

    /**
     * @return array{session: ClassSession, when: CarbonImmutable, cost: string, payable: bool, rejection: ?string, deadline: CarbonImmutable}|null
     */
    private function summary(BusinessTime $time): ?array
    {
        $session = $this->selectedSession();

        if (! $session instanceof ClassSession) {
            return null;
        }

        $service = $session->service;
        $choice = app(MembershipSelector::class)->choose((int) auth()->id(), $service->id, $service->credit_cost, $time->localDate($session->starts_at)->format('Y-m-d'));
        $policy = EffectivePolicy::for($service, app(BookingPolicySettings::class));

        return [
            'session' => $session,
            'when' => $time->toLocal($session->starts_at),
            'cost' => Format::credits($service->credit_cost),
            'payable' => $choice->isFound(),
            'rejection' => $choice->rejection,
            'deadline' => $time->toLocal($session->starts_at->subMinutes($policy->cancellationCutoffMinutes)),
        ];
    }

    private function selectedSession(): ?ClassSession
    {
        return $this->sessionId === null ? null : ClassSession::query()
            ->with(['service', 'instructor'])
            ->where('public_id', $this->sessionId)
            ->whereHas('service', fn ($q) => $q->where('is_active', true))
            ->first();
    }
}
