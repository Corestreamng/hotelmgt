import { useState } from 'react';
import { Link } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { ArrowRight, Check } from 'lucide-react';
import { apiRequest } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { formatMoney } from '@/lib/i18n';
import { PublicLayout } from '@/layouts/PublicLayout';
import { HotelImage } from '@/components/ui/HotelImage';
import { Skeleton } from '@/components/ui/Primitives';

interface RoomTypeDto {
  uuid: string;
  slug: string;
  name: string;
  subtitle: string;
  description: string;
  max_adults: number;
  max_children: number;
  size_sqm: number;
  bed_configuration: string;
  base_rate: string;
  amenities: string[];
  image_keys: string[];
}

export function RoomsPage() {
  const { currency } = useAuth();
  const [selectedPhotos, setSelectedPhotos] = useState<Record<string, number>>({});

  const { data: roomTypes = [], isLoading } = useQuery({
    queryKey: ['public-room-types'],
    queryFn: () => apiRequest<RoomTypeDto[]>('/public/room-types'),
  });

  return (
    <PublicLayout>
      <section className="relative h-80 overflow-hidden bg-forest-deep text-ivory">
        <HotelImage imageKey="rooms_hero" priority className="h-full w-full opacity-65" />
        <div className="absolute inset-0 bg-gradient-to-t from-forest-deep/90 to-transparent" />
        <div className="relative mx-auto flex h-full max-w-7xl flex-col justify-end px-4 pb-10 sm:px-6 lg:px-8">
          <p className="text-xs font-semibold uppercase tracking-editorial text-champagne-soft">Twenty-Four Accommodations</p>
          <h1 className="mt-2 font-serif text-4xl font-medium sm:text-5xl">Rooms &amp; Suites</h1>
        </div>
      </section>

      <section className="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8 space-y-16">
        <div className="overflow-hidden rounded-card border border-border">
          <HotelImage imageKey="suites_hero" className="h-56 w-full" />
        </div>

        {isLoading ? (
          <div className="space-y-8">
            <Skeleton className="h-80 w-full" />
            <Skeleton className="h-80 w-full" />
          </div>
        ) : (
          roomTypes.map((rt, idx) => {
            const activePhotoIdx = selectedPhotos[rt.uuid] ?? 0;
            const activeKey = rt.image_keys[activePhotoIdx] ?? rt.image_keys[0];

            return (
              <article
                key={rt.uuid}
                className="grid gap-8 border-b border-border pb-14 lg:grid-cols-12 lg:items-start"
              >
                <div className={`lg:col-span-7 space-y-3 ${idx % 2 === 1 ? 'lg:order-2' : ''}`}>
                  <div className="overflow-hidden rounded-card border border-border">
                    <HotelImage imageKey={activeKey} className="h-80 w-full sm:h-96" />
                  </div>
                  <div className="grid grid-cols-5 gap-2">
                    {rt.image_keys.map((key, pIdx) => (
                      <button
                        key={key}
                        type="button"
                        onClick={() => setSelectedPhotos((prev) => ({ ...prev, [rt.uuid]: pIdx }))}
                        aria-label={`View ${rt.name} photo ${pIdx + 1}`}
                        className={`overflow-hidden rounded-control border-2 ${
                          activePhotoIdx === pIdx ? 'border-champagne' : 'border-transparent opacity-75 hover:opacity-100'
                        }`}
                      >
                        <HotelImage imageKey={key} className="h-16 w-full" />
                      </button>
                    ))}
                  </div>
                </div>

                <div className={`lg:col-span-5 space-y-4 ${idx % 2 === 1 ? 'lg:order-1' : ''}`}>
                  <div className="flex items-baseline justify-between gap-2">
                    <h2 className="font-serif text-3xl font-medium text-ink">{rt.name}</h2>
                    <span className="font-serif text-2xl tabular-nums text-champagne-deep">
                      {formatMoney(rt.base_rate, currency)}
                      <span className="font-sans text-xs text-ink-muted"> / night</span>
                    </span>
                  </div>
                  <p className="text-xs font-semibold uppercase tracking-label text-ink-muted">
                    {rt.size_sqm} m² &middot; Up to {rt.max_adults} adults, {rt.max_children} children &middot; {rt.bed_configuration}
                  </p>
                  <p className="text-sm text-ink-secondary leading-relaxed">{rt.description}</p>
                  <ul className="grid grid-cols-1 gap-1.5 pt-2 sm:grid-cols-2">
                    {rt.amenities.map((am) => (
                      <li key={am} className="flex items-center gap-2 text-xs text-ink-secondary">
                        <Check className="h-3.5 w-3.5 text-champagne shrink-0" strokeWidth={1.8} aria-hidden="true" />
                        <span>{am}</span>
                      </li>
                    ))}
                  </ul>
                  <div className="pt-4">
                    <Link
                      to={`/book?room_type=${rt.slug}`}
                      className="inline-flex items-center gap-2 rounded-control bg-forest px-5 py-2.5 text-xs font-semibold uppercase tracking-label text-ink-inverse hover:bg-forest-deep"
                    >
                      <span>Check Dates &amp; Reserve</span>
                      <ArrowRight className="h-3.5 w-3.5" strokeWidth={1.6} aria-hidden="true" />
                    </Link>
                  </div>
                </div>
              </article>
            );
          })
        )}
      </section>
    </PublicLayout>
  );
}
