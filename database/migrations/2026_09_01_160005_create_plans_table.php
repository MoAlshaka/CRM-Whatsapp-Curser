<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->decimal('price_monthly', 12, 2)->default(0);
            $table->decimal('price_yearly', 12, 2)->default(0);
            $table->string('currency', 8)->default('EGP');

            $table->unsignedInteger('users_limit')->default(5);
            $table->unsignedInteger('contacts_limit')->default(1000);
            $table->unsignedInteger('messages_limit')->default(5000);
            $table->unsignedInteger('channels_limit')->default(1);
            $table->unsignedInteger('storage_limit_mb')->default(512);
            $table->unsignedInteger('automation_limit')->default(10);
            $table->unsignedInteger('quick_replies_limit')->default(50);

            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
