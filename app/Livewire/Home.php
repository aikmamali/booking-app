<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Modules\Booking\Contracts\BookingSummaries;
use App\Modules\Communication\Contracts\Announcements;
use App\Modules\Membership\Contracts\MembershipSummaries;
use App\Modules\Membership\Contracts\MembershipSummary;
use App\Shared\BusinessTime;
use App\Shared\Clock;
use App\Shared\Credits;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Landing page of the customer area (/app): credits, next classes and the way to book.
 */
#[Layout('components.layouts.app')]
final class Home extends Component
{
    public function render(BookingSummaries $bookings, Announcements $announcements, MembershipSummaries $memberships, Clock $clock, BusinessTime $time): View
    {
        $active = $memberships->activeFor((int) auth()->id(), $time->today(), app()->getLocale());

        return view('livewire.home', [
            'upcoming' => $bookings->upcomingFor((int) auth()->id(), $clock->now()),
            'announcements' => $announcements->current(),
            'credits' => array_reduce($active, fn (Credits $sum, MembershipSummary $m): Credits => $sum->add($m->balance), Credits::zero()),
            'nextExpiry' => $active === [] ? null : $active[0]->endsOn,
            'progress' => $bookings->progressFor((int) auth()->id(), $clock->now(), $time->timezone()),
        ])->title(__('app.home.title'));
    }
}
