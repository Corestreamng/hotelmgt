import { FormEvent, useMemo, useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { ExternalLink, FileText, Image as ImageIcon, Layers, Plus, Save, Sparkles, Trash2, Upload } from 'lucide-react';
import { Link } from 'react-router-dom';
import { apiRequest } from '@/lib/api';
import { CmsBlockDto, CmsCollectionItemDto } from '@/lib/cms';
import { PortalLayout } from '@/layouts/PortalLayout';
import { HotelImage } from '@/components/ui/HotelImage';
import { Badge, Button, Card, Skeleton, StatusBanner } from '@/components/ui/Primitives';

interface CmsMediaAssetRecord {
  uuid: string;
  asset_key: string;
  title: string;
  alt_text: string;
  category: string;
  public_url: string;
  file_path: string | null;
  mime_type: string | null;
  width: number;
  height: number;
}

interface CmsRoomTypeRecord {
  uuid: string;
  slug: string;
  name: string;
  subtitle: string;
  description: string;
  is_featured: boolean;
  amenities: string[];
  image_keys: string[];
}

interface CmsOutletRecord {
  uuid: string;
  slug: string;
  name: string;
  type: string;
  description: string;
  location: string;
  opening_hours: string;
  is_active: boolean;
}

interface CmsAdminPayload {
  blocks: CmsBlockDto[];
  collections: CmsCollectionItemDto[];
  media_assets: CmsMediaAssetRecord[];
  room_types: CmsRoomTypeRecord[];
  outlets: CmsOutletRecord[];
}

const COLLECTION_TYPES: Array<{ key: CmsCollectionItemDto['collection_type']; label: string }> = [
  { key: 'offer', label: 'Offers & Packages' },
  { key: 'experience', label: 'Curated Experiences' },
  { key: 'spa_treatment', label: 'Spa Rituals' },
  { key: 'event_venue', label: 'Event Venues' },
  { key: 'gallery_photo', label: 'Gallery Monograph' },
  { key: 'team_member', label: 'Leadership Team' },
];

export function WebsiteCmsPage() {
  const qc = useQueryClient();
  const [tab, setTab] = useState<'blocks' | 'collections' | 'suites_outlets' | 'media'>('blocks');
  const [banner, setBanner] = useState<{ kind: 'success' | 'error'; msg: string } | null>(null);
  const [collectionFilter, setCollectionFilter] = useState<'all' | CmsCollectionItemDto['collection_type']>('offer');

  const [blockDrafts, setBlockDrafts] = useState<Record<string, CmsBlockDto>>({});
  const [collectionDrafts, setCollectionDrafts] = useState<Record<string, CmsCollectionItemDto>>({});
  const [roomDrafts, setRoomDrafts] = useState<Record<string, CmsRoomTypeRecord>>({});
  const [outletDrafts, setOutletDrafts] = useState<Record<string, CmsOutletRecord>>({});

  // New collection item state
  const [showNewItem, setShowNewItem] = useState(false);
  const [newColType, setNewColType] = useState<CmsCollectionItemDto['collection_type']>('offer');
  const [newColTitle, setNewColTitle] = useState('');
  const [newColSubtitle, setNewColSubtitle] = useState('');
  const [newColCategory, setNewColCategory] = useState('');
  const [newColDesc, setNewColDesc] = useState('');
  const [newColPrice, setNewColPrice] = useState('');
  const [newColDuration, setNewColDuration] = useState('');
  const [newColCapacity, setNewColCapacity] = useState('');
  const [newColCode, setNewColCode] = useState('');
  const [newColImageKey, setNewColImageKey] = useState('offer_1');

  // Media upload state
  const [mediaFile, setMediaFile] = useState<File | null>(null);
  const [mediaKey, setMediaKey] = useState('');
  const [mediaTitle, setMediaTitle] = useState('');
  const [mediaAlt, setMediaAlt] = useState('');
  const [mediaCategory, setMediaCategory] = useState<'hero' | 'rooms' | 'dining' | 'spa' | 'events' | 'gallery' | 'editorial'>('editorial');

  const { data, isLoading } = useQuery({
    queryKey: ['cms-admin'],
    queryFn: () => apiRequest<CmsAdminPayload>('/admin/cms'),
  });

  const invalidateCms = () => {
    qc.invalidateQueries({ queryKey: ['cms-admin'] });
    qc.invalidateQueries({ queryKey: ['public-overview'] });
    qc.invalidateQueries({ queryKey: ['public-room-types'] });
  };

  const notifyOk = (msg: string) => {
    setBanner({ kind: 'success', msg });
    invalidateCms();
  };
  const notifyErr = (err: Error) => setBanner({ kind: 'error', msg: err.message });

  const saveBlockMutation = useMutation({
    mutationFn: (block: CmsBlockDto) =>
      apiRequest(`/admin/cms/blocks/${block.uuid}`, {
        method: 'PUT',
        body: JSON.stringify({
          eyebrow: block.eyebrow,
          title: block.title,
          subtitle: block.subtitle,
          body: block.body,
          cta_label: block.cta_label,
          cta_url: block.cta_url,
          image_key: block.image_key,
          secondary_image_key: block.secondary_image_key,
          is_published: block.is_published,
        }),
      }),
    onSuccess: () => notifyOk('Page section updated and published to the public site.'),
    onError: notifyErr,
  });

  const createCollectionMutation = useMutation({
    mutationFn: (e: FormEvent) => {
      e.preventDefault();
      return apiRequest('/admin/cms/collections', {
        method: 'POST',
        body: JSON.stringify({
          collection_type: newColType,
          title: newColTitle,
          subtitle: newColSubtitle || null,
          category_label: newColCategory || null,
          description: newColDesc || null,
          price: newColPrice ? Number(newColPrice) : null,
          duration_label: newColDuration || null,
          capacity_label: newColCapacity || null,
          badge_or_code: newColCode || null,
          image_key: newColImageKey || 'hero_home',
          is_published: true,
        }),
      });
    },
    onSuccess: () => {
      setShowNewItem(false);
      setNewColTitle('');
      setNewColSubtitle('');
      setNewColDesc('');
      setNewColPrice('');
      setNewColCode('');
      notifyOk('New CMS collection item created and live on the website.');
    },
    onError: notifyErr,
  });

  const updateCollectionMutation = useMutation({
    mutationFn: (item: CmsCollectionItemDto) =>
      apiRequest(`/admin/cms/collections/${item.uuid}`, {
        method: 'PUT',
        body: JSON.stringify({
          title: item.title,
          subtitle: item.subtitle,
          category_label: item.category_label,
          description: item.description,
          price: item.price !== null && item.price !== '' ? Number(item.price) : null,
          duration_label: item.duration_label,
          capacity_label: item.capacity_label,
          badge_or_code: item.badge_or_code,
          image_key: item.image_key,
          sort_order: Number(item.sort_order),
          is_published: item.is_published,
        }),
      }),
    onSuccess: () => notifyOk('Collection item saved.'),
    onError: notifyErr,
  });

  const deleteCollectionMutation = useMutation({
    mutationFn: (uuid: string) => apiRequest(`/admin/cms/collections/${uuid}`, { method: 'DELETE' }),
    onSuccess: () => notifyOk('Collection item removed.'),
    onError: notifyErr,
  });

  const updateRoomEditorialMutation = useMutation({
    mutationFn: (rt: CmsRoomTypeRecord) =>
      apiRequest(`/admin/cms/room-types/${rt.uuid}`, {
        method: 'PATCH',
        body: JSON.stringify({
          name: rt.name,
          subtitle: rt.subtitle,
          description: rt.description,
          is_featured: rt.is_featured,
          image_keys: rt.image_keys,
          amenities: rt.amenities,
        }),
      }),
    onSuccess: () => notifyOk('Suite editorial copy updated.'),
    onError: notifyErr,
  });

  const updateOutletEditorialMutation = useMutation({
    mutationFn: (outlet: CmsOutletRecord) =>
      apiRequest(`/admin/cms/outlets/${outlet.uuid}`, {
        method: 'PATCH',
        body: JSON.stringify({
          name: outlet.name,
          description: outlet.description,
          location: outlet.location,
          opening_hours: outlet.opening_hours,
          is_active: outlet.is_active,
        }),
      }),
    onSuccess: () => notifyOk('Dining outlet details updated.'),
    onError: notifyErr,
  });

  const uploadMediaMutation = useMutation({
    mutationFn: (e: FormEvent) => {
      e.preventDefault();
      if (!mediaFile) throw new Error('Please choose a JPG, PNG, or WebP image file first.');
      const form = new FormData();
      form.append('file', mediaFile);
      form.append('asset_key', mediaKey.trim().toLowerCase());
      form.append('title', mediaTitle.trim());
      form.append('alt_text', mediaAlt.trim());
      form.append('category', mediaCategory);
      return apiRequest('/admin/cms/media', { method: 'POST', body: form });
    },
    onSuccess: () => {
      setMediaFile(null);
      setMediaKey('');
      setMediaTitle('');
      setMediaAlt('');
      notifyOk('Image uploaded to the CMS Media Library and activated site-wide.');
    },
    onError: notifyErr,
  });

  const deleteMediaMutation = useMutation({
    mutationFn: (uuid: string) => apiRequest(`/admin/cms/media/${uuid}`, { method: 'DELETE' }),
    onSuccess: () => notifyOk('Media asset deleted.'),
    onError: notifyErr,
  });

  const filteredCollections = useMemo(() => {
    const items = data?.collections ?? [];
    if (collectionFilter === 'all') return items;
    return items.filter((item) => item.collection_type === collectionFilter);
  }, [data?.collections, collectionFilter]);

  const assetKeyOptions = useMemo(() => {
    const fromApi = (data?.media_assets ?? []).map((m) => m.asset_key);
    return Array.from(new Set(fromApi));
  }, [data?.media_assets]);

  return (
    <PortalLayout portalTitle="Website CMS & Media Studio" defaultDark>
      <div className="space-y-6">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div>
            <p className="text-xs font-semibold uppercase tracking-editorial text-champagne-deep">Editorial &amp; Merchandising</p>
            <h2 className="mt-1 font-serif text-3xl font-medium text-ink">Manage every public story, offer, suite &amp; photograph</h2>
          </div>
          <div className="flex flex-wrap items-center gap-2">
            <Link
              to="/"
              target="_blank"
              className="inline-flex items-center gap-1.5 rounded-control border border-border bg-surface-elevated px-3 py-2 text-xs font-medium text-ink hover:border-champagne"
            >
              <span>Preview Live Website</span>
              <ExternalLink className="h-3.5 w-3.5" />
            </Link>
          </div>
        </div>

        {banner && (
          <StatusBanner
            tone={banner.kind === 'error' ? 'error' : 'success'}
            message={banner.msg}
          />
        )}

        {/* Section Tabs */}
        <div className="flex flex-wrap gap-2 border-b border-border pb-3">
          {[
            { id: 'blocks' as const, label: 'Page Sections & Copy', icon: FileText },
            { id: 'collections' as const, label: 'Offers, Spa, Venues & Gallery', icon: Layers },
            { id: 'suites_outlets' as const, label: 'Suites & Dining Copy', icon: Sparkles },
            { id: 'media' as const, label: 'Media Library', icon: ImageIcon },
          ].map((item) => {
            const Icon = item.icon;
            const active = tab === item.id;
            return (
              <button
                key={item.id}
                type="button"
                onClick={() => setTab(item.id)}
                className={`inline-flex items-center gap-2 rounded-control px-4 py-2 text-xs font-semibold transition-colors ${
                  active ? 'bg-forest text-ivory' : 'border border-border bg-surface-elevated text-ink-secondary hover:text-ink'
                }`}
              >
                <Icon className="h-3.5 w-3.5" />
                <span>{item.label}</span>
              </button>
            );
          })}
        </div>

        {isLoading ? (
          <div className="space-y-4">
            <Skeleton className="h-44 w-full" />
            <Skeleton className="h-44 w-full" />
          </div>
        ) : (
          <>
            {/* TAB 1: PAGE SECTION BLOCKS */}
            {tab === 'blocks' && (
              <div className="space-y-5">
                {(data?.blocks ?? []).map((rawBlock) => {
                  const draft = blockDrafts[rawBlock.uuid] ?? rawBlock;
                  const patch = (fields: Partial<CmsBlockDto>) =>
                    setBlockDrafts((prev) => ({ ...prev, [rawBlock.uuid]: { ...draft, ...fields } }));

                  return (
                    <Card key={rawBlock.uuid} className="space-y-4">
                      <div className="flex flex-wrap items-center justify-between gap-2 border-b border-border pb-3">
                        <div>
                          <div className="flex items-center gap-2">
                            <Badge tone="neutral">{draft.page_slug}</Badge>
                            <span className="font-mono text-xs text-ink-muted">{draft.section_key}</span>
                          </div>
                          <h3 className="mt-1 font-serif text-xl font-medium text-ink">{draft.title}</h3>
                        </div>
                        <div className="flex items-center gap-3">
                          <label className="inline-flex items-center gap-2 text-xs font-medium text-ink-secondary">
                            <input
                              type="checkbox"
                              checked={draft.is_published}
                              onChange={(e) => patch({ is_published: e.target.checked })}
                            />
                            <span>Published</span>
                          </label>
                          <Button
                            size="sm"
                            loading={saveBlockMutation.isPending}
                            onClick={() => saveBlockMutation.mutate(draft)}
                          >
                            <Save className="h-3.5 w-3.5" />
                            <span>Save Section</span>
                          </Button>
                        </div>
                      </div>

                      <div className="grid gap-5 lg:grid-cols-12">
                        <div className="space-y-3 lg:col-span-8">
                          <div className="grid gap-3 sm:grid-cols-2">
                            <div>
                              <label className="text-[11px] font-semibold uppercase tracking-label text-ink-muted">Eyebrow Label</label>
                              <input
                                type="text"
                                value={draft.eyebrow ?? ''}
                                onChange={(e) => patch({ eyebrow: e.target.value })}
                                className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm text-ink"
                              />
                            </div>
                            <div>
                              <label className="text-[11px] font-semibold uppercase tracking-label text-ink-muted">Section Headline</label>
                              <input
                                type="text"
                                value={draft.title}
                                onChange={(e) => patch({ title: e.target.value })}
                                className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm text-ink"
                              />
                            </div>
                          </div>

                          <div>
                            <label className="text-[11px] font-semibold uppercase tracking-label text-ink-muted">Subtitle</label>
                            <input
                              type="text"
                              value={draft.subtitle ?? ''}
                              onChange={(e) => patch({ subtitle: e.target.value })}
                              className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm text-ink"
                            />
                          </div>

                          <div>
                            <label className="text-[11px] font-semibold uppercase tracking-label text-ink-muted">Editorial Body Copy</label>
                            <textarea
                              rows={3}
                              value={draft.body ?? ''}
                              onChange={(e) => patch({ body: e.target.value })}
                              className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm text-ink"
                            />
                          </div>

                          <div className="grid gap-3 sm:grid-cols-4">
                            <div>
                              <label className="text-[11px] font-semibold uppercase tracking-label text-ink-muted">CTA Button Label</label>
                              <input
                                type="text"
                                value={draft.cta_label ?? ''}
                                onChange={(e) => patch({ cta_label: e.target.value })}
                                className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm text-ink"
                              />
                            </div>
                            <div>
                              <label className="text-[11px] font-semibold uppercase tracking-label text-ink-muted">CTA Link</label>
                              <input
                                type="text"
                                value={draft.cta_url ?? ''}
                                onChange={(e) => patch({ cta_url: e.target.value })}
                                className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm text-ink"
                              />
                            </div>
                            <div>
                              <label className="text-[11px] font-semibold uppercase tracking-label text-ink-muted">Primary Image Key</label>
                              <input
                                type="text"
                                list="cms-asset-keys"
                                value={draft.image_key ?? ''}
                                onChange={(e) => patch({ image_key: e.target.value })}
                                className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 font-mono text-xs text-ink"
                              />
                            </div>
                            <div>
                              <label className="text-[11px] font-semibold uppercase tracking-label text-ink-muted">Secondary Image Key</label>
                              <input
                                type="text"
                                list="cms-asset-keys"
                                value={draft.secondary_image_key ?? ''}
                                onChange={(e) => patch({ secondary_image_key: e.target.value })}
                                className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 font-mono text-xs text-ink"
                              />
                            </div>
                          </div>
                        </div>

                        <div className="lg:col-span-4 space-y-2">
                          <p className="text-[11px] font-semibold uppercase tracking-label text-ink-muted">Live Section Preview</p>
                          <div className="overflow-hidden rounded-card border border-border bg-surface">
                            <HotelImage imageKey={draft.image_key || 'hero_home'} className="h-44 w-full" />
                          </div>
                        </div>
                      </div>
                    </Card>
                  );
                })}
              </div>
            )}

            {/* TAB 2: COLLECTIONS */}
            {tab === 'collections' && (
              <div className="space-y-5">
                <div className="flex flex-wrap items-center justify-between gap-3">
                  <div className="flex flex-wrap gap-2">
                    <button
                      type="button"
                      onClick={() => setCollectionFilter('all')}
                      className={`rounded-control px-3 py-1.5 text-xs font-medium ${
                        collectionFilter === 'all' ? 'bg-forest text-ivory' : 'border border-border text-ink-secondary'
                      }`}
                    >
                      All ({data?.collections.length ?? 0})
                    </button>
                    {COLLECTION_TYPES.map((ct) => (
                      <button
                        key={ct.key}
                        type="button"
                        onClick={() => {
                          setCollectionFilter(ct.key);
                          setNewColType(ct.key);
                        }}
                        className={`rounded-control px-3 py-1.5 text-xs font-medium ${
                          collectionFilter === ct.key ? 'bg-forest text-ivory' : 'border border-border text-ink-secondary'
                        }`}
                      >
                        {ct.label}
                      </button>
                    ))}
                  </div>
                  <Button size="sm" onClick={() => setShowNewItem((v) => !v)}>
                    <Plus className="h-3.5 w-3.5" />
                    <span>{showNewItem ? 'Close Creator' : 'Add Collection Item'}</span>
                  </Button>
                </div>

                {showNewItem && (
                  <Card className="border-champagne/60">
                    <h3 className="font-serif text-xl font-medium text-ink">Create New Website Collection Item</h3>
                    <form onSubmit={(e) => createCollectionMutation.mutate(e)} className="mt-4 grid gap-3 sm:grid-cols-3">
                      <div>
                        <label className="text-[11px] font-semibold uppercase tracking-label text-ink-muted">Collection Type</label>
                        <select
                          value={newColType}
                          onChange={(e) => setNewColType(e.target.value as CmsCollectionItemDto['collection_type'])}
                          className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm text-ink"
                        >
                          {COLLECTION_TYPES.map((ct) => (
                            <option key={ct.key} value={ct.key}>
                              {ct.label}
                            </option>
                          ))}
                        </select>
                      </div>
                      <div>
                        <label className="text-[11px] font-semibold uppercase tracking-label text-ink-muted">Title</label>
                        <input
                          required
                          type="text"
                          value={newColTitle}
                          onChange={(e) => setNewColTitle(e.target.value)}
                          placeholder="e.g. Solstice Lagoon Sanctuary"
                          className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm text-ink"
                        />
                      </div>
                      <div>
                        <label className="text-[11px] font-semibold uppercase tracking-label text-ink-muted">Subtitle / Role</label>
                        <input
                          type="text"
                          value={newColSubtitle}
                          onChange={(e) => setNewColSubtitle(e.target.value)}
                          placeholder="e.g. Valid through August"
                          className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm text-ink"
                        />
                      </div>
                      <div>
                        <label className="text-[11px] font-semibold uppercase tracking-label text-ink-muted">Category Label</label>
                        <input
                          type="text"
                          value={newColCategory}
                          onChange={(e) => setNewColCategory(e.target.value)}
                          placeholder="e.g. Suites, Botanicals, Culinary"
                          className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm text-ink"
                        />
                      </div>
                      <div>
                        <label className="text-[11px] font-semibold uppercase tracking-label text-ink-muted">Price (NGN optional)</label>
                        <input
                          type="number"
                          min="0"
                          value={newColPrice}
                          onChange={(e) => setNewColPrice(e.target.value)}
                          placeholder="95000"
                          className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm text-ink"
                        />
                      </div>
                      <div>
                        <label className="text-[11px] font-semibold uppercase tracking-label text-ink-muted">Image Key</label>
                        <input
                          required
                          type="text"
                          list="cms-asset-keys"
                          value={newColImageKey}
                          onChange={(e) => setNewColImageKey(e.target.value)}
                          className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 font-mono text-xs text-ink"
                        />
                      </div>
                      <div>
                        <label className="text-[11px] font-semibold uppercase tracking-label text-ink-muted">Duration</label>
                        <input
                          type="text"
                          value={newColDuration}
                          onChange={(e) => setNewColDuration(e.target.value)}
                          placeholder="e.g. 90 mins"
                          className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm text-ink"
                        />
                      </div>
                      <div>
                        <label className="text-[11px] font-semibold uppercase tracking-label text-ink-muted">Capacity</label>
                        <input
                          type="text"
                          value={newColCapacity}
                          onChange={(e) => setNewColCapacity(e.target.value)}
                          placeholder="e.g. 120 seated"
                          className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm text-ink"
                        />
                      </div>
                      <div>
                        <label className="text-[11px] font-semibold uppercase tracking-label text-ink-muted">Badge / Promo Code</label>
                        <input
                          type="text"
                          value={newColCode}
                          onChange={(e) => setNewColCode(e.target.value)}
                          placeholder="e.g. SOLSTICE15"
                          className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm text-ink"
                        />
                      </div>
                      <div className="sm:col-span-3">
                        <label className="text-[11px] font-semibold uppercase tracking-label text-ink-muted">Description</label>
                        <textarea
                          rows={2}
                          value={newColDesc}
                          onChange={(e) => setNewColDesc(e.target.value)}
                          className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm text-ink"
                        />
                      </div>
                      <div className="sm:col-span-3 flex justify-end gap-2">
                        <Button type="button" variant="ghost" onClick={() => setShowNewItem(false)}>
                          Cancel
                        </Button>
                        <Button type="submit" loading={createCollectionMutation.isPending}>
                          Publish Item
                        </Button>
                      </div>
                    </form>
                  </Card>
                )}

                <div className="grid gap-4 lg:grid-cols-2">
                  {filteredCollections.map((raw) => {
                    const draft = collectionDrafts[raw.uuid] ?? raw;
                    const patch = (fields: Partial<CmsCollectionItemDto>) =>
                      setCollectionDrafts((prev) => ({ ...prev, [raw.uuid]: { ...draft, ...fields } }));

                    return (
                      <Card key={raw.uuid} className="space-y-3">
                        <div className="flex items-start justify-between gap-3">
                          <div className="flex items-center gap-3">
                            <div className="h-16 w-20 shrink-0 overflow-hidden rounded-control border border-border">
                              <HotelImage imageKey={draft.image_key} className="h-full w-full" />
                            </div>
                            <div>
                              <div className="flex items-center gap-2">
                                <Badge tone="neutral">{draft.collection_type}</Badge>
                                <span className="font-mono text-[11px] text-ink-muted">#{draft.sort_order}</span>
                              </div>
                              <p className="mt-1 font-serif text-lg font-medium text-ink">{draft.title}</p>
                            </div>
                          </div>
                          <div className="flex items-center gap-2">
                            <label className="inline-flex items-center gap-1.5 text-xs text-ink-secondary">
                              <input
                                type="checkbox"
                                checked={draft.is_published}
                                onChange={(e) => patch({ is_published: e.target.checked })}
                              />
                              <span>Live</span>
                            </label>
                            <button
                              type="button"
                              aria-label="Delete item"
                              onClick={() => deleteCollectionMutation.mutate(raw.uuid)}
                              className="rounded-control border border-border p-1.5 text-rose-500 hover:bg-rose-500/10"
                            >
                              <Trash2 className="h-3.5 w-3.5" />
                            </button>
                          </div>
                        </div>

                        <div className="grid gap-2.5 sm:grid-cols-2">
                          <input
                            type="text"
                            aria-label="Title"
                            value={draft.title}
                            onChange={(e) => patch({ title: e.target.value })}
                            placeholder="Title"
                            className="rounded-control border border-border bg-surface px-2.5 py-1.5 text-sm text-ink"
                          />
                          <input
                            type="text"
                            aria-label="Subtitle"
                            value={draft.subtitle ?? ''}
                            onChange={(e) => patch({ subtitle: e.target.value })}
                            placeholder="Subtitle"
                            className="rounded-control border border-border bg-surface px-2.5 py-1.5 text-sm text-ink"
                          />
                          <input
                            type="text"
                            aria-label="Category"
                            value={draft.category_label ?? ''}
                            onChange={(e) => patch({ category_label: e.target.value })}
                            placeholder="Category"
                            className="rounded-control border border-border bg-surface px-2.5 py-1.5 text-sm text-ink"
                          />
                          <input
                            type="text"
                            aria-label="Image key"
                            list="cms-asset-keys"
                            value={draft.image_key}
                            onChange={(e) => patch({ image_key: e.target.value })}
                            placeholder="Image Key"
                            className="rounded-control border border-border bg-surface px-2.5 py-1.5 font-mono text-xs text-ink"
                          />
                          <input
                            type="number"
                            aria-label="Price"
                            value={draft.price ?? ''}
                            onChange={(e) => patch({ price: e.target.value })}
                            placeholder="Price NGN"
                            className="rounded-control border border-border bg-surface px-2.5 py-1.5 text-sm text-ink"
                          />
                          <div className="grid grid-cols-2 gap-2">
                            <input
                              type="text"
                              aria-label="Promo code or badge"
                              value={draft.badge_or_code ?? ''}
                              onChange={(e) => patch({ badge_or_code: e.target.value })}
                              placeholder="Code / Badge"
                              className="rounded-control border border-border bg-surface px-2.5 py-1.5 text-xs text-ink"
                            />
                            <input
                              type="number"
                              aria-label="Sort order"
                              value={draft.sort_order}
                              onChange={(e) => patch({ sort_order: Number(e.target.value) })}
                              placeholder="Order"
                              className="rounded-control border border-border bg-surface px-2.5 py-1.5 text-xs text-ink"
                            />
                          </div>
                        </div>

                        <textarea
                          rows={2}
                          aria-label="Description"
                          value={draft.description ?? ''}
                          onChange={(e) => patch({ description: e.target.value })}
                          placeholder="Editorial description"
                          className="w-full rounded-control border border-border bg-surface px-2.5 py-1.5 text-sm text-ink"
                        />

                        <div className="flex justify-end">
                          <Button
                            size="sm"
                            loading={updateCollectionMutation.isPending}
                            onClick={() => updateCollectionMutation.mutate(draft)}
                          >
                            <Save className="h-3.5 w-3.5" />
                            <span>Save Item</span>
                          </Button>
                        </div>
                      </Card>
                    );
                  })}
                </div>
              </div>
            )}

            {/* TAB 3: SUITES & DINING EDITORIAL */}
            {tab === 'suites_outlets' && (
              <div className="grid gap-6 lg:grid-cols-2">
                <div className="space-y-4">
                  <h3 className="font-serif text-2xl font-medium text-ink">Suite Categories</h3>
                  {(data?.room_types ?? []).map((raw) => {
                    const draft = roomDrafts[raw.uuid] ?? raw;
                    const patch = (fields: Partial<CmsRoomTypeRecord>) =>
                      setRoomDrafts((prev) => ({ ...prev, [raw.uuid]: { ...draft, ...fields } }));

                    return (
                      <Card key={raw.uuid} className="space-y-3">
                        <div className="flex items-center justify-between gap-2">
                          <div className="flex items-center gap-3">
                            <div className="h-12 w-16 overflow-hidden rounded-control border border-border">
                              <HotelImage imageKey={draft.image_keys[0] || 'room_deluxe'} className="h-full w-full" />
                            </div>
                            <div>
                              <span className="font-mono text-xs text-ink-muted">{draft.slug}</span>
                              <p className="font-serif text-lg font-medium text-ink">{draft.name}</p>
                            </div>
                          </div>
                          <label className="inline-flex items-center gap-1.5 text-xs text-ink-secondary">
                            <input
                              type="checkbox"
                              checked={draft.is_featured}
                              onChange={(e) => patch({ is_featured: e.target.checked })}
                            />
                            <span>Featured on Home</span>
                          </label>
                        </div>
                        <input
                          type="text"
                          value={draft.name}
                          onChange={(e) => patch({ name: e.target.value })}
                          className="w-full rounded-control border border-border bg-surface px-3 py-1.5 text-sm text-ink"
                        />
                        <input
                          type="text"
                          value={draft.subtitle}
                          onChange={(e) => patch({ subtitle: e.target.value })}
                          className="w-full rounded-control border border-border bg-surface px-3 py-1.5 text-sm text-ink"
                        />
                        <textarea
                          rows={2}
                          value={draft.description}
                          onChange={(e) => patch({ description: e.target.value })}
                          className="w-full rounded-control border border-border bg-surface px-3 py-1.5 text-sm text-ink"
                        />
                        <div className="flex justify-end">
                          <Button size="sm" onClick={() => updateRoomEditorialMutation.mutate(draft)}>
                            <Save className="h-3.5 w-3.5" />
                            <span>Save Suite Copy</span>
                          </Button>
                        </div>
                      </Card>
                    );
                  })}
                </div>

                <div className="space-y-4">
                  <h3 className="font-serif text-2xl font-medium text-ink">Dining &amp; Bar Outlets</h3>
                  {(data?.outlets ?? []).map((raw) => {
                    const draft = outletDrafts[raw.uuid] ?? raw;
                    const patch = (fields: Partial<CmsOutletRecord>) =>
                      setOutletDrafts((prev) => ({ ...prev, [raw.uuid]: { ...draft, ...fields } }));

                    return (
                      <Card key={raw.uuid} className="space-y-3">
                        <div className="flex items-center justify-between gap-2">
                          <div>
                            <Badge tone="neutral">{draft.type}</Badge>
                            <p className="mt-1 font-serif text-lg font-medium text-ink">{draft.name}</p>
                          </div>
                          <label className="inline-flex items-center gap-1.5 text-xs text-ink-secondary">
                            <input
                              type="checkbox"
                              checked={draft.is_active}
                              onChange={(e) => patch({ is_active: e.target.checked })}
                            />
                            <span>Published</span>
                          </label>
                        </div>
                        <input
                          type="text"
                          value={draft.name}
                          onChange={(e) => patch({ name: e.target.value })}
                          className="w-full rounded-control border border-border bg-surface px-3 py-1.5 text-sm text-ink"
                        />
                        <div className="grid gap-2 sm:grid-cols-2">
                          <input
                            type="text"
                            value={draft.location}
                            onChange={(e) => patch({ location: e.target.value })}
                            placeholder="Location"
                            className="rounded-control border border-border bg-surface px-3 py-1.5 text-sm text-ink"
                          />
                          <input
                            type="text"
                            value={draft.opening_hours}
                            onChange={(e) => patch({ opening_hours: e.target.value })}
                            placeholder="Opening Hours"
                            className="rounded-control border border-border bg-surface px-3 py-1.5 text-sm text-ink"
                          />
                        </div>
                        <textarea
                          rows={2}
                          value={draft.description}
                          onChange={(e) => patch({ description: e.target.value })}
                          className="w-full rounded-control border border-border bg-surface px-3 py-1.5 text-sm text-ink"
                        />
                        <div className="flex justify-end">
                          <Button size="sm" onClick={() => updateOutletEditorialMutation.mutate(draft)}>
                            <Save className="h-3.5 w-3.5" />
                            <span>Save Outlet Copy</span>
                          </Button>
                        </div>
                      </Card>
                    );
                  })}
                </div>
              </div>
            )}

            {/* TAB 4: MEDIA LIBRARY */}
            {tab === 'media' && (
              <div className="space-y-6">
                <Card>
                  <div className="flex items-center gap-2">
                    <Upload className="h-4 w-4 text-champagne-deep" />
                    <h3 className="font-serif text-xl font-medium text-ink">Upload or Replace Image Asset</h3>
                  </div>
                  <p className="mt-1 text-xs text-ink-secondary">
                    Use an existing key (such as <code className="font-mono">hero_home</code> or <code className="font-mono">room_deluxe</code>) to replace that photo live everywhere on the site, or enter a new key to use inside any CMS block or offer.
                  </p>
                  <form onSubmit={(e) => uploadMediaMutation.mutate(e)} className="mt-4 grid gap-3 sm:grid-cols-3">
                    <div>
                      <label className="text-[11px] font-semibold uppercase tracking-label text-ink-muted">Asset Key</label>
                      <input
                        required
                        type="text"
                        list="cms-asset-keys"
                        value={mediaKey}
                        onChange={(e) => setMediaKey(e.target.value)}
                        placeholder="e.g. hero_home or summer_terrace"
                        className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 font-mono text-xs text-ink"
                      />
                    </div>
                    <div>
                      <label className="text-[11px] font-semibold uppercase tracking-label text-ink-muted">Title</label>
                      <input
                        required
                        type="text"
                        value={mediaTitle}
                        onChange={(e) => setMediaTitle(e.target.value)}
                        placeholder="Maison Aurelia Dusk Facade"
                        className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm text-ink"
                      />
                    </div>
                    <div>
                      <label className="text-[11px] font-semibold uppercase tracking-label text-ink-muted">Category</label>
                      <select
                        value={mediaCategory}
                        onChange={(e) =>
                          setMediaCategory(
                            e.target.value as 'hero' | 'rooms' | 'dining' | 'spa' | 'events' | 'gallery' | 'editorial'
                          )
                        }
                        className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm text-ink"
                      >
                        <option value="hero">Hero</option>
                        <option value="rooms">Rooms &amp; Suites</option>
                        <option value="dining">Dining</option>
                        <option value="spa">Spa &amp; Pool</option>
                        <option value="events">Events</option>
                        <option value="gallery">Gallery</option>
                        <option value="editorial">Editorial</option>
                      </select>
                    </div>
                    <div className="sm:col-span-2">
                      <label className="text-[11px] font-semibold uppercase tracking-label text-ink-muted">Alt Description (Accessibility)</label>
                      <input
                        required
                        type="text"
                        value={mediaAlt}
                        onChange={(e) => setMediaAlt(e.target.value)}
                        placeholder="Warm limestone courtyard overlooking Ikoyi lagoon at dusk"
                        className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm text-ink"
                      />
                    </div>
                    <div>
                      <label className="text-[11px] font-semibold uppercase tracking-label text-ink-muted">Image File (JPG/PNG/WebP)</label>
                      <input
                        required
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        onChange={(e) => setMediaFile(e.target.files?.[0] ?? null)}
                        className="mt-1 block w-full text-xs text-ink-secondary"
                      />
                    </div>
                    <div className="sm:col-span-3 flex justify-end">
                      <Button type="submit" loading={uploadMediaMutation.isPending}>
                        <Upload className="h-3.5 w-3.5" />
                        <span>Upload &amp; Activate Asset</span>
                      </Button>
                    </div>
                  </form>
                </Card>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                  {(data?.media_assets ?? []).map((asset) => (
                    <Card key={asset.uuid} className="overflow-hidden p-0">
                      <div className="relative h-44 w-full bg-surface">
                        <img
                          src={asset.public_url}
                          alt={asset.alt_text}
                          className="h-full w-full object-cover"
                        />
                        <div className="absolute left-3 top-3">
                          <Badge tone="neutral">{asset.category}</Badge>
                        </div>
                      </div>
                      <div className="space-y-2 p-4">
                        <div className="flex items-start justify-between gap-2">
                          <div>
                            <p className="font-mono text-xs font-semibold text-champagne-deep">{asset.asset_key}</p>
                            <h4 className="font-serif text-base font-medium text-ink">{asset.title}</h4>
                          </div>
                          {asset.file_path && (
                            <button
                              type="button"
                              aria-label="Delete uploaded asset"
                              onClick={() => deleteMediaMutation.mutate(asset.uuid)}
                              className="rounded-control border border-border p-1.5 text-rose-500 hover:bg-rose-500/10"
                            >
                              <Trash2 className="h-3.5 w-3.5" />
                            </button>
                          )}
                        </div>
                        <p className="text-xs text-ink-secondary">{asset.alt_text}</p>
                      </div>
                    </Card>
                  ))}
                </div>
              </div>
            )}
          </>
        )}

        <datalist id="cms-asset-keys">
          {assetKeyOptions.map((key) => (
            <option key={key} value={key} />
          ))}
        </datalist>
      </div>
    </PortalLayout>
  );
}
