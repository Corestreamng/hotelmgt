import { useState } from 'react';
import { Link } from 'react-router-dom';
import { useMutation } from '@tanstack/react-query';
import { apiRequest } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { usePublicOverview } from '@/lib/cms';
import { formatMoney } from '@/lib/i18n';
import { PublicLayout } from '@/layouts/PublicLayout';
import { HotelImage } from '@/components/ui/HotelImage';
import { Badge, Button, Card, StatusBanner } from '@/components/ui/Primitives';

export function DiningPage() {
  const { currency } = useAuth();
  const { data } = usePublicOverview();
  const hero = data?.cms_blocks?.dining_hero;

  const culinaryOutlets = (data?.outlets ?? []).filter((o) => ['restaurant', 'bar', 'room_service'].includes(o.type));

  return (
    <PublicLayout>
      <section className="relative h-72 overflow-hidden bg-forest-deep text-ivory">
        <HotelImage imageKey={hero?.image_key || 'dining_hero'} priority className="h-full w-full opacity-65" />
        <div className="relative mx-auto flex h-full max-w-7xl flex-col justify-end px-4 pb-10 sm:px-6 lg:px-8">
          <p className="text-xs font-semibold uppercase tracking-editorial text-champagne-soft">
            {hero?.eyebrow || 'Culinary & Cellar'}
          </p>
          <h1 className="mt-2 font-serif text-4xl font-medium sm:text-5xl">
            {hero?.title || 'The Veranda, Amber Bar & In-Suite Dining'}
          </h1>
        </div>
      </section>

      <section className="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8 space-y-16">
        <div className="grid gap-4 sm:grid-cols-3 lg:grid-cols-6">
          {['restaurant_1', 'restaurant_2', 'restaurant_3', 'restaurant_4', 'bar_1', 'bar_2'].map((key) => (
            <HotelImage key={key} imageKey={key} className="h-36 w-full rounded-card" />
          ))}
        </div>

        {culinaryOutlets.map((outlet) => (
          <div key={outlet.uuid} className="space-y-6 border-t border-border pt-10">
            <div className="flex flex-wrap items-baseline justify-between gap-4">
              <div>
                <h2 className="font-serif text-3xl font-medium text-ink">{outlet.name}</h2>
                <p className="mt-1 text-sm text-ink-secondary">{outlet.description}</p>
              </div>
              <div className="text-xs uppercase tracking-label text-ink-muted">
                {outlet.location} &middot; {outlet.opening_hours}
              </div>
            </div>

            <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
              {outlet.menu_items.map((item) => (
                <div key={item.uuid} className="flex gap-3 rounded-card border border-border bg-surface-elevated p-3">
                  <HotelImage imageKey={item.image_key} className="h-20 w-20 shrink-0 rounded-control" />
                  <div className="min-w-0 flex-1">
                    <div className="flex items-start justify-between gap-2">
                      <h3 className="font-serif text-lg font-medium text-ink">{item.name}</h3>
                      <span className="shrink-0 text-xs font-semibold tabular-nums text-champagne-deep">
                        {formatMoney(item.price, currency)}
                      </span>
                    </div>
                    <p className="mt-1 text-xs text-ink-muted line-clamp-2">{item.description}</p>
                    <div className="mt-2 flex flex-wrap gap-1">
                      <Badge>{item.category}</Badge>
                      {(item.dietary_tags ?? []).map((tag) => (
                        <Badge key={tag} tone="champagne">{tag}</Badge>
                      ))}
                    </div>
                  </div>
                </div>
              ))}
            </div>
          </div>
        ))}
      </section>
    </PublicLayout>
  );
}

const FALLBACK_RITUALS = [
  {
    uuid: 'fallback-spa-1',
    title: 'Shea & Neroli Deep Restorative Ritual',
    duration_label: '90 min',
    price: '120000',
    description: 'Warm wildcrafted shea balm, neroli oil, basalt thermal stones.',
    badge_or_code: 'Soraia Mendes',
    category_label: 'Garden Pavilion',
  },
  {
    uuid: 'fallback-spa-2',
    title: 'Limestone Hammam & Black Soap Purification',
    duration_label: '75 min',
    price: '95000',
    description: 'Private steam chamber, eucalyptus savon noir exfoliation, cool lagoon mist.',
    badge_or_code: 'Amara Diallo',
    category_label: 'Thermal Chamber',
  },
  {
    uuid: 'fallback-spa-3',
    title: 'Botanical Facial Sculpt & Cryo Quartz',
    duration_label: '60 min',
    price: '88000',
    description: 'Lymphatic sculptural massage with hibiscus peptide serum.',
    badge_or_code: 'Kofi Mensah',
    category_label: 'Garden Pavilion',
  },
  {
    uuid: 'fallback-spa-4',
    title: 'Couples Thermal Pavilion Immersion',
    duration_label: '120 min',
    price: '215000',
    description: 'Private garden hydrotherapy suite with herbal tea ceremony.',
    badge_or_code: 'Soraia Mendes',
    category_label: 'Hydrotherapy Suite',
  },
];

