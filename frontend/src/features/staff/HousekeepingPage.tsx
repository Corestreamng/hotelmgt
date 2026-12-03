import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Archive, CheckCircle2, ClipboardCheck, GlassWater, Sparkles } from 'lucide-react';
import { apiRequest } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { formatMoney } from '@/lib/i18n';
import { PortalLayout } from '@/layouts/PortalLayout';
import { Badge, Button, Card, EmptyState, Skeleton, StatusBanner } from '@/components/ui/Primitives';

interface HousekeepingDto {
  tasks: Array<{
    uuid: string;
    task_type: string;
    priority: string;
    status: 'pending' | 'in_progress' | 'completed' | 'inspected';
    linen_notes: string | null;
    lost_and_found_notes: string | null;
    checklist: Array<{ item: string; done: boolean }>;
    room: { uuid: string; number: string; floor: number; status: string };
    assignee?: { name: string } | null;
    booking?: { reference: string; guest?: { first_name: string; last_name: string } } | null;
  }>;
  rooms: Array<{ id: number; uuid: string; number: string; floor: number; status: string; occupancy_status: string }>;
  lost_and_found?: Array<{
    uuid: string;
    item_code: string;
    description: string;
    location_found: string;
    storage_location: string;
    status: 'logged' | 'claimed' | 'dispatched' | 'disposed';
    claimed_by_name: string | null;
    room?: { number: string } | null;
    found_by?: { name: string } | null;
  }>;
  in_house_stays?: Array<{
    booking_id: number;
    reference: string;
    guest_name: string;
    room_number: string | null;
  }>;
}

