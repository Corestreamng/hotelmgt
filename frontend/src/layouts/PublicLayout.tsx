import React, { useState } from 'react';
import { Link, NavLink } from 'react-router-dom';
import { LayoutDashboard, Menu, X } from 'lucide-react';
import { useAuth } from '@/lib/auth';
import { Currency, Locale, t } from '@/lib/i18n';
import { getPropertyBrand } from '@/config/property';
import { HotelImage } from '@/components/ui/HotelImage';

export function PublicLayout({ children }: { children: React.ReactNode }) {
  const { user, locale, setLocale, currency, setCurrency } = useAuth();
  const [mobileOpen, setMobileOpen] = useState(false);
  const brand = getPropertyBrand();

  const navItems = [
    ['/', t(locale, 'brand') === 'Maison Aurelia' ? 'Sanctuary' : 'Home'],
    ['/rooms', t(locale, 'roomsSuites')],
    ['/dining', t(locale, 'dining')],
    ['/spa', t(locale, 'spa')],
    ['/events', t(locale, 'events')],
    ['/offers', t(locale, 'offers')],
    ['/gallery', t(locale, 'gallery')],
    ['/about', t(locale, 'about')],
  ];

  const portalLink = user
    ? user.roles.includes('guest')
      ? ['/guest', t(locale, 'guestPortal')]
      : user.roles.includes('admin')
      ? ['/admin', 'Admin Console']
      : user.roles.some((r) => ['manager', 'accountant'].includes(r))
      ? ['/management', 'Management BI']
      : ['/staff/front-desk', t(locale, 'staffPortal')]
    : ['/login', t(locale, 'signIn')];

  return (
    <div className="min-h-screen bg-surface text-ink flex flex-col">
      <a href="#main-content" className="skip-link visually-hidden">
        Skip to main content
      </a>

      <header className="sticky top-0 z-40 border-b border-border bg-surface/95 backdrop-blur-sm">
        <div className="mx-auto flex max-w-7xl items-center justify-between gap-2 px-4 py-3 sm:px-6 lg:px-8">
          <Link to="/" className="shrink-0" aria-label="Maison Aurelia Home">
            <HotelImage imageKey="logo_primary" className="h-7 w-auto xl:h-8" priority />
          </Link>

          <nav aria-label="Primary" className="hidden items-center gap-3.5 xl:gap-5 lg:flex">
            {navItems.slice(1).map(([to, label]) => (
              <NavLink
                key={to}
                to={to}
                className={({ isActive }) =>
                  `whitespace-nowrap text-[11px] xl:text-xs font-medium uppercase tracking-label transition-colors ${
                    isActive ? 'text-champagne-deep' : 'text-ink-secondary hover:text-ink'
                  }`
                }
              >
                {label}
              </NavLink>
            ))}
          </nav>

          <div className="hidden items-center gap-2 md:flex">
            <label htmlFor="pub-lang" className="visually-hidden">
              Language
            </label>
            <select
              id="pub-lang"
              value={locale}
              onChange={(e) => setLocale(e.target.value as Locale)}
              className="rounded-control border border-border bg-surface-elevated px-2 py-1 text-xs text-ink-secondary"
            >
              <option value="en">EN</option>
              <option value="fr">FR</option>
              <option value="ar">AR</option>
            </select>

            <label htmlFor="pub-currency" className="visually-hidden">
              Currency
            </label>
            <select
              id="pub-currency"
              value={currency}
              onChange={(e) => setCurrency(e.target.value as Currency)}
              className="rounded-control border border-border bg-surface-elevated px-2 py-1 text-xs text-ink-secondary"
            >
              <option value="NGN">NGN</option>
              <option value="USD">USD</option>
              <option value="EUR">EUR</option>
              <option value="GBP">GBP</option>
            </select>

            <Link
              to={user ? '/dashboard' : '/login'}
              className="inline-flex items-center gap-1 whitespace-nowrap rounded-control border border-champagne/50 bg-champagne/10 px-2.5 py-1.5 text-xs font-semibold text-champagne-deep hover:bg-champagne/20"
            >
              <LayoutDashboard className="h-3.5 w-3.5" aria-hidden="true" />
              <span>Dashboard</span>
            </Link>

            <Link
              to={portalLink[0]}
              className="whitespace-nowrap rounded-control border border-border-strong px-2.5 py-1.5 text-xs font-medium text-ink hover:bg-surface-subtle"
            >
              {portalLink[1]}
            </Link>

            <Link
              to="/book"
              className="whitespace-nowrap rounded-control bg-forest px-3 py-1.5 text-xs font-semibold uppercase tracking-label text-ink-inverse hover:bg-forest-deep"
            >
              {t(locale, 'reserve')}
            </Link>
          </div>

          <button
            type="button"
            onClick={() => setMobileOpen((p) => !p)}
            aria-expanded={mobileOpen}
            aria-label="Toggle navigation menu"
            className="inline-flex h-10 w-10 items-center justify-center rounded-control border border-border lg:hidden"
          >
            {mobileOpen ? <X className="h-5 w-5" /> : <Menu className="h-5 w-5" />}
          </button>
        </div>

        {mobileOpen && (
          <nav aria-label="Mobile" className="border-t border-border bg-surface-elevated px-4 py-4 lg:hidden">
            <ul className="space-y-2">
              {navItems.map(([to, label]) => (
                <li key={to}>
                  <Link
                    to={to}
                    onClick={() => setMobileOpen(false)}
                    className="block rounded-control px-2 py-2 text-sm font-medium text-ink hover:bg-surface-subtle"
                  >
                    {label}
                  </Link>
                </li>
              ))}
              <li className="pt-2 flex flex-wrap gap-2">
                <Link
                  to={user ? '/dashboard' : '/login'}
                  onClick={() => setMobileOpen(false)}
                  className="inline-flex items-center gap-1.5 rounded-control border border-champagne/50 bg-champagne/10 px-3 py-2 text-xs font-semibold text-champagne-deep"
                >
                  <LayoutDashboard className="h-3.5 w-3.5" aria-hidden="true" />
                  <span>Dashboard</span>
                </Link>
                <Link
                  to={portalLink[0]}
                  onClick={() => setMobileOpen(false)}
                  className="rounded-control border border-border-strong px-3 py-2 text-xs font-medium"
                >
                  {portalLink[1]}
                </Link>
                <Link
                  to="/book"
                  onClick={() => setMobileOpen(false)}
                  className="rounded-control bg-forest px-4 py-2 text-xs font-semibold uppercase tracking-label text-ink-inverse"
                >
                  {t(locale, 'reserve')}
                </Link>
              </li>
            </ul>
          </nav>
        )}
      </header>

      <main id="main-content" tabIndex={-1} className="flex-1">
        {children}
      </main>

      <footer className="border-t border-border bg-forest text-ink-inverse">
        <div className="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 md:grid-cols-4 lg:px-8">
          <div className="md:col-span-2">
            <HotelImage imageKey="logo_light" className="h-8 w-auto" />
            <p className="mt-4 max-w-md text-sm text-stone-200">
              {brand.address}. Twenty-four limestone rooms and residences arranged around an olive courtyard, seasonal dining room, and thermal botanical spa.
            </p>
            <p className="mt-4 text-xs uppercase tracking-label text-champagne-soft">{t(locale, 'cashlessNotice')}</p>
          </div>
          <div>
            <h2 className="font-serif text-lg text-ivory">The House</h2>
            <ul className="mt-3 space-y-2 text-sm text-stone-200">
              <li><Link to="/rooms" className="hover:text-champagne-soft">Rooms &amp; Suites</Link></li>
              <li><Link to="/dining" className="hover:text-champagne-soft">The Veranda &amp; Amber Bar</Link></li>
              <li><Link to="/spa" className="hover:text-champagne-soft">Botanical Spa</Link></li>
              <li><Link to="/events" className="hover:text-champagne-soft">Pavilion &amp; Boardrooms</Link></li>
            </ul>
          </div>
          <div>
            <h2 className="font-serif text-lg text-ivory">Reservations &amp; Portals</h2>
            <ul className="mt-3 space-y-2 text-sm text-stone-200">
              <li><Link to="/book" className="hover:text-champagne-soft">Book Direct</Link></li>
              <li><Link to="/kiosk" className="hover:text-champagne-soft">Self Check-In Kiosk</Link></li>
              <li><Link to="/dashboard" className="hover:text-champagne-soft">Property Dashboard</Link></li>
              <li><Link to="/guest" className="hover:text-champagne-soft">Guest Portal</Link></li>
              <li><Link to="/login" className="hover:text-champagne-soft">Staff &amp; Management Sign-In</Link></li>
              <li className="pt-2 text-xs text-stone-300">{brand.phone} · {brand.email}</li>
            </ul>
          </div>
        </div>
      </footer>
    </div>
  );
}