export function SpaPage() {
  const { currency } = useAuth();
  const { data } = usePublicOverview();
  const hero = data?.cms_blocks?.spa_hero;
  const rituals = data?.cms_collections?.spa_treatment?.length ? data.cms_collections.spa_treatment : FALLBACK_RITUALS;

  const bookingOptions = rituals.map((r) => ({
    label: r.duration_label ? `${r.title} (${r.duration_label})` : r.title,
    price: Number(r.price || 95000),
    resource: r.badge_or_code || 'Soraia Mendes',
  }));

  return (
    <PublicLayout>
      <section className="relative h-72 overflow-hidden bg-forest-deep text-ivory">
        <HotelImage imageKey={hero?.image_key || 'spa_hero'} priority className="h-full w-full opacity-65" />
        <div className="relative mx-auto flex h-full max-w-7xl flex-col justify-end px-4 pb-10 sm:px-6 lg:px-8">
          <p className="text-xs font-semibold uppercase tracking-editorial text-champagne-soft">
            {hero?.eyebrow || 'Thermal & Botanical Wellness'}
          </p>
          <h1 className="mt-2 font-serif text-4xl font-medium sm:text-5xl">
            {hero?.title || 'Aurelia Botanical Spa'}
          </h1>
        </div>
      </section>
      <section className="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8 space-y-12">
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          {['spa_1', 'spa_2', 'spa_3', 'spa_4'].map((key) => (
            <HotelImage key={key} imageKey={key} className="h-56 w-full rounded-card" />
          ))}
        </div>
        <div className="grid gap-6 md:grid-cols-2">
          {rituals.map((ritual) => (
            <div key={ritual.uuid} className="rounded-card border border-border bg-surface-elevated p-6">
              <div className="flex items-baseline justify-between gap-2">
                <h2 className="font-serif text-2xl font-medium text-ink">{ritual.title}</h2>
                <span className="text-sm font-semibold tabular-nums text-champagne-deep">
                  {formatMoney(Number(ritual.price || 0), currency)}
                </span>
              </div>
              <p className="mt-1 text-xs uppercase tracking-label text-ink-muted">
                {ritual.duration_label || '60 min'} &middot; {ritual.category_label || 'Garden Pavilion'}
              </p>
              <p className="mt-3 text-sm text-ink-secondary">{ritual.description}</p>
            </div>
          ))}
        </div>
        <PublicServiceBookingPanel
          category="spa"
          title="Reserve Botanical Ritual with Cashless Deposit"
          options={bookingOptions}
        />
      </section>
    </PublicLayout>
  );
}

const FALLBACK_VENUES = [
  { uuid: 'v-1', category_label: 'ballroom', title: 'The Pavilion Ballroom', subtitle: 'Up to 180 seated · Acoustic timber ceiling', capacity_label: '180 seated', price: '1850000', image_key: 'ballroom_1' },
  { uuid: 'v-2', category_label: 'ballroom', title: 'Candlelit Garden Salon', subtitle: 'Up to 70 seated · Courtyard doors', capacity_label: '70 seated', price: '950000', image_key: 'ballroom_2' },
  { uuid: 'v-3', category_label: 'ballroom', title: 'Lagoon Cocktail Terrace', subtitle: 'Up to 120 standing · Sunset view', capacity_label: '120 standing', price: '750000', image_key: 'ballroom_3' },
  { uuid: 'v-4', category_label: 'boardroom', title: 'Bourdillon Boardroom I', subtitle: '18 seats · Walnut table, dual 4K display, private pantry', capacity_label: '18 seats', price: '450000', image_key: 'meeting_1' },
  { uuid: 'v-5', category_label: 'boardroom', title: 'Private Screening & Briefing Lounge', subtitle: '24 seats · Acoustic linen walls, integrated conferencing', capacity_label: '24 seats', price: '550000', image_key: 'meeting_2' },
];

