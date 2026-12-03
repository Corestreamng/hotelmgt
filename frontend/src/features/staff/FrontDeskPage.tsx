import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import {
  ArrowRightLeft,
  Building2,
  CalendarPlus,
  Car,
  CheckCircle2,
  CreditCard,
  Download,
  FileText,
  KeyRound,
  LogOut,
  Plus,
  Printer,
  ShieldAlert,
  TrendingUp,
  UserPlus,
} from 'lucide-react';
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
  wakeup_call_at?: string | null;
  guest: {
    id: number;
    uuid: string;
    first_name: string;
    last_name: string;
    email: string;
    phone: string;
    is_vip: boolean;
    vip_tier: string;
    incognito?: boolean;
    allergies?: string[];
    id_document_uploaded?: boolean;
    corporate_account_name?: string;
  };
  booking_rooms: Array<{ id: number; room_type_id: number; room_id: number | null; nightly_rate?: string; room?: RoomDto; room_type?: { name: string } }>;
  concierge_messages?: Array<{ uuid: string; sender_role: string; body: string; read_at: string | null; created_at: string; sender?: { name: string } }>;
  primary_folio?: {
    uuid: string;
    folio_number: string;
    status: string;
    total_charges: string;
    total_payments: string;
    balance: string;
    items?: Array<{ uuid: string; id: number; description: string; source_type: string; total_amount: string; is_voided: boolean; void_reason?: string | null }>;
    payments?: Array<{ uuid: string; payment_reference: string; method: string; amount: string; status: string; refunds?: Array<{ uuid: string; amount: string; reason: string }> }>;
    receipts?: Array<{ uuid: string; receipt_number: string; total_paid: string; print_count: number }>;
  };
}

interface GroupBlockDto {
  uuid: string;
  block_code: string;
  name: string;
  organization_name: string;
  contact_email: string;
  rooms_allocated: number;
  rooms_picked_up: number;
  agreed_nightly_rate: string;
  check_in_date: string;
  check_out_date: string;
  cutoff_date: string;
  billing_instruction: string;
  status: string;
  room_type?: { id: number; name: string };
}

interface ConciergeServiceDto {
  uuid: string;
  ticket_number: string;
  service_type: string;
  flight_number: string | null;
  vehicle_assigned: string | null;
  driver_name: string | null;
  luggage_count: number;
  tag_numbers: string | null;
  scheduled_at: string | null;
  pickup_location: string | null;
  dropoff_location: string | null;
  status: string;
  fee_amount: string;
  guest?: { first_name: string; last_name: string } | null;
  booking?: { reference: string } | null;
}

interface YieldRowDto {
  room_type: { id: number; name: string; base_rate: string };
  sellable_rooms: number;
  days: Array<{ date: string; booked: number; remaining: number; bar_rate: number }>;
}

interface WaitlistDto {
  uuid: string;
  guest_name: string;
  guest_email: string;
  guest_phone: string | null;
  check_in_date: string;
  check_out_date: string;
  adults: number;
  notes: string | null;
  status: 'waiting' | 'notified' | 'converted' | 'cancelled';
  room_type?: { id: number; name: string; base_rate: string } | null;
}

interface WorkspaceDto {
  today: string;
  arrivals: BookingDto[];
  departures: BookingDto[];
  in_house: BookingDto[];
  bookings: { data: BookingDto[] };
  tape_bookings?: BookingDto[];
  concierge_threads?: BookingDto[];
  group_blocks?: GroupBlockDto[];
  waitlist?: WaitlistDto[];
  concierge_services?: ConciergeServiceDto[];
  yield_days?: string[];
  yield_matrix?: YieldRowDto[];
  rooms: RoomDto[];
  room_types: Array<{ id: number; name: string; base_rate: string }>;
}

