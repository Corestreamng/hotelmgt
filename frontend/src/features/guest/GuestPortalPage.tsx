import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import {
  Award,
  BedDouble,
  Car,
  CheckCircle2,
  Clock,
  Download,
  KeyRound,
  MessageSquare,
  Send,
  Sparkles,
  Star,
  UtensilsCrossed,
  Wrench,
} from 'lucide-react';
import { apiDownload, apiRequest } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { formatMoney, t } from '@/lib/i18n';
import { PortalLayout } from '@/layouts/PortalLayout';
import { CashlessPaymentWidget } from '@/components/ui/CashlessPaymentWidget';
import { Badge, Button, Card, EmptyState, Skeleton, StatusBanner } from '@/components/ui/Primitives';

interface GuestDashboardDto {
  guest: {
    uuid: string;
    first_name: string;
    last_name: string;
    vip_tier: string;
    loyalty_account?: {
      membership_number: string;
      tier: string;
      points_balance: number;
      lifetime_points: number;
    };
  } | null;
  stays: Array<{
    id: number;
    uuid: string;
    reference: string;
    status: string;
    check_in_date: string;
    check_out_date: string;
    nights: number;
    digital_key_code: string | null;
    digital_check_in_completed_at: string | null;
    arrival_time: string | null;
    wakeup_call_at?: string | null;
    concierge_services?: Array<{
      uuid: string;
      ticket_number: string;
      service_type: string;
      flight_number: string | null;
      vehicle_assigned: string | null;
      driver_name: string | null;
      tag_numbers: string | null;
      status: string;
      fee_amount: string;
    }>;
    booking_rooms: Array<{
      room?: { number: string; floor: number; status: string };
      room_type?: { name: string; bed_configuration: string };
    }>;
    primary_folio?: {
      uuid: string;
      folio_number: string;
      subtotal: string;
      tax_total: string;
      service_charge_total: string;
      total_charges: string;
      total_payments: string;
      balance: string;
      status: string;
      items: Array<{ uuid: string; description: string; source_type: string; quantity: number; total_amount: string; is_voided: boolean }>;
      receipts: Array<{ uuid: string; receipt_number: string; total_paid: string; payment_method: string; print_count: number }>;
    };
    orders: Array<{ uuid: string; order_number: string; status: string; total_amount: string; outlet?: { name: string }; items: Array<{ name: string; quantity: number }> }>;
    service_bookings: Array<{ uuid: string; reference: string; service_name: string; category: string; scheduled_date: string; start_time: string; status: string; price: string }>;
    concierge_messages: Array<{ uuid: string; sender_role: string; body: string; read_at: string | null; created_at: string; sender?: { name: string } }>;
    review?: { overall_rating: number; comment: string; staff_response: string | null } | null;
  }>;
  housekeeping_requests: Array<{ uuid: string; task_type: string; status: string; linen_notes: string; room?: { number: string } }>;
  maintenance_reports: Array<{ uuid: string; ticket_number: string; title: string; status: string; priority: string; room?: { number: string } }>;
  outlets: Array<{
    id: number;
    name: string;
    type: string;
    menu_items: Array<{ id: number; name: string; category: string; price: string; description: string }>;
  }>;
  rebooking_offer: { promo_code: string; discount_percent: number; message: string };
}

