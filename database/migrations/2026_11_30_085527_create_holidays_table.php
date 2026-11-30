<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('holidays', function (Blueprint $table): void {
            $table->id();
            $table->string('external_id', 64)->nullable()->unique();
            $table->date('date');
            $table->string('name');
            $table->string('type', 32)->default('nasional');
            $table->text('description')->nullable();
            $table->string('source', 255)->nullable();
            $table->unsignedSmallInteger('year');
            $table->boolean('is_joint_leave')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['date', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('holidays');
    }
};
