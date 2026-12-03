import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Activity, Clock, Leaf, Wrench } from 'lucide-react';
import { apiRequest } from '@/lib/api';
import { PortalLayout } from '@/layouts/PortalLayout';
import { Badge, Button, Card, EmptyState, Skeleton, StatusBanner } from '@/components/ui/Primitives';

interface TicketDto {
  uuid: string;
  ticket_number: string;
  location_label: string;
  title: string;
  description: string;
  category: string;
  priority: 'low' | 'medium' | 'high' | 'critical';
  status: 'open' | 'assigned' | 'in_progress' | 'resolved' | 'closed';
  blocks_room: boolean;
  sla_due_at: string;
  resolution_notes: string | null;
  room?: { number: string } | null;
}

interface AssetDto {
  uuid: string;
  asset_code: string;
  name: string;
  category: string;
  location: string;
  manufacturer: string | null;
  status: 'operational' | 'attention_required' | 'under_maintenance' | 'offline';
  last_serviced_at: string | null;
  next_service_due_at: string | null;
  reading_metric: string | null;
}

interface EnergyReadingDto {
  uuid: string;
  reading_date: string;
  solar_kwh: string;
  grid_kwh: string;
  water_liters: number;
  recycled_water_liters: number;
  eco_suites_count: number;
  carbon_offset_kg: string;
}

