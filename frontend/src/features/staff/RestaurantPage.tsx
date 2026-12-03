import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { AlertTriangle, ChefHat, Clock, UtensilsCrossed } from 'lucide-react';
import { apiRequest } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { formatMoney } from '@/lib/i18n';
import { PortalLayout } from '@/layouts/PortalLayout';
import { Badge, Button, Card, EmptyState, Skeleton, StatusBanner } from '@/components/ui/Primitives';

interface DiningQueueDto {
  orders: Array<{
    uuid: string;
    order_number: string;
    table_number: string | null;
    order_type: string;
    status: 'pending' | 'preparing' | 'ready' | 'delivered' | 'cancelled';
    charge_method: string;
    total_amount: string;
    notes: string | null;
    created_at?: string;
    outlet?: { name: string };
    room?: { number: string };
    items: Array<{ id: number; name: string; quantity: number }>;
  }>;
  outlets: Array<{
    id: number;
    name: string;
    type: string;
    menu_items: Array<{ id: number; name: string; price: string; category: string }>;
  }>;
  tables: Array<{
    table_number: string;
    seats: number;
    status: string;
    active_order?: { order_number: string; status: string } | null;
  }>;
  in_house_stays?: Array<{
    booking_id: number;
    reference: string;
    guest_name: string;
    allergies?: string[];
    dietary?: string | null;
    room_id: number | null;
    room_number: string | null;
  }>;
}

