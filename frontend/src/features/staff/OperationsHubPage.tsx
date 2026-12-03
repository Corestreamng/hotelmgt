import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { AlertTriangle, Calendar, Package, Plus, Sparkles, Truck, Users } from 'lucide-react';
import { apiRequest } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { formatMoney } from '@/lib/i18n';
import { PortalLayout } from '@/layouts/PortalLayout';
import { Badge, Button, Card, StatusBanner } from '@/components/ui/Primitives';

interface SupplierDto {
  uuid: string;
  name: string;
  category: string;
  contact_name: string | null;
  email: string | null;
  phone: string | null;
  payment_terms: string;
  is_active: boolean;
}

interface InventoryDto {
  items: Array<{ id: number; uuid: string; sku: string; name: string; category: string; department: string; unit: string; current_stock: string; reorder_level: string; unit_cost: string; supplier_name: string }>;
  reorder_alerts_count: number;
  purchase_orders: Array<{ uuid: string; po_number: string; supplier_name: string; department: string; status: string; total_amount: string }>;
  suppliers: SupplierDto[];
}

interface ServiceDto {
  uuid: string;
  reference: string;
  service_name: string;
  category: string;
  therapist_or_resource: string;
  scheduled_date: string;
  start_time: string;
  end_time: string;
  participants: number;
  setup_style?: string | null;
  av_requirements?: string | null;
  catering_menu?: string | null;
  beo_notes?: string | null;
  status: string;
  price: string;
}

interface ShiftResponseDto {
  shifts: Array<{
    uuid: string;
    user_id: number;
    department: string;
    shift_date: string;
    start_time: string;
    end_time: string;
    status: string;
    attendance_in_at: string | null;
    attendance_out_at: string | null;
    handover_notes: string | null;
    performance_score: number;
    user?: { id: number; name: string; department: string; email: string };
  }>;
  staff: Array<{ id: number; name: string; department: string | null; email: string }>;
}

const RESOURCES = ['Soraia Mendes', 'Amara Diallo', 'Kofi Mensah', 'Boardroom I', 'The Pavilion Ballroom'];
const DAYS = Array.from({ length: 4 }, (_, i) => new Date(Date.now() + i * 86400000).toISOString().slice(0, 10));

