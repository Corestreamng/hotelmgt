import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import {
  Activity,
  ArrowRight,
  BarChart3,
  BedDouble,
  Building2,
  ClipboardCheck,
  ConciergeBell,
  Headphones,
  Leaf,
  Package,
  Settings,
  ShieldCheck,
  UtensilsCrossed,
  Wifi,
  WifiOff,
  Wrench,
} from 'lucide-react';
import { apiRequest } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { formatMoney } from '@/lib/i18n';
import { PortalLayout } from '@/layouts/PortalLayout';
import { Badge, Button, Card, Skeleton, StatTile } from '@/components/ui/Primitives';

interface DashboardSummaryDto {
  user: { name: string; roles: string[]; department: string | null };
  unread_notifications: number;
  properties: Array<{ uuid: string; code: string; name: string; city: string; rooms_count: number; status: string; is_flagship: boolean }>;
  platform_health: {
    version: string;
    database: string;
    redis_realtime: string;
    api_sla_uptime: string;
    support_desk: string;
    offline_sync_supported: boolean;
  };
  operations?: {
    occupied_rooms: number;
    total_sellable_rooms: number;
    occupancy_pct: number;
    dirty_rooms: number;
    arrivals_today: number | null;
    departures_today: number | null;
    waitlist_active: number | null;
    open_housekeeping: number | null;
    open_maintenance: number | null;
    active_kitchen_orders: number | null;
    outstanding_folios: number | null;
    latest_energy?: { reading_date: string; solar_kwh: string; grid_kwh: string; carbon_offset_kg: string; eco_suites_count: number } | null;
  };
  guest_summary?: {
    upcoming_or_active_stays: number;
    loyalty_tier: string;
    loyalty_points: number;
    active_stay?: { reference: string; status: string; digital_key_code: string | null; booking_rooms: Array<{ room?: { number: string }; room_type?: { name: string } }> } | null;
  };
}

