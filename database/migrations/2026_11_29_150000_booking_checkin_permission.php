<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * CI-02: the door check-in page. Admin only for now; reception gets it later (ADR 0002).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('permissions')->insert(['name' => 'page_CheckIn', 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()]);
        app()['cache']->forget(config('permission.cache.key'));
    }

    public function down(): void
    {
        DB::table('permissions')->where('name', 'page_CheckIn')->delete();
        app()['cache']->forget(config('permission.cache.key'));
    }
};
