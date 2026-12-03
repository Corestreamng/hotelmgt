import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { CheckCircle2, ClipboardCheck, Sparkles } from 'lucide-react';
import { apiRequest } from '@/lib/api';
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
  rooms: Array<{ uuid: string; number: string; floor: number; status: string; occupancy_status: string }>;
}

export function HousekeepingPage() {
  const qc = useQueryClient();
  const [floorFilter, setFloorFilter] = useState<string>('');
  const [banner, setBanner] = useState<string | null>(null);
  const [lostNotes, setLostNotes] = useState<Record<string, string>>({});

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

  return (
    <PortalLayout portalTitle="Housekeeping Operations" defaultDark>
      <div className="space-y-6">
        <div className="flex flex-wrap items-end justify-between gap-4 border-b border-border pb-4">
          <div>
            <h1 className="font-serif text-3xl font-medium text-ink">Housekeeping Board</h1>
            <p className="text-xs text-ink-muted">Floor-by-floor task dispatch, inspection checklists, linen &amp; lost-and-found log.</p>
          </div>
          <div className="flex items-center gap-2">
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
      </div>
    </PortalLayout>
  );
}