export function OperationsHubPage() {
  const { currency, hasPermission, user } = useAuth();
  const qc = useQueryClient();
  const [banner, setBanner] = useState<string | null>(null);
  const [lowStockOnly, setLowStockOnly] = useState(false);

  // BEO / Event Booking state
  const [beoName, setBeoName] = useState('');
  const [beoCat, setBeoCat] = useState<'spa' | 'event' | 'meeting_room'>('event');
  const [beoRes, setBeoRes] = useState('Boardroom I');
  const [beoDate, setBeoDate] = useState(new Date(Date.now() + 2 * 86400000).toISOString().slice(0, 10));
  const [beoSetup, setBeoSetup] = useState('Rounds of 8');
  const [beoAv, setBeoAv] = useState('Telepresence 4K + Dual Wireless Mics');
  const [beoCatering, setBeoCatering] = useState('Veranda Canape & Working Lunch');
  const [beoPrice, setBeoPrice] = useState('450000');

  // PO Form
  const [poSupplier, setPoSupplier] = useState('');
  const [poItemId, setPoItemId] = useState<number | ''>('');
  const [poQty, setPoQty] = useState('20');

  // Supplier Form
  const [supName, setSupName] = useState('');
  const [supCat, setSupCat] = useState('housekeeping');
  const [supContact, setSupContact] = useState('');
  const [supEmail, setSupEmail] = useState('');

  // Shift Form & Handover draft
  const [shUserId, setShUserId] = useState<number | ''>('');
  const [shDate, setShDate] = useState(new Date().toISOString().slice(0, 10));
  const [shStart, setShStart] = useState('07:00');
  const [shEnd, setShEnd] = useState('15:30');
  const [shNotes, setShNotes] = useState('');
  const [handoverDrafts, setHandoverDrafts] = useState<Record<string, string>>({});

  const { data: inventory } = useQuery({
    queryKey: ['ops-inventory'],
    queryFn: () => apiRequest<InventoryDto>('/operations/inventory'),
    enabled: hasPermission('inventory.view'),
  });

  const { data: services = [] } = useQuery({
    queryKey: ['ops-services'],
    queryFn: () => apiRequest<ServiceDto[]>('/operations/services'),
    enabled: hasPermission('spa_events.view'),
  });

  const { data: shiftData } = useQuery({
    queryKey: ['ops-shifts'],
    queryFn: () => apiRequest<ShiftResponseDto>('/operations/shifts'),
    enabled: hasPermission('staff.view'),
  });

  const refreshAll = (msg: string) => {
    setBanner(msg);
    qc.invalidateQueries({ queryKey: ['ops-inventory'] });
    qc.invalidateQueries({ queryKey: ['ops-shifts'] });
    qc.invalidateQueries({ queryKey: ['ops-services'] });
  };

  const adjustStock = useMutation({
    mutationFn: ({ uuid, delta, reason }: { uuid: string; delta: number; reason: string }) =>
      apiRequest(`/operations/inventory/${uuid}/adjust`, { method: 'POST', body: JSON.stringify({ delta, reason }) }),
    onSuccess: () => refreshAll('Stock level adjusted and audited.'),
  });

  const createPo = useMutation({
    mutationFn: () => {
      const item = inventory?.items.find((i) => i.id === (poItemId || inventory?.items[0]?.id));
      const supplier = poSupplier || item?.supplier_name || inventory?.suppliers[0]?.name || 'Lagos Supplier';
      return apiRequest('/operations/purchase-orders', {
        method: 'POST',
        body: JSON.stringify({
          supplier_name: supplier,
          department: item?.department || 'Housekeeping',
          items: [{ inventory_item_id: item?.id, name: item?.name || 'Supplies', quantity: Number(poQty) || 10, unit_cost: Number(item?.unit_cost) || 10000 }],
        }),
      });
    },
    onSuccess: () => {
      setPoQty('20');
      refreshAll('Purchase order submitted.');
    },
  });

  const receivePo = useMutation({
    mutationFn: (uuid: string) => apiRequest(`/operations/purchase-orders/${uuid}/receive`, { method: 'POST' }),
    onSuccess: () => refreshAll('Purchase order received and stock levels replenished.'),
  });

  const createSupplier = useMutation({
    mutationFn: () =>
      apiRequest('/operations/suppliers', {
        method: 'POST',
        body: JSON.stringify({ name: supName, category: supCat, contact_name: supContact, email: supEmail }),
      }),
    onSuccess: () => {
      setSupName('');
      setSupContact('');
      setSupEmail('');
      refreshAll('Supplier record added.');
    },
  });

  const createShift = useMutation({
    mutationFn: () => {
      const selectedStaff = shiftData?.staff.find((s) => s.id === (shUserId || shiftData?.staff[0]?.id));
      return apiRequest('/operations/shifts', {
        method: 'POST',
        body: JSON.stringify({
          user_id: selectedStaff?.id,
          department: selectedStaff?.department || 'Front Office',
          shift_date: shDate,
          start_time: shStart,
          end_time: shEnd,
          handover_notes: shNotes,
        }),
      });
    },
    onSuccess: () => {
      setShNotes('');
      refreshAll('Shift scheduled onto roster.');
    },
  });

  const updateShift = useMutation({
    mutationFn: ({ uuid, action, handover_notes }: { uuid: string; action?: string; handover_notes?: string }) =>
      apiRequest(`/operations/shifts/${uuid}`, {
        method: 'PATCH',
        body: JSON.stringify({ ...(action ? { action } : {}), ...(handover_notes !== undefined ? { handover_notes } : {}) }),
      }),
    onSuccess: () => refreshAll('Shift attendance / handover saved.'),
  });

  const createBeo = useMutation({
    mutationFn: () =>
      apiRequest('/operations/services', {
        method: 'POST',
        body: JSON.stringify({
          category: beoCat,
          service_name: beoName,
          therapist_or_resource: beoRes,
          scheduled_date: beoDate,
          start_time: '09:00',
          end_time: '17:00',
          participants: beoCat === 'spa' ? 1 : 20,
          setup_style: beoSetup,
          av_requirements: beoAv,
          catering_menu: beoCatering,
          price: Number(beoPrice),
          deposit_amount: Math.round(Number(beoPrice) * 0.5),
          charge_method: 'bank_transfer',
        }),
      }),
    onSuccess: () => {
      setBeoName('');
      refreshAll('Spa / Banquet Event Order scheduled onto calendar.');
    },
  });

  const updateServiceStatus = useMutation({
    mutationFn: ({ uuid, status }: { uuid: string; status: string }) =>
      apiRequest(`/operations/services/${uuid}`, { method: 'PATCH', body: JSON.stringify({ status }) }),
    onSuccess: () => refreshAll('Event / Therapist session status updated.'),
  });

  const visibleItems = (inventory?.items ?? []).filter((it) => !lowStockOnly || Number(it.current_stock) <= Number(it.reorder_level));

  return (
    <PortalLayout portalTitle="Spa, Procurement & Roster" defaultDark>
      <div className="space-y-6">
        <div className="border-b border-border pb-4">
          <h1 className="font-serif text-3xl font-medium text-ink">Spa, Events, Inventory &amp; Staff Shifts</h1>
        </div>

        {banner && <StatusBanner tone="success" message={banner} />}

        {/* Therapist & Event Room Calendar */}
        <Card className="p-5 space-y-4">
          <h2 className="flex items-center gap-2 font-serif text-2xl font-medium text-ink">
            <Calendar className="h-5 w-5 text-champagne" aria-hidden="true" />
            <span>Therapist &amp; Event Room Schedule Grid</span>
          </h2>
          <div className="table-wrapper">
            <table className="data-table text-xs">
              <caption className="visually-hidden">Internal calendar for therapists and event rooms</caption>
              <thead>
                <tr className="text-left text-ink-muted">
                  <th scope="col" className="p-2">Therapist / Venue</th>
                  {DAYS.map((day) => <th key={day} scope="col" className="p-2 font-mono">{day}</th>)}
                </tr>
              </thead>
              <tbody className="divide-y divide-border">
                {RESOURCES.map((res) => (
                  <tr key={res}>
                    <td className="p-2 font-semibold text-ink">{res}</td>
                    {DAYS.map((day) => {
                      const bookingsForCell = services.filter((s) => s.therapist_or_resource === res && s.scheduled_date.slice(0, 10) === day);
                      return (
                        <td key={`${res}-${day}`} className="p-2 align-top space-y-1">
                          {bookingsForCell.length === 0 ? (
                            <span className="text-ink-muted/60">Open</span>
                          ) : (
                            bookingsForCell.map((b) => (
                              <div key={b.uuid} className="rounded bg-champagne/15 border border-champagne/30 px-2 py-1">
                                <div className="font-semibold text-ink truncate">{b.service_name}</div>
                                <div className="font-mono text-[10px] text-ink-muted">{b.start_time}–{b.end_time}</div>
                              </div>
                            ))
                          )}
                        </td>
                      );
                    })}
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          <div className="divide-y divide-border text-xs pt-2">
            {services.map((s) => (
              <div key={s.uuid} className="py-3 space-y-1.5">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <span>
                    <Sparkles className="inline h-3.5 w-3.5 text-champagne mr-1" />
                    <strong className="font-mono text-champagne mr-1">{s.reference}</strong>
                    <strong>{s.service_name}</strong> &middot; {s.scheduled_date.slice(0, 10)} {s.start_time}–{s.end_time} ({s.therapist_or_resource})
                  </span>
                  <div className="flex items-center gap-2">
                    <Badge tone={s.status === 'completed' || s.status === 'confirmed' ? 'success' : 'warning'}>{s.status}</Badge>
                    <span className="font-mono tabular-nums">{formatMoney(s.price, currency)}</span>
                    {hasPermission('spa_events.manage') && (
                      <select
                        aria-label={`Status for ${s.reference}`}
                        value={s.status}
                        onChange={(e) => updateServiceStatus.mutate({ uuid: s.uuid, status: e.target.value })}
                        className="rounded border border-border bg-surface px-1.5 py-0.5 text-[11px]"
                      >
                        <option value="pending">Pending</option>
                        <option value="confirmed">Confirmed</option>
                        <option value="in_progress">In Progress</option>
                        <option value="completed">Completed</option>
                      </select>
                    )}
                  </div>
                </div>
                {(s.setup_style || s.av_requirements || s.catering_menu || s.beo_notes) && (
                  <div className="rounded bg-surface-subtle p-2 text-[11px] text-ink-secondary space-y-0.5">
                    {s.setup_style && <div><strong>BEO Setup ({s.participants} pax):</strong> {s.setup_style}</div>}
                    {s.av_requirements && <div><strong>AV &amp; Production:</strong> {s.av_requirements}</div>}
                    {s.catering_menu && <div><strong>Culinary BEO:</strong> {s.catering_menu}</div>}
                    {s.beo_notes && <div className="text-ink-muted">{s.beo_notes}</div>}
                  </div>
                )}
              </div>
            ))}
          </div>

          {hasPermission('spa_events.book') && (
            <form
              onSubmit={(e) => {
                e.preventDefault();
                createBeo.mutate();
              }}
              className="grid gap-2 sm:grid-cols-4 rounded-control border border-border bg-surface-subtle p-3 text-xs"
            >
              <input required value={beoName} onChange={(e) => setBeoName(e.target.value)} placeholder="New BEO / Ritual title" className="sm:col-span-2 rounded border border-border bg-surface px-2.5 py-1.5" />
              <select value={beoCat} onChange={(e) => setBeoCat(e.target.value as typeof beoCat)} className="rounded border border-border bg-surface px-2 py-1.5">
                <option value="event">Gala / Ballroom Event</option>
                <option value="meeting_room">Executive Boardroom</option>
                <option value="spa">Botanical Spa Ritual</option>
              </select>
              <select value={beoRes} onChange={(e) => setBeoRes(e.target.value)} className="rounded border border-border bg-surface px-2 py-1.5">
                {RESOURCES.map((r) => <option key={r} value={r}>{r}</option>)}
              </select>
              <input type="date" value={beoDate} onChange={(e) => setBeoDate(e.target.value)} className="rounded border border-border bg-surface px-2 py-1.5" />
              <input value={beoSetup} onChange={(e) => setBeoSetup(e.target.value)} placeholder="Setup style" className="rounded border border-border bg-surface px-2 py-1.5" />
              <input value={beoAv} onChange={(e) => setBeoAv(e.target.value)} placeholder="AV specification" className="rounded border border-border bg-surface px-2 py-1.5" />
              <div className="flex gap-2">
                <input type="number" value={beoPrice} onChange={(e) => setBeoPrice(e.target.value)} placeholder="Fee NGN" className="w-28 rounded border border-border bg-surface px-2 py-1.5 font-mono" />
                <Button type="submit" size="sm" loading={createBeo.isPending} className="flex-1">Create BEO</Button>
              </div>
              <input value={beoCatering} onChange={(e) => setBeoCatering(e.target.value)} placeholder="Catering & dietary notes" className="sm:col-span-4 rounded border border-border bg-surface px-2.5 py-1.5" />
            </form>
          )}
        </Card>

        {/* Staff Rosters, Attendance & Handover */}
        {shiftData && (
          <Card className="p-5 space-y-4">
            <h2 className="flex items-center gap-2 font-serif text-2xl font-medium text-ink">
              <Users className="h-5 w-5 text-champagne" aria-hidden="true" />
              <span>Staff Rosters, Attendance &amp; Handover Notes</span>
            </h2>
            {hasPermission('staff.manage_shifts') && (
              <form
                onSubmit={(e) => {
                  e.preventDefault();
                  createShift.mutate();
                }}
                className="grid gap-2 sm:grid-cols-6 rounded-control border border-border bg-surface-subtle p-3 text-xs"
              >
                <select value={shUserId || shiftData.staff[0]?.id || ''} onChange={(e) => setShUserId(Number(e.target.value))} className="sm:col-span-2 rounded border border-border bg-surface px-2 py-1.5">
                  {shiftData.staff.map((st) => <option key={st.id} value={st.id}>{st.name} ({st.department})</option>)}
                </select>
                <input type="date" value={shDate} onChange={(e) => setShDate(e.target.value)} className="rounded border border-border bg-surface px-2 py-1.5" />
                <input type="time" value={shStart} onChange={(e) => setShStart(e.target.value)} className="rounded border border-border bg-surface px-2 py-1.5" />
                <input type="time" value={shEnd} onChange={(e) => setShEnd(e.target.value)} className="rounded border border-border bg-surface px-2 py-1.5" />
                <Button type="submit" size="sm" loading={createShift.isPending}><Plus className="h-3.5 w-3.5" /> Add Shift</Button>
                <input value={shNotes} onChange={(e) => setShNotes(e.target.value)} placeholder="Initial shift handover brief..." className="sm:col-span-6 rounded border border-border bg-surface px-2 py-1.5" />
              </form>
            )}
            <div className="divide-y divide-border text-xs">
              {shiftData.shifts.map((sh) => {
                const canEditShift = hasPermission('staff.manage_shifts') || sh.user_id === user?.id;
                return (
                  <div key={sh.uuid} className="py-3 space-y-2">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                      <div>
                        <span className="font-semibold text-ink">{sh.user?.name} ({sh.department})</span>
                        <span className="ml-2 font-mono text-ink-muted">{sh.shift_date.slice(0, 10)} · {sh.start_time}–{sh.end_time}</span>
                      </div>
                      <div className="flex items-center gap-2">
                        <Badge tone={sh.status === 'checked_in' || sh.status === 'completed' ? 'success' : 'warning'}>
                          {sh.status} · {sh.performance_score}%
                        </Badge>
                        {canEditShift && sh.status === 'scheduled' && (
                          <Button size="sm" variant="outline" onClick={() => updateShift.mutate({ uuid: sh.uuid, action: 'clock_in' })}>Clock In</Button>
                        )}
                        {canEditShift && sh.status === 'checked_in' && (
                          <Button size="sm" variant="secondary" onClick={() => updateShift.mutate({ uuid: sh.uuid, action: 'clock_out' })}>Clock Out</Button>
                        )}
                      </div>
                    </div>
                    {canEditShift ? (
                      <div className="flex gap-2">
                        <input
                          value={handoverDrafts[sh.uuid] ?? sh.handover_notes ?? ''}
                          onChange={(e) => setHandoverDrafts((p) => ({ ...p, [sh.uuid]: e.target.value }))}
                          placeholder="Shift handover notes..."
                          className="flex-1 rounded border border-border bg-surface px-2.5 py-1.5"
                        />
                        <Button size="sm" variant="ghost" onClick={() => updateShift.mutate({ uuid: sh.uuid, handover_notes: handoverDrafts[sh.uuid] ?? sh.handover_notes ?? '' })}>
                          Save Handover
                        </Button>
                      </div>
                    ) : (
                      <div className="text-ink-muted">{sh.handover_notes}</div>
                    )}
                  </div>
                );
              })}
            </div>
          </Card>
        )}

        {/* Inventory, Reorder Alerts, POs & Suppliers */}
        {inventory && (
          <Card className="p-5 space-y-5">
            <div className="flex flex-wrap items-center justify-between gap-3">
              <h2 className="flex items-center gap-2 font-serif text-2xl font-medium text-ink">
                <Package className="h-5 w-5 text-champagne" aria-hidden="true" />
                <span>Inventory, Purchase Orders &amp; Suppliers</span>
              </h2>
              <div className="flex items-center gap-2 text-xs">
                {inventory.reorder_alerts_count > 0 && (
                  <Badge tone="danger">
                    <AlertTriangle className="inline h-3.5 w-3.5 mr-1" />
                    {inventory.reorder_alerts_count} Reorder Alert(s)
                  </Badge>
                )}
                <Button size="sm" variant={lowStockOnly ? 'primary' : 'outline'} onClick={() => setLowStockOnly((v) => !v)}>
                  {lowStockOnly ? 'Showing Reorder Only' : 'Filter Low Stock'}
                </Button>
              </div>
            </div>

            <div className="table-wrapper">
              <table className="data-table text-xs">
                <caption className="visually-hidden">Inventory stock levels</caption>
                <thead>
                  <tr className="text-left text-ink-muted">
                    <th scope="col" className="p-2">SKU</th>
                    <th scope="col" className="p-2">Item</th>
                    <th scope="col" className="p-2">Supplier</th>
                    <th scope="col" className="p-2 text-right">Stock</th>
                    <th scope="col" className="p-2 text-right">Reorder</th>
                    <th scope="col" className="p-2 text-right">Adjust</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-border">
                  {visibleItems.map((it) => {
                    const low = Number(it.current_stock) <= Number(it.reorder_level);
                    return (
                      <tr key={it.uuid}>
                        <td className="p-2 font-mono">{it.sku}</td>
                        <td className="p-2 font-medium text-ink">{it.name}</td>
                        <td className="p-2 text-ink-muted">{it.supplier_name}</td>
                        <td className="p-2 text-right font-mono tabular-nums">
                          <span className={low ? 'text-status-danger font-bold' : ''}>{it.current_stock} {it.unit}</span>
                        </td>
                        <td className="p-2 text-right font-mono tabular-nums">{it.reorder_level}</td>
                        <td className="p-2 text-right space-x-1">
                          {hasPermission('inventory.manage') && (
                            <>
                              <Button size="sm" variant="ghost" onClick={() => adjustStock.mutate({ uuid: it.uuid, delta: -1, reason: 'Operational usage' })}>-1</Button>
                              <Button size="sm" variant="outline" onClick={() => adjustStock.mutate({ uuid: it.uuid, delta: 5, reason: 'Manual count correction' })}>+5</Button>
                            </>
                          )}
                        </td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>

            {hasPermission('inventory.manage') && (
              <form
                onSubmit={(e) => {
                  e.preventDefault();
                  createPo.mutate();
                }}
                className="grid gap-2 sm:grid-cols-4 rounded-control border border-border bg-surface-subtle p-3 text-xs"
              >
                <select value={poItemId || inventory.items[0]?.id || ''} onChange={(e) => setPoItemId(Number(e.target.value))} className="sm:col-span-2 rounded border border-border bg-surface px-2.5 py-1.5">
                  {inventory.items.map((it) => <option key={it.id} value={it.id}>{it.name} ({it.sku})</option>)}
                </select>
                <input value={poSupplier} onChange={(e) => setPoSupplier(e.target.value)} placeholder="Supplier override (optional)" className="rounded border border-border bg-surface px-2.5 py-1.5" />
                <div className="flex gap-2">
                  <input type="number" min={1} value={poQty} onChange={(e) => setPoQty(e.target.value)} className="w-20 rounded border border-border bg-surface px-2 py-1.5 font-mono" />
                  <Button type="submit" size="sm" loading={createPo.isPending}>Raise PO</Button>
                </div>
              </form>
            )}

            <div className="border-t border-border pt-3 space-y-2">
              <div className="text-xs font-semibold uppercase tracking-label text-ink-muted">Purchase Orders</div>
              {inventory.purchase_orders.map((po) => (
                <div key={po.uuid} className="flex items-center justify-between rounded bg-surface-subtle px-3 py-2 text-xs">
                  <span>
                    <strong className="font-mono">{po.po_number}</strong> &middot; {po.supplier_name} ({formatMoney(po.total_amount, currency)})
                  </span>
                  <div className="flex items-center gap-2">
                    <Badge tone={po.status === 'received' ? 'success' : 'warning'}>{po.status}</Badge>
                    {po.status !== 'received' && hasPermission('inventory.approve_po') && (
                      <Button size="sm" onClick={() => receivePo.mutate(po.uuid)}>Receive Stock</Button>
                    )}
                  </div>
                </div>
              ))}
            </div>

            <div className="border-t border-border pt-4 space-y-3">
              <div className="flex items-center gap-2 text-xs font-semibold uppercase tracking-label text-ink-muted">
                <Truck className="h-4 w-4 text-champagne" /> Approved Suppliers Directory
              </div>
              <div className="grid gap-2 sm:grid-cols-2 text-xs">
                {inventory.suppliers.map((sup) => (
                  <div key={sup.uuid} className="rounded border border-border bg-surface p-3 flex justify-between items-center">
                    <div>
                      <div className="font-semibold text-ink">{sup.name}</div>
                      <div className="text-ink-muted">{sup.contact_name || sup.category} · {sup.email || sup.payment_terms}</div>
                    </div>
                    <Badge tone={sup.is_active ? 'success' : 'neutral'}>{sup.category}</Badge>
                  </div>
                ))}
              </div>
              {hasPermission('inventory.manage') && (
                <form
                  onSubmit={(e) => {
                    e.preventDefault();
                    createSupplier.mutate();
                  }}
                  className="grid gap-2 sm:grid-cols-5 rounded-control border border-border bg-surface-subtle p-3 text-xs"
                >
                  <input required value={supName} onChange={(e) => setSupName(e.target.value)} placeholder="New supplier name" className="rounded border border-border bg-surface px-2.5 py-1.5" />
                  <select value={supCat} onChange={(e) => setSupCat(e.target.value)} className="rounded border border-border bg-surface px-2.5 py-1.5">
                    <option value="housekeeping">Housekeeping</option>
                    <option value="linen">Linen</option>
                    <option value="f_and_b">Food &amp; Beverage</option>
                    <option value="spa">Spa Botanicals</option>
                    <option value="maintenance">Maintenance</option>
                  </select>
                  <input value={supContact} onChange={(e) => setSupContact(e.target.value)} placeholder="Contact name" className="rounded border border-border bg-surface px-2.5 py-1.5" />
                  <input type="email" value={supEmail} onChange={(e) => setSupEmail(e.target.value)} placeholder="Email" className="rounded border border-border bg-surface px-2.5 py-1.5" />
                  <Button type="submit" size="sm" loading={createSupplier.isPending}>Add Supplier</Button>
                </form>
              )}
            </div>
          </Card>
        )}
      </div>
    </PortalLayout>
  );
}
