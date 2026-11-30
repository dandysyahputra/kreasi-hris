<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_balance_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained('leave_types')->restrictOnDelete();
            $table->string('entry_type', 32);
            $table->decimal('amount_days', 8, 2);
            $table->date('effective_date');
            $table->string('reference_type', 64)->nullable();
            $table->string('reference_id', 64)->nullable();
            $table->text('reason')->nullable();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['employee_id', 'leave_type_id']);
            $table->index(['entry_type', 'effective_date']);
            $table->unique(['employee_id', 'leave_type_id', 'entry_type', 'reference_type', 'reference_id'], 'leave_balance_entries_idempotency_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_balance_entries');
    }
};
