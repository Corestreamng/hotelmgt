<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('group_blocks', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('block_code', 32)->unique();
            $table->string('name', 160);
            $table->string('organization_name', 160);
            $table->string('contact_email');
            $table->string('contact_phone', 40)->nullable();
            $table->foreignId('room_type_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('rooms_allocated');
            $table->unsignedSmallInteger('rooms_picked_up')->default(0);
            $table->decimal('agreed_nightly_rate', 12, 2);
            $table->date('check_in_date');
            $table->date('check_out_date');
            $table->date('cutoff_date');
            $table->enum('billing_instruction', ['master_all', 'master_room_only', 'individual_pay'])->default('master_room_only');
            $table->enum('status', ['tentative', 'definite', 'released', 'completed'])->default('definite');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('guests', function (Blueprint $table) {
            $table->json('allergies')->nullable()->after('preferences');
            $table->date('anniversary_date')->nullable()->after('date_of_birth');
            $table->boolean('incognito')->default(false)->after('is_vip');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->foreignId('group_block_id')->nullable()->after('rate_plan_id')->constrained('group_blocks')->nullOnDelete();
            $table->string('wakeup_call_at', 20)->nullable()->after('arrival_time');
        });

        Schema::create('concierge_services', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('ticket_number', 32)->unique();
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('guest_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('service_type', ['airport_transfer', 'chauffeur_charter', 'luggage_storage', 'valet_parking', 'butler_request', 'external_reservation']);
            $table->string('flight_number', 30)->nullable();
            $table->string('vehicle_assigned', 100)->nullable();
            $table->string('driver_name', 100)->nullable();
            $table->unsignedSmallInteger('luggage_count')->default(0);
            $table->string('tag_numbers', 120)->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->string('pickup_location', 160)->nullable();
            $table->string('dropoff_location', 160)->nullable();
            $table->enum('status', ['scheduled', 'dispatched', 'in_progress', 'stored', 'completed', 'cancelled'])->default('scheduled');
            $table->decimal('fee_amount', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('lost_and_found_items', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('item_code', 32)->unique();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('guest_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description', 200);
            $table->string('location_found', 140);
            $table->foreignId('found_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('found_at')->useCurrent();
            $table->string('storage_location', 120)->default('Executive Housekeeping Vault B2');
            $table->enum('status', ['logged', 'claimed', 'dispatched', 'disposed'])->default('logged');
            $table->string('claimed_by_name', 140)->nullable();
            $table->timestamp('claimed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('engineering_assets', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('asset_code', 32)->unique();
            $table->string('name', 140);
            $table->enum('category', ['hvac', 'elevator', 'power_gen', 'water_plant', 'pool_spa', 'life_safety', 'kitchen_equipment', 'it_network']);
            $table->string('location', 140);
            $table->string('manufacturer', 120)->nullable();
            $table->string('serial_number', 100)->nullable();
            $table->enum('status', ['operational', 'attention_required', 'under_maintenance', 'offline'])->default('operational');
            $table->date('last_serviced_at')->nullable();
            $table->date('next_service_due_at')->nullable();
            $table->string('reading_metric', 140)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('services_bookings', function (Blueprint $table) {
            $table->string('setup_style', 80)->nullable()->after('participants');
            $table->string('av_requirements', 200)->nullable()->after('setup_style');
            $table->string('catering_menu', 200)->nullable()->after('av_requirements');
            $table->text('beo_notes')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('services_bookings', function (Blueprint $table) {
            $table->dropColumn(['setup_style', 'av_requirements', 'catering_menu', 'beo_notes']);
        });
        Schema::dropIfExists('engineering_assets');
        Schema::dropIfExists('lost_and_found_items');
        Schema::dropIfExists('concierge_services');
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('group_block_id');
            $table->dropColumn('wakeup_call_at');
        });
        Schema::table('guests', function (Blueprint $table) {
            $table->dropColumn(['allergies', 'anniversary_date', 'incognito']);
        });
        Schema::dropIfExists('group_blocks');
    }
};
