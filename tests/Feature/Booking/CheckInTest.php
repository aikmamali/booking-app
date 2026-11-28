<?php

declare(strict_types=1);

use App\Modules\Booking\Actions\CheckInBooking;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Exceptions\BookingRejected;
use App\Modules\Booking\Filament\Pages\CheckIn;
use App\Modules\Booking\Support\CheckinLookup;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Settings\IdentitySettings;
use App\Modules\Identity\Support\CheckinCode;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Livewire;

// The class: Tuesday 23/3/2027, 18:30–19:30 Athens (16:30–17:30 UTC). Check-in opens 60' before.
beforeEach(function (): void {
    $this->travelTo('2027-03-20 08:00:00');
    $this->session = bookableSession();
    $this->customer = customerFor($this->session);
    $this->customer->forceFill(['terms_accepted_version' => app(IdentitySettings::class)->terms_version])->save();
    $this->booking = book($this->customer, $this->session);
    $this->admin = User::factory()->admin()->create();
});

it('checks in from 60 minutes before the start until the end', function (string $now, bool $allowed): void {
    $this->travelTo($now);

    if (! $allowed) {
        expect(fn () => app(CheckInBooking::class)->handle($this->booking, $this->admin->id))
            ->toThrow(BookingRejected::class, 'booking.checkin.outside_window');

        return;
    }

    $booking = app(CheckInBooking::class)->handle($this->booking, $this->admin->id);
    expect($booking->status)->toBe(BookingStatus::Attended)
        ->and($booking->checked_in_at)->not->toBeNull();
})->with([
    '61 minutes before' => ['2027-03-23 15:29:00', false],
    '60 minutes before' => ['2027-03-23 15:30:00', true],
    'during the class' => ['2027-03-23 17:00:00', true],
    'at the end' => ['2027-03-23 17:30:00', false],
]);

it('refuses bookings that are not confirmed', function (): void {
    $this->travelTo('2027-03-23 16:00:00');
    app(CheckInBooking::class)->handle($this->booking, $this->admin->id);

    app(CheckInBooking::class)->handle($this->booking->refresh(), $this->admin->id);
})->throws(BookingRejected::class, 'booking.checkin.not_confirmed');

it('finds today\'s booking, balances and warnings for a scanned card', function (): void {
    $this->travelTo('2027-03-23 16:00:00');
    $this->customer->forceFill(['terms_accepted_version' => 'old'])->save();

    $card = app(CheckinLookup::class)->for($this->customer);

    expect($card->current?->id)->toBe($this->booking->id)
        ->and($card->today)->toHaveCount(1)
        ->and($card->memberships)->toHaveCount(1)
        ->and($card->memberships[0]->balance->toDecimal())->toBe('9.00')
        ->and($card->warnings)->toContain(__('booking.checkin.warnings.terms'));
});

it('warns when there is no membership', function (): void {
    $stranger = User::factory()->customer()->create(['terms_accepted_version' => app(IdentitySettings::class)->terms_version]);

    expect(app(CheckinLookup::class)->for($stranger)->warnings)->toBe([__('booking.checkin.warnings.no_membership')]);
});

describe('door screen', function (): void {
    beforeEach(fn () => $this->actingAs($this->admin));

    it('scans a card and checks the customer in', function (): void {
        $this->travelTo('2027-03-23 16:00:00');

        Livewire::test(CheckIn::class)
            ->call('scan', CheckinCode::for($this->customer))
            ->assertSet('customerId', $this->customer->id)
            ->assertSee($this->customer->fullName())
            ->call('checkIn', $this->booking->id)
            ->assertNotified(__('booking.checkin.done'));

        expect($this->booking->refresh()->status)->toBe(BookingStatus::Attended);
    });

    it('accepts a typed code and rejects forged ones', function (): void {
        Livewire::test(CheckIn::class)
            ->set('code', CheckinCode::for($this->customer).'x')
            ->call('scan')
            ->assertSet('customerId', null)
            ->assertSee(__('booking.checkin.unknown_card'));
    });

    it('cannot check in someone else\'s booking', function (): void {
        $other = customerFor($this->session);
        $otherBooking = book($other, $this->session);

        $page = Livewire::test(CheckIn::class)->call('scan', CheckinCode::for($this->customer));

        expect(fn () => $page->call('checkIn', $otherBooking->id))->toThrow(ModelNotFoundException::class)
            ->and($otherBooking->refresh()->status)->toBe(BookingStatus::Confirmed);
    });

    it('is for admins only', function (): void {
        $this->actingAs(User::factory()->instructor()->create())->get('/admin/check-in')->assertForbidden();
        $this->actingAs($this->admin)->get('/admin/check-in')->assertOk()->assertHeader('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()');
    });
});
