<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_types', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('name');
            $table->string('unit', 32);
            $table->string('day_count_mode', 32);
            $table->boolean('deducts_balance')->default(false);
            $table->string('attachment_requirement', 32)->default('none');
            $table->unsignedSmallInteger('min_notice_days')->default(0);
            $table->boolean('allows_backdating')->default(false);
            $table->unsignedSmallInteger('quota_limit')->nullable();
            $table->string('quota_period', 32)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_types');
    }
};
