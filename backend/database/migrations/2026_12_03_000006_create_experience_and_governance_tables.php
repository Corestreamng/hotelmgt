<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_shifts', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('department', 60);
            $table->date('shift_date');
            $table->string('start_time', 10);
            $table->string('end_time', 10);
            $table->enum('status', ['scheduled', 'checked_in', 'completed', 'absent'])->default('scheduled');
            $table->timestamp('attendance_in_at')->nullable();
            $table->timestamp('attendance_out_at')->nullable();
            $table->text('handover_notes')->nullable();
            $table->unsignedTinyInteger('performance_score')->nullable();
            $table->string('target_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('loyalty_accounts', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('guest_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('membership_number', 32)->unique();
            $table->enum('tier', ['ivory', 'champagne', 'obsidian', 'patron'])->default('ivory');
            $table->unsignedInteger('points_balance')->default(0);
            $table->unsignedInteger('lifetime_points')->default(0);
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guest_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('overall_rating');
            $table->unsignedTinyInteger('cleanliness_rating')->default(5);
            $table->unsignedTinyInteger('service_rating')->default(5);
            $table->unsignedTinyInteger('dining_rating')->default(5);
            $table->text('comment')->nullable();
            $table->text('staff_response')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('channel', ['in_app', 'email', 'sms'])->default('in_app');
            $table->string('category', 60);
            $table->string('title', 160);
            $table->text('body');
            $table->string('action_url')->nullable();
            $table->json('data')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 40)->index();
            $table->string('auditable_type', 120)->index();
            $table->unsignedBigInteger('auditable_id')->nullable()->index();
            $table->json('before_values')->nullable();
            $table->json('after_values')->nullable();
            $table->string('reason')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->string('group', 60)->default('general');
            $table->json('value');
            $table->boolean('is_public')->default(false);
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('night_audits', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->date('audit_date')->unique();
            $table->foreignId('closed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedSmallInteger('rooms_occupied')->default(0);
            $table->decimal('occupancy_rate', 5, 2)->default(0);
            $table->decimal('adr', 12, 2)->default(0);
            $table->decimal('revpar', 12, 2)->default(0);
            $table->decimal('room_revenue', 12, 2)->default(0);
            $table->decimal('fnb_revenue', 12, 2)->default(0);
            $table->decimal('spa_revenue', 12, 2)->default(0);
            $table->decimal('gateway_settled_total', 12, 2)->default(0);
            $table->decimal('pos_settled_total', 12, 2)->default(0);
            $table->decimal('transfer_settled_total', 12, 2)->default(0);
            $table->decimal('recorded_payments_total', 12, 2)->default(0);
            $table->decimal('variance_amount', 12, 2)->default(0);
            $table->enum('status', ['balanced', 'variance_flagged'])->default('balanced');
            $table->json('summary')->nullable();
            $table->timestamp('closed_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('concierge_messages', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('sender_role', ['guest', 'staff']);
            $table->text('body');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('concierge_messages');
        Schema::dropIfExists('night_audits');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('loyalty_accounts');
        Schema::dropIfExists('staff_shifts');
    }
};
