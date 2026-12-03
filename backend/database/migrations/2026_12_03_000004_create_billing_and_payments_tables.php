<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('folios', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('folio_number', 32)->unique();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guest_id')->constrained()->cascadeOnDelete();
            $table->enum('folio_type', ['guest', 'corporate_city_ledger', 'split'])->default('guest');
            $table->string('corporate_account')->nullable();
            $table->enum('status', ['open', 'settled', 'city_ledger_open', 'closed_with_override'])->default('open');
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('tax_total', 12, 2)->default(0);
            $table->decimal('service_charge_total', 12, 2)->default(0);
            $table->decimal('discount_total', 12, 2)->default(0);
            $table->decimal('total_charges', 12, 2)->default(0);
            $table->decimal('total_payments', 12, 2)->default(0);
            $table->decimal('balance', 12, 2)->default(0);
            $table->string('currency', 3)->default('NGN');
            $table->foreignId('checkout_override_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('checkout_override_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('folio_items', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('folio_id')->constrained()->cascadeOnDelete();
            $table->enum('source_type', [
                'room_charge', 'breakfast', 'airport_pickup', 'restaurant', 'bar',
                'room_service', 'spa', 'event', 'minibar', 'laundry',
                'late_checkout', 'early_checkin', 'cancellation_fee',
                'discount', 'transfer_in', 'transfer_out', 'tax', 'service_charge',
            ]);
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('description');
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('service_charge_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2);
            $table->boolean('is_voided')->default(false);
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('void_reason')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('posted_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('posted_at')->useCurrent();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('folio_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('payment_reference', 64)->unique();
            $table->string('idempotency_key', 100)->unique();
            $table->enum('gateway', ['monnify', 'paystack', 'flutterwave', 'pos_terminal', 'bank_transfer']);
            // Cashless-only mandate: cash is strictly forbidden at database enum level
            $table->enum('method', ['card_online', 'card_pos', 'bank_transfer', 'gateway_link']);
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('NGN');
            $table->enum('status', ['pending', 'awaiting_verification', 'paid', 'failed', 'refunded'])->default('pending');
            $table->string('virtual_account_number', 30)->nullable();
            $table->string('virtual_account_bank', 80)->nullable();
            $table->string('virtual_account_reference', 80)->nullable();
            $table->string('gateway_transaction_id', 100)->nullable();
            $table->json('gateway_payload')->nullable();
            $table->foreignId('verified_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->string('verification_notes')->nullable();
            $table->foreignId('manager_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('manager_approval_reason')->nullable();
            $table->foreignId('cashier_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('receipt_number', 40)->unique();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('folio_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('issued_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('subtotal', 12, 2);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('service_charge_amount', 12, 2)->default(0);
            $table->decimal('total_paid', 12, 2);
            $table->string('currency', 3)->default('NGN');
            $table->string('payment_method', 40);
            $table->string('payment_reference', 64);
            $table->string('pdf_path')->nullable();
            $table->string('verification_hash', 128);
            $table->unsignedInteger('print_count')->default(1);
            $table->timestamp('last_reprinted_at')->nullable();
            $table->foreignId('last_reprinted_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('issued_at')->useCurrent();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('folio_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('NGN');
            $table->string('reason');
            $table->enum('status', ['pending', 'approved', 'processed', 'rejected'])->default('pending');
            $table->foreignId('requested_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('gateway_refund_reference', 80)->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('receipts');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('folio_items');
        Schema::dropIfExists('folios');
    }
};
