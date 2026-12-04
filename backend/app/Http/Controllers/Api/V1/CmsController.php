<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Cms\Models\CmsBlock;
use App\Domain\Cms\Models\CmsCollection;
use App\Domain\Cms\Models\CmsMediaAsset;
use App\Domain\Dining\Models\Outlet;
use App\Domain\Reservations\Models\RoomType;
use App\Domain\Shared\Http\ApiResponse;
use App\Domain\Shared\Services\AuditService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CmsController extends Controller
{
    public function __construct(private readonly AuditService $auditService) {}

    private function authorizeCms(Request $request): void
    {
        $user = $request->user();
        if (! $user->can('cms.manage') && ! $user->can('admin.settings') && ! $user->can('admin.rates')) {
            abort(403, 'CMS editing permission required.');
        }
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorizeCms($request);

        return ApiResponse::success([
            'blocks' => CmsBlock::orderBy('page_slug')->orderBy('id')->get(),
            'collections' => CmsCollection::orderBy('collection_type')->orderBy('sort_order')->orderBy('id')->get(),
            'media_assets' => CmsMediaAsset::orderByDesc('created_at')->orderBy('asset_key')->get(),
            'room_types' => RoomType::orderBy('sort_order')->get(),
            'outlets' => Outlet::orderBy('id')->get(),
        ]);
    }

    public function updateBlock(string $uuid, Request $request): JsonResponse
    {
        $this->authorizeCms($request);

        $block = CmsBlock::where('uuid', $uuid)->firstOrFail();
        $before = $block->only(['eyebrow', 'title', 'subtitle', 'body', 'cta_label', 'cta_url', 'image_key', 'secondary_image_key', 'is_published']);

        $validated = $request->validate([
            'eyebrow' => ['sometimes', 'nullable', 'string', 'max:120'],
            'title' => ['sometimes', 'required', 'string', 'max:200'],
            'subtitle' => ['sometimes', 'nullable', 'string', 'max:255'],
            'body' => ['sometimes', 'nullable', 'string', 'max:3000'],
            'cta_label' => ['sometimes', 'nullable', 'string', 'max:80'],
            'cta_url' => ['sometimes', 'nullable', 'string', 'max:160'],
            'image_key' => ['sometimes', 'nullable', 'string', 'max:100'],
            'secondary_image_key' => ['sometimes', 'nullable', 'string', 'max:100'],
            'is_published' => ['sometimes', 'boolean'],
        ]);

        $block->update([
            ...$validated,
            'updated_by_user_id' => $request->user()->id,
        ]);

        $this->auditService->record(
            'update',
            $block,
            $before,
            $block->only(array_keys($before)),
            "CMS block {$block->section_key} updated",
            $request->user()->id
        );

        return ApiResponse::success($block->fresh(), 'CMS section published.');
    }

    public function storeCollection(Request $request): JsonResponse
    {
        $this->authorizeCms($request);

        $validated = $request->validate([
            'collection_type' => ['required', 'in:offer,experience,spa_treatment,event_venue,gallery_photo,team_member'],
            'title' => ['required', 'string', 'max:180'],
            'subtitle' => ['nullable', 'string', 'max:220'],
            'category_label' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'duration_label' => ['nullable', 'string', 'max:60'],
            'capacity_label' => ['nullable', 'string', 'max:120'],
            'badge_or_code' => ['nullable', 'string', 'max:60'],
            'image_key' => ['required', 'string', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:1', 'max:999'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $slugBase = Str::slug($validated['title']);
        $slug = "{$validated['collection_type']}-{$slugBase}-".strtolower(Str::random(4));

        $item = CmsCollection::create([
            ...$validated,
            'slug' => $slug,
            'sort_order' => (int) ($validated['sort_order'] ?? (CmsCollection::where('collection_type', $validated['collection_type'])->max('sort_order') + 1)),
            'is_published' => $validated['is_published'] ?? true,
            'updated_by_user_id' => $request->user()->id,
        ]);

        $this->auditService->record('create', $item, null, $item->toArray(), "CMS {$item->collection_type} item created", $request->user()->id);

        return ApiResponse::success($item, 'CMS collection item created.', 201);
    }

    public function updateCollection(string $uuid, Request $request): JsonResponse
    {
        $this->authorizeCms($request);

        $item = CmsCollection::where('uuid', $uuid)->firstOrFail();
        $before = $item->only(['title', 'subtitle', 'category_label', 'description', 'price', 'duration_label', 'capacity_label', 'badge_or_code', 'image_key', 'sort_order', 'is_published']);

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:180'],
            'subtitle' => ['sometimes', 'nullable', 'string', 'max:220'],
            'category_label' => ['sometimes', 'nullable', 'string', 'max:80'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'duration_label' => ['sometimes', 'nullable', 'string', 'max:60'],
            'capacity_label' => ['sometimes', 'nullable', 'string', 'max:120'],
            'badge_or_code' => ['sometimes', 'nullable', 'string', 'max:60'],
            'image_key' => ['sometimes', 'required', 'string', 'max:100'],
            'sort_order' => ['sometimes', 'integer', 'min:1', 'max:999'],
            'is_published' => ['sometimes', 'boolean'],
        ]);

        $item->update([
            ...$validated,
            'updated_by_user_id' => $request->user()->id,
        ]);

        $this->auditService->record('update', $item, $before, $item->only(array_keys($before)), "CMS {$item->collection_type} updated", $request->user()->id);

        return ApiResponse::success($item->fresh(), 'CMS item updated.');
    }

    public function deleteCollection(string $uuid, Request $request): JsonResponse
    {
        $this->authorizeCms($request);

        $item = CmsCollection::where('uuid', $uuid)->firstOrFail();
        $this->auditService->record('delete', $item, $item->toArray(), null, "CMS {$item->collection_type} archived", $request->user()->id);
        $item->delete();

        return ApiResponse::success(['deleted' => true], 'CMS item removed.');
    }

    public function uploadMedia(Request $request): JsonResponse
    {
        $this->authorizeCms($request);

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'asset_key' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9_-]+$/i'],
            'title' => ['required', 'string', 'max:160'],
            'alt_text' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:hero,rooms,dining,spa,events,gallery,editorial'],
        ]);

        $file = $request->file('file');
        $key = strtolower(trim($validated['asset_key']));
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $filename = "cms-media/{$key}-".now()->format('YmdHis').".{$ext}";
        Storage::disk('public')->putFileAs('', $file, $filename);

        $asset = CmsMediaAsset::withTrashed()->firstOrNew(['asset_key' => $key]);
        if ($asset->trashed()) {
            $asset->restore();
        }
        if (! $asset->uuid) {
            $asset->uuid = (string) Str::uuid();
        }

        $asset->fill([
            'title' => $validated['title'],
            'alt_text' => $validated['alt_text'],
            'category' => $validated['category'],
            'file_path' => $filename,
            'public_url' => "/api/v1/public/media/{$asset->uuid}",
            'mime_type' => $file->getMimeType() ?: 'image/jpeg',
            'size_bytes' => $file->getSize(),
            'uploaded_by_user_id' => $request->user()->id,
        ]);
        $asset->save();

        $this->auditService->record('upload_media', $asset, null, ['asset_key' => $key, 'public_url' => $asset->public_url], "CMS media {$key} uploaded", $request->user()->id);

        return ApiResponse::success($asset->fresh(), "Media asset '{$key}' uploaded and active.", 201);
    }

    public function deleteMedia(string $uuid, Request $request): JsonResponse
    {
        $this->authorizeCms($request);

        $asset = CmsMediaAsset::where('uuid', $uuid)->firstOrFail();
        if ($asset->file_path && Storage::disk('public')->exists($asset->file_path)) {
            Storage::disk('public')->delete($asset->file_path);
        }
        $this->auditService->record('delete', $asset, $asset->toArray(), null, "CMS media {$asset->asset_key} removed", $request->user()->id);
        $asset->delete();

        return ApiResponse::success(['deleted' => true], 'Media asset deleted.');
    }

    public function updateRoomTypeEditorial(string $uuid, Request $request): JsonResponse
    {
        $this->authorizeCms($request);

        $rt = RoomType::where('uuid', $uuid)->firstOrFail();
        $before = $rt->only(['name', 'subtitle', 'description', 'is_featured', 'image_keys', 'amenities']);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:140'],
            'subtitle' => ['sometimes', 'nullable', 'string', 'max:200'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'is_featured' => ['sometimes', 'boolean'],
            'image_keys' => ['sometimes', 'array', 'min:1'],
            'image_keys.*' => ['string', 'max:100'],
            'amenities' => ['sometimes', 'array'],
            'amenities.*' => ['string', 'max:120'],
        ]);

        $rt->update($validated);
        $this->auditService->record('update', $rt, $before, $rt->only(array_keys($before)), "Room suite editorial {$rt->slug} updated", $request->user()->id);

        return ApiResponse::success($rt->fresh(), 'Suite editorial details saved.');
    }

    public function updateOutletEditorial(string $uuid, Request $request): JsonResponse
    {
        $this->authorizeCms($request);

        $outlet = Outlet::where('uuid', $uuid)->firstOrFail();
        $before = $outlet->only(['name', 'description', 'location', 'opening_hours', 'is_active']);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:140'],
            'description' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'location' => ['sometimes', 'nullable', 'string', 'max:120'],
            'opening_hours' => ['sometimes', 'nullable', 'string', 'max:80'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $outlet->update($validated);
        $this->auditService->record('update', $outlet, $before, $outlet->only(array_keys($before)), "Outlet {$outlet->slug} editorial updated", $request->user()->id);

        return ApiResponse::success($outlet->fresh(), 'Outlet details saved.');
    }
}
