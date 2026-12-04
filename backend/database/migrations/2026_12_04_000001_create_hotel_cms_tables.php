<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_blocks', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('page_slug', 40)->index();
            $table->string('section_key', 60)->unique();
            $table->string('eyebrow', 120)->nullable();
            $table->string('title', 200);
            $table->string('subtitle', 255)->nullable();
            $table->text('body')->nullable();
            $table->string('cta_label', 80)->nullable();
            $table->string('cta_url', 160)->nullable();
            $table->string('image_key', 100)->nullable();
            $table->string('secondary_image_key', 100)->nullable();
            $table->json('meta_json')->nullable();
            $table->boolean('is_published')->default(true);
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('cms_collections', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->enum('collection_type', [
                'offer',
                'experience',
                'spa_treatment',
                'event_venue',
                'gallery_photo',
                'team_member',
            ])->index();
            $table->string('slug', 120)->unique();
            $table->string('title', 180);
            $table->string('subtitle', 220)->nullable();
            $table->string('category_label', 80)->nullable();
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2)->nullable();
            $table->string('duration_label', 60)->nullable();
            $table->string('capacity_label', 120)->nullable();
            $table->string('badge_or_code', 60)->nullable();
            $table->string('image_key', 100);
            $table->json('meta_json')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->boolean('is_published')->default(true);
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('cms_media_assets', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('asset_key', 100)->unique();
            $table->string('title', 160);
            $table->string('alt_text', 255);
            $table->string('category', 60)->default('editorial');
            $table->string('file_path', 255)->nullable();
            $table->string('public_url', 255);
            $table->string('mime_type', 80)->default('image/jpeg');
            $table->unsignedSmallInteger('width')->default(1600);
            $table->unsignedSmallInteger('height')->default(1067);
            $table->unsignedInteger('size_bytes')->nullable();
            $table->foreignId('uploaded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_media_assets');
        Schema::dropIfExists('cms_collections');
        Schema::dropIfExists('cms_blocks');
    }
};
