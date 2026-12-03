import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { ArrowRightLeft, CalendarPlus, CheckCircle2, CreditCard, Download, LogOut, Plus, Printer, ShieldAlert, UserPlus } from 'lucide-react';
import { apiDownload, apiRequest } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { formatMoney } from '@/lib/i18n';
import { PortalLayout } from '@/layouts/PortalLayout';
import { ModalDialog } from '@/components/ui/ModalDialog';
import { CashlessPaymentWidget } from '@/components/ui/CashlessPaymentWidget';
import { Badge, Button, Card, Skeleton, StatTile, StatusBanner } from '@/components/ui/Primitives';

interface RoomDto {
  id: number;
  uuid: string;
  number: string;
  floor: number;
  wing: string;
  status: 'clean' | 'dirty' | 'inspected' | 'out_of_order';
  occupancy_status: 'vacant' | 'occupied' | 'reserved';
  room_type?: { id: number; name: string; slug: string; base_rate: string };
}

interface BookingDto {
  id: number;
  uuid: string;
  reference: string;
  status: string;
  check_in_date: string;
  check_out_date: string;
  nights: number;
  digital_check_in_completed_at: string | null;
  digital_key_code: string | null;
  guest: { id: number; uuid: string; first_name: string; last_name: string; email: string; phone: string; is_vip: boolean; vip_tier: string; corporate_account_name?: string };
  booking_rooms: Array<{ id: number; room_type_id: number; room_id: number | null; room?: RoomDto; room_type?: { name: string } }>;
  primary_folio?: {
    uuid: string;
    folio_number: string;
    status: string;
    total_charges: string;
    total_payments: string;
    balance: string;
    items?: Array<{ uuid: string; id: number; description: string; source_type: string; total_amount: string; is_voided: boolean }>;
    receipts?: Array<{ uuid: string; receipt_number: string; total_paid: string; print_count: number }>;
  };
}

interface WorkspaceDto {
  today: string;
  arrivals: BookingDto[];
  departures: BookingDto[];
  in_house: BookingDto[];
  bookings: { data: BookingDto[] };
  rooms: RoomDto[];
  room_types: Array<{ id: number; name: string; base_rate: string }>;
}