export function FrontDeskPage() {
  const { currency, hasPermission } = useAuth();
  const qc = useQueryClient();
  const [tab, setTab] = useState<'desk' | 'rack' | 'concierge' | 'groups' | 'waitlist' | 'yield' | 'bell' | 'walkin' | 'guests'>('desk');
  const [banner, setBanner] = useState<{ tone: 'success' | 'error'; msg: string } | null>(null);
  const [selectedBooking, setActiveBooking] = useState<BookingDto | null>(null);
  const [checkInRoomId, setCheckInRoomId] = useState<number | ''>('');
  const [overrideReason, setOverrideReason] = useState('');
  const [moveRoomId, setMoveRoomId] = useState<number | ''>('');
  const [moveReason, setMoveReason] = useState('');
  const [extendDate, setExtendDate] = useState('');
  const [chargeSource, setChargeSource] = useState<'laundry' | 'minibar' | 'airport_pickup' | 'spa' | 'restaurant' | 'late_checkout' | 'early_checkin'>('laundry');
  const [chargeDesc, setChargeDesc] = useState('');
  const [chargePrice, setChargePrice] = useState('');
  const [cashierReason, setCashierReason] = useState('');
  const [discountAmount, setDiscountAmount] = useState('');
  const [rateOverrideVal, setRateOverrideVal] = useState('');
  const [splitItemIds, setSplitItemIds] = useState<number[]>([]);
  const [splitCorpName, setSplitCorpName] = useState('');
  const [draggedBookingUuid, setDraggedBookingUuid] = useState<string | null>(null);
  const [dragAction, setDragAction] = useState<'checkin' | 'move'>('checkin');
  const [conciergeReplies, setConciergeReplies] = useState<Record<string, string>>({});

  // Group Block creation & pickup drafts
  const [gbCode, setGbCode] = useState('');
  const [gbName, setGbName] = useState('');
  const [gbOrg, setGbOrg] = useState('');
  const [gbEmail, setGbEmail] = useState('');
  const [gbRoomTypeId, setGbRoomTypeId] = useState<number>(1);
  const [gbRoomsCount, setGbRoomsCount] = useState('3');
  const [gbRate, setGbRate] = useState('198000');
  const [gbCheckIn, setGbCheckIn] = useState(new Date(Date.now() + 14 * 86400000).toISOString().slice(0, 10));
  const [gbCheckOut, setGbCheckOut] = useState(new Date(Date.now() + 17 * 86400000).toISOString().slice(0, 10));
  const [pickupGuest, setPickupGuest] = useState<Record<string, { first: string; last: string; email: string }>>({});

  // Bell desk dispatch form
  const [bellBookingId, setBellBookingId] = useState<number | ''>('');
  const [bellType, setBellType] = useState<'airport_transfer' | 'chauffeur_charter' | 'luggage_storage' | 'valet_parking'>('airport_transfer');
  const [bellVehicle, setBellVehicle] = useState('Mercedes-Maybach S580');
  const [bellDriver, setBellDriver] = useState('Tunde Bakare');
  const [bellFlight, setBellFlight] = useState('');
  const [bellFee, setBellFee] = useState('145000');

  // Waitlist form
  const [wlRoomTypeId, setWlRoomTypeId] = useState<number>(1);
  const [wlName, setWlName] = useState('');
  const [wlEmail, setWlEmail] = useState('');
  const [wlCheckIn, setWlCheckIn] = useState(new Date(Date.now() + 3 * 86400000).toISOString().slice(0, 10));
  const [wlCheckOut, setWlCheckOut] = useState(new Date(Date.now() + 6 * 86400000).toISOString().slice(0, 10));
  const [wlNotes, setWlNotes] = useState('');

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

  const activeBooking = selectedBooking && data
    ? ([...data.arrivals, ...data.in_house, ...data.departures, ...data.bookings.data].find(
        (b) => b.uuid === selectedBooking.uuid
      ) ?? selectedBooking)
    : selectedBooking;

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
    mutationFn: (override?: { bookingUuid?: string; roomId?: number; reason?: string }) => {
      const targetBookingUuid = override?.bookingUuid ?? activeBooking?.uuid;
      const targetRoomId = override?.roomId ?? moveRoomId;
      const reason = override?.reason ?? (moveReason || 'Front desk reassignment');
      return apiRequest<BookingDto>(`/front-desk/bookings/${targetBookingUuid}/move-room`, {
        method: 'POST',
        body: JSON.stringify({ room_id: targetRoomId, reason }),
      });
    },
    onSuccess: (updated) => {
      if (activeBooking?.uuid === updated.uuid) setActiveBooking(updated);
      setMoveRoomId('');
      setMoveReason('');
      refresh(`Room reassigned cleanly for ${updated.reference}.`);
    },
    onError: (err) => refresh(err instanceof Error ? err.message : 'Room move failed.', 'error'),
  });

  const replyConciergeMut = useMutation({
    mutationFn: ({ uuid, body }: { uuid: string; body: string }) =>
      apiRequest(`/front-desk/bookings/${uuid}/concierge`, {
        method: 'POST',
        body: JSON.stringify({ body }),
      }),
    onSuccess: (_, vars) => {
      setConciergeReplies((prev) => ({ ...prev, [vars.uuid]: '' }));
      apiRequest(`/front-desk/bookings/${vars.uuid}/concierge/read`, { method: 'POST' }).catch(() => {});
      refresh('Concierge reply sent to guest.');
    },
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
          source_type: chargeSource,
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

  const voidItemMut = useMutation({
    mutationFn: (itemUuid: string) =>
      apiRequest(`/billing/folios/${activeBooking?.primary_folio?.uuid}/items/${itemUuid}/void`, {
        method: 'POST',
        body: JSON.stringify({ reason: cashierReason || 'Front office cashier adjustment' }),
      }),
    onSuccess: () => {
      setCashierReason('');
      refresh('Folio line item voided and audited.');
    },
    onError: (err) => refresh(err instanceof Error ? err.message : 'Void failed.', 'error'),
  });

  const discountMut = useMutation({
    mutationFn: () =>
      apiRequest(`/billing/folios/${activeBooking?.primary_folio?.uuid}/discount`, {
        method: 'POST',
        body: JSON.stringify({ amount: Number(discountAmount), reason: cashierReason || 'Guest recovery / manager courtesy' }),
      }),
    onSuccess: () => {
      setDiscountAmount('');
      setCashierReason('');
      refresh('Approved discount applied to folio.');
    },
    onError: (err) => refresh(err instanceof Error ? err.message : 'Discount rejected.', 'error'),
  });

  const rateOverrideMut = useMutation({
    mutationFn: () =>
      apiRequest<BookingDto>(`/front-desk/bookings/${activeBooking?.uuid}/rate-override`, {
        method: 'POST',
        body: JSON.stringify({ nightly_rate: Number(rateOverrideVal), reason: cashierReason || 'Executive rate adjustment' }),
      }),
    onSuccess: (updated) => {
      setActiveBooking(updated);
      setRateOverrideVal('');
      setCashierReason('');
      refresh('Nightly room rate overridden and folio recalculated.');
    },
    onError: (err) => refresh(err instanceof Error ? err.message : 'Rate override failed.', 'error'),
  });

  const splitFolioMut = useMutation({
    mutationFn: () =>
      apiRequest(`/billing/folios/${activeBooking?.primary_folio?.uuid}/split`, {
        method: 'POST',
        body: JSON.stringify({ corporate_account: splitCorpName || 'Corporate Master Ledger', item_ids: splitItemIds }),
      }),
    onSuccess: () => {
      setSplitItemIds([]);
      setSplitCorpName('');
      refresh('Selected folio charges split onto corporate city ledger.');
    },
    onError: (err) => refresh(err instanceof Error ? err.message : 'Split folio failed.', 'error'),
  });

  const refundMut = useMutation({
    mutationFn: ({ paymentUuid, amount }: { paymentUuid: string; amount: number }) =>
      apiRequest(`/billing/payments/${paymentUuid}/refund`, {
        method: 'POST',
        body: JSON.stringify({ amount, reason: cashierReason || 'Cashless refund authorized by duty manager' }),
      }),
    onSuccess: () => {
      setCashierReason('');
      refresh('Cashless refund recorded and audited.');
    },
    onError: (err) => refresh(err instanceof Error ? err.message : 'Refund rejected.', 'error'),
  });

  const createGroupBlockMut = useMutation({
    mutationFn: () =>
      apiRequest('/front-desk/group-blocks', {
        method: 'POST',
        body: JSON.stringify({
          block_code: gbCode,
          name: gbName,
          organization_name: gbOrg,
          contact_email: gbEmail,
          room_type_id: gbRoomTypeId || data?.room_types[0]?.id,
          rooms_allocated: Number(gbRoomsCount),
          agreed_nightly_rate: Number(gbRate),
          check_in_date: gbCheckIn,
          check_out_date: gbCheckOut,
          cutoff_date: gbCheckIn,
          billing_instruction: 'master_room_only',
        }),
      }),
    onSuccess: () => {
      setGbCode('');
      setGbName('');
      setGbOrg('');
      setGbEmail('');
      refresh('Corporate / diplomatic group block created.');
    },
    onError: (err) => refresh(err instanceof Error ? err.message : 'Group block creation failed.', 'error'),
  });

  const pickupGroupMut = useMutation({
    mutationFn: (blockUuid: string) => {
      const draft = pickupGuest[blockUuid];
      return apiRequest(`/front-desk/group-blocks/${blockUuid}/pickup`, {
        method: 'POST',
        body: JSON.stringify({
          guest: { first_name: draft?.first || '', last_name: draft?.last || '', email: draft?.email || '' },
        }),
      });
    },
    onSuccess: (_, blockUuid) => {
      setPickupGuest((p) => {
        const copy = { ...p };
        delete copy[blockUuid];
        return copy;
      });
      refresh('Room picked up from group allotment at contracted block rate.');
    },
    onError: (err) => refresh(err instanceof Error ? err.message : 'Pickup failed.', 'error'),
  });

  const createWaitlistMut = useMutation({
    mutationFn: () =>
      apiRequest('/front-desk/waitlist', {
        method: 'POST',
        body: JSON.stringify({
          room_type_id: wlRoomTypeId || data?.room_types[0]?.id,
          guest_name: wlName,
          guest_email: wlEmail,
          check_in_date: wlCheckIn,
          check_out_date: wlCheckOut,
          notes: wlNotes || undefined,
        }),
      }),
    onSuccess: () => {
      setWlName('');
      setWlEmail('');
      setWlNotes('');
      refresh('Guest added to priority waitlist.');
    },
  });

  const updateWaitlistMut = useMutation({
    mutationFn: ({ uuid, status }: { uuid: string; status: string }) =>
      apiRequest(`/front-desk/waitlist/${uuid}`, { method: 'PATCH', body: JSON.stringify({ status }) }),
    onSuccess: () => refresh('Waitlist entry status updated.'),
  });

  const doorKeyMut = useMutation({
    mutationFn: ({ uuid, action }: { uuid: string; action: 'issue' | 'rotate' | 'revoke' }) =>
      apiRequest<BookingDto>(`/front-desk/bookings/${uuid}/issue-key`, {
        method: 'POST',
        body: JSON.stringify({ action }),
      }),
    onSuccess: (updated, vars) => {
      setActiveBooking(updated);
      refresh(vars.action === 'revoke' ? 'Door lock credential revoked & audited.' : `Door lock key ${updated.digital_key_code} encoded.`);
    },
  });

  const createLogisticsMut = useMutation({
    mutationFn: () =>
      apiRequest('/operations/concierge-logistics', {
        method: 'POST',
        body: JSON.stringify({
          ...(bellBookingId ? { booking_id: bellBookingId } : {}),
          service_type: bellType,
          vehicle_assigned: bellVehicle || undefined,
          driver_name: bellDriver || undefined,
          flight_number: bellFlight || undefined,
          fee_amount: Number(bellFee) || 0,
        }),
      }),
    onSuccess: () => {
      setBellFlight('');
      refresh('Bell desk / chauffeur dispatch logged.');
    },
  });

  const updateLogisticsMut = useMutation({
    mutationFn: ({ uuid, status }: { uuid: string; status: string }) =>
      apiRequest(`/operations/concierge-logistics/${uuid}`, {
        method: 'PATCH',
        body: JSON.stringify({ status }),
      }),
    onSuccess: () => refresh('Chauffeur / valet dispatch status updated.'),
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
              ['concierge', 'Concierge Desk'],
              ['groups', 'Group Blocks'],
              ['waitlist', 'Waitlist'],
              ['yield', '10-Day Yield Matrix'],
              ['bell', 'Bell Desk & Fleet'],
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
            <Card className="min-w-0 p-4 space-y-3">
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
                        <td className="p-2 flex flex-wrap gap-1">
                          <Badge tone={b.digital_check_in_completed_at ? 'success' : 'neutral'}>
                            {b.digital_check_in_completed_at ? 'Ready' : 'Pending'}
                          </Badge>
                          {b.guest.id_document_uploaded && (
                            <Badge tone="champagne">ID Uploaded</Badge>
                          )}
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
            <Card className="min-w-0 p-4 space-y-3">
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
            <Card className="p-4 space-y-3">
              <p className="text-xs text-ink-muted">
                Drag an arrival pill (Check-In) or an occupied stay pill (Room Move) onto any clean/inspected vacant room tile below.
              </p>
              <div className="flex flex-wrap gap-2">
                {data?.arrivals.map((b) => (
                  <div
                    key={b.uuid}
                    draggable
                    onDragStart={() => {
                      setDraggedBookingUuid(b.uuid);
                      setDragAction('checkin');
                    }}
                    className="cursor-grab rounded-control border border-champagne/50 bg-surface-subtle px-3 py-2 text-xs"
                  >
                    <span className="font-mono font-semibold text-champagne">ARRIVAL {b.reference}</span> &middot; {b.guest.first_name} {b.guest.last_name}
                  </div>
                ))}
                {data?.in_house.map((b) => (
                  <div
                    key={`mv-${b.uuid}`}
                    draggable
                    onDragStart={() => {
                      setDraggedBookingUuid(b.uuid);
                      setDragAction('move');
                    }}
                    className="cursor-grab rounded-control border border-border-strong bg-forest/15 px-3 py-2 text-xs"
                  >
                    <span className="font-mono font-semibold text-ink">MOVE Suite {b.booking_rooms[0]?.room?.number}</span> &middot; {b.guest.first_name} {b.guest.last_name}
                  </div>
                ))}
              </div>
            </Card>

            {/* 7-Day Room Tape Chart */}
            <Card className="p-4 space-y-3">
              <h2 className="font-serif text-xl font-medium text-ink">7-Day Room Tape Chart</h2>
              <div className="table-wrapper">
                <table className="data-table text-[11px]">
                  <caption className="visually-hidden">Seven day room allocation tape chart</caption>
                  <thead>
                    <tr className="text-left text-ink-muted">
                      <th scope="col" className="p-2 sticky left-0 bg-surface-elevated">Suite</th>
                      {Array.from({ length: 7 }, (_, i) => {
                        const d = new Date(Date.now() + i * 86400000).toISOString().slice(0, 10);
                        return <th key={d} scope="col" className="p-2 font-mono">{d.slice(5)}</th>;
                      })}
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-border">
                    {(data?.rooms ?? []).map((room) => (
                      <tr key={`tape-${room.uuid}`}>
                        <td className="p-2 font-mono font-semibold sticky left-0 bg-surface-elevated">
                          {room.number} <span className="text-ink-muted font-sans font-normal">{room.room_type?.name?.split(' ')[0]}</span>
                        </td>
                        {Array.from({ length: 7 }, (_, i) => {
                          const day = new Date(Date.now() + i * 86400000).toISOString().slice(0, 10);
                          const occupant = (data?.tape_bookings ?? []).find((tb) =>
                            tb.booking_rooms.some((br) => br.room_id === room.id) &&
                            tb.check_in_date.slice(0, 10) <= day &&
                            tb.check_out_date.slice(0, 10) > day
                          );
                          return (
                            <td
                              key={`${room.uuid}-${day}`}
                              onDragOver={(e) => e.preventDefault()}
                              onDrop={() => {
                                if (draggedBookingUuid) {
                                  if (dragAction === 'move') {
                                    moveRoomMut.mutate({ bookingUuid: draggedBookingUuid, roomId: room.id, reason: 'Tape chart drag-and-drop room move' });
                                  } else {
                                    checkInMut.mutate({ uuid: draggedBookingUuid, roomId: room.id });
                                  }
                                  setDraggedBookingUuid(null);
                                }
                              }}
                              className="p-1.5"
                            >
                              {occupant ? (
                                <div
                                  draggable
                                  onDragStart={() => {
                                    setDraggedBookingUuid(occupant.uuid);
                                    setDragAction(occupant.status === 'checked_in' ? 'move' : 'checkin');
                                  }}
                                  className={`cursor-grab truncate rounded px-2 py-1 text-[10px] font-medium ${
                                    occupant.status === 'checked_in'
                                      ? 'bg-forest text-ink-inverse'
                                      : 'bg-champagne/25 text-ink'
                                  }`}
                                  title={`${occupant.reference} · ${occupant.guest.first_name} ${occupant.guest.last_name}`}
                                >
                                  {occupant.guest.last_name}
                                </div>
                              ) : (
                                <span className="text-ink-muted/40">—</span>
                              )}
                            </td>
                          );
                        })}
                      </tr>
                    ))}
                  </tbody>
                </table>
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
                              if (dragAction === 'move') {
                                moveRoomMut.mutate({ bookingUuid: draggedBookingUuid, roomId: room.id, reason: 'Room rack drag-and-drop move' });
                              } else {
                                checkInMut.mutate({ uuid: draggedBookingUuid, roomId: room.id });
                              }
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
        ) : tab === 'concierge' ? (
          <Card className="p-5 space-y-4">
            <div className="flex items-center justify-between">
              <h2 className="font-serif text-2xl font-medium text-ink">Guest Concierge Live Inbox</h2>
              <Badge tone="success">Live Desk Connected</Badge>
            </div>
            {(data?.concierge_threads ?? []).length === 0 ? (
              <p className="text-xs text-ink-muted">No active guest concierge conversations.</p>
            ) : (
              <div className="grid gap-4 lg:grid-cols-2">
                {(data?.concierge_threads ?? []).map((thread) => (
                  <div key={thread.uuid} className="rounded-control border border-border bg-surface p-4 space-y-3 text-xs">
                    <div className="flex items-center justify-between">
                      <div>
                        <div className="font-semibold text-ink">{thread.guest.first_name} {thread.guest.last_name}</div>
                        <div className="font-mono text-ink-muted">{thread.reference} · Suite {thread.booking_rooms[0]?.room?.number ?? 'Assigned'}</div>
                      </div>
                      <Badge tone={(thread.concierge_messages ?? []).some((m) => m.sender_role === 'guest' && !m.read_at) ? 'warning' : 'success'}>
                        {(thread.concierge_messages ?? []).some((m) => m.sender_role === 'guest' && !m.read_at) ? 'Unread' : 'Replied'}
                      </Badge>
                    </div>
                    <div className="max-h-40 overflow-y-auto space-y-1.5 rounded bg-surface-subtle p-2.5">
                      {(thread.concierge_messages ?? []).map((m) => (
                        <div key={m.uuid} className={`p-2 rounded ${m.sender_role === 'staff' ? 'bg-forest/15 ml-4' : 'bg-surface mr-4'}`}>
                          <span className="font-semibold">{m.sender_role === 'staff' ? (m.sender?.name || 'Concierge') : thread.guest.first_name}: </span>
                          <span>{m.body}</span>
                        </div>
                      ))}
                    </div>
                    <form
                      onSubmit={(e) => {
                        e.preventDefault();
                        const text = conciergeReplies[thread.uuid] || '';
                        if (text.trim()) replyConciergeMut.mutate({ uuid: thread.uuid, body: text });
                      }}
                      className="flex gap-2"
                    >
                      <input
                        value={conciergeReplies[thread.uuid] ?? ''}
                        onChange={(e) => setConciergeReplies((p) => ({ ...p, [thread.uuid]: e.target.value }))}
                        placeholder="Reply to guest request..."
                        className="flex-1 rounded-control border border-border bg-surface-elevated px-2.5 py-1.5"
                      />
                      <Button type="submit" size="sm" loading={replyConciergeMut.isPending}>Reply</Button>
                    </form>
                  </div>
                ))}
              </div>
            )}
          </Card>
        ) : tab === 'groups' ? (
          <div className="space-y-6">
            <Card className="p-5 space-y-4">
              <h2 className="flex items-center gap-2 font-serif text-2xl font-medium text-ink">
                <Building2 className="h-5 w-5 text-champagne" aria-hidden="true" />
                <span>Create Corporate / Diplomatic Group Block</span>
              </h2>
              <form
                onSubmit={(e) => {
                  e.preventDefault();
                  createGroupBlockMut.mutate();
                }}
                className="grid gap-2.5 sm:grid-cols-5 text-xs"
              >
                <input required value={gbCode} onChange={(e) => setGbCode(e.target.value)} placeholder="Code (e.g. GRP-SUMMIT)" className="rounded border border-border bg-surface px-2.5 py-2 font-mono uppercase" />
                <input required value={gbName} onChange={(e) => setGbName(e.target.value)} placeholder="Group event name" className="sm:col-span-2 rounded border border-border bg-surface px-2.5 py-2" />
                <input required value={gbOrg} onChange={(e) => setGbOrg(e.target.value)} placeholder="Organization / Ministry" className="rounded border border-border bg-surface px-2.5 py-2" />
                <input required type="email" value={gbEmail} onChange={(e) => setGbEmail(e.target.value)} placeholder="Coordinator email" className="rounded border border-border bg-surface px-2.5 py-2" />
                <select value={gbRoomTypeId} onChange={(e) => setGbRoomTypeId(Number(e.target.value))} className="sm:col-span-2 rounded border border-border bg-surface px-2.5 py-2">
                  {data?.room_types.map((rt) => <option key={rt.id} value={rt.id}>{rt.name}</option>)}
                </select>
                <input type="number" min={1} max={20} value={gbRoomsCount} onChange={(e) => setGbRoomsCount(e.target.value)} placeholder="Rooms" className="rounded border border-border bg-surface px-2.5 py-2 font-mono" />
                <input type="number" min={10000} value={gbRate} onChange={(e) => setGbRate(e.target.value)} placeholder="Agreed rate NGN" className="rounded border border-border bg-surface px-2.5 py-2 font-mono" />
                <div className="flex gap-1">
                  <input type="date" value={gbCheckIn} onChange={(e) => setGbCheckIn(e.target.value)} className="w-1/2 rounded border border-border bg-surface px-1.5 py-2 text-[11px]" />
                  <input type="date" value={gbCheckOut} onChange={(e) => setGbCheckOut(e.target.value)} className="w-1/2 rounded border border-border bg-surface px-1.5 py-2 text-[11px]" />
                </div>
                <div className="sm:col-span-5">
                  <Button type="submit" size="sm" loading={createGroupBlockMut.isPending}>Allocate Group Block</Button>
                </div>
              </form>
            </Card>

            <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
              {(data?.group_blocks ?? []).map((gb) => {
                const draft = pickupGuest[gb.uuid] ?? { first: '', last: '', email: '' };
                const remaining = Math.max(0, gb.rooms_allocated - gb.rooms_picked_up);
                return (
                  <Card key={gb.uuid} className="p-4 space-y-3 text-xs flex flex-col justify-between">
                    <div className="space-y-1.5">
                      <div className="flex items-center justify-between">
                        <span className="font-mono font-bold text-champagne">{gb.block_code}</span>
                        <Badge tone={gb.status === 'definite' ? 'success' : 'warning'}>{gb.status}</Badge>
                      </div>
                      <h3 className="font-serif text-lg font-medium text-ink">{gb.name}</h3>
                      <div className="text-ink-muted">{gb.organization_name} &middot; {gb.room_type?.name}</div>
                      <div className="font-mono text-ink-secondary">
                        {gb.check_in_date.slice(0, 10)} → {gb.check_out_date.slice(0, 10)} &middot; Rate: {formatMoney(gb.agreed_nightly_rate, currency)}/nt
                      </div>
                      <div className="pt-1">
                        <div className="flex justify-between text-[11px] mb-1">
                          <span>Pickup: {gb.rooms_picked_up} / {gb.rooms_allocated} rooms</span>
                          <span>{remaining} left · Cutoff {gb.cutoff_date.slice(0, 10)}</span>
                        </div>
                        <div className="h-1.5 w-full rounded-full bg-surface-subtle overflow-hidden">
                          <div className="h-full bg-champagne" style={{ width: `${Math.min(100, (gb.rooms_picked_up / Math.max(1, gb.rooms_allocated)) * 100)}%` }} />
                        </div>
                      </div>
                    </div>

                    {remaining > 0 && (
                      <form
                        onSubmit={(e) => {
                          e.preventDefault();
                          pickupGroupMut.mutate(gb.uuid);
                        }}
                        className="border-t border-border pt-3 space-y-1.5"
                      >
                        <div className="font-semibold text-ink">Pick Up Room from Allotment</div>
                        <div className="grid grid-cols-2 gap-1.5">
                          <input required value={draft.first} onChange={(e) => setPickupGuest((p) => ({ ...p, [gb.uuid]: { ...draft, first: e.target.value } }))} placeholder="First name" className="rounded border border-border bg-surface px-2 py-1" />
                          <input required value={draft.last} onChange={(e) => setPickupGuest((p) => ({ ...p, [gb.uuid]: { ...draft, last: e.target.value } }))} placeholder="Last name" className="rounded border border-border bg-surface px-2 py-1" />
                        </div>
                        <div className="flex gap-1.5">
                          <input required type="email" value={draft.email} onChange={(e) => setPickupGuest((p) => ({ ...p, [gb.uuid]: { ...draft, email: e.target.value } }))} placeholder="Delegate email" className="flex-1 rounded border border-border bg-surface px-2 py-1" />
                          <Button type="submit" size="sm" variant="outline" loading={pickupGroupMut.isPending}>Pick Up</Button>
                        </div>
                      </form>
                    )}
                  </Card>
                );
              })}
            </div>
          </div>
        ) : tab === 'waitlist' ? (
          <div className="space-y-6">
            <Card className="p-5 space-y-4">
              <h2 className="font-serif text-2xl font-medium text-ink">Waitlist &amp; Overbooking Queue</h2>
              <form
                onSubmit={(e) => {
                  e.preventDefault();
                  createWaitlistMut.mutate();
                }}
                className="grid gap-2.5 sm:grid-cols-6 text-xs"
              >
                <select value={wlRoomTypeId} onChange={(e) => setWlRoomTypeId(Number(e.target.value))} className="sm:col-span-2 rounded border border-border bg-surface px-2.5 py-2">
                  {data?.room_types.map((rt) => <option key={rt.id} value={rt.id}>{rt.name}</option>)}
                </select>
                <input required value={wlName} onChange={(e) => setWlName(e.target.value)} placeholder="Guest name" className="rounded border border-border bg-surface px-2.5 py-2" />
                <input required type="email" value={wlEmail} onChange={(e) => setWlEmail(e.target.value)} placeholder="Email" className="rounded border border-border bg-surface px-2.5 py-2" />
                <input type="date" value={wlCheckIn} onChange={(e) => setWlCheckIn(e.target.value)} className="rounded border border-border bg-surface px-2 py-2" />
                <input type="date" value={wlCheckOut} onChange={(e) => setWlCheckOut(e.target.value)} className="rounded border border-border bg-surface px-2 py-2" />
                <input value={wlNotes} onChange={(e) => setWlNotes(e.target.value)} placeholder="Priority or upgrade notes" className="sm:col-span-5 rounded border border-border bg-surface px-2.5 py-2" />
                <Button type="submit" size="sm" loading={createWaitlistMut.isPending}>Add to Waitlist</Button>
              </form>
              <div className="divide-y divide-border text-xs">
                {(data?.waitlist ?? []).map((wl) => (
                  <div key={wl.uuid} className="py-3 flex flex-wrap items-center justify-between gap-3">
                    <div>
                      <div className="font-semibold text-ink">{wl.guest_name} ({wl.guest_email}) &middot; {wl.room_type?.name}</div>
                      <div className="font-mono text-ink-muted">{wl.check_in_date.slice(0, 10)} → {wl.check_out_date.slice(0, 10)} {wl.notes ? `· ${wl.notes}` : ''}</div>
                    </div>
                    <div className="flex items-center gap-2">
                      <Badge tone={wl.status === 'converted' ? 'success' : wl.status === 'notified' ? 'champagne' : 'warning'}>{wl.status}</Badge>
                      {wl.status === 'waiting' && (
                        <Button size="sm" variant="outline" onClick={() => updateWaitlistMut.mutate({ uuid: wl.uuid, status: 'notified' })}>Notify Opening</Button>
                      )}
                      {wl.status !== 'converted' && (
                        <Button size="sm" onClick={() => updateWaitlistMut.mutate({ uuid: wl.uuid, status: 'converted' })}>Mark Converted</Button>
                      )}
                    </div>
                  </div>
                ))}
              </div>
            </Card>
          </div>
        ) : tab === 'yield' ? (
          <Card className="p-5 space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-2">
              <h2 className="flex items-center gap-2 font-serif text-2xl font-medium text-ink">
                <TrendingUp className="h-5 w-5 text-champagne" aria-hidden="true" />
                <span>10-Day Yield, Inventory &amp; BAR Rate Matrix</span>
              </h2>
              <span className="text-xs text-ink-muted">Remaining sellable inventory and live BAR nightly pricing</span>
            </div>
            <div className="table-wrapper">
              <table className="data-table text-xs">
                <caption className="visually-hidden">10 day room category availability and BAR rates</caption>
                <thead>
                  <tr className="text-left text-ink-muted">
                    <th scope="col" className="p-2 sticky left-0 bg-surface-elevated">Suite Category</th>
                    {(data?.yield_days ?? []).map((d) => (
                      <th key={d} scope="col" className="p-2 font-mono text-center">{d.slice(5)}</th>
                    ))}
                  </tr>
                </thead>
                <tbody className="divide-y divide-border">
                  {(data?.yield_matrix ?? []).map((row) => (
                    <tr key={row.room_type.id}>
                      <td className="p-2 sticky left-0 bg-surface-elevated">
                        <div className="font-semibold text-ink">{row.room_type.name}</div>
                        <div className="font-mono text-[10px] text-ink-muted">{row.sellable_rooms} sellable</div>
                      </td>
                      {row.days.map((cell) => (
                        <td key={cell.date} className="p-2 text-center font-mono">
                          <div className={`font-bold ${cell.remaining === 0 ? 'text-status-danger' : cell.remaining <= 2 ? 'text-status-warning' : 'text-status-success'}`}>
                            {cell.remaining} left
                          </div>
                          <div className="text-[10px] text-ink-muted">{Math.round(cell.bar_rate / 1000)}k</div>
                        </td>
                      ))}
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </Card>
        ) : tab === 'bell' ? (
          <div className="space-y-6">
            <Card className="p-5 space-y-4">
              <h2 className="flex items-center gap-2 font-serif text-2xl font-medium text-ink">
                <Car className="h-5 w-5 text-champagne" aria-hidden="true" />
                <span>Bell Desk, Chauffeur Fleet &amp; Valet Dispatch</span>
              </h2>
              <form
                onSubmit={(e) => {
                  e.preventDefault();
                  createLogisticsMut.mutate();
                }}
                className="grid gap-2 sm:grid-cols-6 rounded-control border border-border bg-surface-subtle p-3 text-xs"
              >
                <select value={bellBookingId} onChange={(e) => setBellBookingId(e.target.value ? Number(e.target.value) : '')} className="rounded border border-border bg-surface px-2 py-1.5">
                  <option value="">Attach In-House Stay (Opt.)</option>
                  {(data?.in_house ?? []).map((b) => <option key={b.id} value={b.id}>{b.reference} ({b.guest.last_name})</option>)}
                </select>
                <select value={bellType} onChange={(e) => setBellType(e.target.value as typeof bellType)} className="rounded border border-border bg-surface px-2 py-1.5">
                  <option value="airport_transfer">Airport Transfer</option>
                  <option value="chauffeur_charter">Chauffeur Charter</option>
                  <option value="luggage_storage">Luggage Vault</option>
                  <option value="valet_parking">Valet Parking</option>
                </select>
                <input value={bellVehicle} onChange={(e) => setBellVehicle(e.target.value)} placeholder="Vehicle" className="rounded border border-border bg-surface px-2 py-1.5" />
                <input value={bellDriver} onChange={(e) => setBellDriver(e.target.value)} placeholder="Chauffeur / Valet" className="rounded border border-border bg-surface px-2 py-1.5" />
                <input value={bellFlight} onChange={(e) => setBellFlight(e.target.value)} placeholder="Flight / Tag #" className="rounded border border-border bg-surface px-2 py-1.5" />
                <div className="flex gap-1.5">
                  <input type="number" value={bellFee} onChange={(e) => setBellFee(e.target.value)} placeholder="Fee NGN" className="w-24 rounded border border-border bg-surface px-2 py-1.5 font-mono" />
                  <Button type="submit" size="sm" loading={createLogisticsMut.isPending}>Dispatch</Button>
                </div>
              </form>

              <div className="divide-y divide-border text-xs">
                {(data?.concierge_services ?? []).map((srv) => (
                  <div key={srv.uuid} className="py-3 flex flex-wrap items-center justify-between gap-3">
                    <div>
                      <div className="font-semibold text-ink">
                        <span className="font-mono text-champagne mr-2">{srv.ticket_number}</span>
                        <span className="uppercase">{srv.service_type.replace('_', ' ')}</span>
                        {srv.guest && <span className="ml-2 text-ink-secondary">· {srv.guest.first_name} {srv.guest.last_name}</span>}
                      </div>
                      <div className="text-ink-muted">
                        {srv.vehicle_assigned || 'Concierge Desk'} {srv.driver_name ? `(${srv.driver_name})` : ''}
                        {srv.flight_number ? ` · Flight ${srv.flight_number}` : ''}
                        {srv.tag_numbers ? ` · Tags: ${srv.tag_numbers}` : ''}
                        {Number(srv.fee_amount) > 0 ? ` · Fee: ${formatMoney(srv.fee_amount, currency)}` : ''}
                      </div>
                    </div>
                    <div className="flex items-center gap-2">
                      <Badge tone={srv.status === 'completed' ? 'success' : srv.status === 'dispatched' ? 'champagne' : 'info'}>{srv.status}</Badge>
                      {srv.status !== 'dispatched' && srv.status !== 'completed' && (
                        <Button size="sm" variant="outline" onClick={() => updateLogisticsMut.mutate({ uuid: srv.uuid, status: 'dispatched' })}>Dispatch</Button>
                      )}
                      {srv.status !== 'completed' && (
                        <Button size="sm" onClick={() => updateLogisticsMut.mutate({ uuid: srv.uuid, status: 'completed' })}>Complete</Button>
                      )}
                    </div>
                  </div>
                ))}
              </div>
            </Card>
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
            {/* Guest Preferences, Allergies, Privacy & Verified ID Download */}
            <div className="flex flex-wrap items-center justify-between gap-2 rounded-control border border-border bg-surface-subtle p-3">
              <div className="flex flex-wrap items-center gap-2">
                {activeBooking.guest.is_vip && <Badge tone="champagne">VIP {activeBooking.guest.vip_tier}</Badge>}
                {activeBooking.guest.incognito && <Badge tone="danger">Incognito / High Privacy</Badge>}
                {activeBooking.wakeup_call_at && <Badge tone="info">Wake-Up {activeBooking.wakeup_call_at}</Badge>}
                {(activeBooking.guest.allergies ?? []).length > 0 && (
                  <Badge tone="warning">Allergies: {activeBooking.guest.allergies?.join(', ')}</Badge>
                )}
              </div>
              {activeBooking.guest.id_document_uploaded && (
                <Button
                  size="sm"
                  variant="outline"
                  onClick={() => apiDownload(`/front-desk/guests/${activeBooking.guest.uuid}/id-document`, `id-${activeBooking.reference}`)}
                >
                  <FileText className="h-3.5 w-3.5" aria-hidden="true" />
                  <span>Download Verified ID</span>
                </Button>
              )}
            </div>

            {/* Door Lock Key Encoder */}
            <div className="flex flex-wrap items-center justify-between gap-2 rounded-control border border-border p-3">
              <div className="flex items-center gap-2">
                <KeyRound className="h-4 w-4 text-champagne" aria-hidden="true" />
                <span>Door Lock Credential: <strong className="font-mono text-ink">{activeBooking.digital_key_code || 'Not encoded'}</strong></span>
              </div>
              <div className="flex gap-1.5">
                <Button size="sm" variant="outline" onClick={() => doorKeyMut.mutate({ uuid: activeBooking.uuid, action: activeBooking.digital_key_code ? 'rotate' : 'issue' })}>
                  {activeBooking.digital_key_code ? 'Rotate Key' : 'Encode Key'}
                </Button>
                {activeBooking.digital_key_code && (
                  <Button size="sm" variant="ghost" onClick={() => doorKeyMut.mutate({ uuid: activeBooking.uuid, action: 'revoke' })}>Revoke</Button>
                )}
              </div>
            </div>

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

            {/* Folio & Full 5-Star Cashiering */}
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

                {/* Departmental Charge Post */}
                <div className="grid gap-2 sm:grid-cols-4">
                  <select value={chargeSource} onChange={(e) => setChargeSource(e.target.value as typeof chargeSource)} className="rounded-control border border-border bg-surface px-2 py-1.5">
                    <option value="laundry">Valet / Laundry</option>
                    <option value="minibar">Minibar</option>
                    <option value="airport_pickup">Chauffeur / Transfer</option>
                    <option value="spa">Spa Ritual</option>
                    <option value="restaurant">Dining Room</option>
                    <option value="late_checkout">Late Checkout</option>
                    <option value="early_checkin">Early Check-In</option>
                  </select>
                  <input value={chargeDesc} onChange={(e) => setChargeDesc(e.target.value)} placeholder="Post extra charge (e.g. Dry cleaning)" className="sm:col-span-2 rounded-control border border-border bg-surface px-2.5 py-1.5" />
                  <div className="flex gap-1.5">
                    <input type="number" value={chargePrice} onChange={(e) => setChargePrice(e.target.value)} placeholder="NGN" className="w-24 rounded-control border border-border bg-surface px-2 py-1.5 font-mono" />
                    <Button size="sm" variant="outline" disabled={!chargeDesc || !chargePrice} onClick={() => addChargeMut.mutate()}>
                      <Plus className="h-3.5 w-3.5" /> Post
                    </Button>
                  </div>
                </div>

                {/* Itemized Folio Ledger + Void & Split */}
                {(activeBooking.primary_folio.items ?? []).length > 0 && (
                  <div className="space-y-1.5 border-t border-border pt-2">
                    <div className="font-semibold uppercase tracking-label text-ink-muted">Itemized Folio Ledger</div>
                    <div className="max-h-40 overflow-y-auto divide-y divide-border/60 rounded border border-border bg-surface px-2.5 py-1">
                      {activeBooking.primary_folio.items?.map((item) => (
                        <div key={item.uuid} className="flex items-center justify-between gap-2 py-1.5">
                          <label className="flex items-center gap-2 min-w-0">
                            {!item.is_voided && hasPermission('folios.transfer') && (
                              <input
                                type="checkbox"
                                checked={splitItemIds.includes(item.id)}
                                onChange={(e) =>
                                  setSplitItemIds((prev) =>
                                    e.target.checked ? [...prev, item.id] : prev.filter((id) => id !== item.id)
                                  )
                                }
                              />
                            )}
                            <span className={`truncate ${item.is_voided ? 'line-through text-ink-muted' : 'text-ink'}`}>
                              [{item.source_type}] {item.description}
                            </span>
                          </label>
                          <div className="flex items-center gap-2 shrink-0">
                            <span className="font-mono tabular-nums">{formatMoney(item.total_amount, currency)}</span>
                            {!item.is_voided && hasPermission('folios.void_item') && (
                              <Button size="sm" variant="ghost" onClick={() => voidItemMut.mutate(item.uuid)}>Void</Button>
                            )}
                          </div>
                        </div>
                      ))}
                    </div>
                  </div>
                )}

                {/* Manager Cashiering Controls: Discount, Rate Override, Split Folio */}
                {(hasPermission('folios.discount') || hasPermission('folios.void_item') || hasPermission('folios.transfer') || hasPermission('payments.refund')) && (
                  <div className="space-y-2 rounded-control border border-border bg-surface-subtle p-3">
                    <div className="font-semibold text-ink">Manager Cashiering &amp; Audit Controls</div>
                    <input
                      value={cashierReason}
                      onChange={(e) => setCashierReason(e.target.value)}
                      placeholder="Audit reason (required for void, discount, rate override, refund)"
                      className="w-full rounded border border-border bg-surface px-2.5 py-1.5"
                    />
                    <div className="grid gap-2 sm:grid-cols-2">
                      {hasPermission('folios.discount') && (
                        <div className="flex gap-1.5">
                          <input type="number" value={discountAmount} onChange={(e) => setDiscountAmount(e.target.value)} placeholder="Discount NGN" className="flex-1 rounded border border-border bg-surface px-2 py-1 font-mono" />
                          <Button size="sm" variant="outline" disabled={!discountAmount} onClick={() => discountMut.mutate()}>Apply Discount</Button>
                        </div>
                      )}
                      {hasPermission('admin.rates') && (
                        <div className="flex gap-1.5">
                          <input type="number" value={rateOverrideVal} onChange={(e) => setRateOverrideVal(e.target.value)} placeholder="New rate/night" className="flex-1 rounded border border-border bg-surface px-2 py-1 font-mono" />
                          <Button size="sm" variant="outline" disabled={!rateOverrideVal} onClick={() => rateOverrideMut.mutate()}>Override Rate</Button>
                        </div>
                      )}
                    </div>
                    {splitItemIds.length > 0 && hasPermission('folios.transfer') && (
                      <div className="flex gap-1.5">
                        <input value={splitCorpName} onChange={(e) => setSplitCorpName(e.target.value)} placeholder="Corporate account name (e.g. Zenith Bank)" className="flex-1 rounded border border-border bg-surface px-2 py-1" />
                        <Button size="sm" onClick={() => splitFolioMut.mutate()}>Split {splitItemIds.length} Item(s) to Ledger</Button>
                      </div>
                    )}
                    {(activeBooking.primary_folio.payments ?? []).filter((p) => p.status === 'paid').map((pay) => (
                      <div key={pay.uuid} className="flex items-center justify-between border-t border-border/60 pt-1.5">
                        <span className="font-mono text-ink-muted">
                          {pay.payment_reference} ({pay.method}) · {formatMoney(pay.amount, currency)}
                        </span>
                        {hasPermission('payments.refund') && (
                          <Button size="sm" variant="outline" onClick={() => refundMut.mutate({ paymentUuid: pay.uuid, amount: Number(pay.amount) })}>
                            Issue Cashless Refund
                          </Button>
                        )}
                      </div>
                    ))}
                  </div>
                )}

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
