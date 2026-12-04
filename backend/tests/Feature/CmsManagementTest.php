<?php

use App\Domain\Cms\Models\CmsBlock;
use App\Domain\Cms\Models\CmsCollection;
use App\Domain\Cms\Models\CmsMediaAsset;
use App\Domain\Dining\Models\Outlet;
use App\Domain\Reservations\Models\RoomType;
use App\Domain\Staff\Models\AuditLog;
use App\Models\User;
use Database\Seeders\HotelDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(HotelDataSeeder::class);
});

it('forbids unauthorized roles from accessing or mutating CMS endpoints', function () {
    $guest = User::where('email', 'guest@maisonaurelia.com')->firstOrFail();
    $frontDesk = User::where('email', 'frontdesk@maisonaurelia.com')->firstOrFail();
    $hero = CmsBlock::where('section_key', 'home_hero')->firstOrFail();

    Sanctum::actingAs($guest);
    $this->getJson('/api/v1/admin/cms')->assertForbidden();
    $this->putJson("/api/v1/admin/cms/blocks/{$hero->uuid}", ['title' => 'Hack'])->assertForbidden();

    Sanctum::actingAs($frontDesk);
    $this->getJson('/api/v1/admin/cms')->assertForbidden();
    $this->postJson('/api/v1/admin/cms/collections', [
        'collection_type' => 'offer',
        'title' => 'Unauthorized',
        'image_key' => 'offer_1',
    ])->assertForbidden();
});

it('allows managers and admins to manage CMS sections, collections, media uploads, and suite editorial copy', function () {
    Storage::fake('public');

    $manager = User::where('email', 'manager@maisonaurelia.com')->firstOrFail();
    $admin = User::where('email', 'admin@maisonaurelia.com')->firstOrFail();

    Sanctum::actingAs($manager);

    $index = $this->getJson('/api/v1/admin/cms')->assertOk();
    expect($index->json('data.blocks'))->not->toBeEmpty()
        ->and($index->json('data.collections'))->not->toBeEmpty()
        ->and($index->json('data.media_assets'))->not->toBeEmpty();

    // 1. Update home_hero block and verify it reflects in /public/overview + audit log
    $hero = CmsBlock::where('section_key', 'home_hero')->firstOrFail();
    $this->putJson("/api/v1/admin/cms/blocks/{$hero->uuid}", [
        'eyebrow' => 'IKOYI WATERFRONT SANCTUARY',
        'title' => 'Sunlit limestone beside the Lagos Lagoon.',
        'subtitle' => 'Edited live via the Maison Aurelia Editorial CMS.',
        'is_published' => true,
    ])->assertOk();

    $overview = $this->getJson('/api/v1/public/overview')->assertOk();
    expect($overview->json('data.cms_blocks.home_hero.title'))->toBe('Sunlit limestone beside the Lagos Lagoon.')
        ->and($overview->json('data.cms_blocks.home_hero.eyebrow'))->toBe('IKOYI WATERFRONT SANCTUARY');

    expect(AuditLog::where('auditable_type', CmsBlock::class)->where('action', 'update')->exists())->toBeTrue();

    // 2. Create, update, unpublish, and delete a CMS collection offer
    $created = $this->postJson('/api/v1/admin/cms/collections', [
        'collection_type' => 'offer',
        'title' => 'Dry Season Harbour Retreat',
        'subtitle' => 'Complimentary sunset lagoon charter',
        'category_label' => 'Seasonal Offer',
        'description' => 'Three nights in a Lagoon Terrace Suite with champagne arrival.',
        'price' => 450000,
        'badge_or_code' => 'HARBOUR3',
        'image_key' => 'offer_2',
        'is_published' => true,
    ])->assertCreated();

    $offerUuid = $created->json('data.uuid');
    $overviewAfterAdd = $this->getJson('/api/v1/public/overview')->assertOk();
    $titles = collect($overviewAfterAdd->json('data.cms_collections.offer'))->pluck('title')->all();
    expect($titles)->toContain('Dry Season Harbour Retreat');

    $this->putJson("/api/v1/admin/cms/collections/{$offerUuid}", [
        'title' => 'Dry Season Harbour Retreat Updated',
        'is_published' => false,
    ])->assertOk();

    $overviewAfterHide = $this->getJson('/api/v1/public/overview')->assertOk();
    $hiddenTitles = collect($overviewAfterHide->json('data.cms_collections.offer'))->pluck('title')->all();
    expect($hiddenTitles)->not->toContain('Dry Season Harbour Retreat Updated');

    $this->deleteJson("/api/v1/admin/cms/collections/{$offerUuid}")->assertOk();
    expect(CmsCollection::where('uuid', $offerUuid)->exists())->toBeFalse();

    // 3. Upload & stream a media asset, then delete it as admin
    Sanctum::actingAs($admin);
    $file = UploadedFile::fake()->image('solstice-terrace.jpg', 1200, 800);
    $upload = $this->post('/api/v1/admin/cms/media', [
        'file' => $file,
        'asset_key' => 'hero_home',
        'title' => 'Replaced Hero Dusk Facade',
        'alt_text' => 'Maison Aurelia dusk architectural facade',
        'category' => 'hero',
    ])->assertCreated();

    $assetUuid = $upload->json('data.uuid');
    $publicMediaUrl = $upload->json('data.public_url');
    expect($publicMediaUrl)->toBe("/api/v1/public/media/{$assetUuid}");

    $overviewAfterUpload = $this->getJson('/api/v1/public/overview')->assertOk();
    expect($overviewAfterUpload->json('data.cms_media.hero_home.src'))->toBe($publicMediaUrl);

    $this->get("/api/v1/public/media/{$assetUuid}")->assertOk();

    $this->deleteJson("/api/v1/admin/cms/media/{$assetUuid}")->assertOk();
    expect(CmsMediaAsset::where('uuid', $assetUuid)->exists())->toBeFalse();

    // 4. Update Suite and Dining Outlet editorial copy
    $roomType = RoomType::firstOrFail();
    $outlet = Outlet::firstOrFail();

    $this->patchJson("/api/v1/admin/cms/room-types/{$roomType->uuid}", [
        'subtitle' => 'Handcrafted walnut and private garden balcony overlooking Ikoyi.',
        'is_featured' => true,
    ])->assertOk();

    $this->patchJson("/api/v1/admin/cms/outlets/{$outlet->uuid}", [
        'opening_hours' => '06:30 – 23:30 Daily',
    ])->assertOk();

    expect($roomType->fresh()->subtitle)->toBe('Handcrafted walnut and private garden balcony overlooking Ikoyi.')
        ->and($outlet->fresh()->opening_hours)->toBe('06:30 – 23:30 Daily');
});
