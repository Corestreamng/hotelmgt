<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('name', 140);
            $table->enum('category', ['housekeeping', 'f_and_b', 'spa', 'maintenance', 'linen', 'general'])->default('general');
            $table->string('contact_name', 120)->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('payment_terms', 80)->default('Net 30 Cashless Bank Transfer');
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('guests', function (Blueprint $table) {
            if (! Schema::hasColumn('guests', 'id_document_uploaded_at')) {
                $table->timestamp('id_document_uploaded_at')->nullable()->after('id_document_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('guests', function (Blueprint $table) {
            if (Schema::hasColumn('guests', 'id_document_uploaded_at')) {
                $table->dropColumn('id_document_uploaded_at');
            }
        });
        Schema::dropIfExists('suppliers');
    }
};
