<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->unique()->constrained()->cascadeOnDelete();

            $table->string('timezone')->default('Africa/Cairo');
            $table->string('locale', 8)->default('ar');
            $table->string('currency', 8)->default('EGP');
            $table->unsignedTinyInteger('currency_decimal_places')->default(2);

            $table->boolean('tax_enabled')->default(true);
            $table->decimal('tax_rate', 5, 2)->default(14.00);
            $table->boolean('tax_inclusive')->default(false);
            $table->decimal('default_shipping_fee', 12, 2)->default(0);

            $table->boolean('auto_create_contact')->default(true);
            $table->boolean('auto_create_lead')->default(true);
            $table->unsignedBigInteger('default_pipeline_id')->nullable();
            $table->boolean('business_hours_enabled')->default(false);
            $table->json('business_hours')->nullable();
            $table->text('outside_hours_auto_reply')->nullable();

            $table->unsignedTinyInteger('messaging_window_warning_hours')->default(2);

            $table->boolean('allow_negative_stock')->default(false);
            $table->string('order_number_prefix')->default('ORD-');

            $table->string('company_display_name')->nullable();
            $table->string('logo_path')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_settings');
    }
};