export function PropertyDashboardPage() {
  const { currency, hasRole, hasPermission, user } = useAuth();
  const [isOnline, setIsOnline] = useState(typeof navigator !== 'undefined' ? navigator.onLine : true);
  const isStaffUser = user ? !hasRole('guest') || user.roles.length > 1 : false;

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

  const { data, isLoading } = useQuery({
    queryKey: ['property-dashboard-summary'],
    queryFn: () => apiRequest<DashboardSummaryDto>('/dashboard/summary'),
    refetchInterval: 20000,
  });

  const modules = [
    { to: '/guest', label: 'Guest Sanctuary', desc: 'Digital key, pre-check-in, dining & folio', icon: ConciergeBell, visible: hasRole('guest') || hasRole('admin') },
    { to: '/staff/front-desk', label: 'Front Desk, Tape Chart & Waitlist', desc: 'Arrivals, check-out, group blocks, fleet', icon: BedDouble, visible: hasPermission('bookings.view_any') },
    { to: '/staff/housekeeping', label: 'Housekeeping & Lost Vault', desc: 'Floor clean/inspect, minibar & valet billing', icon: ClipboardCheck, visible: hasPermission('housekeeping.view') },
    { to: '/staff/restaurant', label: 'Veranda POS & Kitchen KDS', desc: 'Course cart, allergy guard & table plan', icon: UtensilsCrossed, visible: hasPermission('dining.view') && isStaffUser },
    { to: '/staff/maintenance', label: 'Engineering, Plant & Energy', desc: 'SLA tickets, chillers/lifts & solar telemetry', icon: Wrench, visible: hasPermission('maintenance.view') },
    { to: '/staff/operations', label: 'Spa, Events BEO & Procurement', desc: 'Therapist grid, BEOs, POs & staff shifts', icon: Package, visible: hasPermission('inventory.view') || (hasPermission('spa_events.view') && isStaffUser) },
    { to: '/management', label: 'Executive BI, CompSet & Audit', desc: '14-day forecast, budgets, custom reports & ERP', icon: BarChart3, visible: hasPermission('reports.view') },
    { to: '/cms', label: 'Website CMS & Media Studio', desc: 'Edit homepage copy, offers, spa rituals, venues & photos', icon: Package, visible: hasPermission('cms.manage') || hasPermission('admin.settings') },
    { to: '/admin', label: 'Admin, Properties & OTA', desc: 'RBAC, rates, tax rules, properties & backups', icon: Settings, visible: hasPermission('admin.users') || hasPermission('admin.rates') || hasPermission('admin.settings') },
  ].filter((m) => m.visible);

  return (
    <PortalLayout portalTitle="Property Command Dashboard" defaultDark={isStaffUser}>
      <div className="space-y-6">
        <div className="flex flex-wrap items-end justify-between gap-4 border-b border-border pb-4">
          <div>
            <h1 className="font-serif text-3xl font-medium text-ink">
              Welcome back, {data?.user.name ?? user?.name}
            </h1>
            <p className="text-xs text-ink-muted">
              Unified Maison Aurelia command hub across reservations, operations, revenue intelligence, and guest services.
            </p>
          </div>
          <div className="flex flex-wrap items-center gap-2 text-xs">
            <Badge tone={isOnline ? 'success' : 'warning'}>
              {isOnline ? <Wifi className="h-3.5 w-3.5" aria-hidden="true" /> : <WifiOff className="h-3.5 w-3.5" aria-hidden="true" />}
              <span>{isOnline ? 'Cloud Live · Synced' : 'Offline Cache Mode Active'}</span>
            </Badge>
            <Link to="/kiosk">
              <Button size="sm" variant="outline">Lobby Self-Service Kiosk</Button>
            </Link>
          </div>
        </div>

        {isLoading || !data ? (
          <Skeleton className="h-64 w-full" />
        ) : (
          <>
            {data.operations ? (
              <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                <StatTile label="Occupancy Tonight" value={`${data.operations.occupancy_pct}%`} hint={`${data.operations.occupied_rooms}/${data.operations.total_sellable_rooms} suites`} accent />
                {data.operations.arrivals_today !== null && <StatTile label="Arrivals Due" value={data.operations.arrivals_today} hint={`${data.operations.departures_today ?? 0} departures`} />}
                {data.operations.waitlist_active !== null && <StatTile label="Active Waitlist" value={data.operations.waitlist_active} hint="Priority room requests" />}
                {data.operations.open_housekeeping !== null && <StatTile label="Housekeeping Turns" value={data.operations.open_housekeeping} hint={`${data.operations.dirty_rooms} dirty suites`} />}
                {data.operations.open_maintenance !== null && <StatTile label="Open Engineering" value={data.operations.open_maintenance} />}
                {data.operations.outstanding_folios !== null && (
                  <StatTile label="Open Folios & AR" value={formatMoney(data.operations.outstanding_folios, currency)} />
                )}
              </div>
            ) : data.guest_summary ? (
              <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <StatTile label="Your Stays" value={data.guest_summary.upcoming_or_active_stays} accent />
                <StatTile label="Privilege Tier" value={data.guest_summary.loyalty_tier.toUpperCase()} />
                <StatTile label="Aurelia Points" value={data.guest_summary.loyalty_points.toLocaleString()} />
                <StatTile label="Digital Suite Key" value={data.guest_summary.active_stay?.digital_key_code || 'Pre-Arrival'} />
              </div>
            ) : null}

            {/* Role-Permitted Workspaces */}
            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
              {modules.map((mod) => {
                const Icon = mod.icon;
                return (
                  <Link
                    key={mod.to}
                    to={mod.to}
                    className="group flex flex-col justify-between rounded-card border border-border bg-surface-elevated p-4 transition-colors hover:border-champagne"
                  >
                    <div>
                      <div className="flex items-center justify-between">
                        <Icon className="h-5 w-5 text-champagne" strokeWidth={1.6} aria-hidden="true" />
                        <ArrowRight className="h-4 w-4 text-ink-muted transition-transform group-hover:translate-x-0.5 group-hover:text-champagne" aria-hidden="true" />
                      </div>
                      <h2 className="mt-3 font-serif text-lg font-medium text-ink">{mod.label}</h2>
                      <p className="mt-1 text-xs text-ink-muted">{mod.desc}</p>
                    </div>
                  </Link>
                );
              })}
            </div>

            {/* Enterprise Multi-Property Portfolio, Sustainability & 24/7 Support SLA */}
            <div className="grid gap-6 lg:grid-cols-12">
              <Card className="lg:col-span-7 p-5 space-y-3">
                <h2 className="flex items-center gap-2 font-serif text-xl font-medium text-ink">
                  <Building2 className="h-4 w-4 text-champagne" aria-hidden="true" />
                  <span>Multi-Property Portfolio</span>
                </h2>
                <div className="divide-y divide-border text-xs">
                  {data.properties.map((p) => (
                    <div key={p.uuid} className="py-2.5 flex items-center justify-between gap-2">
                      <div>
                        <div className="font-semibold text-ink">
                          <span className="font-mono text-champagne mr-2">{p.code}</span>
                          {p.name}
                        </div>
                        <div className="text-ink-muted">{p.city} &middot; {p.rooms_count} suites</div>
                      </div>
                      <Badge tone={p.status === 'active' ? 'success' : 'champagne'}>
                        {p.is_flagship ? 'Flagship · Active' : p.status.replace('_', ' ')}
                      </Badge>
                    </div>
                  ))}
                </div>
              </Card>

              <Card className="lg:col-span-5 p-5 space-y-3 text-xs">
                <h2 className="flex items-center gap-2 font-serif text-xl font-medium text-ink">
                  <Activity className="h-4 w-4 text-champagne" aria-hidden="true" />
                  <span>Platform SLA, Sustainability &amp; Support</span>
                </h2>
                <div className="space-y-2 text-ink-secondary">
                  <div className="flex items-center justify-between">
                    <span className="flex items-center gap-1.5"><ShieldCheck className="h-3.5 w-3.5 text-status-success" /> Release &amp; API Health</span>
                    <span className="font-mono text-ink">{data.platform_health.version} · {data.platform_health.api_sla_uptime}</span>
                  </div>
                  <div className="flex items-center justify-between">
                    <span>MySQL &amp; Redis Realtime</span>
                    <span className="font-mono text-status-success uppercase">{data.platform_health.database} / {data.platform_health.redis_realtime}</span>
                  </div>
                  {data.operations?.latest_energy && (
                    <div className="flex items-center justify-between">
                      <span className="flex items-center gap-1.5"><Leaf className="h-3.5 w-3.5 text-status-success" /> Latest Solar Offset</span>
                      <span className="font-mono text-ink">{data.operations.latest_energy.solar_kwh} kWh ({data.operations.latest_energy.carbon_offset_kg} kg CO2)</span>
                    </div>
                  )}
                  <div className="rounded-control border border-border bg-surface-subtle p-2.5 text-[11px] text-ink-muted">
                    <Headphones className="inline h-3.5 w-3.5 text-champagne mr-1" aria-hidden="true" />
                    {data.platform_health.support_desk}
                  </div>
                </div>
              </Card>
            </div>
          </>
        )}
      </div>
    </PortalLayout>
  );
}
