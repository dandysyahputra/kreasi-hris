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
            $table->boolean('requires_backup')->default(false)->after('is_active');
        });

        Schema::table('leave_requests', function (Blueprint $table): void {
            $table->unsignedBigInteger('backup_employee_id')->nullable()->after('attachment_document_id');
            $table->string('backup_status', 32)->nullable()->after('backup_employee_id');
            $table->timestamp('backup_responded_at')->nullable()->after('backup_status');
            $table->boolean('backup_is_approver')->default(false)->after('backup_responded_at');
            $table->text('handover_note')->nullable()->after('backup_is_approver');
            $table->timestamp('backup_reminded_at')->nullable()->after('handover_note');

            $table->index('backup_employee_id');
            $table->index('backup_status');
        });
    }

    public function down(): void
    {
        Schema::table('leave_requests', function (Blueprint $table): void {
            $table->dropIndex(['backup_employee_id']);
            $table->dropIndex(['backup_status']);
            $table->dropColumn([
                'backup_employee_id',
                'backup_status',
                'backup_responded_at',
                'backup_is_approver',
                'handover_note',
                'backup_reminded_at',
            ]);
        });

        Schema::table('leave_types', function (Blueprint $table): void {
            $table->dropColumn('requires_backup');
        });
    }
};