export function FrontDeskPage() {
  const { currency, hasPermission } = useAuth();
  const qc = useQueryClient();
  const [tab, setTab] = useState<'desk' | 'rack' | 'walkin' | 'guests'>('desk');
  const [banner, setBanner] = useState<{ tone: 'success' | 'error'; msg: string } | null>(null);
  const [activeBooking, setActiveBooking] = useState<BookingDto | null>(null);
  const [checkInRoomId, setCheckInRoomId] = useState<number | ''>('');
  const [overrideReason, setOverrideReason] = useState('');
  const [moveRoomId, setMoveRoomId] = useState<number | ''>('');
  const [moveReason, setMoveReason] = useState('');
  const [extendDate, setExtendDate] = useState('');
  const [chargeDesc, setChargeDesc] = useState('');
  const [chargePrice, setChargePrice] = useState('');
  const [draggedBookingUuid, setDraggedBookingUuid] = useState<string | null>(null);

  // Walk-in form
  const today = new Date().toISOString().slice(0, 10);
  const tomorrow = new Date(Date.now() + 86400000).toISOString().slice(0, 10);
  const [wiRoomType, setWiRoomType] = useState<number>(1);
  const [wiCheckIn, setWiCheckIn] = useState(today);
  const [wiCheckOut, setWiCheckOut] = useState(tomorrow);
  const [wiFirst, setWiFirst] = useState('');
  const [wiLast, setWiLast] = useState('');
  const [wiEmail, setWiEmail] = useState('');
  const [wiPhone, setWiPhone] = useState('');

  const { data, isLoading } = useQuery({
    queryKey: ['front-desk-workspace'],
    queryFn: () => apiRequest<WorkspaceDto>('/front-desk/workspace'),
    refetchInterval: 15000,
  });

  const { data: guestList } = useQuery({
    queryKey: ['front-desk-guests'],
    queryFn: () => apiRequest<{ data: Array<{ uuid: string; first_name: string; last_name: string; email: string; phone: string; is_vip: boolean; vip_tier: string; bookings_count: number }> }>('/front-desk/guests'),
    enabled: tab === 'guests',
  });

  const refresh = (msg: string, tone: 'success' | 'error' = 'success') => {
    setBanner({ tone, msg });
    qc.invalidateQueries({ queryKey: ['front-desk-workspace'] });
    qc.invalidateQueries({ queryKey: ['front-desk-guests'] });
  };

  const checkInMut = useMutation({
    mutationFn: ({ uuid, roomId }: { uuid: string; roomId?: number }) =>
      apiRequest<BookingDto>(`/front-desk/bookings/${uuid}/check-in`, {
        method: 'POST',
        body: JSON.stringify(roomId ? { room_id: roomId } : {}),
      }),
    onSuccess: (updated) => {
      setActiveBooking(updated);
      refresh(`Checked in ${updated.reference}. Digital key issued.`);
    },
    onError: (err) => refresh(err instanceof Error ? err.message : 'Check-in failed.', 'error'),
  });

  const checkOutMut = useMutation({
    mutationFn: ({ uuid, reason }: { uuid: string; reason?: string }) =>
      apiRequest<BookingDto>(`/front-desk/bookings/${uuid}/check-out`, {
        method: 'POST',
        body: JSON.stringify(reason ? { override_reason: reason } : {}),
      }),
    onSuccess: (updated) => {
      setActiveBooking(null);
      setOverrideReason('');
      refresh(`Check-out complete for ${updated.reference}. Room flipped to dirty & housekeeping task created.`);
    },
    onError: (err) => refresh(err instanceof Error ? err.message : 'Check-out blocked.', 'error'),
  });

  const moveRoomMut = useMutation({
    mutationFn: () =>
      apiRequest<BookingDto>(`/front-desk/bookings/${activeBooking?.uuid}/move-room`, {
        method: 'POST',
        body: JSON.stringify({ room_id: moveRoomId, reason: moveReason || 'Front desk reassignment' }),
      }),
    onSuccess: (updated) => {
      setActiveBooking(updated);
      setMoveRoomId('');
      setMoveReason('');
      refresh('Suite reassigned.');
    },
    onError: (err) => refresh(err instanceof Error ? err.message : 'Room move failed.', 'error'),
  });

  const extendMut = useMutation({
    mutationFn: () =>
      apiRequest<BookingDto>(`/front-desk/bookings/${activeBooking?.uuid}/extend`, {
        method: 'POST',
        body: JSON.stringify({ check_out_date: extendDate }),
      }),
    onSuccess: (updated) => {
      setActiveBooking(updated);
      refresh('Stay extended and folio updated.');
    },
    onError: (err) => refresh(err instanceof Error ? err.message : 'Extension failed.', 'error'),
  });

  const addChargeMut = useMutation({
    mutationFn: () =>
      apiRequest(`/billing/folios/${activeBooking?.primary_folio?.uuid}/charges`, {
        method: 'POST',
        body: JSON.stringify({
          source_type: 'laundry',
          description: chargeDesc,
          quantity: 1,
          unit_price: Number(chargePrice),
        }),
      }),
    onSuccess: () => {
      setChargeDesc('');
      setChargePrice('');
      refresh('Charge posted to folio.');
    },
  });

  const createWalkInMut = useMutation({
    mutationFn: () =>
      apiRequest<BookingDto>('/front-desk/walk-in', {
        method: 'POST',
        body: JSON.stringify({
          room_type_id: wiRoomType,
          check_in_date: wiCheckIn,
          check_out_date: wiCheckOut,
          adults: 2,
          guest: { first_name: wiFirst, last_name: wiLast, email: wiEmail, phone: wiPhone },
        }),
      }),
    onSuccess: (created) => {
      setWiFirst('');
      setWiLast('');
      setWiEmail('');
      setWiPhone('');
      setTab('desk');
      setActiveBooking(created);
      refresh(`Walk-in reservation ${created.reference} created.`);
    },
    onError: (err) => refresh(err instanceof Error ? err.message : 'Walk-in failed.', 'error'),
  });

  const toggleVipMut = useMutation({
    mutationFn: ({ uuid, is_vip }: { uuid: string; is_vip: boolean }) =>
      apiRequest(`/front-desk/guests/${uuid}`, {
        method: 'PATCH',
        body: JSON.stringify({ is_vip, vip_tier: is_vip ? 'gold' : 'standard' }),
      }),
    onSuccess: () => refresh('Guest VIP flag updated.'),
  });

  const cleanCount = data?.rooms.filter((r) => r.status === 'clean' || r.status === 'inspected').length ?? 0;
  const dirtyCount = data?.rooms.filter((r) => r.status === 'dirty').length ?? 0;

  return (
    <PortalLayout portalTitle="Front Office & Reservations" defaultDark>
      <div className="space-y-6">
        <div className="flex flex-wrap items-end justify-between gap-4 border-b border-border pb-4">
          <div>
            <h1 className="font-serif text-3xl font-medium text-ink">Front Desk &amp; Room Rack</h1>
            <p className="text-xs text-ink-muted">Live arrivals, departures, drag-and-drop room rack, and cashless folio settlement.</p>
          </div>
          <div className="flex flex-wrap gap-2">
            {[
              ['desk', 'Arrivals / In-House'],
              ['rack', 'Room Rack & Tape'],
              ['walkin', 'New Walk-In'],
              ['guests', 'Guest Profiles'],
            ].map(([id, label]) => (
              <Button key={id} size="sm" variant={tab === id ? 'primary' : 'outline'} onClick={() => setTab(id as typeof tab)}>
                {label}
              </Button>
            ))}
          </div>
        </div>

        {banner && <StatusBanner tone={banner.tone} message={banner.msg} />}

        {/* KPIs */}
        <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
          <StatTile label="Arrivals Queue" value={data?.arrivals.length ?? 0} accent />
          <StatTile label="In-House Stays" value={data?.in_house.length ?? 0} />
          <StatTile label="Clean / Inspected Rooms" value={cleanCount} />
          <StatTile label="Dirty Awaiting Turn" value={dirtyCount} />
        </div>

        {isLoading ? (
          <Skeleton className="h-72 w-full" />
        ) : tab === 'desk' ? (
          <div className="grid gap-6 lg:grid-cols-2">
            {/* Arrivals */}
            <Card className="p-4 space-y-3">
              <h2 className="font-serif text-2xl font-medium text-ink">Arrivals</h2>
              <div className="table-wrapper">
                <table className="data-table text-xs">
                  <caption className="visually-hidden">Upcoming and today arrivals</caption>
                  <thead>
                    <tr className="text-left text-ink-muted">
                      <th scope="col" className="p-2">Ref / Guest</th>
                      <th scope="col" className="p-2">Suite</th>
                      <th scope="col" className="p-2">Pre-Check-In</th>
                      <th scope="col" className="p-2 text-right">Action</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-border">
                    {data?.arrivals.map((b) => (
                      <tr key={b.uuid} className="hover:bg-surface-subtle/50">
                        <td className="p-2">
                          <div className="font-mono font-semibold text-ink">{b.reference}</div>
                          <div className="text-ink-secondary">{b.guest.first_name} {b.guest.last_name}</div>
                        </td>
                        <td className="p-2">
                          <div>{b.booking_rooms[0]?.room_type?.name}</div>
                          <div className="font-mono text-ink-muted">Room {b.booking_rooms[0]?.room?.number ?? 'Unassigned'}</div>
                        </td>
                        <td className="p-2">
                          <Badge tone={b.digital_check_in_completed_at ? 'success' : 'neutral'}>
                            {b.digital_check_in_completed_at ? 'Ready' : 'Pending'}
                          </Badge>
                        </td>
                        <td className="p-2 text-right space-x-1">
                          <Button size="sm" variant="outline" onClick={() => setActiveBooking(b)}>Manage</Button>
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            </Card>

            {/* In-House & Departures */}
            <Card className="p-4 space-y-3">
              <h2 className="font-serif text-2xl font-medium text-ink">In-House &amp; Departures</h2>
              <div className="table-wrapper">
                <table className="data-table text-xs">
                  <caption className="visually-hidden">In-house stays and balances</caption>
                  <thead>
                    <tr className="text-left text-ink-muted">
                      <th scope="col" className="p-2">Room / Guest</th>
                      <th scope="col" className="p-2">Out</th>
                      <th scope="col" className="p-2 text-right">Folio Balance</th>
                      <th scope="col" className="p-2 text-right">Action</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-border">
                    {data?.in_house.map((b) => (
                      <tr key={b.uuid} className="hover:bg-surface-subtle/50">
                        <td className="p-2">
                          <div className="font-mono font-semibold text-ink">
                            Suite {b.booking_rooms[0]?.room?.number} &middot; {b.guest.first_name} {b.guest.last_name}
                          </div>
                          <div className="text-ink-muted">{b.reference}</div>
                        </td>
                        <td className="p-2 font-mono">{b.check_out_date.slice(0, 10)}</td>
                        <td className="p-2 text-right font-mono tabular-nums">
                          <span className={Number(b.primary_folio?.balance ?? 0) > 0 ? 'text-status-warning font-semibold' : 'text-status-success'}>
                            {formatMoney(b.primary_folio?.balance ?? 0, currency)}
                          </span>
                        </td>
                        <td className="p-2 text-right">
                          <Button size="sm" variant="secondary" onClick={() => setActiveBooking(b)}>Folio &amp; Out</Button>
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            </Card>
          </div>
        ) : tab === 'rack' ? (
          <div className="space-y-6">
            <Card className="p-4">
              <p className="text-xs text-ink-muted mb-3">
                Drag an arrival card below onto any clean/inspected vacant room tile to reassign instantly.
              </p>
              <div className="flex flex-wrap gap-2">
                {data?.arrivals.map((b) => (
                  <div
                    key={b.uuid}
                    draggable
                    onDragStart={() => setDraggedBookingUuid(b.uuid)}
                    className="cursor-grab rounded-control border border-champagne/50 bg-surface-subtle px-3 py-2 text-xs"
                  >
                    <span className="font-mono font-semibold">{b.reference}</span> &middot; {b.guest.first_name} {b.guest.last_name}
                  </div>
                ))}
              </div>
            </Card>

            {[1, 2, 3, 4, 5].map((floor) => {
              const floorRooms = data?.rooms.filter((r) => r.floor === floor) ?? [];
              return (
                <div key={floor} className="space-y-2">
                  <h2 className="text-xs font-semibold uppercase tracking-label text-ink-muted">Floor {floor}</h2>
                  <div className="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-6">
                    {floorRooms.map((room) => {
                      const tone =
                        room.status === 'out_of_order'
                          ? 'danger'
                          : room.status === 'dirty'
                          ? 'warning'
                          : room.status === 'inspected'
                          ? 'success'
                          : 'info';
                      return (
                        <div
                          key={room.uuid}
                          onDragOver={(e) => e.preventDefault()}
                          onDrop={() => {
                            if (draggedBookingUuid) {
                              checkInMut.mutate({ uuid: draggedBookingUuid, roomId: room.id });
                              setDraggedBookingUuid(null);
                            }
                          }}
                          className="rounded-card border border-border bg-surface-elevated p-3 text-xs space-y-2"
                        >
                          <div className="flex items-center justify-between">
                            <span className="font-mono text-base font-bold text-ink">{room.number}</span>
                            <Badge tone={tone}>{room.status.replace(/_/g, ' ')}</Badge>
                          </div>
                          <div className="truncate text-ink-muted">{room.room_type?.name}</div>
                          <div className="uppercase tracking-wider text-[10px] text-champagne">{room.occupancy_status}</div>
                        </div>
                      );
                    })}
                  </div>
                </div>
              );
            })}
          </div>
        ) : tab === 'walkin' ? (
          <Card className="max-w-2xl p-6">
            <h2 className="flex items-center gap-2 font-serif text-2xl font-medium text-ink">
              <UserPlus className="h-5 w-5 text-champagne" aria-hidden="true" />
              <span>Walk-In / Telephone Reservation</span>
            </h2>
            <form
              onSubmit={(e) => {
                e.preventDefault();
                createWalkInMut.mutate();
              }}
              className="mt-4 grid gap-4 sm:grid-cols-2"
            >
              <div className="sm:col-span-2">
                <label htmlFor="wi-rt" className="block text-xs text-ink-muted">Suite Category</label>
                <select id="wi-rt" value={wiRoomType} onChange={(e) => setWiRoomType(Number(e.target.value))} className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm">
                  {data?.room_types.map((rt) => (
                    <option key={rt.id} value={rt.id}>{rt.name} ({formatMoney(rt.base_rate, currency)}/night)</option>
                  ))}
                </select>
              </div>
              <div>
                <label htmlFor="wi-in" className="block text-xs text-ink-muted">Check-In</label>
                <input id="wi-in" type="date" value={wiCheckIn} onChange={(e) => setWiCheckIn(e.target.value)} className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm" />
              </div>
              <div>
                <label htmlFor="wi-out" className="block text-xs text-ink-muted">Check-Out</label>
                <input id="wi-out" type="date" value={wiCheckOut} onChange={(e) => setWiCheckOut(e.target.value)} className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm" />
              </div>
              <div>
                <label htmlFor="wi-fn" className="block text-xs text-ink-muted">First Name</label>
                <input id="wi-fn" required value={wiFirst} onChange={(e) => setWiFirst(e.target.value)} className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm" />
              </div>
              <div>
                <label htmlFor="wi-ln" className="block text-xs text-ink-muted">Last Name</label>
                <input id="wi-ln" required value={wiLast} onChange={(e) => setWiLast(e.target.value)} className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm" />
              </div>
              <div>
                <label htmlFor="wi-em" className="block text-xs text-ink-muted">Email</label>
                <input id="wi-em" type="email" required value={wiEmail} onChange={(e) => setWiEmail(e.target.value)} className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm" />
              </div>
              <div>
                <label htmlFor="wi-ph" className="block text-xs text-ink-muted">Phone</label>
                <input id="wi-ph" type="tel" value={wiPhone} onChange={(e) => setWiPhone(e.target.value)} className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm" />
              </div>
              <div className="sm:col-span-2">
                <Button type="submit" loading={createWalkInMut.isPending}>Create Walk-In &amp; Open Folio</Button>
              </div>
            </form>
          </Card>
        ) : (
          <Card className="p-4">
            <div className="table-wrapper">
              <table className="data-table text-xs">
                <caption className="visually-hidden">Guest directory with VIP status</caption>
                <thead>
                  <tr className="text-left text-ink-muted">
                    <th scope="col" className="p-2">Guest</th>
                    <th scope="col" className="p-2">Email / Phone</th>
                    <th scope="col" className="p-2">Stays</th>
                    <th scope="col" className="p-2">VIP Tier</th>
                    <th scope="col" className="p-2 text-right">Action</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-border">
                  {(guestList?.data ?? []).map((g) => (
                    <tr key={g.uuid}>
                      <td className="p-2 font-medium text-ink">{g.first_name} {g.last_name}</td>
                      <td className="p-2 text-ink-muted">{g.email} · {g.phone}</td>
                      <td className="p-2 font-mono">{g.bookings_count}</td>
                      <td className="p-2"><Badge tone={g.is_vip ? 'champagne' : 'neutral'}>{g.vip_tier}</Badge></td>
                      <td className="p-2 text-right">
                        <Button size="sm" variant="outline" onClick={() => toggleVipMut.mutate({ uuid: g.uuid, is_vip: !g.is_vip })}>
                          {g.is_vip ? 'Remove VIP' : 'Mark VIP'}
                        </Button>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </Card>
        )}
      </div>

      {/* Booking & Folio Workspace Modal */}
      <ModalDialog
        open={Boolean(activeBooking)}
        onClose={() => setActiveBooking(null)}
        title={activeBooking ? `Stay ${activeBooking.reference}` : ''}
        subtitle={activeBooking ? `${activeBooking.guest.first_name} ${activeBooking.guest.last_name} · ${activeBooking.status}` : ''}
      >
        {activeBooking && (
          <div className="space-y-5 text-xs">
            {/* Check-In action */}
            {['confirmed', 'pending_payment'].includes(activeBooking.status) && (
              <div className="rounded-control border border-border bg-surface-subtle p-4 space-y-3">
                <div className="font-semibold text-ink">Assign Clean Room &amp; Issue Digital Key</div>
                <div className="flex flex-wrap gap-2">
                  <select
                    value={checkInRoomId}
                    onChange={(e) => setCheckInRoomId(e.target.value ? Number(e.target.value) : '')}
                    className="flex-1 rounded-control border border-border bg-surface px-3 py-2 text-xs"
                  >
                    <option value="">Use pre-assigned room ({activeBooking.booking_rooms[0]?.room?.number ?? 'None'})</option>
                    {data?.rooms
                      .filter((r) => (r.status === 'clean' || r.status === 'inspected') && r.occupancy_status !== 'occupied')
                      .map((r) => (
                        <option key={r.id} value={r.id}>Room {r.number} ({r.status}) — {r.room_type?.name}</option>
                      ))}
                  </select>
                  <Button
                    onClick={() => checkInMut.mutate({ uuid: activeBooking.uuid, roomId: checkInRoomId ? Number(checkInRoomId) : undefined })}
                    loading={checkInMut.isPending}
                  >
                    <CheckCircle2 className="h-4 w-4" aria-hidden="true" />
                    <span>Complete Check-In</span>
                  </Button>
                </div>
              </div>
            )}

            {/* Room Move & Extend Stay */}
            {activeBooking.status === 'checked_in' && (
              <div className="grid gap-3 sm:grid-cols-2">
                <div className="rounded-control border border-border p-3 space-y-2">
                  <div className="flex items-center gap-1.5 font-semibold"><ArrowRightLeft className="h-3.5 w-3.5 text-champagne" /> Move Room</div>
                  <select value={moveRoomId} onChange={(e) => setMoveRoomId(e.target.value ? Number(e.target.value) : '')} className="w-full rounded-control border border-border bg-surface px-2 py-1.5">
                    <option value="">Select target clean room...</option>
                    {data?.rooms
                      .filter((r) => (r.status === 'clean' || r.status === 'inspected') && r.occupancy_status === 'vacant')
                      .map((r) => <option key={r.id} value={r.id}>Room {r.number} ({r.room_type?.name})</option>)}
                  </select>
                  <input value={moveReason} onChange={(e) => setMoveReason(e.target.value)} placeholder="Reason for move" className="w-full rounded-control border border-border bg-surface px-2 py-1.5" />
                  <Button size="sm" variant="outline" disabled={!moveRoomId} onClick={() => moveRoomMut.mutate()}>Move Guest</Button>
                </div>

                <div className="rounded-control border border-border p-3 space-y-2">
                  <div className="flex items-center gap-1.5 font-semibold"><CalendarPlus className="h-3.5 w-3.5 text-champagne" /> Extend Stay</div>
                  <input type="date" value={extendDate} onChange={(e) => setExtendDate(e.target.value)} className="w-full rounded-control border border-border bg-surface px-2 py-1.5" />
                  <Button size="sm" variant="outline" disabled={!extendDate} onClick={() => extendMut.mutate()}>Extend Departure</Button>
                </div>
              </div>
            )}

            {/* Folio & Cashless Settlement */}
            {activeBooking.primary_folio && (
              <div className="rounded-control border border-border p-4 space-y-3">
                <div className="flex items-center justify-between">
                  <div className="font-semibold text-sm text-ink">
                    Folio {activeBooking.primary_folio.folio_number}
                  </div>
                  <div className="font-mono text-sm font-bold tabular-nums">
                    Balance: {formatMoney(activeBooking.primary_folio.balance, currency)}
                  </div>
                </div>

                <div className="flex gap-2">
                  <input value={chargeDesc} onChange={(e) => setChargeDesc(e.target.value)} placeholder="Post extra charge (e.g. Dry cleaning)" className="flex-1 rounded-control border border-border bg-surface px-2.5 py-1.5" />
                  <input type="number" value={chargePrice} onChange={(e) => setChargePrice(e.target.value)} placeholder="NGN" className="w-28 rounded-control border border-border bg-surface px-2.5 py-1.5" />
                  <Button size="sm" variant="outline" disabled={!chargeDesc || !chargePrice} onClick={() => addChargeMut.mutate()}>
                    <Plus className="h-3.5 w-3.5" /> Post
                  </Button>
                </div>

                {Number(activeBooking.primary_folio.balance) > 0 && (
                  <CashlessPaymentWidget
                    endpoint={`/billing/folios/${activeBooking.primary_folio.uuid}/pay`}
                    amountDue={Number(activeBooking.primary_folio.balance)}
                    allowPos
                    onCompleted={() => refresh('Cashless payment settled on folio.')}
                  />
                )}

                {(activeBooking.primary_folio.receipts ?? []).length > 0 && (
                  <div className="space-y-1.5 border-t border-border pt-2">
                    <div className="font-semibold uppercase tracking-label text-ink-muted">Receipts</div>
                    {activeBooking.primary_folio.receipts?.map((rec) => (
                      <div key={rec.uuid} className="flex items-center justify-between bg-surface-subtle px-2.5 py-1.5 rounded">
                        <span className="font-mono">{rec.receipt_number} ({formatMoney(rec.total_paid, currency)} · Copies: {rec.print_count})</span>
                        <div className="flex gap-1.5">
                          <Button size="sm" variant="ghost" onClick={() => apiDownload(`/billing/receipts/${rec.uuid}/pdf`, `${rec.receipt_number}.pdf`)}>
                            <Download className="h-3.5 w-3.5" /> PDF
                          </Button>
                          <Button size="sm" variant="outline" onClick={() => apiDownload(`/billing/receipts/${rec.uuid}/pdf?reprint=1`, `${rec.receipt_number}-duplicate.pdf`)}>
                            <Printer className="h-3.5 w-3.5" /> Reprint Copy
                          </Button>
                        </div>
                      </div>
                    ))}
                  </div>
                )}
              </div>
            )}

            {/* Check-out with balance guard */}
            {activeBooking.status === 'checked_in' && (
              <div className="rounded-control border border-border bg-surface-subtle p-4 space-y-3">
                <div className="flex items-center justify-between">
                  <div className="flex items-center gap-2 font-semibold text-ink">
                    <LogOut className="h-4 w-4 text-champagne" />
                    <span>Check-Out</span>
                  </div>
                  {Number(activeBooking.primary_folio?.balance ?? 0) > 0 && (
                    <span className="flex items-center gap-1 text-status-warning">
                      <ShieldAlert className="h-3.5 w-3.5" /> Unpaid balance blocks check-out
                    </span>
                  )}
                </div>

                {Number(activeBooking.primary_folio?.balance ?? 0) > 0 && hasPermission('folios.override_checkout') && (
                  <input
                    value={overrideReason}
                    onChange={(e) => setOverrideReason(e.target.value)}
                    placeholder="Manager override reason (required if balance > 0)"
                    className="w-full rounded-control border border-border-strong bg-surface px-3 py-2"
                  />
                )}

                <Button
                  variant="primary"
                  onClick={() => checkOutMut.mutate({ uuid: activeBooking.uuid, reason: overrideReason || undefined })}
                  loading={checkOutMut.isPending}
                >
                  <CreditCard className="h-4 w-4" aria-hidden="true" />
                  <span>Complete Check-Out</span>
                </Button>
              </div>
            )}
          </div>
        )}
      </ModalDialog>
    </PortalLayout>
  );
}
