<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE notifications MODIFY channel ENUM('in_app', 'email', 'sms', 'whatsapp') NOT NULL DEFAULT 'in_app'");
        }

        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('code', 32)->unique();
            $table->string('name', 160);
            $table->string('city', 80);
            $table->string('country', 80)->default('Nigeria');
            $table->string('currency', 8)->default('NGN');
            $table->unsignedSmallInteger('rooms_count')->default(24);
            $table->enum('status', ['active', 'pre_opening', 'seasonal'])->default('active');
            $table->boolean('is_flagship')->default(false);
            $table->string('address', 200)->nullable();
            $table->string('phone', 40)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('rooms', function (Blueprint $table) {
            $table->foreignId('property_id')->nullable()->after('id')->constrained('properties')->nullOnDelete();
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->foreignId('property_id')->nullable()->after('id')->constrained('properties')->nullOnDelete();
        });

        Schema::create('waitlist_entries', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('room_type_id')->constrained()->cascadeOnDelete();
            $table->string('guest_name', 140);
            $table->string('guest_email', 160);
            $table->string('guest_phone', 40)->nullable();
            $table->date('check_in_date');
            $table->date('check_out_date');
            $table->unsignedSmallInteger('adults')->default(2);
            $table->text('notes')->nullable();
            $table->enum('status', ['waiting', 'notified', 'converted', 'cancelled'])->default('waiting');
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('competitor_rates', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('competitor_name', 140);
            $table->string('room_category_label', 120);
            $table->date('observed_date');
            $table->decimal('our_rate', 12, 2);
            $table->decimal('competitor_rate', 12, 2);
            $table->string('source', 80)->default('OTA Rate Shopper');
            $table->string('notes', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('department_budgets', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('department', 80);
            $table->enum('source_type_group', ['room', 'fnb', 'spa']);
            $table->string('period_month', 7);
            $table->decimal('budgeted_revenue', 14, 2);
            $table->decimal('budgeted_expense', 14, 2);
            $table->timestamps();
        });

        Schema::create('energy_readings', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('property_id')->nullable()->constrained('properties')->nullOnDelete();
            $table->date('reading_date');
            $table->decimal('solar_kwh', 10, 2)->default(0);
            $table->decimal('grid_kwh', 10, 2)->default(0);
            $table->unsignedInteger('water_liters')->default(0);
            $table->unsignedInteger('recycled_water_liters')->default(0);
            $table->unsignedSmallInteger('eco_suites_count')->default(0);
            $table->decimal('carbon_offset_kg', 10, 2)->default(0);
            $table->string('notes', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('energy_readings');
        Schema::dropIfExists('department_budgets');
        Schema::dropIfExists('competitor_rates');
        Schema::dropIfExists('waitlist_entries');
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('property_id');
        });
        Schema::table('rooms', function (Blueprint $table) {
            $table->dropConstrainedForeignId('property_id');
        });
        Schema::dropIfExists('properties');
    }
};
