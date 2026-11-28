<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * CI-02: the door check-in opens this many minutes before a class starts.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('booking_policy.checkin_opens_minutes_before', 60);
    }
};
