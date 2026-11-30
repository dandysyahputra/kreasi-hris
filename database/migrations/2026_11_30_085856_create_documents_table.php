<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('uploaded_by_user_id');
            $table->string('disk', 32)->default('private');
            $table->string('path', 512);
            $table->string('original_name');
            $table->string('mime_type', 128);
            $table->unsignedInteger('size');
            $table->timestamps();

            $table->index('uploaded_by_user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