export function EventsPage() {
  const { data } = usePublicOverview();
  const hero = data?.cms_blocks?.events_hero;
  const venues = data?.cms_collections?.event_venue?.length ? data.cms_collections.event_venue : FALLBACK_VENUES;

  const ballrooms = venues.filter((v) => v.category_label !== 'boardroom');
  const boardrooms = venues.filter((v) => v.category_label === 'boardroom');

  const bookingOptions = venues.map((v) => ({
    label: v.title,
    price: Number(v.price || 650000),
    resource: v.title,
  }));

  return (
    <PublicLayout>
      <section className="relative h-72 overflow-hidden bg-forest-deep text-ivory">
        <HotelImage imageKey={hero?.image_key || 'events_hero'} priority className="h-full w-full opacity-65" />
        <div className="relative mx-auto flex h-full max-w-7xl flex-col justify-end px-4 pb-10 sm:px-6 lg:px-8">
          <p className="text-xs font-semibold uppercase tracking-editorial text-champagne-soft">
            {hero?.eyebrow || 'Assemblies & Salons'}
          </p>
          <h1 className="mt-2 font-serif text-4xl font-medium sm:text-5xl">
            {hero?.title || 'The Pavilion & Boardrooms'}
          </h1>
        </div>
      </section>
      <section className="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8 space-y-12">
        <div className="grid gap-6 md:grid-cols-3">
          {ballrooms.map((venue) => (
            <div key={venue.uuid} className="space-y-3">
              <HotelImage imageKey={venue.image_key} className="h-56 w-full rounded-card" />
              <h2 className="font-serif text-2xl font-medium text-ink">{venue.title}</h2>
              <p className="text-xs text-ink-muted uppercase tracking-label">
                {venue.subtitle || venue.capacity_label}
              </p>
            </div>
          ))}
        </div>
        {boardrooms.length > 0 && (
          <div className="grid gap-6 md:grid-cols-2 border-t border-border pt-10">
            {boardrooms.map((room) => (
              <div key={room.uuid} className="space-y-3">
                <HotelImage imageKey={room.image_key} className="h-64 w-full rounded-card" />
                <h2 className="font-serif text-2xl font-medium text-ink">{room.title}</h2>
                <p className="text-xs text-ink-muted uppercase tracking-label">
                  {room.subtitle || room.capacity_label}
                </p>
              </div>
            ))}
          </div>
        )}
        <PublicServiceBookingPanel
          category="event"
          title="Hold Pavilion or Boardroom Date (50% Cashless Deposit)"
          options={bookingOptions}
        />
      </section>
    </PublicLayout>
  );
}