export function RestaurantPage() {
  const { currency } = useAuth();
  const qc = useQueryClient();
  const [banner, setBanner] = useState<string | null>(null);
  const [selectedOutletId, setSelectedOutletId] = useState<number>(1);
  const [tableNumber, setTableNumber] = useState('T-02');
  const [chargeMethod, setChargeMethod] = useState<'card_pos' | 'card_online' | 'bank_transfer' | 'room_folio'>('card_pos');
  const [selectedStayBookingId, setSelectedStayBookingId] = useState<number | ''>('');
  const [posCart, setPosCart] = useState<Record<number, number>>({});
  const [orderNotes, setOrderNotes] = useState('');

  const { data, isLoading } = useQuery({
    queryKey: ['restaurant-queue'],
    queryFn: () => apiRequest<DiningQueueDto>('/operations/dining'),
    refetchInterval: 10000,
  });

  const activeOutlet = data?.outlets.find((o) => o.id === selectedOutletId) ?? data?.outlets[0];
  const selectedStay = data?.in_house_stays?.find((s) => s.booking_id === (selectedStayBookingId || data?.in_house_stays?.[0]?.booking_id));
  const cartEntries = Object.entries(posCart)
    .filter(([, qty]) => qty > 0)
    .map(([id, quantity]) => ({ menu_item_id: Number(id), quantity }));

  const updateStatus = useMutation({
    mutationFn: ({ uuid, status }: { uuid: string; status: string }) =>
      apiRequest(`/operations/dining/orders/${uuid}/status`, { method: 'PATCH', body: JSON.stringify({ status }) }),
    onSuccess: () => {
      setBanner('Kitchen order status advanced.');
      qc.invalidateQueries({ queryKey: ['restaurant-queue'] });
    },
  });

  const createOrder = useMutation({
    mutationFn: () => {
      const fallbackItem = activeOutlet?.menu_items[0]?.id;
      const items = cartEntries.length > 0 ? cartEntries : fallbackItem ? [{ menu_item_id: fallbackItem, quantity: 1 }] : [];
      return apiRequest('/operations/dining/orders', {
        method: 'POST',
        body: JSON.stringify({
          outlet_id: selectedOutletId,
          table_number: tableNumber,
          order_type: 'dine_in',
          charge_method: chargeMethod,
          notes: orderNotes || undefined,
          ...(chargeMethod === 'room_folio' && selectedStay ? { booking_id: selectedStay.booking_id, room_id: selectedStay.room_id } : {}),
          items,
        }),
      });
    },
    onSuccess: () => {
      setPosCart({});
      setOrderNotes('');
      setBanner('Multi-course dine-in order sent to kitchen display.');
      qc.invalidateQueries({ queryKey: ['restaurant-queue'] });
    },
  });

  return (
    <PortalLayout portalTitle="Culinary & Kitchen Display" defaultDark>
      <div className="space-y-6">
        <div className="flex flex-wrap items-end justify-between gap-4 border-b border-border pb-4">
          <div>
            <h1 className="font-serif text-3xl font-medium text-ink">Restaurant, Bar &amp; Kitchen Queue</h1>
            <p className="text-xs text-ink-muted">Live order tickets, table floor plan, and cashless / room-folio settlement.</p>
          </div>
        </div>

        {banner && <StatusBanner tone="success" message={banner} />}

        {isLoading ? (
          <Skeleton className="h-64 w-full" />
        ) : (
          <div className="grid gap-6 lg:grid-cols-12">
            {/* Kitchen Display Tickets */}
            <div className="lg:col-span-7 space-y-4">
              <h2 className="flex items-center gap-2 font-serif text-2xl font-medium text-ink">
                <ChefHat className="h-5 w-5 text-champagne" aria-hidden="true" />
                <span>Kitchen Display Queue</span>
              </h2>
              {(data?.orders.length ?? 0) === 0 ? (
                <EmptyState imageKey="empty_state_2" title="No active kitchen tickets" description="Orders from The Veranda, Amber Bar, and In-Suite Dining appear here immediately." />
              ) : (
                <div className="grid gap-3 sm:grid-cols-2">
                  {data?.orders.map((ord) => (
                    <Card key={ord.uuid} className="p-4 space-y-3 flex flex-col justify-between">
                      <div>
                        <div className="flex items-center justify-between">
                          <span className="font-mono font-bold text-ink">{ord.order_number}</span>
                          <Badge tone={ord.status === 'delivered' || ord.status === 'ready' ? 'success' : 'warning'}>
                            {ord.status}
                          </Badge>
                        </div>
                        <div className="mt-1 flex items-center justify-between text-xs text-ink-muted">
                          <span>{ord.outlet?.name} &middot; {ord.room ? `Suite ${ord.room.number}` : ord.table_number || ord.order_type}</span>
                          {ord.created_at && (
                            <span className="inline-flex items-center gap-1 font-mono text-[11px]">
                              <Clock className="h-3 w-3 text-champagne" aria-hidden="true" />
                              {Math.max(1, Math.round((Date.now() - new Date(ord.created_at).getTime()) / 60000))}m
                            </span>
                          )}
                        </div>
                        {ord.notes && (
                          <p className="mt-1.5 rounded bg-surface-subtle px-2 py-1 text-[11px] text-champagne-deep">Chef Note: {ord.notes}</p>
                        )}
                        <ul className="mt-2 space-y-1 border-t border-border pt-2 text-xs">
                          {ord.items.map((item) => (
                            <li key={item.id} className="flex justify-between">
                              <span>{item.quantity}x {item.name}</span>
                            </li>
                          ))}
                        </ul>
                        <div className="mt-2 flex justify-between text-xs text-ink-muted">
                          <span>Settlement: {ord.charge_method.replace('_', ' ')}</span>
                          <span className="font-mono font-semibold text-ink tabular-nums">{formatMoney(ord.total_amount, currency)}</span>
                        </div>
                      </div>
                      <div className="flex flex-wrap gap-2 border-t border-border pt-2">
                        {ord.status === 'pending' && (
                          <Button size="sm" onClick={() => updateStatus.mutate({ uuid: ord.uuid, status: 'preparing' })}>Fire Kitchen</Button>
                        )}
                        {ord.status === 'preparing' && (
                          <Button size="sm" variant="secondary" onClick={() => updateStatus.mutate({ uuid: ord.uuid, status: 'ready' })}>Mark Ready</Button>
                        )}
                        {ord.status === 'ready' && (
                          <Button size="sm" onClick={() => updateStatus.mutate({ uuid: ord.uuid, status: 'delivered' })}>Mark Delivered</Button>
                        )}
                      </div>
                    </Card>
                  ))}
                </div>
              )}
            </div>

            {/* Table Plan & New Cashless Ticket */}
            <div className="lg:col-span-5 space-y-6">
              <Card className="p-4 space-y-3">
                <h2 className="flex items-center gap-2 font-serif text-xl font-medium text-ink">
                  <UtensilsCrossed className="h-4 w-4 text-champagne" aria-hidden="true" />
                  <span>Veranda Table Plan</span>
                </h2>
                <div className="grid grid-cols-3 gap-2">
                  {data?.tables.map((t) => (
                    <button
                      key={t.table_number}
                      type="button"
                      onClick={() => setTableNumber(t.table_number)}
                      className={`rounded-control border p-2 text-left text-xs ${
                        tableNumber === t.table_number ? 'border-champagne bg-champagne/10' : 'border-border bg-surface'
                      }`}
                    >
                      <div className="font-mono font-bold text-ink">{t.table_number}</div>
                      <div className="text-[11px] text-ink-muted">{t.seats} seats · {t.status}</div>
                    </button>
                  ))}
                </div>
              </Card>

              <Card className="p-4 space-y-3">
                <h3 className="font-serif text-xl font-medium text-ink">Post Table / Bar Order (Cashless POS)</h3>
                <div className="space-y-3 text-xs">
                  <select aria-label="Dining outlet" value={selectedOutletId} onChange={(e) => { setSelectedOutletId(Number(e.target.value)); setPosCart({}); }} className="w-full rounded-control border border-border bg-surface px-2.5 py-2">
                    {data?.outlets.filter((o) => ['restaurant', 'bar'].includes(o.type)).map((o) => (
                      <option key={o.id} value={o.id}>{o.name}</option>
                    ))}
                  </select>

                  <div className="max-h-48 overflow-y-auto divide-y divide-border rounded-control border border-border bg-surface p-2">
                    {activeOutlet?.menu_items.map((m) => {
                      const q = posCart[m.id] ?? 0;
                      return (
                        <div key={m.id} className="flex items-center justify-between gap-2 py-1.5">
                          <div className="min-w-0">
                            <div className="truncate font-medium text-ink">{m.name}</div>
                            <div className="font-mono text-[11px] text-ink-muted">{formatMoney(m.price, currency)}</div>
                          </div>
                          <div className="flex items-center gap-1.5 shrink-0">
                            <button type="button" onClick={() => setPosCart((p) => ({ ...p, [m.id]: Math.max(0, (p[m.id] ?? 0) - 1) }))} className="h-6 w-6 rounded border border-border">-</button>
                            <span className="w-4 text-center font-mono">{q}</span>
                            <button type="button" onClick={() => setPosCart((p) => ({ ...p, [m.id]: (p[m.id] ?? 0) + 1 }))} className="h-6 w-6 rounded border border-border">+</button>
                          </div>
                        </div>
                      );
                    })}
                  </div>

                  <input
                    value={orderNotes}
                    onChange={(e) => setOrderNotes(e.target.value)}
                    placeholder="Course pacing / allergy kitchen note..."
                    className="w-full rounded-control border border-border bg-surface px-2.5 py-2"
                  />

                  <select aria-label="Cashless payment method" value={chargeMethod} onChange={(e) => setChargeMethod(e.target.value as typeof chargeMethod)} className="w-full rounded-control border border-border bg-surface px-2.5 py-2">
                    <option value="card_pos">POS Card Terminal</option>
                    <option value="card_online">Online Card</option>
                    <option value="bank_transfer">Verified Bank Transfer</option>
                    <option value="room_folio">Charge to Suite Folio</option>
                  </select>
                  {chargeMethod === 'room_folio' && (
                    <div className="space-y-2">
                      <select
                        aria-label="Select in-house suite folio"
                        value={selectedStayBookingId || data?.in_house_stays?.[0]?.booking_id || ''}
                        onChange={(e) => setSelectedStayBookingId(Number(e.target.value))}
                        className="w-full rounded-control border border-border bg-surface px-2.5 py-2"
                      >
                        {(data?.in_house_stays ?? []).map((st) => (
                          <option key={st.booking_id} value={st.booking_id}>
                            Suite {st.room_number} · {st.guest_name} ({st.reference})
                          </option>
                        ))}
                      </select>
                      {((selectedStay?.allergies && selectedStay.allergies.length > 0) || selectedStay?.dietary) && (
                        <div className="flex items-start gap-2 rounded-control border border-status-danger/40 bg-status-danger/10 p-2.5 text-status-danger">
                          <AlertTriangle className="h-4 w-4 shrink-0 mt-0.5" aria-hidden="true" />
                          <div>
                            <div className="font-semibold">Guest Allergy &amp; Dietary Alert ({selectedStay.guest_name})</div>
                            <div>
                              {[...(selectedStay.allergies ?? []), selectedStay.dietary].filter(Boolean).join(', ')}
                            </div>
                          </div>
                        </div>
                      )}
                    </div>
                  )}
                  <Button onClick={() => createOrder.mutate()} loading={createOrder.isPending} className="w-full">
                    Send {cartEntries.length > 0 ? `${cartEntries.reduce((a, c) => a + c.quantity, 0)} Item(s)` : 'Selected Item'} to {tableNumber}
                  </Button>
                </div>
              </Card>
            </div>
          </div>
        )}
      </div>
    </PortalLayout>
  );
}
