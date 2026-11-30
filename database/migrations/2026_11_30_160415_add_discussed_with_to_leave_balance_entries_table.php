<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leave_balance_entries', function (Blueprint $table): void {
            $table->string('discussed_with')->nullable()->after('reason');
        });
    }

    public function down(): void
    {
        Schema::table('leave_balance_entries', function (Blueprint $table): void {
            $table->dropColumn('discussed_with');
        });
    }
};
