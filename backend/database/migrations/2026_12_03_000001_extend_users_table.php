<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->uuid('uuid')->unique()->after('id');
            $table->string('phone', 40)->nullable()->after('email');
            $table->string('locale', 5)->default('en')->after('phone');
            $table->string('currency', 3)->default('NGN')->after('locale');
            $table->string('department', 50)->nullable()->after('currency');
            $table->string('avatar_key', 100)->nullable()->after('department');
            $table->boolean('two_factor_enabled')->default(false)->after('password');
            $table->text('two_factor_secret')->nullable()->after('two_factor_enabled');
            $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_secret');
            $table->timestamp('last_active_at')->nullable()->after('two_factor_confirmed_at');
            $table->boolean('is_active')->default(true)->after('last_active_at');
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'uuid', 'phone', 'locale', 'currency', 'department', 'avatar_key',
                'two_factor_enabled', 'two_factor_secret', 'two_factor_confirmed_at',
                'last_active_at', 'is_active', 'deleted_at',
            ]);
        });
    }
};