function PublicServiceBookingPanel({
  category,
  title,
  options,
}: {
  category: 'spa' | 'event';
  title: string;
  options: Array<{ label: string; price: number; resource: string }>;
}) {
  const { currency } = useAuth();
  const [selectedIdx, setSelectedIdx] = useState(0);
  const [date, setDate] = useState(new Date(Date.now() + 86400000).toISOString().slice(0, 10));
  const [startTime, setStartTime] = useState('14:00');
  const [firstName, setFirstName] = useState('');
  const [lastName, setLastName] = useState('');
  const [email, setEmail] = useState('');
  const [method, setMethod] = useState<'card_online' | 'bank_transfer'>('card_online');
  const [confirmedRef, setConfirmedRef] = useState<string | null>(null);

  const selected = options[selectedIdx] ?? options[0];
  const deposit = Math.round(selected.price * 0.5);

  const bookMut = useMutation({
    mutationFn: () =>
      apiRequest<{ service_booking: { reference: string } }>('/public/services', {
        method: 'POST',
        body: JSON.stringify({
          category,
          service_name: selected.label,
          therapist_or_resource: selected.resource,
          scheduled_date: date,
          start_time: startTime,
          end_time: category === 'spa' ? '15:30' : '20:00',
          participants: category === 'spa' ? 1 : 12,
          price: selected.price,
          deposit_amount: deposit,
          charge_method: method,
          guest: { first_name: firstName, last_name: lastName, email },
        }),
      }),
    onSuccess: (res) => setConfirmedRef(res.service_booking.reference),
  });

  return (
    <Card className="p-6 space-y-4">
      <div className="flex flex-wrap items-baseline justify-between gap-2">
        <h2 className="font-serif text-2xl font-medium text-ink">{title}</h2>
        <span className="text-xs text-ink-muted">
          Required Deposit (50%): <strong className="text-ink font-mono">{formatMoney(deposit, currency)}</strong>
        </span>
      </div>
      {confirmedRef && (
        <StatusBanner tone="success" message={`Reservation ${confirmedRef} confirmed with cashless deposit ${formatMoney(deposit, currency)}.`} />
      )}
      <form
        onSubmit={(e) => {
          e.preventDefault();
          bookMut.mutate();
        }}
        className="grid gap-3 sm:grid-cols-3 text-xs"
      >
        <select value={selectedIdx} onChange={(e) => setSelectedIdx(Number(e.target.value))} className="sm:col-span-2 rounded-control border border-border bg-surface px-3 py-2">
          {options.map((opt, idx) => (
            <option key={opt.label} value={idx}>
              {opt.label} — {formatMoney(opt.price, currency)} ({opt.resource})
            </option>
          ))}
        </select>
        <input type="date" required value={date} onChange={(e) => setDate(e.target.value)} className="rounded-control border border-border bg-surface px-3 py-2" />
        <input required value={firstName} onChange={(e) => setFirstName(e.target.value)} placeholder="First name" className="rounded-control border border-border bg-surface px-3 py-2" />
        <input required value={lastName} onChange={(e) => setLastName(e.target.value)} placeholder="Last name" className="rounded-control border border-border bg-surface px-3 py-2" />
        <input required type="email" value={email} onChange={(e) => setEmail(e.target.value)} placeholder="Email address" className="rounded-control border border-border bg-surface px-3 py-2" />
        <input type="time" required value={startTime} onChange={(e) => setStartTime(e.target.value)} className="rounded-control border border-border bg-surface px-3 py-2" />
        <select value={method} onChange={(e) => setMethod(e.target.value as 'card_online' | 'bank_transfer')} className="rounded-control border border-border bg-surface px-3 py-2">
          <option value="card_online">Online Card Deposit (Monnify / Paystack)</option>
          <option value="bank_transfer">Bank Transfer Deposit</option>
        </select>
        <Button type="submit" loading={bookMut.isPending}>
          Pay Deposit ({formatMoney(deposit, currency)})
        </Button>
      </form>
    </Card>
  );
}

const FALLBACK_OFFERS = [
  { uuid: 'off-1', image_key: 'offer_1', title: 'Extended Sanctuary (5+ Nights)', description: '15% off flexible rates plus one chauffeured airport transfer.', badge_or_code: 'STAY5' },
  { uuid: 'off-2', image_key: 'offer_2', title: 'Atelier Direct Privilege', description: '15% seasonal privilege when booking direct with code AURELIA15.', badge_or_code: 'AURELIA15' },
  { uuid: 'off-3', image_key: 'offer_3', title: 'Hammam & Lagoon Weekend', description: 'Includes 90-minute botanical ritual and morning breakfast tray.', badge_or_code: 'BAR' },
];

export function OffersPage() {
  const { data } = usePublicOverview();
  const hero = data?.cms_blocks?.offers_hero;
  const offers = data?.cms_collections?.offer?.length ? data.cms_collections.offer : FALLBACK_OFFERS;

  return (
    <PublicLayout>
      <section className="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8 space-y-12">
        <div>
          <p className="text-xs font-semibold uppercase tracking-editorial text-champagne-deep">
            {hero?.eyebrow || 'Seasonal Privileges'}
          </p>
          <h1 className="mt-2 font-serif text-4xl font-medium text-ink sm:text-5xl">
            {hero?.title || 'Offers & Packages'}
          </h1>
          {hero?.subtitle && <p className="mt-3 max-w-2xl text-sm text-ink-secondary">{hero.subtitle}</p>}
        </div>
        <div className="grid gap-8 lg:grid-cols-3">
          {offers.map((offer) => (
            <div key={offer.uuid} className="flex flex-col justify-between rounded-card border border-border bg-surface-elevated p-4">
              <div>
                <HotelImage imageKey={offer.image_key} className="h-52 w-full rounded-control" />
                <h2 className="mt-4 font-serif text-2xl font-medium text-ink">{offer.title}</h2>
                <p className="mt-2 text-sm text-ink-secondary">{offer.description}</p>
              </div>
              <div className="mt-5 flex items-center justify-between border-t border-border pt-3">
                <span className="font-mono text-xs text-champagne-deep">
                  {offer.badge_or_code ? `CODE: ${offer.badge_or_code}` : 'SEASONAL PRIVILEGE'}
                </span>
                <Link
                  to={offer.badge_or_code ? `/book?promo=${offer.badge_or_code}` : '/book'}
                  className="text-xs font-semibold uppercase tracking-label text-forest"
                >
                  Apply &amp; Book
                </Link>
              </div>
            </div>
          ))}
        </div>
      </section>
    </PublicLayout>
  );
}