export function GuestPortalPage() {
  const { currency, locale } = useAuth();
  const qc = useQueryClient();
  const [selectedStayUuid, setSelectedStayUuid] = useState<string | null>(null);
  const [banner, setBanner] = useState<string | null>(null);

  // Forms state
  const [idType, setIdType] = useState<'passport' | 'national_id' | 'drivers_license'>('passport');
  const [idNumber, setIdNumber] = useState('');
  const [idFile, setIdFile] = useState<File | null>(null);
  const [arrivalTime, setArrivalTime] = useState('15:00');
  const [prefPillow, setPrefPillow] = useState('Firm Buckwheat');
  const [prefFloor, setPrefFloor] = useState('High Floor');
  const [prefDietary, setPrefDietary] = useState('None');
  const [prefAllergies, setPrefAllergies] = useState('');
  const [wakeupCallAt, setWakeupCallAt] = useState('07:00');
  const [transferType, setTransferType] = useState<'airport_transfer' | 'chauffeur_charter' | 'valet_parking'>('airport_transfer');
  const [transferFlight, setTransferFlight] = useState('');
  const [transferNote, setTransferNote] = useState('');
  const [chatBody, setChatBody] = useState('');
  const [hkNotes, setHkNotes] = useState('Fresh bath towels and lavender pillow mist');
  const [mntTitle, setMntTitle] = useState('');
  const [mntDesc, setMntDesc] = useState('');
  const [srvCategory, setSrvCategory] = useState<'spa' | 'event' | 'meeting_room'>('spa');
  const [spaName, setSpaName] = useState('Shea & Neroli Deep Restorative Ritual (90 min)');
  const [srvResource, setSrvResource] = useState('Soraia Mendes');
  const [spaDate, setSpaDate] = useState(new Date().toISOString().slice(0, 10));
  const [spaTime, setSpaTime] = useState('16:00');
  const [srvChargeMethod, setSrvChargeMethod] = useState<'room_folio' | 'card_online' | 'bank_transfer'>('room_folio');
  const [srvDeposit, setSrvDeposit] = useState('60000');
  const [rating, setRating] = useState(5);
  const [reviewComment, setReviewComment] = useState('');
  const [cart, setCart] = useState<Record<number, number>>({});

  const { data, isLoading } = useQuery({
    queryKey: ['guest-dashboard'],
    queryFn: () => apiRequest<GuestDashboardDto>('/guest/dashboard'),
    refetchInterval: 8000,
  });

  const stays = data?.stays ?? [];
  const activeStay = stays.find((s) => s.uuid === selectedStayUuid) ?? stays[0] ?? null;

  const refresh = (msg: string) => {
    setBanner(msg);
    qc.invalidateQueries({ queryKey: ['guest-dashboard'] });
  };

  const digitalCheckIn = useMutation({
    mutationFn: () => {
      const form = new FormData();
      form.append('id_type', idType);
      form.append('id_number', idNumber);
      form.append('arrival_time', arrivalTime);
      if (wakeupCallAt) form.append('wakeup_call_at', wakeupCallAt);
      form.append('preferences', JSON.stringify({ pillow: prefPillow, floor: prefFloor, dietary: prefDietary }));
      if (prefAllergies.trim()) {
        form.append('allergies', JSON.stringify(prefAllergies.split(',').map((a) => a.trim()).filter(Boolean)));
      }
      if (idFile) form.append('id_document', idFile);
      return apiRequest(`/guest/stays/${activeStay?.uuid}/digital-checkin`, {
        method: 'POST',
        body: form,
      });
    },
    onSuccess: () => {
      setIdFile(null);
      refresh('Digital check-in & ID verification submitted. Front desk has marked your arrival ready.');
    },
  });

  const sendChat = useMutation({
    mutationFn: () =>
      apiRequest(`/guest/stays/${activeStay?.uuid}/concierge`, {
        method: 'POST',
        body: JSON.stringify({ body: chatBody }),
      }),
    onSuccess: () => {
      setChatBody('');
      refresh('Message delivered to concierge.');
    },
  });

  const requestHk = useMutation({
    mutationFn: () =>
      apiRequest(`/guest/stays/${activeStay?.uuid}/housekeeping`, {
        method: 'POST',
        body: JSON.stringify({ task_type: 'guest_request', linen_notes: hkNotes, priority: 'normal' }),
      }),
    onSuccess: () => refresh('Housekeeping request dispatched to floor attendant.'),
  });

  const reportMnt = useMutation({
    mutationFn: () =>
      apiRequest(`/guest/stays/${activeStay?.uuid}/maintenance`, {
        method: 'POST',
        body: JSON.stringify({ title: mntTitle, description: mntDesc, category: 'other', priority: 'medium' }),
      }),
    onSuccess: () => {
      setMntTitle('');
      setMntDesc('');
      refresh('Engineering fault logged with live SLA tracking.');
    },
  });

  const bookSpa = useMutation({
    mutationFn: () =>
      apiRequest(`/guest/stays/${activeStay?.uuid}/services`, {
        method: 'POST',
        body: JSON.stringify({
          category: srvCategory,
          service_name: spaName,
          therapist_or_resource: srvResource,
          scheduled_date: spaDate,
          start_time: spaTime,
          end_time: '18:00',
          price: srvCategory === 'spa' ? 120000 : 450000,
          deposit_amount: Number(srvDeposit) || 60000,
          charge_method: srvChargeMethod,
        }),
      }),
    onSuccess: () => refresh('Reservation & cashless settlement recorded for your stay.'),
  });

  const markRead = useMutation({
    mutationFn: () => apiRequest(`/guest/stays/${activeStay?.uuid}/concierge/read`, { method: 'POST' }),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['guest-dashboard'] }),
  });

  const requestLogistics = useMutation({
    mutationFn: () =>
      apiRequest('/operations/concierge-logistics', {
        method: 'POST',
        body: JSON.stringify({
          booking_id: activeStay?.id,
          service_type: transferType,
          flight_number: transferFlight || undefined,
          notes: transferNote || undefined,
          fee_amount: transferType === 'airport_transfer' ? 85000 : transferType === 'chauffeur_charter' ? 210000 : 0,
        }),
      }),
    onSuccess: () => {
      setTransferFlight('');
      setTransferNote('');
      refresh('Chauffeur & valet concierge request logged for your suite.');
    },
  });

  const submitReview = useMutation({
    mutationFn: () =>
      apiRequest(`/guest/stays/${activeStay?.uuid}/review`, {
        method: 'POST',
        body: JSON.stringify({
          overall_rating: rating,
          cleanliness_rating: rating,
          service_rating: rating,
          dining_rating: rating,
          comment: reviewComment,
        }),
      }),
    onSuccess: () => refresh('Thank you for your post-stay reflection.'),
  });

  const inSuiteOutlet = data?.outlets.find((o) => o.type === 'room_service') ?? data?.outlets[0];
  const cartItems = Object.entries(cart)
    .filter(([, qty]) => qty > 0)
    .map(([id, quantity]) => ({ menu_item_id: Number(id), quantity }));

  const placeRoomOrder = useMutation({
    mutationFn: () =>
      apiRequest(`/guest/stays/${activeStay?.uuid}/orders`, {
        method: 'POST',
        body: JSON.stringify({
          outlet_id: inSuiteOutlet?.id,
          charge_method: 'room_folio',
          items: cartItems,
        }),
      }),
    onSuccess: () => {
      setCart({});
      refresh('In-suite dining order sent to kitchen and posted to your folio.');
    },
  });

  return (
    <PortalLayout portalTitle="Guest Sanctuary">
      <div className="mx-auto max-w-6xl space-y-6">
        <div className="flex flex-wrap items-end justify-between gap-4 border-b border-border pb-4">
          <div>
            <h1 className="font-serif text-3xl font-medium text-ink">
              Welcome, {data?.guest ? `${data.guest.first_name} ${data.guest.last_name}` : 'Guest'}
            </h1>
            <p className="text-sm text-ink-muted">Manage your suite, digital key, dining, spa rituals, and cashless folio.</p>
          </div>
          {data?.guest?.loyalty_account && (
            <div className="flex items-center gap-3 rounded-card border border-champagne/40 bg-champagne/10 px-4 py-2">
              <Award className="h-5 w-5 text-champagne-deep" strokeWidth={1.6} aria-hidden="true" />
              <div className="text-xs">
                <div className="font-semibold uppercase tracking-label text-champagne-deep">
                  {data.guest.loyalty_account.tier} Tier &middot; {data.guest.loyalty_account.membership_number}
                </div>
                <div className="tabular-nums text-ink">
                  {data.guest.loyalty_account.points_balance.toLocaleString()} points · Privilege Code: {data.rebooking_offer.promo_code}
                </div>
              </div>
            </div>
          )}
        </div>

        {banner && <StatusBanner tone="success" message={banner} />}

        {isLoading ? (
          <Skeleton className="h-64 w-full" />
        ) : stays.length === 0 ? (
          <EmptyState
            imageKey="empty_state_1"
            title="No reservations on file"
            description="Your upcoming and past stays at Maison Aurelia will appear here once reserved."
          />
        ) : (
          <>
            {/* Stay Selector */}
            <div className="flex flex-wrap gap-2">
              {stays.map((stay) => (
                <button
                  key={stay.uuid}
                  type="button"
                  onClick={() => setSelectedStayUuid(stay.uuid)}
                  className={`rounded-control border px-3.5 py-2 text-left text-xs transition-colors ${
                    activeStay?.uuid === stay.uuid
                      ? 'border-champagne bg-forest text-ink-inverse'
                      : 'border-border bg-surface-elevated text-ink hover:bg-surface-subtle'
                  }`}
                >
                  <div className="font-mono font-semibold">{stay.reference}</div>
                  <div className="opacity-80">
                    {stay.check_in_date.slice(0, 10)} → {stay.check_out_date.slice(0, 10)} ({stay.status.replace('_', ' ')})
                  </div>
                </button>
              ))}
            </div>

            {activeStay && (
              <div className="grid gap-6 lg:grid-cols-12">
                {/* Left Column: Suite Key, Pre-arrival, Services, Concierge */}
                <div className="min-w-0 lg:col-span-7 space-y-6">
                  <Card className="p-5 space-y-4">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                      <div>
                        <div className="text-xs uppercase tracking-label text-ink-muted">
                          {activeStay.booking_rooms[0]?.room_type?.name}
                        </div>
                        <h2 className="font-serif text-2xl font-medium text-ink">
                          Suite {activeStay.booking_rooms[0]?.room?.number ?? 'Assigned at arrival'}
                        </h2>
                      </div>
                      <Badge tone={activeStay.status === 'checked_in' ? 'success' : 'champagne'}>
                        {activeStay.status.replace('_', ' ')}
                      </Badge>
                    </div>

                    {activeStay.digital_key_code && (
                      <div className="flex items-center justify-between rounded-control border border-champagne/40 bg-champagne/10 p-4">
                        <div className="flex items-center gap-3">
                          <KeyRound className="h-5 w-5 text-champagne-deep" aria-hidden="true" />
                          <div>
                            <div className="text-xs uppercase tracking-label text-ink-muted">Digital Suite Key</div>
                            <div className="font-mono text-xl font-bold tracking-widest text-ink">{activeStay.digital_key_code}</div>
                          </div>
                        </div>
                        <span className="text-xs text-ink-muted">Tap lock pad or present at front desk</span>
                      </div>
                    )}

                    {/* Pre-Arrival Digital Check-In */}
                    {['confirmed', 'pending_payment'].includes(activeStay.status) && !activeStay.digital_check_in_completed_at && (
                      <form
                        onSubmit={(e) => {
                          e.preventDefault();
                          digitalCheckIn.mutate();
                        }}
                        className="border-t border-border pt-4 space-y-3"
                      >
                        <h3 className="font-serif text-xl font-medium text-ink">{t(locale, 'digitalCheckIn')}</h3>
                        <div className="grid gap-3 sm:grid-cols-3">
                          <div>
                            <label htmlFor="dci-type" className="block text-xs text-ink-muted">{t(locale, 'idDocument')}</label>
                            <select id="dci-type" value={idType} onChange={(e) => setIdType(e.target.value as 'passport' | 'national_id' | 'drivers_license')} className="mt-1 w-full rounded-control border border-border bg-surface px-2.5 py-2 text-xs">
                              <option value="passport">Passport</option>
                              <option value="national_id">National ID</option>
                              <option value="drivers_license">Driver&apos;s License</option>
                            </select>
                          </div>
                          <div>
                            <label htmlFor="dci-num" className="block text-xs text-ink-muted">{t(locale, 'idNumber')}</label>
                            <input id="dci-num" required value={idNumber} onChange={(e) => setIdNumber(e.target.value)} className="mt-1 w-full rounded-control border border-border bg-surface px-2.5 py-2 text-xs" />
                          </div>
                          <div>
                            <label htmlFor="dci-eta" className="block text-xs text-ink-muted">{t(locale, 'estimatedArrival')}</label>
                            <input id="dci-eta" type="time" required value={arrivalTime} onChange={(e) => setArrivalTime(e.target.value)} className="mt-1 w-full rounded-control border border-border bg-surface px-2.5 py-2 text-xs" />
                          </div>
                        </div>
                        <div className="grid gap-3 sm:grid-cols-3">
                          <div>
                            <label htmlFor="dci-pillow" className="block text-xs text-ink-muted">Pillow Preference</label>
                            <select id="dci-pillow" value={prefPillow} onChange={(e) => setPrefPillow(e.target.value)} className="mt-1 w-full rounded-control border border-border bg-surface px-2.5 py-2 text-xs">
                              <option>Firm Buckwheat</option>
                              <option>Goose Down</option>
                              <option>Hypoallergenic Microfibre</option>
                            </select>
                          </div>
                          <div>
                            <label htmlFor="dci-floor" className="block text-xs text-ink-muted">Floor Level</label>
                            <select id="dci-floor" value={prefFloor} onChange={(e) => setPrefFloor(e.target.value)} className="mt-1 w-full rounded-control border border-border bg-surface px-2.5 py-2 text-xs">
                              <option>High Floor</option>
                              <option>Courtyard Level</option>
                              <option>Quiet Corner Wing</option>
                            </select>
                          </div>
                          <div>
                            <label htmlFor="dci-diet" className="block text-xs text-ink-muted">Dietary Notes</label>
                            <input id="dci-diet" value={prefDietary} onChange={(e) => setPrefDietary(e.target.value)} className="mt-1 w-full rounded-control border border-border bg-surface px-2.5 py-2 text-xs" />
                          </div>
                        </div>
                        <div className="grid gap-3 sm:grid-cols-2">
                          <div>
                            <label htmlFor="dci-allergies" className="block text-xs text-ink-muted">Allergies (comma-separated, shared with Veranda Kitchen)</label>
                            <input id="dci-allergies" value={prefAllergies} onChange={(e) => setPrefAllergies(e.target.value)} placeholder="e.g. Shellfish, Tree Nuts" className="mt-1 w-full rounded-control border border-border bg-surface px-2.5 py-2 text-xs" />
                          </div>
                          <div>
                            <label htmlFor="dci-wake" className="block text-xs text-ink-muted">Morning Wake-Up Call</label>
                            <input id="dci-wake" type="time" value={wakeupCallAt} onChange={(e) => setWakeupCallAt(e.target.value)} className="mt-1 w-full rounded-control border border-border bg-surface px-2.5 py-2 text-xs" />
                          </div>
                        </div>
                        <div>
                          <label htmlFor="dci-file" className="block text-xs text-ink-muted">{t(locale, 'idUpload')}</label>
                          <input
                            id="dci-file"
                            type="file"
                            accept=".jpg,.jpeg,.png,.pdf"
                            onChange={(e) => setIdFile(e.target.files?.[0] ?? null)}
                            className="mt-1 block w-full text-xs text-ink-secondary file:mr-3 file:rounded-control file:border file:border-border file:bg-surface-subtle file:px-3 file:py-1.5 file:text-xs"
                          />
                        </div>
                        <Button type="submit" loading={digitalCheckIn.isPending}>
                          {t(locale, 'completeCheckIn')}
                        </Button>
                      </form>
                    )}

                    {activeStay.digital_check_in_completed_at && (
                      <div className="flex flex-wrap items-center justify-between gap-2 text-xs text-status-success">
                        <span className="flex items-center gap-2">
                          <CheckCircle2 className="h-4 w-4" aria-hidden="true" />
                          <span>Digital check-in verified (ETA {activeStay.arrival_time || '15:00'})</span>
                        </span>
                        {activeStay.wakeup_call_at && (
                          <span className="inline-flex items-center gap-1 rounded bg-surface-subtle px-2 py-0.5 font-mono text-ink">
                            <Clock className="h-3 w-3 text-champagne" aria-hidden="true" /> Wake-Up Call: {activeStay.wakeup_call_at}
                          </span>
                        )}
                      </div>
                    )}

                    {/* Chauffeur Fleet, Airport Transfer & Bell Desk Logistics */}
                    <div className="border-t border-border pt-4 space-y-3 text-xs">
                      <div className="flex items-center gap-2 font-semibold uppercase tracking-label text-ink-muted">
                        <Car className="h-4 w-4 text-champagne" aria-hidden="true" />
                        <span>Chauffeur Fleet, Airport Transfer &amp; Bell Desk</span>
                      </div>
                      {(activeStay.concierge_services ?? []).length > 0 && (
                        <div className="space-y-1.5">
                          {activeStay.concierge_services?.map((cs) => (
                            <div key={cs.uuid} className="flex flex-wrap items-center justify-between gap-2 rounded-control bg-surface-subtle px-3 py-2">
                              <div>
                                <span className="font-mono font-semibold text-ink">{cs.ticket_number}</span>
                                <span className="ml-2 uppercase text-champagne">{cs.service_type.replace('_', ' ')}</span>
                                {cs.vehicle_assigned && <span className="ml-2 text-ink-secondary">· {cs.vehicle_assigned}</span>}
                                {cs.flight_number && <span className="ml-2 font-mono text-ink-muted">Flight {cs.flight_number}</span>}
                                {cs.tag_numbers && <span className="ml-2 font-mono text-ink-muted">Tags: {cs.tag_numbers}</span>}
                              </div>
                              <Badge tone={cs.status === 'completed' || cs.status === 'dispatched' ? 'success' : 'info'}>{cs.status}</Badge>
                            </div>
                          ))}
                        </div>
                      )}
                      <form
                        onSubmit={(e) => {
                          e.preventDefault();
                          requestLogistics.mutate();
                        }}
                        className="grid gap-2 sm:grid-cols-2"
                      >
                        <select value={transferType} onChange={(e) => setTransferType(e.target.value as typeof transferType)} className="rounded border border-border bg-surface px-2.5 py-1.5">
                          <option value="airport_transfer">LOS Airport Maybach</option>
                          <option value="chauffeur_charter">Chauffeur Charter</option>
                          <option value="valet_parking">Valet Retrieve</option>
                        </select>
                        <input value={transferFlight} onChange={(e) => setTransferFlight(e.target.value)} placeholder="Flight / Vehicle (opt.)" className="rounded border border-border bg-surface px-2.5 py-1.5" />
                        <input value={transferNote} onChange={(e) => setTransferNote(e.target.value)} placeholder="Pickup time & instructions" className="rounded border border-border bg-surface px-2.5 py-1.5" />
                        <Button type="submit" size="sm" variant="outline" loading={requestLogistics.isPending}>Request Dispatch</Button>
                      </form>
                    </div>
                  </Card>

                  {/* In-Room Dining Ordering */}
                  {inSuiteOutlet && (
                    <Card className="p-5 space-y-4">
                      <div className="flex items-center justify-between">
                        <h2 className="flex items-center gap-2 font-serif text-2xl font-medium text-ink">
                          <UtensilsCrossed className="h-5 w-5 text-champagne" aria-hidden="true" />
                          <span>{inSuiteOutlet.name}</span>
                        </h2>
                        <span className="text-xs text-ink-muted">Posts directly to suite folio</span>
                      </div>

                      <div className="grid gap-3 sm:grid-cols-2">
                        {inSuiteOutlet.menu_items.map((item) => {
                          const qty = cart[item.id] ?? 0;
                          return (
                            <div key={item.id} className="flex flex-col justify-between rounded-control border border-border bg-surface p-3 text-xs">
                              <div>
                                <div className="flex justify-between font-semibold text-ink">
                                  <span>{item.name}</span>
                                  <span className="tabular-nums">{formatMoney(item.price, currency)}</span>
                                </div>
                                <p className="mt-1 text-ink-muted">{item.description}</p>
                              </div>
                              <div className="mt-3 flex items-center justify-end gap-2">
                                <button
                                  type="button"
                                  aria-label={`Decrease ${item.name}`}
                                  onClick={() => setCart((c) => ({ ...c, [item.id]: Math.max(0, (c[item.id] ?? 0) - 1) }))}
                                  className="h-7 w-7 rounded border border-border"
                                >
                                  -
                                </button>
                                <span className="w-5 text-center font-mono">{qty}</span>
                                <button
                                  type="button"
                                  aria-label={`Increase ${item.name}`}
                                  onClick={() => setCart((c) => ({ ...c, [item.id]: (c[item.id] ?? 0) + 1 }))}
                                  className="h-7 w-7 rounded border border-border"
                                >
                                  +
                                </button>
                              </div>
                            </div>
                          );
                        })}
                      </div>

                      {cartItems.length > 0 && (
                        <Button onClick={() => placeRoomOrder.mutate()} loading={placeRoomOrder.isPending}>
                          Send Order to Kitchen ({cartItems.reduce((a, b) => a + b.quantity, 0)} items)
                        </Button>
                      )}

                      {activeStay.orders.length > 0 && (
                        <div className="border-t border-border pt-3 space-y-2">
                          <div className="text-xs font-semibold uppercase tracking-label text-ink-muted">Live Kitchen Status</div>
                          {activeStay.orders.map((ord) => (
                            <div key={ord.uuid} className="flex items-center justify-between rounded-control bg-surface-subtle px-3 py-2 text-xs">
                              <span>
                                <strong className="font-mono">{ord.order_number}</strong> &middot; {ord.items.map((i) => `${i.quantity}x ${i.name}`).join(', ')}
                              </span>
                              <Badge tone={ord.status === 'ready' || ord.status === 'delivered' ? 'success' : 'warning'}>
                                {ord.status}
                              </Badge>
                            </div>
                          ))}
                        </div>
                      )}
                    </Card>
                  )}

                  {/* Service Requests: Housekeeping, Spa, Maintenance */}
                  <div className="grid gap-4 sm:grid-cols-2">
                    <Card className="min-w-0 p-4 space-y-3">
                      <h3 className="flex items-center gap-2 font-serif text-xl font-medium text-ink">
                        <BedDouble className="h-4 w-4 text-champagne" aria-hidden="true" />
                        <span>Housekeeping Request</span>
                      </h3>
                      <label htmlFor="hk-req" className="visually-hidden">Housekeeping note</label>
                      <input id="hk-req" value={hkNotes} onChange={(e) => setHkNotes(e.target.value)} className="w-full rounded-control border border-border bg-surface px-3 py-2 text-xs" />
                      <Button size="sm" onClick={() => requestHk.mutate()} loading={requestHk.isPending}>
                        Request Room Refresh
                      </Button>
                      {(data?.housekeeping_requests ?? []).map((t) => (
                        <div key={t.uuid} className="flex min-w-0 items-center justify-between gap-2 text-xs text-ink-muted">
                          <span className="min-w-0 truncate">{t.linen_notes || t.task_type}</span>
                          <Badge tone={t.status === 'completed' || t.status === 'inspected' ? 'success' : 'info'}>{t.status}</Badge>
                        </div>
                      ))}
                    </Card>

                    <Card className="min-w-0 p-4 space-y-3">
                      <h3 className="flex items-center gap-2 font-serif text-xl font-medium text-ink">
                        <Wrench className="h-4 w-4 text-champagne" aria-hidden="true" />
                        <span>Report Suite Fault</span>
                      </h3>
                      <input value={mntTitle} onChange={(e) => setMntTitle(e.target.value)} placeholder="Issue summary (e.g. Reading lamp)" className="w-full rounded-control border border-border bg-surface px-3 py-2 text-xs" />
                      <input value={mntDesc} onChange={(e) => setMntDesc(e.target.value)} placeholder="Details for engineering" className="w-full rounded-control border border-border bg-surface px-3 py-2 text-xs" />
                      <Button size="sm" variant="outline" disabled={!mntTitle || !mntDesc} onClick={() => reportMnt.mutate()} loading={reportMnt.isPending}>
                        Log Maintenance Ticket
                      </Button>
                      {(data?.maintenance_reports ?? []).map((m) => (
                        <div key={m.uuid} className="flex min-w-0 items-center justify-between gap-2 text-xs text-ink-muted">
                          <span className="min-w-0 truncate">{m.title}</span>
                          <Badge tone={m.status === 'resolved' ? 'success' : 'warning'}>{m.status}</Badge>
                        </div>
                      ))}
                    </Card>
                  </div>

                  {/* Spa & Event Booking & Concierge Chat */}
                  <Card className="p-5 space-y-4">
                    <h3 className="flex items-center gap-2 font-serif text-xl font-medium text-ink">
                      <Sparkles className="h-4 w-4 text-champagne" aria-hidden="true" />
                      <span>{t(locale, 'bookSpaEvent')}</span>
                    </h3>
                    <div className="grid gap-2 sm:grid-cols-3 text-xs">
                      <select
                        value={srvCategory}
                        onChange={(e) => {
                          const cat = e.target.value as 'spa' | 'event' | 'meeting_room';
                          setSrvCategory(cat);
                          if (cat === 'spa') {
                            setSpaName('Shea & Neroli Deep Restorative Ritual (90 min)');
                            setSrvResource('Soraia Mendes');
                          } else if (cat === 'meeting_room') {
                            setSpaName('Bourdillon Boardroom Private Executive Day');
                            setSrvResource('Bourdillon Boardroom I');
                          } else {
                            setSpaName('The Pavilion Candlelit Reception');
                            setSrvResource('Aurelia Ballroom');
                          }
                        }}
                        className="rounded-control border border-border bg-surface px-2.5 py-2"
                      >
                        <option value="spa">Botanical Spa Ritual</option>
                        <option value="meeting_room">Private Boardroom</option>
                        <option value="event">Salon / Event Gathering</option>
                      </select>
                      <input value={spaName} onChange={(e) => setSpaName(e.target.value)} className="rounded-control border border-border bg-surface px-2.5 py-2 sm:col-span-2" />
                    </div>
                    <div className="grid gap-2 sm:grid-cols-4 text-xs">
                      <input type="date" value={spaDate} onChange={(e) => setSpaDate(e.target.value)} className="rounded-control border border-border bg-surface px-2.5 py-2" />
                      <input type="time" value={spaTime} onChange={(e) => setSpaTime(e.target.value)} className="rounded-control border border-border bg-surface px-2.5 py-2" />
                      <select value={srvResource} onChange={(e) => setSrvResource(e.target.value)} className="rounded-control border border-border bg-surface px-2.5 py-2">
                        <option>Soraia Mendes</option>
                        <option>Amara Diallo</option>
                        <option>Bourdillon Boardroom I</option>
                        <option>Aurelia Ballroom</option>
                      </select>
                      <select value={srvChargeMethod} onChange={(e) => setSrvChargeMethod(e.target.value as typeof srvChargeMethod)} className="rounded-control border border-border bg-surface px-2.5 py-2">
                        <option value="room_folio">Post to Suite Folio</option>
                        <option value="card_online">Cashless Card Deposit</option>
                        <option value="bank_transfer">Bank Transfer Deposit</option>
                      </select>
                    </div>
                    <div className="flex flex-wrap items-center gap-3 text-xs">
                      {srvChargeMethod !== 'room_folio' && (
                        <input
                          type="number"
                          value={srvDeposit}
                          onChange={(e) => setSrvDeposit(e.target.value)}
                          placeholder="Deposit (NGN)"
                          className="w-36 rounded-control border border-border bg-surface px-2.5 py-2 font-mono"
                        />
                      )}
                      <Button size="sm" onClick={() => bookSpa.mutate()} loading={bookSpa.isPending}>
                        Confirm Reservation
                      </Button>
                    </div>
                    {activeStay.service_bookings.map((sb) => (
                      <div key={sb.uuid} className="flex justify-between text-xs text-ink-secondary border-t border-border pt-2">
                        <span>{sb.service_name} ({sb.scheduled_date.slice(0, 10)} {sb.start_time})</span>
                        <Badge tone="champagne">{sb.status}</Badge>
                      </div>
                    ))}
                  </Card>

                  {/* Concierge Chat */}
                  <Card className="p-5 space-y-3">
                    <div className="flex items-center justify-between">
                      <h3 className="flex items-center gap-2 font-serif text-xl font-medium text-ink">
                        <MessageSquare className="h-4 w-4 text-champagne" aria-hidden="true" />
                        <span>{t(locale, 'conciergeDesk')}</span>
                      </h3>
                      <div className="flex items-center gap-2">
                        <Badge tone="success">{t(locale, 'liveStatus')}</Badge>
                        {activeStay.concierge_messages.some((m) => m.sender_role === 'staff' && !m.read_at) && (
                          <Button size="sm" variant="ghost" onClick={() => markRead.mutate()}>
                            Mark Read
                          </Button>
                        )}
                      </div>
                    </div>
                    <div className="max-h-48 space-y-2 overflow-y-auto rounded-control bg-surface p-3">
                      {activeStay.concierge_messages.length === 0 ? (
                        <p className="text-xs text-ink-muted">Write directly to our Bourdillon concierge desk.</p>
                      ) : (
                        activeStay.concierge_messages.map((m) => (
                          <div key={m.uuid} className={`rounded-control p-2.5 text-xs ${m.sender_role === 'guest' ? 'bg-forest/10 ml-6' : 'bg-surface-subtle mr-6'}`}>
                            <div className="flex items-center justify-between">
                              <span className="font-semibold text-ink">{m.sender_role === 'guest' ? 'You' : m.sender?.name || 'Concierge'}</span>
                              {m.sender_role === 'guest' && (
                                <span className="text-[10px] text-ink-muted">{m.read_at ? 'Seen by Concierge' : 'Delivered'}</span>
                              )}
                            </div>
                            <p className="mt-0.5 text-ink-secondary">{m.body}</p>
                          </div>
                        ))
                      )}
                    </div>
                    <form
                      onSubmit={(e) => {
                        e.preventDefault();
                        if (chatBody.trim()) sendChat.mutate();
                      }}
                      className="flex gap-2"
                    >
                        <input
                          value={chatBody}
                          onChange={(e) => setChatBody(e.target.value)}
                          placeholder="Request chauffeur, late check-out, dining table..."
                          className="min-w-0 flex-1 rounded-control border border-border bg-surface px-3 py-2 text-xs"
                        />
                      <Button type="submit" size="sm" loading={sendChat.isPending}>
                        <Send className="h-3.5 w-3.5" aria-hidden="true" />
                        <span>Send</span>
                      </Button>
                    </form>
                  </Card>
                </div>

                {/* Right Column: Live Folio, Receipts & Post-Stay Review */}
                <div className="min-w-0 lg:col-span-5 space-y-6">
                  {activeStay.primary_folio && (
                    <Card className="p-5 space-y-4">
                      <div className="flex items-center justify-between border-b border-border pb-3">
                        <div>
                          <div className="text-xs uppercase tracking-label text-ink-muted">Folio Statement</div>
                          <h2 className="font-serif text-2xl font-medium text-ink">{activeStay.primary_folio.folio_number}</h2>
                        </div>
                        <Badge tone={Number(activeStay.primary_folio.balance) <= 0 ? 'success' : 'warning'}>
                          {activeStay.primary_folio.status}
                        </Badge>
                      </div>

                      <div className="space-y-2 max-h-64 overflow-y-auto text-xs">
                        {activeStay.primary_folio.items.filter((i) => !i.is_voided).map((item) => (
                          <div key={item.uuid} className="flex justify-between gap-2 border-b border-border/50 pb-1.5">
                            <span className="text-ink-secondary">{item.description}</span>
                            <span className="shrink-0 font-mono tabular-nums text-ink">{formatMoney(item.total_amount, currency)}</span>
                          </div>
                        ))}
                      </div>

                      <div className="space-y-1 border-t border-border pt-3 text-xs">
                        <div className="flex justify-between text-ink-muted">
                          <span>Total Charges (incl. VAT &amp; Service)</span>
                          <span className="tabular-nums">{formatMoney(activeStay.primary_folio.total_charges, currency)}</span>
                        </div>
                        <div className="flex justify-between text-status-success">
                          <span>Payments Received</span>
                          <span className="tabular-nums">-{formatMoney(activeStay.primary_folio.total_payments, currency)}</span>
                        </div>
                        <div className="flex justify-between pt-1 text-base font-semibold text-ink">
                          <span>Outstanding Balance</span>
                          <span className="font-serif text-xl tabular-nums">{formatMoney(activeStay.primary_folio.balance, currency)}</span>
                        </div>
                      </div>

                      {Number(activeStay.primary_folio.balance) > 0 && (
                        <CashlessPaymentWidget
                          endpoint={`/guest/stays/${activeStay.uuid}/pay`}
                          amountDue={Number(activeStay.primary_folio.balance)}
                          onCompleted={() => refresh('Payment recorded and receipt issued.')}
                        />
                      )}

                      {activeStay.primary_folio.receipts.length > 0 && (
                        <div className="border-t border-border pt-3 space-y-2">
                          <div className="text-xs font-semibold uppercase tracking-label text-ink-muted">Numbered PDF Receipts</div>
                          {activeStay.primary_folio.receipts.map((rec) => (
                            <div key={rec.uuid} className="flex items-center justify-between rounded-control bg-surface-subtle px-3 py-2 text-xs">
                              <div>
                                <div className="font-mono font-semibold text-ink">{rec.receipt_number}</div>
                                <div className="text-ink-muted tabular-nums">
                                  {formatMoney(rec.total_paid, currency)} &middot; {rec.payment_method}
                                </div>
                              </div>
                              <Button
                                size="sm"
                                variant="outline"
                                onClick={() => apiDownload(`/billing/receipts/${rec.uuid}/pdf`, `${rec.receipt_number}.pdf`)}
                              >
                                <Download className="h-3.5 w-3.5" aria-hidden="true" />
                                <span>PDF</span>
                              </Button>
                            </div>
                          ))}
                        </div>
                      )}
                    </Card>
                  )}

                  {/* Post-stay feedback */}
                  <Card className="p-5 space-y-3">
                    <h3 className="flex items-center gap-2 font-serif text-xl font-medium text-ink">
                      <Star className="h-4 w-4 text-champagne" aria-hidden="true" />
                      <span>Stay Impressions</span>
                    </h3>
                    {activeStay.review ? (
                      <div className="text-xs space-y-1">
                        <div className="font-semibold text-champagne-deep">Rated {activeStay.review.overall_rating} / 5</div>
                        <p className="text-ink-secondary">“{activeStay.review.comment}”</p>
                        {activeStay.review.staff_response && (
                          <p className="mt-2 rounded bg-surface-subtle p-2 text-ink-muted">House Reply: {activeStay.review.staff_response}</p>
                        )}
                      </div>
                    ) : (
                      <form
                        onSubmit={(e) => {
                          e.preventDefault();
                          submitReview.mutate();
                        }}
                        className="space-y-3"
                      >
                        <div className="flex gap-2">
                          {[1, 2, 3, 4, 5].map((n) => (
                            <button
                              key={n}
                              type="button"
                              onClick={() => setRating(n)}
                              className={`rounded-control border px-3 py-1 text-xs ${rating === n ? 'border-champagne bg-champagne text-stone-900 font-bold' : 'border-border'}`}
                            >
                              {n}★
                            </button>
                          ))}
                        </div>
                        <textarea
                          rows={2}
                          value={reviewComment}
                          onChange={(e) => setReviewComment(e.target.value)}
                          placeholder="Share your thoughts on suite quietness, dining, and service..."
                          className="w-full rounded-control border border-border bg-surface px-3 py-2 text-xs"
                        />
                        <Button type="submit" size="sm" loading={submitReview.isPending}>
                          Submit Reflection
                        </Button>
                      </form>
                    )}
                  </Card>
                </div>
              </div>
            )}
          </>
        )}
      </div>
    </PortalLayout>
  );
}
