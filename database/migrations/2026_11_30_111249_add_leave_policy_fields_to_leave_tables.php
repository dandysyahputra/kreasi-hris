<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leave_types', function (Blueprint $table): void {
            $table->unsignedSmallInteger('min_tenure_months')->nullable()->after('quota_period');
            $table->boolean('requires_arrival_time')->default(false)->after('min_tenure_months');
            $table->time('latest_arrival_time')->nullable()->after('requires_arrival_time');
        });

        Schema::table('leave_requests', function (Blueprint $table): void {
            $table->time('arrival_time')->nullable()->after('end_date');
        });
    }

    public function down(): void
    {
        Schema::table('leave_requests', function (Blueprint $table): void {
            $table->dropColumn('arrival_time');
        });

        Schema::table('leave_types', function (Blueprint $table): void {
            $table->dropColumn(['min_tenure_months', 'requires_arrival_time', 'latest_arrival_time']);
        });
    }
};
