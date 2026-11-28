<?php

declare(strict_types=1);

namespace App\Modules\Booking\Filament\Pages;

use App\Modules\Booking\Actions\CheckInBooking;
use App\Modules\Booking\Exceptions\BookingRejected;
use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Support\CheckinCard;
use App\Modules\Booking\Support\CheckinLookup;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\CheckinCode;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Livewire\Attributes\Locked;

/**
 * CI-02: the door tablet scans the customer's card (camera or a handheld scanner typing
 * into the field) and shows today's booking, balances and warnings.
 */
final class CheckIn extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-qr-code';

    protected static ?int $navigationSort = -20;

    protected static string $view = 'filament.booking.check-in';

    public string $code = '';

    #[Locked]
    public ?int $customerId = null;

    public ?string $error = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('page_CheckIn') ?? false;
    }

    public static function getNavigationLabel(): string
    {
        return __('booking.checkin.title');
    }

    public function getTitle(): string
    {
        return __('booking.checkin.title');
    }

    public function scan(?string $code = null): void
    {
        $customer = CheckinCode::resolve($code ?? $this->code);
        $this->code = '';
        $this->customerId = $customer?->id;
        $this->error = $customer instanceof User ? null : (string) __('booking.checkin.unknown_card');
    }

    public function checkIn(int $bookingId, CheckInBooking $checkIn): void
    {
        $booking = Booking::query()->whereKey($bookingId)->where('user_id', $this->customerId)->firstOrFail();

        try {
            $checkIn->handle($booking, auth()->id() === null ? null : (int) auth()->id());
            Notification::make()->success()->title(__('booking.checkin.done'))->send();
        } catch (BookingRejected $e) {
            Notification::make()->danger()->title($e->translated())->send();
        }
    }

    public function clear(): void
    {
        $this->reset(['code', 'customerId', 'error']);
    }

    public function card(): ?CheckinCard
    {
        $customer = $this->customerId === null ? null : User::query()->find($this->customerId);

        return $customer === null ? null : app(CheckinLookup::class)->for($customer);
    }
}
