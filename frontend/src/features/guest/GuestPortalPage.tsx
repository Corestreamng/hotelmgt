import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import {
  Award,
  BedDouble,
  CheckCircle2,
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
import { formatMoney } from '@/lib/i18n';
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
    concierge_messages: Array<{ uuid: string; sender_role: string; body: string; created_at: string; sender?: { name: string } }>;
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
  const { currency } = useAuth();
  const qc = useQueryClient();
  const [selectedStayUuid, setSelectedStayUuid] = useState<string | null>(null);
  const [banner, setBanner] = useState<string | null>(null);

  // Forms state
  const [idType, setIdType] = useState<'passport' | 'national_id' | 'drivers_license'>('passport');
  const [idNumber, setIdNumber] = useState('');
  const [arrivalTime, setArrivalTime] = useState('15:00');
  const [chatBody, setChatBody] = useState('');
  const [hkNotes, setHkNotes] = useState('Fresh bath towels and lavender pillow mist');
  const [mntTitle, setMntTitle] = useState('');
  const [mntDesc, setMntDesc] = useState('');
  const [spaName, setSpaName] = useState('Shea & Neroli Deep Restorative Ritual (90 min)');
  const [spaDate, setSpaDate] = useState(new Date().toISOString().slice(0, 10));
  const [spaTime, setSpaTime] = useState('16:00');
  const [rating, setRating] = useState(5);
  const [reviewComment, setReviewComment] = useState('');
  const [cart, setCart] = useState<Record<number, number>>({});

  const { data, isLoading } = useQuery({
    queryKey: ['guest-dashboard'],
    queryFn: () => apiRequest<GuestDashboardDto>('/guest/dashboard'),
    refetchInterval: 15000,
  });

  const stays = data?.stays ?? [];
  const activeStay = stays.find((s) => s.uuid === selectedStayUuid) ?? stays[0] ?? null;

  const refresh = (msg: string) => {
    setBanner(msg);
    qc.invalidateQueries({ queryKey: ['guest-dashboard'] });
  };

  const digitalCheckIn = useMutation({
    mutationFn: () =>
      apiRequest(`/guest/stays/${activeStay?.uuid}/digital-checkin`, {
        method: 'POST',
        body: JSON.stringify({ id_type: idType, id_number: idNumber, arrival_time: arrivalTime }),
      }),
    onSuccess: () => refresh('Digital check-in completed. Front desk has marked your arrival ready.'),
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
          category: 'spa',
          service_name: spaName,
          scheduled_date: spaDate,
          start_time: spaTime,
          end_time: '17:30',
          price: 120000,
          charge_method: 'room_folio',
        }),
      }),
    onSuccess: () => refresh('Spa ritual reserved and posted to your stay folio.'),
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
                <div className="lg:col-span-7 space-y-6">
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
                        <h3 className="font-serif text-xl font-medium text-ink">Pre-Arrival Digital Check-In</h3>
                        <div className="grid gap-3 sm:grid-cols-3">
                          <div>
                            <label htmlFor="dci-type" className="block text-xs text-ink-muted">ID Document</label>
                            <select id="dci-type" value={idType} onChange={(e) => setIdType(e.target.value as 'passport' | 'national_id' | 'drivers_license')} className="mt-1 w-full rounded-control border border-border bg-surface px-2.5 py-2 text-xs">
                              <option value="passport">Passport</option>
                              <option value="national_id">National ID</option>
                              <option value="drivers_license">Driver&apos;s License</option>
                            </select>
                          </div>
                          <div>
                            <label htmlFor="dci-num" className="block text-xs text-ink-muted">ID Number (Encrypted)</label>
                            <input id="dci-num" required value={idNumber} onChange={(e) => setIdNumber(e.target.value)} className="mt-1 w-full rounded-control border border-border bg-surface px-2.5 py-2 text-xs" />
                          </div>
                          <div>
                            <label htmlFor="dci-eta" className="block text-xs text-ink-muted">Estimated Arrival</label>
                            <input id="dci-eta" type="time" required value={arrivalTime} onChange={(e) => setArrivalTime(e.target.value)} className="mt-1 w-full rounded-control border border-border bg-surface px-2.5 py-2 text-xs" />
                          </div>
                        </div>
                        <Button type="submit" loading={digitalCheckIn.isPending}>
                          Complete Digital Check-In
                        </Button>
                      </form>
                    )}

                    {activeStay.digital_check_in_completed_at && (
                      <div className="flex items-center gap-2 text-xs text-status-success">
                        <CheckCircle2 className="h-4 w-4" aria-hidden="true" />
                        <span>Digital check-in verified (ETA {activeStay.arrival_time || '15:00'})</span>
                      </div>
                    )}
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
                    <Card className="p-4 space-y-3">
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
                        <div key={t.uuid} className="flex items-center justify-between text-xs text-ink-muted">
                          <span className="truncate">{t.linen_notes || t.task_type}</span>
                          <Badge tone={t.status === 'completed' || t.status === 'inspected' ? 'success' : 'info'}>{t.status}</Badge>
                        </div>
                      ))}
                    </Card>

                    <Card className="p-4 space-y-3">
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
                        <div key={m.uuid} className="flex items-center justify-between text-xs text-ink-muted">
                          <span className="truncate">{m.title}</span>
                          <Badge tone={m.status === 'resolved' ? 'success' : 'warning'}>{m.status}</Badge>
                        </div>
                      ))}
                    </Card>
                  </div>

                  {/* Spa Booking & Concierge Chat */}
                  <Card className="p-5 space-y-4">
                    <h3 className="flex items-center gap-2 font-serif text-xl font-medium text-ink">
                      <Sparkles className="h-4 w-4 text-champagne" aria-hidden="true" />
                      <span>Book Spa Ritual</span>
                    </h3>
                    <div className="grid gap-2 sm:grid-cols-3">
                      <select value={spaName} onChange={(e) => setSpaName(e.target.value)} className="rounded-control border border-border bg-surface px-2.5 py-2 text-xs sm:col-span-2">
                        <option>Shea &amp; Neroli Deep Restorative Ritual (90 min)</option>
                        <option>Limestone Hammam &amp; Black Soap Purification (75 min)</option>
                        <option>Botanical Facial Sculpt &amp; Cryo Quartz (60 min)</option>
                      </select>
                      <input type="date" value={spaDate} onChange={(e) => setSpaDate(e.target.value)} className="rounded-control border border-border bg-surface px-2.5 py-2 text-xs" />
                    </div>
                    <div className="flex items-center gap-3">
                      <input type="time" value={spaTime} onChange={(e) => setSpaTime(e.target.value)} className="rounded-control border border-border bg-surface px-2.5 py-2 text-xs" />
                      <Button size="sm" onClick={() => bookSpa.mutate()} loading={bookSpa.isPending}>
                        Reserve &amp; Charge to Folio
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
                    <h3 className="flex items-center gap-2 font-serif text-xl font-medium text-ink">
                      <MessageSquare className="h-4 w-4 text-champagne" aria-hidden="true" />
                      <span>Concierge Desk</span>
                    </h3>
                    <div className="max-h-48 space-y-2 overflow-y-auto rounded-control bg-surface p-3">
                      {activeStay.concierge_messages.length === 0 ? (
                        <p className="text-xs text-ink-muted">Write directly to our Bourdillon concierge desk.</p>
                      ) : (
                        activeStay.concierge_messages.map((m) => (
                          <div key={m.uuid} className={`rounded-control p-2.5 text-xs ${m.sender_role === 'guest' ? 'bg-forest/10 ml-6' : 'bg-surface-subtle mr-6'}`}>
                            <div className="font-semibold text-ink">{m.sender_role === 'guest' ? 'You' : m.sender?.name || 'Concierge'}</div>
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
                        className="flex-1 rounded-control border border-border bg-surface px-3 py-2 text-xs"
                      />
                      <Button type="submit" size="sm" loading={sendChat.isPending}>
                        <Send className="h-3.5 w-3.5" aria-hidden="true" />
                        <span>Send</span>
                      </Button>
                    </form>
                  </Card>
                </div>

                {/* Right Column: Live Folio, Receipts & Post-Stay Review */}
                <div className="lg:col-span-5 space-y-6">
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
