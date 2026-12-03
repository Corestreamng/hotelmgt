<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guests', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('email')->index();
            $table->string('phone', 40)->nullable()->index();
            $table->string('nationality', 80)->nullable();
            $table->string('id_type', 40)->nullable(); // passport, national_id, drivers_license
            $table->text('id_number_encrypted')->nullable();
            $table->string('id_document_path')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->text('address')->nullable();
            $table->enum('vip_tier', ['standard', 'silver', 'gold', 'platinum'])->default('standard');
            $table->boolean('is_vip')->default(false);
            $table->string('corporate_account_name')->nullable();
            $table->string('corporate_tax_id', 80)->nullable();
            $table->json('preferences')->nullable();
            $table->text('notes')->nullable();
            $table->string('duplicate_group_hash', 64)->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('room_types', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('slug')->unique();
            $table->string('name', 120);
            $table->string('subtitle', 180)->nullable();
            $table->text('description');
            $table->unsignedTinyInteger('max_adults')->default(2);
            $table->unsignedTinyInteger('max_children')->default(1);
            $table->unsignedSmallInteger('size_sqm')->default(45);
            $table->string('bed_configuration', 120);
            $table->decimal('base_rate', 12, 2);
            $table->string('currency', 3)->default('NGN');
            $table->json('amenities');
            $table->json('image_keys');
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('room_type_id')->constrained()->cascadeOnDelete();
            $table->string('number', 20)->unique();
            $table->unsignedTinyInteger('floor');
            $table->string('wing', 40)->default('Main');
            $table->enum('status', ['clean', 'dirty', 'inspected', 'out_of_order'])->default('inspected');
            $table->enum('occupancy_status', ['vacant', 'occupied', 'reserved'])->default('vacant');
            $table->boolean('is_smoking')->default(false);
            $table->json('features')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('rate_plans', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('code', 40)->unique();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->enum('type', ['standard', 'seasonal', 'weekend', 'corporate', 'promo', 'length_of_stay'])->default('standard');
            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->decimal('multiplier', 5, 3)->default(1.000);
            $table->unsignedSmallInteger('min_nights')->default(1);
            $table->unsignedSmallInteger('max_nights')->nullable();
            $table->string('promo_code', 40)->nullable()->index();
            $table->date('valid_from')->nullable();
            $table->date('valid_to')->nullable();
            $table->boolean('weekend_only')->default(false);
            $table->boolean('is_refundable')->default(true);
            $table->unsignedSmallInteger('cancellation_hours')->default(48);
            $table->decimal('cancellation_fee_percent', 5, 2)->default(50);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_type_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rate_plan_id')->constrained()->cascadeOnDelete();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->decimal('price', 12, 2);
            $table->string('currency', 3)->default('NGN');
            $table->unsignedSmallInteger('min_stay')->default(1);
            $table->boolean('closed_to_arrival')->default(false);
            $table->boolean('closed_to_departure')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rates');
        Schema::dropIfExists('rate_plans');
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('room_types');
        Schema::dropIfExists('guests');
    }
};