export function HousekeepingPage() {
  const { currency } = useAuth();
  const qc = useQueryClient();
  const [floorFilter, setFloorFilter] = useState<string>('');
  const [banner, setBanner] = useState<string | null>(null);
  const [lostNotes, setLostNotes] = useState<Record<string, string>>({});

  // Minibar / Valet Charge state
  const [mbBookingId, setMbBookingId] = useState<number | ''>('');
  const [mbType, setMbType] = useState<'minibar' | 'laundry'>('minibar');
  const [mbDesc, setMbDesc] = useState('Reserve Sparkling Water & Artisanal Almonds');
  const [mbAmount, setMbAmount] = useState('18500');

  // Lost & Found form state
  const [lfDesc, setLfDesc] = useState('');
  const [lfLoc, setLfLoc] = useState('');
  const [lfRoomId, setLfRoomId] = useState<number | ''>('');
  const [claimNames, setClaimNames] = useState<Record<string, string>>({});

  const { data, isLoading } = useQuery({
    queryKey: ['housekeeping-board', floorFilter],
    queryFn: () => apiRequest<HousekeepingDto>('/operations/housekeeping', { query: { floor: floorFilter || undefined } }),
    refetchInterval: 15000,
  });

  const updateTask = useMutation({
    mutationFn: ({ uuid, payload }: { uuid: string; payload: Record<string, unknown> }) =>
      apiRequest(`/operations/housekeeping/${uuid}`, { method: 'PATCH', body: JSON.stringify(payload) }),
    onSuccess: () => {
      setBanner('Housekeeping board & room readiness updated.');
      qc.invalidateQueries({ queryKey: ['housekeeping-board'] });
    },
  });

  const flipRoomStatus = useMutation({
    mutationFn: ({ uuid, status }: { uuid: string; status: string }) =>
      apiRequest(`/operations/rooms/${uuid}/status`, { method: 'PATCH', body: JSON.stringify({ status }) }),
    onSuccess: () => {
      setBanner('Room status updated in real time.');
      qc.invalidateQueries({ queryKey: ['housekeeping-board'] });
    },
  });

  const generateDaily = useMutation({
    mutationFn: () =>
      apiRequest<{ created_count: number }>('/operations/housekeeping/generate-daily', {
        method: 'POST',
        body: JSON.stringify({ task_type: 'stayover_turn' }),
      }),
    onSuccess: (res) => {
      setBanner(`${res.created_count} daily VIP stayover turn task(s) dispatched to floor attendants.`);
      qc.invalidateQueries({ queryKey: ['housekeeping-board'] });
    },
  });

  const postMinibar = useMutation({
    mutationFn: () => {
      const targetBookingId = mbBookingId || data?.in_house_stays?.[0]?.booking_id;
      return apiRequest('/operations/housekeeping/minibar-charge', {
        method: 'POST',
        body: JSON.stringify({
          booking_id: targetBookingId,
          description: mbDesc,
          amount: Number(mbAmount),
          source_type: mbType,
        }),
      });
    },
    onSuccess: () => {
      setBanner(`Posted ${formatMoney(mbAmount, currency)} (${mbType}) charge directly to guest folio.`);
      qc.invalidateQueries({ queryKey: ['housekeeping-board'] });
    },
  });

  const logLostFound = useMutation({
    mutationFn: () =>
      apiRequest('/operations/lost-and-found', {
        method: 'POST',
        body: JSON.stringify({
          ...(lfRoomId ? { room_id: lfRoomId } : {}),
          description: lfDesc,
          location_found: lfLoc,
        }),
      }),
    onSuccess: () => {
      setLfDesc('');
      setLfLoc('');
      setBanner('Lost & Found item logged into Executive Housekeeping Vault.');
      qc.invalidateQueries({ queryKey: ['housekeeping-board'] });
    },
  });

  const updateLostFound = useMutation({
    mutationFn: ({ uuid, status, claimed_by_name }: { uuid: string; status: string; claimed_by_name?: string }) =>
      apiRequest(`/operations/lost-and-found/${uuid}`, {
        method: 'PATCH',
        body: JSON.stringify({ status, ...(claimed_by_name ? { claimed_by_name } : {}) }),
      }),
    onSuccess: () => {
      setBanner('Lost & Found vault register updated.');
      qc.invalidateQueries({ queryKey: ['housekeeping-board'] });
    },
  });

  return (
    <PortalLayout portalTitle="Housekeeping Operations" defaultDark>
      <div className="space-y-6">
        <div className="flex flex-wrap items-end justify-between gap-4 border-b border-border pb-4">
          <div>
            <h1 className="font-serif text-3xl font-medium text-ink">Housekeeping Board</h1>
            <p className="text-xs text-ink-muted">Floor-by-floor task dispatch, inspection checklists, minibar/valet folio posting &amp; lost-and-found vault.</p>
          </div>
          <div className="flex flex-wrap items-center gap-2">
            <Button size="sm" variant="secondary" onClick={() => generateDaily.mutate()} loading={generateDaily.isPending}>
              <Sparkles className="h-3.5 w-3.5" aria-hidden="true" />
              <span>Dispatch Daily Stayover Turns</span>
            </Button>
            <label htmlFor="hk-floor" className="text-xs text-ink-muted">Filter Floor</label>
            <select id="hk-floor" value={floorFilter} onChange={(e) => setFloorFilter(e.target.value)} className="rounded-control border border-border bg-surface-elevated px-3 py-1.5 text-xs">
              <option value="">All Floors</option>
              {[1, 2, 3, 4, 5].map((f) => <option key={f} value={f}>Floor {f}</option>)}
            </select>
          </div>
        </div>

        {banner && <StatusBanner tone="success" message={banner} />}

        {isLoading ? (
          <Skeleton className="h-64 w-full" />
        ) : (data?.tasks.length ?? 0) === 0 ? (
          <EmptyState imageKey="empty_state_3" title="No active housekeeping tasks" description="All suites on this floor are clean and inspected." />
        ) : (
          <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            {data?.tasks.map((task) => (
              <Card key={task.uuid} className="p-4 space-y-3 flex flex-col justify-between">
                <div className="space-y-2.5">
                  <div className="flex items-center justify-between">
                    <span className="font-mono text-lg font-bold text-ink">Room {task.room.number} (F{task.room.floor})</span>
                    <Badge tone={task.status === 'inspected' ? 'success' : task.status === 'completed' ? 'info' : 'warning'}>
                      {task.status.replace('_', ' ')}
                    </Badge>
                  </div>
                  <div className="text-xs uppercase tracking-label text-champagne">{task.task_type.replace('_', ' ')} · {task.priority}</div>
                  {task.linen_notes && <p className="text-xs text-ink-secondary">{task.linen_notes}</p>}

                  <ul className="space-y-1.5 border-t border-border pt-2">
                    {(task.checklist ?? []).map((entry, idx) => (
                      <li key={entry.item} className="flex items-center gap-2 text-xs">
                        <input
                          type="checkbox"
                          checked={entry.done}
                          onChange={() => {
                            const next = task.checklist.map((c, i) => (i === idx ? { ...c, done: !c.done } : c));
                            updateTask.mutate({ uuid: task.uuid, payload: { checklist: next } });
                          }}
                        />
                        <span className={entry.done ? 'line-through text-ink-muted' : 'text-ink-secondary'}>{entry.item}</span>
                      </li>
                    ))}
                  </ul>

                  <div className="flex gap-1.5 pt-1">
                    <input
                      value={lostNotes[task.uuid] ?? task.lost_and_found_notes ?? ''}
                      onChange={(e) => setLostNotes((p) => ({ ...p, [task.uuid]: e.target.value }))}
                      placeholder="Lost & found / minibar note..."
                      className="flex-1 rounded-control border border-border bg-surface px-2 py-1 text-xs"
                    />
                    <Button
                      size="sm"
                      variant="ghost"
                      onClick={() => updateTask.mutate({ uuid: task.uuid, payload: { lost_and_found_notes: lostNotes[task.uuid] } })}
                    >
                      Save
                    </Button>
                  </div>
                </div>

                <div className="flex flex-wrap gap-2 border-t border-border pt-3">
                  {task.status === 'pending' && (
                    <Button size="sm" onClick={() => updateTask.mutate({ uuid: task.uuid, payload: { status: 'in_progress' } })}>
                      Start Turn
                    </Button>
                  )}
                  {task.status === 'in_progress' && (
                    <Button size="sm" variant="secondary" onClick={() => updateTask.mutate({ uuid: task.uuid, payload: { status: 'completed' } })}>
                      <CheckCircle2 className="h-3.5 w-3.5" /> Mark Clean
                    </Button>
                  )}
                  {task.status === 'completed' && (
                    <Button size="sm" onClick={() => updateTask.mutate({ uuid: task.uuid, payload: { status: 'inspected' } })}>
                      <ClipboardCheck className="h-3.5 w-3.5" /> Pass Inspection
                    </Button>
                  )}
                  {task.status === 'inspected' && (
                    <span className="inline-flex items-center gap-1 text-xs text-status-success">
                      <Sparkles className="h-3.5 w-3.5" /> Inspected &amp; Ready
                    </span>
                  )}
                </div>
              </Card>
            ))}
          </div>
        )}

        <Card className="p-4">
          <h2 className="font-serif text-xl font-medium text-ink mb-3">Quick Room Status Flip</h2>
          <div className="grid grid-cols-3 gap-2 sm:grid-cols-6 lg:grid-cols-8">
            {data?.rooms.map((r) => (
              <div key={r.uuid} className="rounded-control border border-border p-2 text-xs">
                <div className="font-mono font-bold">{r.number}</div>
                <select
                  aria-label={`Status for room ${r.number}`}
                  value={r.status}
                  onChange={(e) => flipRoomStatus.mutate({ uuid: r.uuid, status: e.target.value })}
                  className="mt-1 w-full rounded border border-border bg-surface px-1 py-1 text-[11px]"
                >
                  <option value="inspected">Inspected</option>
                  <option value="clean">Clean</option>
                  <option value="dirty">Dirty</option>
                  <option value="out_of_order">OOO</option>
                </select>
              </div>
            ))}
          </div>
        </Card>

        {/* Minibar / Valet Laundry Folio Posting & Lost & Found Vault */}
        <div className="grid gap-6 lg:grid-cols-12">
          <Card className="lg:col-span-5 p-5 space-y-3">
            <h2 className="flex items-center gap-2 font-serif text-xl font-medium text-ink">
              <GlassWater className="h-4 w-4 text-champagne" aria-hidden="true" />
              <span>Minibar &amp; Valet Laundry Charge</span>
            </h2>
            <form
              onSubmit={(e) => {
                e.preventDefault();
                postMinibar.mutate();
              }}
              className="space-y-2.5 text-xs"
            >
              <select
                aria-label="Select occupied suite for minibar charge"
                value={mbBookingId || data?.in_house_stays?.[0]?.booking_id || ''}
                onChange={(e) => setMbBookingId(Number(e.target.value))}
                className="w-full rounded-control border border-border bg-surface px-2.5 py-2"
              >
                {(data?.in_house_stays ?? []).map((st) => (
                  <option key={st.booking_id} value={st.booking_id}>
                    Suite {st.room_number ?? 'VIP'} — {st.guest_name} ({st.reference})
                  </option>
                ))}
              </select>
              <div className="grid grid-cols-2 gap-2">
                <select value={mbType} onChange={(e) => setMbType(e.target.value as 'minibar' | 'laundry')} className="rounded-control border border-border bg-surface px-2.5 py-2">
                  <option value="minibar">Suite Minibar</option>
                  <option value="laundry">Valet Pressing / Laundry</option>
                </select>
                <input
                  type="number"
                  min={500}
                  required
                  value={mbAmount}
                  onChange={(e) => setMbAmount(e.target.value)}
                  placeholder="Amount (NGN)"
                  className="rounded-control border border-border bg-surface px-2.5 py-2 font-mono"
                />
              </div>
              <input
                required
                value={mbDesc}
                onChange={(e) => setMbDesc(e.target.value)}
                placeholder="Consumption / valet pressing description"
                className="w-full rounded-control border border-border bg-surface px-2.5 py-2"
              />
              <Button type="submit" size="sm" loading={postMinibar.isPending} disabled={(data?.in_house_stays ?? []).length === 0}>
                Post Charge to Suite Folio
              </Button>
            </form>
          </Card>

          <Card className="lg:col-span-7 p-5 space-y-3">
            <h2 className="flex items-center gap-2 font-serif text-xl font-medium text-ink">
              <Archive className="h-4 w-4 text-champagne" aria-hidden="true" />
              <span>Lost &amp; Found Executive Vault</span>
            </h2>
            <form
              onSubmit={(e) => {
                e.preventDefault();
                logLostFound.mutate();
              }}
              className="grid gap-2 sm:grid-cols-4 text-xs"
            >
              <select value={lfRoomId} onChange={(e) => setLfRoomId(e.target.value ? Number(e.target.value) : '')} className="rounded-control border border-border bg-surface px-2 py-1.5">
                <option value="">Common Area / Suite...</option>
                {data?.rooms.map((r) => <option key={r.id} value={r.id}>Room {r.number}</option>)}
              </select>
              <input required value={lfDesc} onChange={(e) => setLfDesc(e.target.value)} placeholder="Item description" className="rounded-control border border-border bg-surface px-2 py-1.5" />
              <input required value={lfLoc} onChange={(e) => setLfLoc(e.target.value)} placeholder="Location found" className="rounded-control border border-border bg-surface px-2 py-1.5" />
              <Button type="submit" size="sm" loading={logLostFound.isPending}>Log into Vault</Button>
            </form>
            <div className="divide-y divide-border text-xs">
              {(data?.lost_and_found ?? []).map((item) => (
                <div key={item.uuid} className="py-2.5 flex flex-wrap items-center justify-between gap-2">
                  <div>
                    <div className="font-medium text-ink">
                      <span className="font-mono text-champagne mr-1.5">{item.item_code}</span>
                      {item.description}
                    </div>
                    <div className="text-ink-muted">
                      {item.room ? `Suite ${item.room.number} · ` : ''}{item.location_found} &middot; {item.storage_location}
                    </div>
                  </div>
                  <div className="flex items-center gap-2">
                    <Badge tone={item.status === 'logged' ? 'warning' : 'success'}>{item.status}</Badge>
                    {item.status === 'logged' && (
                      <>
                        <input
                          value={claimNames[item.uuid] ?? ''}
                          onChange={(e) => setClaimNames((p) => ({ ...p, [item.uuid]: e.target.value }))}
                          placeholder="Claimed by..."
                          className="w-28 rounded border border-border bg-surface px-2 py-1"
                        />
                        <Button
                          size="sm"
                          variant="outline"
                          onClick={() => updateLostFound.mutate({ uuid: item.uuid, status: 'claimed', claimed_by_name: claimNames[item.uuid] || 'Verified Guest' })}
                        >
                          Mark Claimed
                        </Button>
                      </>
                    )}
                  </div>
                </div>
              ))}
            </div>
          </Card>
        </div>
      </div>
    </PortalLayout>
  );
}
