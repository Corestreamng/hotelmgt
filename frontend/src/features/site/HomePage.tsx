import { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { motion } from 'framer-motion';
import { ArrowRight, Calendar, MapPin, ShieldCheck } from 'lucide-react';
import { useAuth } from '@/lib/auth';
import { usePublicOverview } from '@/lib/cms';
import { formatMoney, t } from '@/lib/i18n';
import { getPropertyBrand } from '@/config/property';
import { PublicLayout } from '@/layouts/PublicLayout';
import { HotelImage } from '@/components/ui/HotelImage';
import { Button, Skeleton } from '@/components/ui/Primitives';

export function HomePage() {
  const { locale, currency } = useAuth();
  const brand = getPropertyBrand();
  const navigate = useNavigate();
  const today = new Date().toISOString().slice(0, 10);
  const twoDays = new Date(Date.now() + 2 * 86400000).toISOString().slice(0, 10);

  const [checkIn, setCheckIn] = useState(today);
  const [checkOut, setCheckOut] = useState(twoDays);
  const [adults, setAdults] = useState(2);
  const [promo, setPromo] = useState('');

  const { data, isLoading } = usePublicOverview();

  const heroBlock = data?.cms_blocks?.home_hero;
  const storyBlock = data?.cms_blocks?.home_story;
  const diningSplit = data?.cms_blocks?.home_dining_split;
  const spaSplit = data?.cms_blocks?.home_spa_split;
  const experiences = data?.cms_collections?.experience ?? [
    { uuid: 'exp-1', collection_type: 'experience', slug: 'lagoon-charter', title: 'Private Lagoon Charter', subtitle: null, category_label: null, description: null, price: null, duration_label: null, capacity_label: null, badge_or_code: null, image_key: 'experiences_1', sort_order: 1, is_published: true },
    { uuid: 'exp-2', collection_type: 'experience', slug: 'chauffeur', title: 'Chauffeured Airport Arrival', subtitle: null, category_label: null, description: null, price: null, duration_label: null, capacity_label: null, badge_or_code: null, image_key: 'experiences_2', sort_order: 2, is_published: true },
    { uuid: 'exp-3', collection_type: 'experience', slug: 'gallery-walk', title: 'Ikoyi Private Gallery Walk', subtitle: null, category_label: null, description: null, price: null, duration_label: null, capacity_label: null, badge_or_code: null, image_key: 'experiences_3', sort_order: 3, is_published: true },
    { uuid: 'exp-4', collection_type: 'experience', slug: 'chef-tasting', title: 'Chef Garden Tasting', subtitle: null, category_label: null, description: null, price: null, duration_label: null, capacity_label: null, badge_or_code: null, image_key: 'experiences_4', sort_order: 4, is_published: true },
  ];

  const handleSearch = (e: React.FormEvent) => {
    e.preventDefault();
    const params = new URLSearchParams({ check_in: checkIn, check_out: checkOut, adults: String(adults) });
    if (promo.trim()) params.set('promo', promo.trim());
    navigate(`/book?${params.toString()}`);
  };

  const featuredRooms = data?.room_types.filter((r) => r.is_featured).slice(0, 3) ?? [];

  return (
    <PublicLayout>
      {/* Full-bleed Hero */}
      <section className="relative min-h-[78vh] overflow-hidden bg-forest-deep text-ivory">
        <HotelImage imageKey={heroBlock?.image_key || 'hero_home'} priority className="absolute inset-0 h-full w-full opacity-80" />
        <div className="absolute inset-0 bg-gradient-to-t from-forest-deep/90 via-forest-deep/40 to-transparent" />

        <div className="relative mx-auto flex min-h-[78vh] max-w-7xl flex-col justify-end px-4 pb-12 pt-24 sm:px-6 lg:px-8">
          <motion.div
            initial={{ opacity: 0, y: 18 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.7, ease: 'easeOut' }}
            className="max-w-3xl"
          >
            <p className="text-xs font-semibold uppercase tracking-editorial text-champagne-soft">
              {heroBlock?.eyebrow || brand.address}
            </p>
            <h1 className="mt-4 font-serif text-5xl font-medium tracking-tight sm:text-6xl lg:text-7xl">
              {heroBlock?.title || 'Limestone calm, tailored to unhurried stays.'}
            </h1>
            <p className="mt-5 max-w-xl text-base text-stone-200">
              {heroBlock?.subtitle ||
                'Twenty-four residences arranged around a private olive courtyard, wood-fired coastal dining, and a thermal botanical spa.'}
            </p>
          </motion.div>

          {/* Availability Bar */}
          <form
            onSubmit={handleSearch}
            aria-label="Check suite availability"
            className="mt-10 grid gap-3 rounded-card border border-ivory/30 bg-surface-elevated p-4 text-ink shadow-xl sm:grid-cols-2 lg:grid-cols-5"
          >
            <div>
              <label htmlFor="hero-checkin" className="block text-[11px] font-semibold uppercase tracking-label text-ink-muted">
                {t(locale, 'checkIn')}
              </label>
              <input
                id="hero-checkin"
                type="date"
                min={today}
                required
                value={checkIn}
                onChange={(e) => setCheckIn(e.target.value)}
                className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm"
              />
            </div>
            <div>
              <label htmlFor="hero-checkout" className="block text-[11px] font-semibold uppercase tracking-label text-ink-muted">
                {t(locale, 'checkOut')}
              </label>
              <input
                id="hero-checkout"
                type="date"
                min={checkIn}
                required
                value={checkOut}
                onChange={(e) => setCheckOut(e.target.value)}
                className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm"
              />
            </div>
            <div>
              <label htmlFor="hero-adults" className="block text-[11px] font-semibold uppercase tracking-label text-ink-muted">
                {t(locale, 'guests')}
              </label>
              <select
                id="hero-adults"
                value={adults}
                onChange={(e) => setAdults(Number(e.target.value))}
                className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm"
              >
                {[1, 2, 3, 4].map((n) => (
                  <option key={n} value={n}>
                    {n} {n === 1 ? 'Adult' : 'Adults'}
                  </option>
                ))}
              </select>
            </div>
            <div>
              <label htmlFor="hero-promo" className="block text-[11px] font-semibold uppercase tracking-label text-ink-muted">
                Privilege Code
              </label>
              <input
                id="hero-promo"
                type="text"
                value={promo}
                onChange={(e) => setPromo(e.target.value)}
                placeholder="e.g. AURELIA15"
                className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm uppercase"
              />
            </div>
            <div className="flex items-end">
              <Button type="submit" size="lg" className="w-full">
                <Calendar className="h-4 w-4" strokeWidth={1.6} aria-hidden="true" />
                <span>{t(locale, 'searchAvailability')}</span>
              </Button>
            </div>
          </form>
        </div>
      </section>

      {/* Asymmetric Editorial Introduction */}
      <section className="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8">
        <div className="grid items-center gap-12 lg:grid-cols-12">
          <div className="lg:col-span-5 space-y-5">
            <p className="text-xs font-semibold uppercase tracking-editorial text-champagne-deep">
              {storyBlock?.eyebrow || 'Architecture & Tempo'}
            </p>
            <h2 className="font-serif text-4xl font-medium text-ink">
              {storyBlock?.title || 'A house built for quiet mornings and long lagoon evenings.'}
            </h2>
            <p className="text-base text-ink-secondary">
              {storyBlock?.body ||
                'Designed in warm Nigerian walnut, hand-honed limestone, and brushed bronze, Maison Aurelia strips away hotel theatre in favour of attentive, unhurried care. Every check-in, dining order, and settlement runs cashlessly through one private guest sanctuary.'}
            </p>
            <div className="flex items-center gap-2 text-xs text-ink-muted">
              <ShieldCheck className="h-4 w-4 text-champagne" strokeWidth={1.6} aria-hidden="true" />
              <span>Strictly cashless · Monnify, Paystack, Flutterwave &amp; verified transfers</span>
            </div>
            <div className="pt-2">
              <Link to={storyBlock?.cta_url || '/about'} className="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-label text-forest hover:text-champagne-deep">
                <span>{storyBlock?.cta_label || 'Read our story'}</span>
                <ArrowRight className="h-4 w-4" strokeWidth={1.6} aria-hidden="true" />
              </Link>
            </div>
          </div>
          <div className="lg:col-span-7 grid grid-cols-12 gap-4">
            <div className="col-span-8">
              <HotelImage imageKey={storyBlock?.image_key || 'hero_video_poster'} className="h-80 w-full rounded-card" />
            </div>
            <div className="col-span-4 pt-8">
              <HotelImage imageKey={storyBlock?.secondary_image_key || 'about_story'} className="h-80 w-full rounded-card" />
            </div>
          </div>
        </div>
      </section>

      {/* Featured Suites */}
      <section className="border-y border-border bg-surface-subtle/50 py-20">
        <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
          <div className="flex flex-wrap items-end justify-between gap-4">
            <div>
              <p className="text-xs font-semibold uppercase tracking-editorial text-champagne-deep">The Residences</p>
              <h2 className="mt-2 font-serif text-4xl font-medium text-ink">Rooms &amp; Suites</h2>
            </div>
            <Link to="/rooms" className="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-label text-forest hover:text-champagne-deep">
              <span>Explore all 5 categories</span>
              <ArrowRight className="h-4 w-4" strokeWidth={1.6} aria-hidden="true" />
            </Link>
          </div>

          <div className="mt-10 grid gap-8 lg:grid-cols-3">
            {isLoading
              ? [1, 2, 3].map((i) => <Skeleton key={i} className="h-96 w-full" />)
              : featuredRooms.map((room, idx) => (
                  <article key={room.uuid} className={`group flex flex-col justify-between ${idx === 1 ? 'lg:translate-y-6' : ''}`}>
                    <div>
                      <div className="overflow-hidden rounded-card border border-border">
                        <HotelImage imageKey={room.image_keys[0]} className="h-64 w-full transition-transform duration-500 group-hover:scale-[1.02]" />
                      </div>
                      <div className="mt-4 flex items-baseline justify-between gap-2">
                        <h3 className="font-serif text-2xl font-medium text-ink">{room.name}</h3>
                        <span className="text-sm font-semibold tabular-nums text-champagne-deep">
                          {formatMoney(room.base_rate, currency)} / night
                        </span>
                      </div>
                      <p className="mt-1 text-xs uppercase tracking-label text-ink-muted">
                        {room.size_sqm} m² &middot; {room.bed_configuration}
                      </p>
                      <p className="mt-2 text-sm text-ink-secondary">{room.subtitle}</p>
                    </div>
                    <div className="mt-4">
                      <Link
                        to={`/book?room_type=${room.slug}`}
                        className="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-label text-forest hover:text-champagne-deep"
                      >
                        <span>Reserve Suite</span>
                        <ArrowRight className="h-3.5 w-3.5" strokeWidth={1.6} aria-hidden="true" />
                      </Link>
                    </div>
                  </article>
                ))}
          </div>
        </div>
      </section>

      {/* Dining & Spa Editorial Split */}
      <section className="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8 space-y-20">
        <div className="grid items-center gap-10 lg:grid-cols-12">
          <div className="lg:col-span-7 grid grid-cols-2 gap-4">
            <HotelImage imageKey={diningSplit?.image_key || 'dining_hero'} className="h-72 w-full rounded-card col-span-2" />
            <HotelImage imageKey="restaurant_1" className="h-48 w-full rounded-card" />
            <HotelImage imageKey={diningSplit?.secondary_image_key || 'bar_2'} className="h-48 w-full rounded-card" />
          </div>
          <div className="lg:col-span-5 space-y-4">
            <p className="text-xs font-semibold uppercase tracking-editorial text-champagne-deep">
              {diningSplit?.eyebrow || 'Culinary & Cellar'}
            </p>
            <h2 className="font-serif text-4xl font-medium text-ink">
              {diningSplit?.title || 'The Veranda & Amber Cellar'}
            </h2>
            <p className="text-sm text-ink-secondary">
              {diningSplit?.body ||
                'Chef Laurent Moreau pairs line-caught Atlantic sea bass and heirloom grains with open-fire wood cooking and natural grower champagnes. Dine beneath the olive trees or summon white-linen service directly to your terrace.'}
            </p>
            <Link to={diningSplit?.cta_url || '/dining'} className="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-label text-forest hover:text-champagne-deep">
              <span>{diningSplit?.cta_label || 'Inspect seasonal menus'}</span>
              <ArrowRight className="h-4 w-4" strokeWidth={1.6} aria-hidden="true" />
            </Link>
          </div>
        </div>

        <div className="grid items-center gap-10 lg:grid-cols-12">
          <div className="lg:col-span-5 space-y-4 order-2 lg:order-1">
            <p className="text-xs font-semibold uppercase tracking-editorial text-champagne-deep">
              {spaSplit?.eyebrow || 'Wellness'}
            </p>
            <h2 className="font-serif text-4xl font-medium text-ink">
              {spaSplit?.title || 'Aurelia Botanical Spa'}
            </h2>
            <p className="text-sm text-ink-secondary">
              {spaSplit?.body ||
                'Limestone thermal pools, private steam hammams, and unhurried West African shea and neroli body rituals curated by Spa Director Soraia Mendes.'}
            </p>
            <Link to={spaSplit?.cta_url || '/spa'} className="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-label text-forest hover:text-champagne-deep">
              <span>{spaSplit?.cta_label || 'View treatments & thermal suites'}</span>
              <ArrowRight className="h-4 w-4" strokeWidth={1.6} aria-hidden="true" />
            </Link>
          </div>
          <div className="lg:col-span-7 grid grid-cols-2 gap-4 order-1 lg:order-2">
            <HotelImage imageKey={spaSplit?.image_key || 'spa_hero'} className="h-72 w-full rounded-card col-span-2" />
            <HotelImage imageKey="spa_1" className="h-48 w-full rounded-card" />
            <HotelImage imageKey={spaSplit?.secondary_image_key || 'spa_2'} className="h-48 w-full rounded-card" />
          </div>
        </div>
      </section>

      {/* Experiences & Reviews */}
      <section className="border-t border-border bg-surface-subtle/40 py-20">
        <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
          <div className="grid gap-12 lg:grid-cols-2">
            <div>
              <p className="text-xs font-semibold uppercase tracking-editorial text-champagne-deep">Privileges &amp; Experiences</p>
              <h2 className="mt-2 font-serif text-3xl font-medium text-ink">Curated Beyond the Threshold</h2>
              <div className="mt-6 grid grid-cols-2 gap-4">
                {experiences.map((exp) => (
                  <Link key={exp.uuid} to="/offers" className="group block">
                    <HotelImage imageKey={exp.image_key} className="h-40 w-full rounded-card" />
                    <div className="mt-2 text-sm font-medium text-ink group-hover:text-champagne-deep">{exp.title}</div>
                  </Link>
                ))}
              </div>
            </div>

            <div>
              <p className="text-xs font-semibold uppercase tracking-editorial text-champagne-deep">Guest Notes</p>
              <h2 className="mt-2 font-serif text-3xl font-medium text-ink">Impressions from Recent Stays</h2>
              <div className="mt-6 space-y-4">
                {(data?.reviews ?? []).map((rev) => (
                  <blockquote key={rev.uuid} className="rounded-card border border-border bg-surface-elevated p-5">
                    <p className="font-serif text-lg italic text-ink">“{rev.comment}”</p>
                    <footer className="mt-3 flex items-center justify-between text-xs text-ink-muted">
                      <span>
                        {rev.guest?.first_name} {rev.guest?.last_name}
                      </span>
                      <span className="uppercase tracking-label text-champagne-deep">{rev.overall_rating}.0 / 5.0</span>
                    </footer>
                  </blockquote>
                ))}
                <div className="rounded-card border border-border bg-forest p-5 text-ivory flex items-center justify-between gap-4">
                  <div className="flex items-center gap-3">
                    <MapPin className="h-5 w-5 text-champagne-soft shrink-0" strokeWidth={1.6} aria-hidden="true" />
                    <div>
                      <div className="font-serif text-lg">{brand.address}</div>
                      <div className="text-xs text-stone-300">25 minutes from Murtala Muhammed Executive Jet Terminal</div>
                    </div>
                  </div>
                  <Link to="/about" className="text-xs font-semibold uppercase tracking-label text-champagne-soft">
                    Directions
                  </Link>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
    </PublicLayout>
  );
}
