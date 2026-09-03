<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('backups', function (Blueprint $table): void {
            $table->id();
            $table->string('disk')->default('local');
            $table->string('path');
            $table->string('driver', 32);
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->timestamp('completed_at');
            $table->timestamps();

            $table->index('completed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backups');
    }
};
