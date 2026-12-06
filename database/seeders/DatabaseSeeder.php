<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Booking\Actions\BookSession;
use App\Modules\Booking\Actions\SaveSeason;
use App\Modules\Booking\Data\BookingRequest;
use App\Modules\Booking\Enums\BookingSource;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Exceptions\BookingRejected;
use App\Modules\Booking\Models\Booking;
use App\Modules\Catalog\Models\Service;
use App\Modules\Catalog\Models\ServiceCategory;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Actions\SavePackage;
use App\Modules\Membership\Actions\SellPackage;
use App\Modules\Membership\Contracts\CreditLedger;
use App\Modules\Membership\Data\PackageData;
use App\Modules\Membership\Data\SaleData;
use App\Modules\Membership\Models\Membership;
use App\Modules\Scheduling\Actions\GenerateSessions;
use App\Modules\Scheduling\Enums\Weekday;
use App\Modules\Scheduling\Models\ClassSession;
use App\Modules\Scheduling\Models\Schedule;
use App\Shared\Credits;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Demo data for local and staging (spec section 10.4): 3 services, a weekly schedule and
 * 20 customers. Never run in production.
 */
final class DatabaseSeeder extends Seeder
{
    public function run(GenerateSessions $generateSessions): void
    {
        User::factory()->admin()->create([
            'first_name' => 'Διαχειριστής', 'last_name' => 'Demo', 'email' => 'admin@booking.test', 'phone' => null,
        ]);
        $instructorIds = [
            User::factory()->instructor()->create(['first_name' => 'Εκπαιδευτής', 'last_name' => 'Demo', 'email' => 'instructor@booking.test'])->id,
            User::factory()->instructor()->create()->id,
        ];
        User::factory()->customer()->create(['first_name' => 'Πελάτης', 'last_name' => 'Demo', 'email' => 'customer@booking.test']);
        User::factory()->customer()->count(19)->create();

        $category = ServiceCategory::factory()->create();
        $services = [
            $this->service($category, 'Group Training', 1, 60, 5, '1', 1500),
            $this->service($category, 'Mobility', 2, 45, 6, '0.5', null),
            $this->service($category, 'Pilates Reformer', 3, 50, 4, '1', 2000),
        ];

        $slots = [
            [Weekday::Monday, '09:00', 0], [Weekday::Monday, '18:30', 0], [Weekday::Tuesday, '19:00', 1],
            [Weekday::Wednesday, '09:00', 0], [Weekday::Wednesday, '18:30', 2], [Weekday::Thursday, '19:00', 1],
            [Weekday::Friday, '18:30', 0], [Weekday::Saturday, '10:00', 2],
        ];

        foreach ($slots as $i => [$day, $time, $serviceIndex]) {
            $service = $services[$serviceIndex];
            Schedule::query()->create([
                'service_id' => $service->id, 'instructor_id' => $instructorIds[$i % 2], 'weekday' => $day,
                'start_time' => $time, 'capacity' => $service->default_capacity, 'valid_from' => now()->toDateString(),
            ]);
        }

        $generateSessions->handle();

        $this->packagesAndSales(array_map(fn (Service $s): int => $s->id, $services));

        $this->pastClassesOfDemoCustomer($services);

        // A season running now, so fixed seats can be tried (FS-01).
        app(SaveSeason::class)->handle('Demo', now()->startOfMonth()->toDateString(), now()->addMonths(4)->endOfMonth()->toDateString());
    }

    /**
     * @param  list<int>  $serviceIds
     */
    private function packagesAndSales(array $serviceIds): void
    {
        $save = app(SavePackage::class);
        $ten = $save->handle(null, new PackageData(['el' => '10 μαθήματα', 'en' => '10 classes'], Credits::of(10), 90, 15000, 24, true, true, $serviceIds));
        $save->handle(null, new PackageData(['el' => '4 μαθήματα', 'en' => '4 classes'], Credits::of(4), 30, 7000, 24, true, true, $serviceIds));

        $sell = app(SellPackage::class);
        $customers = User::role('customer')->orderBy('id')->limit(10)->pluck('id');

        foreach ($customers as $customerId) {
            $sell->handle(new SaleData($customerId, $ten->id, now()->toDateString(), PaymentMethod::Cash));
        }

        $this->bookings($customers->all());
    }

    /**
     * A few bookings in the coming days so the calendar shows taken seats.
     *
     * @param  array<int, int>  $customerIds
     */
    private function bookings(array $customerIds): void
    {
        $book = app(BookSession::class);
        $sessions = ClassSession::query()->where('starts_at', '>', now()->addHours(4))->orderBy('starts_at')->limit(6)->get();

        foreach ($sessions as $i => $session) {
            foreach (array_slice($customerIds, $i, 3) as $customerId) {
                try {
                    $book->handle(new BookingRequest(user_id: $customerId, session_id: $session->id));
                } catch (BookingRejected) {
                    // daily limit or full: fine for demo data
                }
            }
        }
    }

    /**
     * Three weeks of attended classes for customer@booking.test, so the home screen shows
     * progress (classes this month, weeks in a row, favourite class). Charged through the
     * ledger like real bookings, so the balance stays consistent.
     *
     * @param  list<Service>  $services
     */
    private function pastClassesOfDemoCustomer(array $services): void
    {
        $customer = User::query()->where('email', 'customer@booking.test')->firstOrFail();
        $membership = Membership::query()->where('user_id', $customer->id)->firstOrFail();
        $instructor = User::query()->where('email', 'instructor@booking.test')->firstOrFail();
        $ledger = app(CreditLedger::class);

        foreach ([3, 10, 12, 17] as $i => $daysAgo) {
            $service = $services[$i % 2 === 0 ? 2 : 0];
            $start = now()->subDays($daysAgo)->setTime(16, 30);
            $session = ClassSession::query()->create([
                'service_id' => $service->id, 'instructor_id' => $instructor->id, 'starts_at' => $start,
                'ends_at' => $start->copy()->addMinutes($service->duration_minutes), 'capacity' => $service->default_capacity,
                'status' => 'scheduled',
            ]);
            DB::transaction(function () use ($customer, $session, $membership, $service, $ledger): void {
                $booking = Booking::query()->create([
                    'user_id' => $customer->id, 'class_session_id' => $session->id, 'membership_id' => $membership->id,
                    'status' => BookingStatus::Attended, 'credits_charged' => $service->credit_cost, 'source' => BookingSource::Customer,
                ]);
                $ledger->debit($membership->id, $service->credit_cost, $booking->id);
            });
        }
    }

    private function service(ServiceCategory $category, string $name, int $position, int $minutes, int $seats, string $credits, ?int $priceCents): Service
    {
        return Service::factory()->create([
            'category_id' => $category->id, 'name' => ['el' => $name, 'en' => $name], 'position' => $position,
            'duration_minutes' => $minutes, 'default_capacity' => $seats, 'credit_cost' => Credits::of($credits),
            'drop_in_price_cents' => $priceCents,
        ]);
    }
}
