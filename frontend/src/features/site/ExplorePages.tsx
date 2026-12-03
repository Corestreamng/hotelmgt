import { useState } from 'react';
import { Link } from 'react-router-dom';
import { useMutation, useQuery } from '@tanstack/react-query';
import { apiRequest } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { formatMoney } from '@/lib/i18n';
import { PublicLayout } from '@/layouts/PublicLayout';
import { HotelImage } from '@/components/ui/HotelImage';
import { Badge, Button, Card, StatusBanner } from '@/components/ui/Primitives';

interface OutletDto {
  uuid: string;
  slug: string;
  name: string;
  type: string;
  description: string;
  location: string;
  opening_hours: string;
  menu_items: Array<{
    uuid: string;
    category: string;
    name: string;
    description: string;
    price: string;
    dietary_tags: string[];
    image_key: string;
  }>;
}

export function DiningPage() {
  const { currency } = useAuth();
  const { data } = useQuery({
    queryKey: ['public-overview'],
    queryFn: () => apiRequest<{ outlets: OutletDto[] }>('/public/overview'),
  });

  const culinaryOutlets = (data?.outlets ?? []).filter((o) => ['restaurant', 'bar', 'room_service'].includes(o.type));

  return (
    <PublicLayout>
      <section className="relative h-72 overflow-hidden bg-forest-deep text-ivory">
        <HotelImage imageKey="dining_hero" priority className="h-full w-full opacity-65" />
        <div className="relative mx-auto flex h-full max-w-7xl flex-col justify-end px-4 pb-10 sm:px-6 lg:px-8">
          <p className="text-xs font-semibold uppercase tracking-editorial text-champagne-soft">Culinary &amp; Cellar</p>
          <h1 className="mt-2 font-serif text-4xl font-medium sm:text-5xl">The Veranda, Amber Bar &amp; In-Suite Dining</h1>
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

export function SpaPage() {
  const { currency } = useAuth();
  const rituals = [
    ['Shea & Neroli Deep Restorative Ritual', '90 min', 120000, 'Warm wildcrafted shea balm, neroli oil, basalt thermal stones.'],
    ['Limestone Hammam & Black Soap Purification', '75 min', 95000, 'Private steam chamber, eucalyptus savon noir exfoliation, cool lagoon mist.'],
    ['Botanical Facial Sculpt & Cryo Quartz', '60 min', 88000, 'Lymphatic sculptural massage with hibiscus peptide serum.'],
    ['Couples Thermal Pavilion Immersion', '120 min', 215000, 'Private garden hydrotherapy suite with herbal tea ceremony.'],
  ] as const;

  return (
    <PublicLayout>
      <section className="relative h-72 overflow-hidden bg-forest-deep text-ivory">
        <HotelImage imageKey="spa_hero" priority className="h-full w-full opacity-65" />
        <div className="relative mx-auto flex h-full max-w-7xl flex-col justify-end px-4 pb-10 sm:px-6 lg:px-8">
          <p className="text-xs font-semibold uppercase tracking-editorial text-champagne-soft">Thermal &amp; Botanical Wellness</p>
          <h1 className="mt-2 font-serif text-4xl font-medium sm:text-5xl">Aurelia Botanical Spa</h1>
        </div>
      </section>
      <section className="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8 space-y-12">
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          {['spa_1', 'spa_2', 'spa_3', 'spa_4'].map((key) => (
            <HotelImage key={key} imageKey={key} className="h-56 w-full rounded-card" />
          ))}
        </div>
        <div className="grid gap-6 md:grid-cols-2">
          {rituals.map(([title, dur, price, desc]) => (
            <div key={title} className="rounded-card border border-border bg-surface-elevated p-6">
              <div className="flex items-baseline justify-between gap-2">
                <h2 className="font-serif text-2xl font-medium text-ink">{title}</h2>
                <span className="text-sm font-semibold tabular-nums text-champagne-deep">{formatMoney(price, currency)}</span>
              </div>
              <p className="mt-1 text-xs uppercase tracking-label text-ink-muted">{dur} &middot; Garden Pavilion</p>
              <p className="mt-3 text-sm text-ink-secondary">{desc}</p>
            </div>
          ))}
        </div>
        <PublicServiceBookingPanel
          category="spa"
          title="Reserve Botanical Ritual with Cashless Deposit"
          options={[
            { label: 'Shea & Neroli Deep Restorative Ritual (90 min)', price: 120000, resource: 'Soraia Mendes' },
            { label: 'Limestone Hammam & Black Soap Purification (75 min)', price: 95000, resource: 'Amara Diallo' },
            { label: 'Botanical Facial Sculpt & Cryo Quartz (60 min)', price: 88000, resource: 'Kofi Mensah' },
            { label: 'Couples Thermal Pavilion Immersion (120 min)', price: 215000, resource: 'Soraia Mendes' },
          ]}
        />
      </section>
    </PublicLayout>
  );
}

export function EventsPage() {
  return (
    <PublicLayout>
      <section className="relative h-72 overflow-hidden bg-forest-deep text-ivory">
        <HotelImage imageKey="events_hero" priority className="h-full w-full opacity-65" />
        <div className="relative mx-auto flex h-full max-w-7xl flex-col justify-end px-4 pb-10 sm:px-6 lg:px-8">
          <p className="text-xs font-semibold uppercase tracking-editorial text-champagne-soft">Assemblies &amp; Salons</p>
          <h1 className="mt-2 font-serif text-4xl font-medium sm:text-5xl">The Pavilion &amp; Boardrooms</h1>
        </div>
      </section>
      <section className="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8 space-y-12">
        <div className="grid gap-6 md:grid-cols-3">
          {[
            ['ballroom_1', 'The Pavilion Ballroom', 'Up to 180 seated · Acoustic timber ceiling'],
            ['ballroom_2', 'Candlelit Garden Salon', 'Up to 70 seated · Courtyard doors'],
            ['ballroom_3', 'Lagoon Cocktail Terrace', 'Up to 120 standing · Sunset view'],
          ].map(([key, name, meta]) => (
            <div key={key} className="space-y-3">
              <HotelImage imageKey={key} className="h-56 w-full rounded-card" />
              <h2 className="font-serif text-2xl font-medium text-ink">{name}</h2>
              <p className="text-xs text-ink-muted uppercase tracking-label">{meta}</p>
            </div>
          ))}
        </div>
        <div className="grid gap-6 md:grid-cols-2 border-t border-border pt-10">
          {[
            ['meeting_1', 'Bourdillon Boardroom I', '18 seats · Walnut table, dual 4K display, private pantry'],
            ['meeting_2', 'Private Screening & Briefing Lounge', '24 seats · Acoustic linen walls, integrated conferencing'],
          ].map(([key, name, meta]) => (
            <div key={key} className="space-y-3">
              <HotelImage imageKey={key} className="h-64 w-full rounded-card" />
              <h2 className="font-serif text-2xl font-medium text-ink">{name}</h2>
              <p className="text-xs text-ink-muted uppercase tracking-label">{meta}</p>
            </div>
          ))}
        </div>
        <PublicServiceBookingPanel
          category="event"
          title="Hold Pavilion or Boardroom Date (50% Cashless Deposit)"
          options={[
            { label: 'Bourdillon Boardroom I Full-Day Summit', price: 450000, resource: 'Bourdillon Boardroom I' },
            { label: 'Candlelit Garden Salon Private Dinner', price: 950000, resource: 'Limestone Courtyard Salon' },
            { label: 'The Pavilion Ballroom Full Reception', price: 1850000, resource: 'Aurelia Ballroom' },
          ]}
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

export function OffersPage() {
  return (
    <PublicLayout>
      <section className="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8 space-y-12">
        <div>
          <p className="text-xs font-semibold uppercase tracking-editorial text-champagne-deep">Seasonal Privileges</p>
          <h1 className="mt-2 font-serif text-4xl font-medium text-ink sm:text-5xl">Offers &amp; Packages</h1>
        </div>
        <div className="grid gap-8 lg:grid-cols-3">
          {[
            ['offer_1', 'Extended Sanctuary (5+ Nights)', '15% off flexible rates plus one chauffeured airport transfer.', 'STAY5'],
            ['offer_2', 'Atelier Direct Privilege', '15% seasonal privilege when booking direct with code AURELIA15.', 'AURELIA15'],
            ['offer_3', 'Hammam & Lagoon Weekend', 'Includes 90-minute botanical ritual and morning breakfast tray.', 'BAR'],
          ].map(([key, title, desc, code]) => (
            <div key={key} className="flex flex-col justify-between rounded-card border border-border bg-surface-elevated p-4">
              <div>
                <HotelImage imageKey={key} className="h-52 w-full rounded-control" />
                <h2 className="mt-4 font-serif text-2xl font-medium text-ink">{title}</h2>
                <p className="mt-2 text-sm text-ink-secondary">{desc}</p>
              </div>
              <div className="mt-5 flex items-center justify-between border-t border-border pt-3">
                <span className="font-mono text-xs text-champagne-deep">CODE: {code}</span>
                <Link to={`/book?promo=${code}`} className="text-xs font-semibold uppercase tracking-label text-forest">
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

export function GalleryPage() {
  return (
    <PublicLayout>
      <section className="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8 space-y-8">
        <div>
          <p className="text-xs font-semibold uppercase tracking-editorial text-champagne-deep">Visual Monograph</p>
          <h1 className="mt-2 font-serif text-4xl font-medium text-ink sm:text-5xl">Gallery</h1>
        </div>
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          {Array.from({ length: 12 }, (_, i) => `gallery_${i + 1}`).map((key, idx) => (
            <div key={key} className={idx % 5 === 0 ? 'sm:col-span-2' : ''}>
              <HotelImage imageKey={key} className="h-72 w-full rounded-card" />
            </div>
          ))}
        </div>
      </section>
    </PublicLayout>
  );
}

export function AboutPage() {
  return (
    <PublicLayout>
      <section className="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8 space-y-16">
        <div className="grid gap-10 lg:grid-cols-12 items-center">
          <div className="lg:col-span-6 space-y-4">
            <p className="text-xs font-semibold uppercase tracking-editorial text-champagne-deep">Heritage Since 1968</p>
            <h1 className="font-serif text-4xl font-medium text-ink sm:text-5xl">Our Story &amp; Leadership</h1>
            <p className="text-sm text-ink-secondary leading-relaxed">
              Originally commissioned as a modernist private residence on Bourdillon Crescent in 1968, the property was restored in limestone, timber, and brushed bronze into a twenty-four room sanctuary dedicated to calm West African hospitality.
            </p>
          </div>
          <div className="lg:col-span-6">
            <HotelImage imageKey="about_story" className="h-96 w-full rounded-card" />
          </div>
        </div>

        <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
          {[
            ['team_1', 'Chidi Nwosu', 'General Manager'],
            ['team_2', 'Laurent Moreau', 'Executive Chef'],
            ['team_3', 'Soraia Mendes', 'Spa Director'],
            ['team_4', 'Amara Okafor', 'Head of Guest Experience'],
          ].map(([key, name, role]) => (
            <div key={key}>
              <HotelImage imageKey={key} className="h-72 w-full rounded-card" />
              <h2 className="mt-3 font-serif text-xl font-medium text-ink">{name}</h2>
              <p className="text-xs uppercase tracking-label text-ink-muted">{role}</p>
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
