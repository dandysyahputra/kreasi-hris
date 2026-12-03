<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('leave_types')
            ->where('code', 'ANNUAL_LEAVE')
            ->whereNull('quota_limit')
            ->whereNotNull('quota_period')
            ->update([
                'quota_period' => null,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        // Keep the correction; restoring an orphan quota period would reinstate the submission failure.
    }
};
