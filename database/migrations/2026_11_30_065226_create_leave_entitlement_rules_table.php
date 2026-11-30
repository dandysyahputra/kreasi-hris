<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_entitlement_rules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('leave_type_id')->constrained('leave_types')->cascadeOnDelete();
            $table->unsignedSmallInteger('min_tenure_months');
            $table->unsignedSmallInteger('max_tenure_months')->nullable();
            $table->decimal('entitlement_days', 8, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['leave_type_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_entitlement_rules');
    }
};