export function MaintenancePage() {
  const qc = useQueryClient();
  const [banner, setBanner] = useState<string | null>(null);
  const [title, setTitle] = useState('');
  const [location, setLocation] = useState('');
  const [description, setDescription] = useState('');
  const [priority, setPriority] = useState<'low' | 'medium' | 'high' | 'critical'>('high');
  const [blocksRoom, setBlocksRoom] = useState(false);

  // Sustainability meter input
  const [solarKwh, setSolarKwh] = useState('445');
  const [gridKwh, setGridKwh] = useState('260');
  const [recycledWater, setRecycledWater] = useState('5800');
  const [ecoSuites, setEcoSuites] = useState('16');

  // Plant telemetry draft
  const [readings, setReadings] = useState<Record<string, string>>({});
  const [assetName, setAssetName] = useState('');
  const [assetCat, setAssetCat] = useState<'hvac' | 'elevator' | 'power_gen' | 'water_plant' | 'pool_spa' | 'life_safety'>('hvac');
  const [assetLoc, setAssetLoc] = useState('');
  const [assetReading, setAssetReading] = useState('');

  const { data: tickets = [], isLoading } = useQuery({
    queryKey: ['maintenance-tickets'],
    queryFn: () => apiRequest<TicketDto[]>('/operations/maintenance'),
    refetchInterval: 15000,
  });

  const { data: assets = [] } = useQuery({
    queryKey: ['engineering-assets'],
    queryFn: () => apiRequest<AssetDto[]>('/operations/assets'),
    refetchInterval: 30000,
  });

  const { data: energyReadings = [] } = useQuery({
    queryKey: ['energy-readings'],
    queryFn: () => apiRequest<EnergyReadingDto[]>('/operations/sustainability'),
    refetchInterval: 60000,
  });

  const logEnergy = useMutation({
    mutationFn: () =>
      apiRequest('/operations/sustainability', {
        method: 'POST',
        body: JSON.stringify({
          reading_date: new Date().toISOString().slice(0, 10),
          solar_kwh: Number(solarKwh),
          grid_kwh: Number(gridKwh),
          water_liters: 14500,
          recycled_water_liters: Number(recycledWater),
          eco_suites_count: Number(ecoSuites),
          notes: 'BMS rooftop solar & smart HVAC eco-standby log',
        }),
      }),
    onSuccess: () => {
      setBanner('Sustainability & energy telemetry recorded.');
      qc.invalidateQueries({ queryKey: ['energy-readings'] });
    },
  });

  const updateAsset = useMutation({
    mutationFn: ({ uuid, status, reading_metric }: { uuid: string; status?: string; reading_metric?: string }) =>
      apiRequest(`/operations/assets/${uuid}`, {
        method: 'PATCH',
        body: JSON.stringify({ ...(status ? { status } : {}), ...(reading_metric !== undefined ? { reading_metric } : {}) }),
      }),
    onSuccess: () => {
      setBanner('Engineering plant asset telemetry updated.');
      qc.invalidateQueries({ queryKey: ['engineering-assets'] });
    },
  });

  const registerAsset = useMutation({
    mutationFn: () =>
      apiRequest('/operations/assets', {
        method: 'POST',
        body: JSON.stringify({
          name: assetName,
          category: assetCat,
          location: assetLoc,
          reading_metric: assetReading || 'Nominal baseline',
        }),
      }),
    onSuccess: () => {
      setAssetName('');
      setAssetLoc('');
      setAssetReading('');
      setBanner('Preventive maintenance equipment registered.');
      qc.invalidateQueries({ queryKey: ['engineering-assets'] });
    },
  });

  const createTicket = useMutation({
    mutationFn: () =>
      apiRequest('/operations/maintenance', {
        method: 'POST',
        body: JSON.stringify({
          location_label: location || 'Public Corridor',
          title,
          description,
          category: 'other',
          priority,
          blocks_room: blocksRoom,
        }),
      }),
    onSuccess: () => {
      setTitle('');
      setLocation('');
      setDescription('');
      setBanner('Engineering fault logged with SLA deadline.');
      qc.invalidateQueries({ queryKey: ['maintenance-tickets'] });
    },
  });

  const updateTicket = useMutation({
    mutationFn: ({ uuid, status, resolution_notes }: { uuid: string; status: string; resolution_notes?: string }) =>
      apiRequest(`/operations/maintenance/${uuid}`, {
        method: 'PATCH',
        body: JSON.stringify({ status, ...(resolution_notes ? { resolution_notes } : {}) }),
      }),
    onSuccess: () => {
      setBanner('Maintenance ticket updated.');
      qc.invalidateQueries({ queryKey: ['maintenance-tickets'] });
    },
  });

  return (
    <PortalLayout portalTitle="Engineering & Maintenance" defaultDark>
      <div className="space-y-6">
        <div className="border-b border-border pb-4">
          <h1 className="font-serif text-3xl font-medium text-ink">Maintenance Fault Queue</h1>
          <p className="text-xs text-ink-muted">Priority-ordered engineering tickets, SLA timers, and room out-of-order blocking.</p>
        </div>

        {banner && <StatusBanner tone="success" message={banner} />}

        <div className="grid gap-6 lg:grid-cols-12">
          <div className="lg:col-span-8 space-y-3">
            {isLoading ? (
              <Skeleton className="h-64 w-full" />
            ) : tickets.length === 0 ? (
              <EmptyState imageKey="empty_state_3" title="No open faults" description="All suites and engineering plant systems are operating normally." />
            ) : (
              tickets.map((t) => (
                <Card key={t.uuid} className="p-4 space-y-2">
                  <div className="flex flex-wrap items-center justify-between gap-2">
                    <div className="flex items-center gap-2">
                      <span className="font-mono font-bold text-ink">{t.ticket_number}</span>
                      <Badge tone={t.priority === 'critical' ? 'danger' : t.priority === 'high' ? 'warning' : 'info'}>
                        {t.priority}
                      </Badge>
                      {t.blocks_room && <Badge tone="danger">Room Blocked (OOO)</Badge>}
                    </div>
                    <Badge tone={t.status === 'resolved' || t.status === 'closed' ? 'success' : 'neutral'}>{t.status}</Badge>
                  </div>
                  <h2 className="font-serif text-xl font-medium text-ink">{t.title}</h2>
                  <p className="text-xs text-ink-secondary">{t.location_label} &middot; {t.description}</p>
                  <div className="flex flex-wrap items-center justify-between gap-2 border-t border-border pt-2 text-xs text-ink-muted">
                    <span className="flex items-center gap-1">
                      <Clock className="h-3.5 w-3.5 text-champagne" aria-hidden="true" />
                      SLA Due: {new Date(t.sla_due_at).toLocaleString()}
                    </span>
                    <div className="flex gap-2">
                      {t.status !== 'in_progress' && t.status !== 'resolved' && (
                        <Button size="sm" variant="outline" onClick={() => updateTicket.mutate({ uuid: t.uuid, status: 'in_progress' })}>
                          Start Repair
                        </Button>
                      )}
                      {t.status !== 'resolved' && t.status !== 'closed' && (
                        <Button
                          size="sm"
                          onClick={() => updateTicket.mutate({ uuid: t.uuid, status: 'resolved', resolution_notes: 'Repaired, tested, and verified safe.' })}
                        >
                          Resolve &amp; Release
                        </Button>
                      )}
                    </div>
                  </div>
                </Card>
              ))
            )}
          </div>

          <Card className="lg:col-span-4 p-5 h-fit space-y-3">
            <h2 className="flex items-center gap-2 font-serif text-xl font-medium text-ink">
              <Wrench className="h-4 w-4 text-champagne" aria-hidden="true" />
              <span>Log Fault Ticket</span>
            </h2>
            <form
              onSubmit={(e) => {
                e.preventDefault();
                createTicket.mutate();
              }}
              className="space-y-3 text-xs"
            >
              <input required value={location} onChange={(e) => setLocation(e.target.value)} placeholder="Location (e.g. Room 203)" className="w-full rounded-control border border-border bg-surface px-3 py-2" />
              <input required value={title} onChange={(e) => setTitle(e.target.value)} placeholder="Fault title" className="w-full rounded-control border border-border bg-surface px-3 py-2" />
              <textarea required rows={3} value={description} onChange={(e) => setDescription(e.target.value)} placeholder="Detailed observation..." className="w-full rounded-control border border-border bg-surface px-3 py-2" />
              <select value={priority} onChange={(e) => setPriority(e.target.value as typeof priority)} className="w-full rounded-control border border-border bg-surface px-3 py-2">
                <option value="low">Low (24h SLA)</option>
                <option value="medium">Medium (12h SLA)</option>
                <option value="high">High (4h SLA)</option>
                <option value="critical">Critical (1h SLA)</option>
              </select>
              <label className="flex items-center gap-2">
                <input type="checkbox" checked={blocksRoom} onChange={(e) => setBlocksRoom(e.target.checked)} />
                <span>Block suite Out of Order until resolved</span>
              </label>
              <Button type="submit" loading={createTicket.isPending} className="w-full">Submit Fault Ticket</Button>
            </form>
          </Card>
        </div>

        {/* Engineering Plant & Preventive Maintenance Asset Registry */}
        <Card className="p-5 space-y-4">
          <div className="flex flex-wrap items-center justify-between gap-2">
            <h2 className="flex items-center gap-2 font-serif text-2xl font-medium text-ink">
              <Activity className="h-5 w-5 text-champagne" aria-hidden="true" />
              <span>Building Plant &amp; Preventive Maintenance Registry</span>
            </h2>
            <span className="text-xs text-ink-muted">Chillers, lifts, standby power, potable RO &amp; fire life safety</span>
          </div>

          <form
            onSubmit={(e) => {
              e.preventDefault();
              registerAsset.mutate();
            }}
            className="grid gap-2 sm:grid-cols-5 rounded-control border border-border bg-surface-subtle p-3 text-xs"
          >
            <input required value={assetName} onChange={(e) => setAssetName(e.target.value)} placeholder="Equipment name" className="rounded border border-border bg-surface px-2.5 py-1.5" />
            <select value={assetCat} onChange={(e) => setAssetCat(e.target.value as typeof assetCat)} className="rounded border border-border bg-surface px-2.5 py-1.5">
              <option value="hvac">HVAC &amp; Chiller</option>
              <option value="elevator">Passenger Lift</option>
              <option value="power_gen">Power Generator</option>
              <option value="water_plant">Water Treatment RO</option>
              <option value="pool_spa">Thermal Pool &amp; Spa</option>
              <option value="life_safety">Fire &amp; Life Safety</option>
            </select>
            <input required value={assetLoc} onChange={(e) => setAssetLoc(e.target.value)} placeholder="Plant location" className="rounded border border-border bg-surface px-2.5 py-1.5" />
            <input value={assetReading} onChange={(e) => setAssetReading(e.target.value)} placeholder="Initial sensor reading" className="rounded border border-border bg-surface px-2.5 py-1.5" />
            <Button type="submit" size="sm" loading={registerAsset.isPending}>Register Asset</Button>
          </form>

          <div className="grid gap-3 md:grid-cols-2 lg:grid-cols-3 text-xs">
            {assets.map((asset) => (
              <div key={asset.uuid} className="rounded-control border border-border bg-surface p-3.5 space-y-2.5">
                <div className="flex items-center justify-between gap-2">
                  <span className="font-mono font-bold text-champagne">{asset.asset_code}</span>
                  <Badge tone={asset.status === 'operational' ? 'success' : asset.status === 'attention_required' ? 'warning' : 'danger'}>
                    {asset.status.replace('_', ' ')}
                  </Badge>
                </div>
                <div>
                  <div className="font-semibold text-ink">{asset.name}</div>
                  <div className="text-ink-muted">{asset.location} &middot; {asset.manufacturer || asset.category}</div>
                </div>
                <div className="font-mono text-[11px] text-ink-secondary">
                  Next PM: {asset.next_service_due_at?.slice(0, 10) ?? 'Scheduled'}
                </div>
                <div className="flex gap-1.5">
                  <input
                    value={readings[asset.uuid] ?? asset.reading_metric ?? ''}
                    onChange={(e) => setReadings((p) => ({ ...p, [asset.uuid]: e.target.value }))}
                    placeholder="Telemetry metric..."
                    className="flex-1 rounded border border-border bg-surface-elevated px-2 py-1 font-mono text-[11px]"
                  />
                  <Button
                    size="sm"
                    variant="outline"
                    onClick={() => updateAsset.mutate({ uuid: asset.uuid, status: 'operational', reading_metric: readings[asset.uuid] ?? asset.reading_metric ?? '' })}
                  >
                    Log Read
                  </Button>
                </div>
              </div>
            ))}
          </div>
        </Card>

        {/* Sustainability, Solar & Smart Suite Energy Telemetry */}
        <Card className="p-5 space-y-4">
          <div className="flex flex-wrap items-center justify-between gap-2">
            <h2 className="flex items-center gap-2 font-serif text-2xl font-medium text-ink">
              <Leaf className="h-5 w-5 text-status-success" aria-hidden="true" />
              <span>Sustainability, Solar &amp; Smart Suite Energy Telemetry</span>
            </h2>
            <span className="text-xs text-ink-muted">BMS HVAC eco-standby suites, rooftop solar offset &amp; greywater recovery</span>
          </div>

          <form
            onSubmit={(e) => {
              e.preventDefault();
              logEnergy.mutate();
            }}
            className="grid gap-2 sm:grid-cols-5 rounded-control border border-border bg-surface-subtle p-3 text-xs"
          >
            <input type="number" required value={solarKwh} onChange={(e) => setSolarKwh(e.target.value)} placeholder="Solar kWh" className="rounded border border-border bg-surface px-2.5 py-1.5 font-mono" />
            <input type="number" required value={gridKwh} onChange={(e) => setGridKwh(e.target.value)} placeholder="Grid kWh" className="rounded border border-border bg-surface px-2.5 py-1.5 font-mono" />
            <input type="number" required value={recycledWater} onChange={(e) => setRecycledWater(e.target.value)} placeholder="Recycled water L" className="rounded border border-border bg-surface px-2.5 py-1.5 font-mono" />
            <input type="number" required value={ecoSuites} onChange={(e) => setEcoSuites(e.target.value)} placeholder="Eco suites count" className="rounded border border-border bg-surface px-2.5 py-1.5 font-mono" />
            <Button type="submit" size="sm" loading={logEnergy.isPending}>Log Daily Meter</Button>
          </form>

          <div className="grid gap-3 md:grid-cols-5 text-xs">
            {energyReadings.slice(0, 5).map((er) => (
              <div key={er.uuid} className="rounded-control border border-border bg-surface p-3 space-y-1">
                <div className="font-mono font-bold text-champagne">{er.reading_date.slice(0, 10)}</div>
                <div className="text-ink">Solar: <strong className="font-mono text-status-success">{er.solar_kwh} kWh</strong></div>
                <div className="text-ink-muted">Grid: <span className="font-mono">{er.grid_kwh} kWh</span></div>
                <div className="text-ink-muted">CO2 Offset: <span className="font-mono">{er.carbon_offset_kg} kg</span></div>
                <div className="text-[11px] text-ink-secondary">{er.eco_suites_count} eco-standby suites</div>
              </div>
            ))}
          </div>
        </Card>
      </div>
    </PortalLayout>
  );
}
