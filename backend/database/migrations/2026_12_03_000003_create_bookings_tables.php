<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('reference', 32)->unique();
            $table->foreignId('guest_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rate_plan_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('source', ['direct_web', 'front_desk_walkin', 'corporate', 'booking_com', 'expedia'])->default('direct_web');
            $table->string('external_reference', 80)->nullable();
            $table->enum('status', ['pending_payment', 'confirmed', 'checked_in', 'checked_out', 'cancelled', 'no_show'])->default('pending_payment');
            $table->date('check_in_date')->index();
            $table->date('check_out_date')->index();
            $table->unsignedSmallInteger('nights');
            $table->unsignedTinyInteger('adults')->default(1);
            $table->unsignedTinyInteger('children')->default(0);
            $table->text('special_requests')->nullable();
            $table->timestamp('pre_arrival_sent_at')->nullable();
            $table->timestamp('digital_check_in_completed_at')->nullable();
            $table->string('arrival_time', 20)->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('checked_out_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->decimal('cancellation_fee', 12, 2)->default(0);
            $table->string('cancellation_reason')->nullable();
            $table->string('digital_key_code', 32)->nullable();
            $table->json('extras')->nullable();
            $table->string('promo_code', 40)->nullable();
            $table->string('currency', 3)->default('NGN');
            $table->decimal('total_room_amount', 12, 2)->default(0);
            $table->decimal('total_extras_amount', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('service_charge_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('booking_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_type_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('nightly_rate', 12, 2);
            $table->unsignedTinyInteger('guests_count')->default(1);
            $table->enum('status', ['pending', 'assigned', 'checked_in', 'checked_out', 'moved'])->default('pending');
            $table->foreignId('moved_from_room_id')->nullable()->constrained('rooms')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_rooms');
        Schema::dropIfExists('bookings');
    }
};
