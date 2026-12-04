import React, { useEffect, useState } from 'react';
import { Link, NavLink, useNavigate } from 'react-router-dom';
import {
  BarChart3,
  BedDouble,
  Building2,
  ClipboardCheck,
  ConciergeBell,
  FilePenLine,
  LayoutDashboard,
  LogOut,
  LucideIcon,
  Menu,
  Moon,
  Package,
  Settings,
  Shield,
  Sun,
  UtensilsCrossed,
  Wifi,
  WifiOff,
  Wrench,
  X,
} from 'lucide-react';
import { useAuth } from '@/lib/auth';
import { useTheme } from '@/lib/theme';
import { Currency } from '@/lib/i18n';
import { HotelImage } from '@/components/ui/HotelImage';
import { CommandPalette } from '@/components/ui/CommandPalette';
import { NotificationsBell } from '@/components/ui/NotificationsBell';

interface NavEntry {
  to: string;
  label: string;
  icon: LucideIcon;
  visible: boolean;
}

export function PortalLayout({
  portalTitle,
  defaultDark = false,
  children,
}: {
  portalTitle: string;
  defaultDark?: boolean;
  children: React.ReactNode;
}) {
  const { user, logout, hasRole, hasPermission, currency, setCurrency } = useAuth();
  const { theme, setTheme, toggleTheme } = useTheme();
  const [sidebarOpen, setSidebarOpen] = useState(false);
  const [isOnline, setIsOnline] = useState(typeof navigator !== 'undefined' ? navigator.onLine : true);
  const navigate = useNavigate();

  useEffect(() => {
    const on = () => setIsOnline(true);
    const off = () => setIsOnline(false);
    window.addEventListener('online', on);
    window.addEventListener('offline', off);
    return () => {
      window.removeEventListener('online', on);
      window.removeEventListener('offline', off);
    };
  }, []);

  useEffect(() => {
    if (defaultDark && !localStorage.getItem('aurelia_theme_manual')) {
      setTheme('dark');
    }
  }, [defaultDark, setTheme]);

  const handleToggleTheme = () => {
    localStorage.setItem('aurelia_theme_manual', '1');
    toggleTheme();
  };

  const isStaffUser = user ? !hasRole('guest') || user.roles.length > 1 : false;

  const navEntries: NavEntry[] = [
    {
      to: '/dashboard',
      label: 'Dashboard',
      icon: LayoutDashboard,
      visible: true,
    },
    {
      to: '/guest',
      label: 'Guest Sanctuary',
      icon: ConciergeBell,
      visible: hasRole('guest') || hasRole('admin'),
    },
    {
      to: '/staff/front-desk',
      label: 'Front Desk & Rack',
      icon: BedDouble,
      visible: hasPermission('bookings.view_any'),
    },
    {
      to: '/staff/housekeeping',
      label: 'Housekeeping',
      icon: ClipboardCheck,
      visible: hasPermission('housekeeping.view'),
    },
    {
      to: '/staff/restaurant',
      label: 'Restaurant & Kitchen',
      icon: UtensilsCrossed,
      visible: hasPermission('dining.view') && isStaffUser,
    },
    {
      to: '/staff/maintenance',
      label: 'Maintenance & SLA',
      icon: Wrench,
      visible: hasPermission('maintenance.view'),
    },
    {
      to: '/staff/operations',
      label: 'Spa, Inventory & Shifts',
      icon: Package,
      visible: hasPermission('inventory.view') || hasPermission('spa_events.view') && isStaffUser,
    },
    {
      to: '/management',
      label: 'Management & Audit',
      icon: BarChart3,
      visible: hasPermission('reports.view'),
    },
    {
      to: '/cms',
      label: 'Website CMS',
      icon: FilePenLine,
      visible: hasPermission('cms.manage') || hasPermission('admin.settings'),
    },
    {
      to: '/admin',
      label: 'Admin Console',
      icon: Settings,
      visible: hasPermission('admin.users') || hasPermission('admin.rates') || hasPermission('admin.settings'),
    },
  ];

  const handleLogout = async () => {
    await logout();
    navigate('/login');
  };

  return (
    <div className="min-h-screen bg-surface text-ink flex">
      <a href="#portal-main" className="skip-link visually-hidden">
        Skip to workspace content
      </a>

      {/* Desktop Sidebar */}
      <aside className="hidden w-64 shrink-0 border-r border-border bg-surface-elevated lg:flex lg:flex-col">
        <div className="flex items-center justify-between border-b border-border px-5 py-4">
          <Link to="/" aria-label="Return to public hotel website">
            <HotelImage imageKey={theme === 'dark' ? 'logo_light' : 'logo_primary'} className="h-7 w-auto" />
          </Link>
        </div>

        <div className="px-5 py-3 border-b border-border">
          <div className="text-[10px] font-semibold uppercase tracking-editorial text-champagne">{portalTitle}</div>
          <div className="mt-0.5 truncate text-sm font-medium text-ink">{user?.name}</div>
          <div className="text-xs text-ink-muted uppercase tracking-wider">{user?.roles.join(', ')}</div>
        </div>

        <nav aria-label="Workspace navigation" className="flex-1 space-y-1 p-3">
          {navEntries
            .filter((item) => item.visible)
            .map((item) => {
              const Icon = item.icon;
              return (
                <NavLink
                  key={item.to}
                  to={item.to}
                  className={({ isActive }) =>
                    `flex items-center gap-2.5 rounded-control px-3 py-2 text-xs font-medium transition-colors ${
                      isActive
                        ? 'bg-forest text-ink-inverse'
                        : 'text-ink-secondary hover:bg-surface-subtle hover:text-ink'
                    }`
                  }
                >
                  <Icon className="h-4 w-4 shrink-0" strokeWidth={1.6} aria-hidden="true" />
                  <span>{item.label}</span>
                </NavLink>
              );
            })}
        </nav>

        <div className="border-t border-border p-3 space-y-2">
          <Link
            to="/rooms"
            className="flex items-center gap-2 rounded-control px-3 py-2 text-xs text-ink-secondary hover:bg-surface-subtle"
          >
            <Building2 className="h-4 w-4" strokeWidth={1.6} aria-hidden="true" />
            <span>Public Website</span>
          </Link>
          <button
            type="button"
            onClick={handleLogout}
            className="flex w-full items-center gap-2 rounded-control px-3 py-2 text-xs text-status-danger hover:bg-surface-subtle"
          >
            <LogOut className="h-4 w-4" strokeWidth={1.6} aria-hidden="true" />
            <span>Sign Out</span>
          </button>
        </div>
      </aside>

      {/* Mobile Drawer */}
      {sidebarOpen && (
        <div className="fixed inset-0 z-50 flex lg:hidden">
          <div className="w-72 border-r border-border bg-surface-elevated p-4 flex flex-col">
            <div className="flex items-center justify-between border-b border-border pb-3">
              <span className="font-serif text-lg">{portalTitle}</span>
              <button type="button" onClick={() => setSidebarOpen(false)} aria-label="Close navigation">
                <X className="h-5 w-5" />
              </button>
            </div>
            <nav aria-label="Mobile workspace" className="mt-4 flex-1 space-y-1">
              {navEntries
                .filter((i) => i.visible)
                .map((item) => {
                  const Icon = item.icon;
                  return (
                    <NavLink
                      key={item.to}
                      to={item.to}
                      onClick={() => setSidebarOpen(false)}
                      className={({ isActive }) =>
                        `flex items-center gap-2.5 rounded-control px-3 py-2 text-sm ${
                          isActive ? 'bg-forest text-ink-inverse' : 'text-ink-secondary hover:bg-surface-subtle'
                        }`
                      }
                    >
                      <Icon className="h-4 w-4" strokeWidth={1.6} aria-hidden="true" />
                      <span>{item.label}</span>
                    </NavLink>
                  );
                })}
            </nav>
            <button
              type="button"
              onClick={handleLogout}
              className="mt-4 flex items-center gap-2 rounded-control border border-border px-3 py-2 text-xs text-status-danger"
            >
              <LogOut className="h-4 w-4" />
              <span>Sign Out</span>
            </button>
          </div>
          <div className="flex-1 bg-black/50" onClick={() => setSidebarOpen(false)} />
        </div>
      )}

      {/* Main content */}
      <div className="flex-1 flex flex-col min-w-0">
        <header className="sticky top-0 z-30 flex items-center justify-between gap-2 border-b border-border bg-surface-elevated/95 px-3 py-2.5 backdrop-blur-sm sm:gap-3 sm:px-6">
          <div className="flex min-w-0 items-center gap-2 sm:gap-3">
            <button
              type="button"
              onClick={() => setSidebarOpen(true)}
              aria-label="Open workspace navigation"
              className="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-control border border-border lg:hidden"
            >
              <Menu className="h-4 w-4" />
            </button>
            {isStaffUser ? (
              <CommandPalette />
            ) : (
              <div className="flex min-w-0 items-center gap-2 text-xs font-semibold uppercase tracking-label text-ink-muted">
                <LayoutDashboard className="h-4 w-4 shrink-0 text-champagne" strokeWidth={1.6} aria-hidden="true" />
                <span className="truncate">{portalTitle}</span>
              </div>
            )}
          </div>

          <div className="flex shrink-0 items-center gap-1.5 sm:gap-2">
            <span
              title={isOnline ? 'Connected to live PMS API' : 'Offline mode: cached views active'}
              className={`hidden sm:inline-flex items-center gap-1 rounded-pill border px-2 py-1 text-[10px] font-semibold uppercase tracking-label ${
                isOnline ? 'border-status-success/40 text-status-success bg-status-success/10' : 'border-status-warning/40 text-status-warning bg-status-warning/10'
              }`}
            >
              {isOnline ? <Wifi className="h-3 w-3" aria-hidden="true" /> : <WifiOff className="h-3 w-3" aria-hidden="true" />}
              <span>{isOnline ? 'Online' : 'Offline Cache'}</span>
            </span>
            <Link
              to="/dashboard"
              className="hidden md:inline-flex items-center gap-1.5 rounded-control border border-border bg-surface px-2.5 py-1.5 text-xs font-medium text-ink hover:bg-surface-subtle"
            >
              <LayoutDashboard className="h-3.5 w-3.5 text-champagne" strokeWidth={1.6} aria-hidden="true" />
              <span>Dashboard</span>
            </Link>
            <label htmlFor="portal-currency" className="visually-hidden">
              Display Currency
            </label>
            <select
              id="portal-currency"
              value={currency}
              onChange={(e) => setCurrency(e.target.value as Currency)}
              className="rounded-control border border-border bg-surface px-2 py-1.5 text-xs text-ink"
            >
              <option value="NGN">NGN</option>
              <option value="USD">USD</option>
              <option value="EUR">EUR</option>
              <option value="GBP">GBP</option>
            </select>

            <button
              type="button"
              onClick={handleToggleTheme}
              aria-label={`Switch to ${theme === 'dark' ? 'light' : 'dark'} mode`}
              className="inline-flex h-9 w-9 items-center justify-center rounded-control border border-border bg-surface text-ink-secondary hover:text-ink"
            >
              {theme === 'dark' ? <Sun className="h-4 w-4" strokeWidth={1.6} /> : <Moon className="h-4 w-4" strokeWidth={1.6} />}
            </button>

            <NotificationsBell />
            <Link
              to="/security"
              aria-label="Security & Privacy Settings"
              className="inline-flex h-9 w-9 items-center justify-center rounded-control border border-border bg-surface text-ink-secondary hover:text-ink"
            >
              <Shield className="h-4 w-4" strokeWidth={1.6} />
            </Link>
          </div>
        </header>

        <main id="portal-main" tabIndex={-1} className="flex-1 p-4 sm:p-6 lg:p-8">
          {children}
        </main>
      </div>
    </div>
  );
}
