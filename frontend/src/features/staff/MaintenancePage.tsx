import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Clock, Wrench } from 'lucide-react';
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

export function MaintenancePage() {
  const qc = useQueryClient();
  const [banner, setBanner] = useState<string | null>(null);
  const [title, setTitle] = useState('');
  const [location, setLocation] = useState('');
  const [description, setDescription] = useState('');
  const [priority, setPriority] = useState<'low' | 'medium' | 'high' | 'critical'>('high');
  const [blocksRoom, setBlocksRoom] = useState(false);

  const { data: tickets = [], isLoading } = useQuery({
    queryKey: ['maintenance-tickets'],
    queryFn: () => apiRequest<TicketDto[]>('/operations/maintenance'),
    refetchInterval: 15000,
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
      </div>
    </PortalLayout>
  );
}