const FALLBACK_GALLERY = Array.from({ length: 12 }, (_, i) => ({
  uuid: `gal-${i + 1}`,
  image_key: `gallery_${i + 1}`,
  title: `Maison Aurelia Plate ${i + 1}`,
  category_label: 'Architecture',
}));

export function GalleryPage() {
  const { data } = usePublicOverview();
  const photos = data?.cms_collections?.gallery_photo?.length ? data.cms_collections.gallery_photo : FALLBACK_GALLERY;

  return (
    <PublicLayout>
      <section className="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8 space-y-8">
        <div>
          <p className="text-xs font-semibold uppercase tracking-editorial text-champagne-deep">Visual Monograph</p>
          <h1 className="mt-2 font-serif text-4xl font-medium text-ink sm:text-5xl">Gallery</h1>
        </div>
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          {photos.map((photo, idx) => (
            <div key={photo.uuid} className={idx % 5 === 0 ? 'sm:col-span-2' : ''}>
              <HotelImage imageKey={photo.image_key} className="h-72 w-full rounded-card" />
            </div>
          ))}
        </div>
      </section>
    </PublicLayout>
  );
}

const FALLBACK_TEAM = [
  { uuid: 'tm-1', image_key: 'team_1', title: 'Chidi Nwosu', subtitle: 'General Manager' },
  { uuid: 'tm-2', image_key: 'team_2', title: 'Laurent Moreau', subtitle: 'Executive Chef' },
  { uuid: 'tm-3', image_key: 'team_3', title: 'Soraia Mendes', subtitle: 'Spa Director' },
  { uuid: 'tm-4', image_key: 'team_4', title: 'Amara Okafor', subtitle: 'Head of Guest Experience' },
];

export function AboutPage() {
  const { data } = usePublicOverview();
  const story = data?.cms_blocks?.about_story;
  const team = data?.cms_collections?.team_member?.length ? data.cms_collections.team_member : FALLBACK_TEAM;

  return (
    <PublicLayout>
      <section className="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8 space-y-16">
        <div className="grid gap-10 lg:grid-cols-12 items-center">
          <div className="lg:col-span-6 space-y-4">
            <p className="text-xs font-semibold uppercase tracking-editorial text-champagne-deep">
              {story?.eyebrow || 'Heritage Since 1968'}
            </p>
            <h1 className="font-serif text-4xl font-medium text-ink sm:text-5xl">
              {story?.title || 'Our Story & Leadership'}
            </h1>
            <p className="text-sm text-ink-secondary leading-relaxed">
              {story?.body ||
                'Originally commissioned as a modernist private residence on Bourdillon Crescent in 1968, the property was restored in limestone, timber, and brushed bronze into a twenty-four room sanctuary dedicated to calm West African hospitality.'}
            </p>
          </div>
          <div className="lg:col-span-6">
            <HotelImage imageKey={story?.image_key || 'about_story'} className="h-96 w-full rounded-card" />
          </div>
        </div>

        <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
          {team.map((member) => (
            <div key={member.uuid}>
              <HotelImage imageKey={member.image_key} className="h-72 w-full rounded-card" />
              <h2 className="mt-3 font-serif text-xl font-medium text-ink">{member.title}</h2>
              <p className="text-xs uppercase tracking-label text-ink-muted">{member.subtitle}</p>
            </div>
          ))}
        </div>

        <div className="space-y-4 border-t border-border pt-10">
          <h2 className="font-serif text-3xl font-medium text-ink">Location &amp; Arrival</h2>
          <p className="text-sm text-ink-secondary">14 Bourdillon Crescent, Ikoyi, Lagos &middot; Private helipad &amp; airport transfers coordinated by concierge.</p>
          <HotelImage imageKey="location_map_static" className="h-72 w-full rounded-card border border-border" />
        </div>
      </section>
    </PublicLayout>
  );
}
