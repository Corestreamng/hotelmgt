import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Database, RefreshCw, ShieldCheck, UserPlus } from 'lucide-react';
import { apiRequest } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { formatMoney } from '@/lib/i18n';
import { PortalLayout } from '@/layouts/PortalLayout';
import { Badge, Button, Card, Skeleton, StatusBanner } from '@/components/ui/Primitives';

interface AdminOverviewDto {
  users: Array<{ uuid: string; name: string; email: string; department: string | null; is_active: boolean; roles: Array<{ name: string }> }>;
  roles: Array<{ id: number; name: string; permissions: Array<{ name: string }> }>;
  room_types: Array<{ uuid: string; name: string; base_rate: string; rooms_count: number }>;
  rate_plans: Array<{ uuid: string; code: string; name: string; discount_percent: string; is_active: boolean }>;
  outlets: Array<{ name: string; menu_items: Array<{ uuid: string; name: string; price: string; is_available: boolean }> }>;
  settings: Array<{ key: string; group: string; value: Record<string, unknown> }>;
  audit_logs: Array<{ uuid: string; action: string; auditable_type: string; reason: string | null; created_at: string; user?: { name: string } }>;
  backups: Array<{ name: string; size_bytes: number; modified_at: string }>;
}

export function AdminConsolePage() {
  const { currency } = useAuth();
  const qc = useQueryClient();
  const [banner, setBanner] = useState<string | null>(null);
  const [newName, setNewName] = useState('');
  const [newEmail, setNewEmail] = useState('');
  const [newRole, setNewRole] = useState('front_desk');
  const [newPassword, setNewPassword] = useState('Password123!');

  const { data, isLoading } = useQuery({
    queryKey: ['admin-overview'],
    queryFn: () => apiRequest<AdminOverviewDto>('/admin/overview'),
  });

  const refresh = (msg: string) => {
    setBanner(msg);
    qc.invalidateQueries({ queryKey: ['admin-overview'] });
  };

  const createUser = useMutation({
    mutationFn: () =>
      apiRequest('/admin/users', {
        method: 'POST',
        body: JSON.stringify({ name: newName, email: newEmail, role: newRole, password: newPassword }),
      }),
    onSuccess: () => {
      setNewName('');
      setNewEmail('');
      refresh('Staff user provisioned.');
    },
  });

  const updateUserRole = useMutation({
    mutationFn: ({ uuid, role, is_active }: { uuid: string; role: string; is_active: boolean }) =>
      apiRequest(`/admin/users/${uuid}/role`, { method: 'PATCH', body: JSON.stringify({ role, is_active }) }),
    onSuccess: () => refresh('User role & status updated.'),
  });

  const toggleRatePlan = useMutation({
    mutationFn: ({ uuid, is_active }: { uuid: string; is_active: boolean }) =>
      apiRequest(`/admin/rate-plans/${uuid}`, { method: 'PATCH', body: JSON.stringify({ is_active }) }),
    onSuccess: () => refresh('Rate plan updated.'),
  });

  const updateBaseRate = useMutation({
    mutationFn: ({ uuid, base_rate }: { uuid: string; base_rate: number }) =>
      apiRequest(`/admin/room-types/${uuid}/rate`, { method: 'PATCH', body: JSON.stringify({ base_rate }) }),
    onSuccess: () => refresh('Room category base rate updated.'),
  });

  const triggerBackup = useMutation({
    mutationFn: () => apiRequest('/admin/backups', { method: 'POST' }),
    onSuccess: () => refresh('Database snapshot saved to backup storage.'),
  });

  const syncChannels = useMutation({
    mutationFn: () => apiRequest<{ sync_id: string; channel: string }>('/admin/channel-manager/sync', { method: 'POST' }),
    onSuccess: (res) => refresh(`Channel manager synced (${res.channel} · ${res.sync_id}).`),
  });

  return (
    <PortalLayout portalTitle="Admin Governance Console" defaultDark>
      <div className="space-y-6">
        <div className="flex flex-wrap items-end justify-between gap-4 border-b border-border pb-4">
          <div>
            <h1 className="font-serif text-3xl font-medium text-ink">System Administration &amp; Audit</h1>
            <p className="text-xs text-ink-muted">Users, Spatie RBAC roles, rate plans, integrations, immutable audit logs, and backups.</p>
          </div>
          <div className="flex gap-2">
            <Button size="sm" variant="outline" onClick={() => syncChannels.mutate()} loading={syncChannels.isPending}>
              <RefreshCw className="h-3.5 w-3.5" aria-hidden="true" />
              <span>Sync OTA Channels</span>
            </Button>
            <Button size="sm" onClick={() => triggerBackup.mutate()} loading={triggerBackup.isPending}>
              <Database className="h-3.5 w-3.5" aria-hidden="true" />
              <span>Run Backup Snapshot</span>
            </Button>
          </div>
        </div>

        {banner && <StatusBanner tone="success" message={banner} />}

        {isLoading || !data ? (
          <Skeleton className="h-72 w-full" />
        ) : (
          <div className="space-y-6">
            {/* Users & Roles */}
            <div className="grid gap-6 lg:grid-cols-12">
              <Card className="lg:col-span-8 p-5 space-y-3">
                <h2 className="flex items-center gap-2 font-serif text-2xl font-medium text-ink">
                  <ShieldCheck className="h-5 w-5 text-champagne" aria-hidden="true" />
                  <span>Users &amp; Role Scope</span>
                </h2>
                <div className="table-wrapper">
                  <table className="data-table text-xs">
                    <caption className="visually-hidden">System users and roles</caption>
                    <thead>
                      <tr className="text-left text-ink-muted">
                        <th scope="col" className="p-2">Name / Email</th>
                        <th scope="col" className="p-2">Role</th>
                        <th scope="col" className="p-2">Status</th>
                        <th scope="col" className="p-2 text-right">Toggle</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-border">
                      {data.users.map((u) => {
                        const roleName = u.roles[0]?.name || 'guest';
                        return (
                          <tr key={u.uuid}>
                            <td className="p-2">
                              <div className="font-semibold text-ink">{u.name}</div>
                              <div className="text-ink-muted">{u.email}</div>
                            </td>
                            <td className="p-2">
                              <select
                                aria-label={`Role for ${u.name}`}
                                value={roleName}
                                onChange={(e) => updateUserRole.mutate({ uuid: u.uuid, role: e.target.value, is_active: u.is_active })}
                                className="rounded border border-border bg-surface px-2 py-1"
                              >
                                {data.roles.map((r) => <option key={r.id} value={r.name}>{r.name}</option>)}
                              </select>
                            </td>
                            <td className="p-2">
                              <Badge tone={u.is_active ? 'success' : 'danger'}>{u.is_active ? 'Active' : 'Suspended'}</Badge>
                            </td>
                            <td className="p-2 text-right">
                              <Button size="sm" variant="outline" onClick={() => updateUserRole.mutate({ uuid: u.uuid, role: roleName, is_active: !u.is_active })}>
                                {u.is_active ? 'Suspend' : 'Activate'}
                              </Button>
                            </td>
                          </tr>
                        );
                      })}
                    </tbody>
                  </table>
                </div>
              </Card>

              <Card className="lg:col-span-4 p-5 space-y-3 h-fit">
                <h2 className="flex items-center gap-2 font-serif text-xl font-medium text-ink">
                  <UserPlus className="h-4 w-4 text-champagne" aria-hidden="true" />
                  <span>Provision Staff Account</span>
                </h2>
                <form
                  onSubmit={(e) => {
                    e.preventDefault();
                    createUser.mutate();
                  }}
                  className="space-y-3 text-xs"
                >
                  <input required value={newName} onChange={(e) => setNewName(e.target.value)} placeholder="Full name" className="w-full rounded-control border border-border bg-surface px-3 py-2" />
                  <input required type="email" value={newEmail} onChange={(e) => setNewEmail(e.target.value)} placeholder="Staff email" className="w-full rounded-control border border-border bg-surface px-3 py-2" />
                  <select value={newRole} onChange={(e) => setNewRole(e.target.value)} className="w-full rounded-control border border-border bg-surface px-3 py-2">
                    {data.roles.map((r) => <option key={r.id} value={r.name}>{r.name}</option>)}
                  </select>
                  <input required type="password" minLength={8} value={newPassword} onChange={(e) => setNewPassword(e.target.value)} placeholder="Temporary password" className="w-full rounded-control border border-border bg-surface px-3 py-2" />
                  <Button type="submit" loading={createUser.isPending} className="w-full">Create Account</Button>
                </form>
              </Card>
            </div>

            {/* Room Rates & Rate Plans */}
            <div className="grid gap-6 lg:grid-cols-2">
              <Card className="p-5 space-y-3">
                <h2 className="font-serif text-xl font-medium text-ink">Room Categories &amp; Base Rates</h2>
                <div className="divide-y divide-border text-xs">
                  {data.room_types.map((rt) => (
                    <div key={rt.uuid} className="flex items-center justify-between py-2.5 gap-2">
                      <div>
                        <div className="font-semibold text-ink">{rt.name}</div>
                        <div className="text-ink-muted">{rt.rooms_count} suites</div>
                      </div>
                      <div className="flex items-center gap-2">
                        <span className="font-mono tabular-nums">{formatMoney(rt.base_rate, currency)}</span>
                        <Button
                          size="sm"
                          variant="outline"
                          onClick={() => {
                            const next = window.prompt(`New base rate (NGN) for ${rt.name}:`, rt.base_rate);
                            if (next && Number(next) >= 1000) updateBaseRate.mutate({ uuid: rt.uuid, base_rate: Number(next) });
                          }}
                        >
                          Adjust
                        </Button>
                      </div>
                    </div>
                  ))}
                </div>
              </Card>

              <Card className="p-5 space-y-3">
                <h2 className="font-serif text-xl font-medium text-ink">Rate Plans &amp; Promo Rules</h2>
                <div className="divide-y divide-border text-xs">
                  {data.rate_plans.map((rp) => (
                    <div key={rp.uuid} className="flex items-center justify-between py-2.5">
                      <div>
                        <div className="font-semibold text-ink">{rp.name} ({rp.code})</div>
                        <div className="text-ink-muted">Discount: {rp.discount_percent}%</div>
                      </div>
                      <Button size="sm" variant={rp.is_active ? 'secondary' : 'outline'} onClick={() => toggleRatePlan.mutate({ uuid: rp.uuid, is_active: !rp.is_active })}>
                        {rp.is_active ? 'Active' : 'Disabled'}
                      </Button>
                    </div>
                  ))}
                </div>
              </Card>
            </div>

            {/* Immutable Audit Log & Backups */}
            <div className="grid gap-6 lg:grid-cols-12">
              <Card className="lg:col-span-8 p-5 space-y-3">
                <h2 className="font-serif text-2xl font-medium text-ink">Immutable Audit Trail</h2>
                <div className="table-wrapper">
                  <table className="data-table text-xs">
                    <caption className="visually-hidden">Immutable audit log</caption>
                    <thead>
                      <tr className="text-left text-ink-muted">
                        <th scope="col" className="p-2">Timestamp</th>
                        <th scope="col" className="p-2">Actor</th>
                        <th scope="col" className="p-2">Action</th>
                        <th scope="col" className="p-2">Model / Reason</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-border">
                      {data.audit_logs.map((log) => (
                        <tr key={log.uuid}>
                          <td className="p-2 font-mono text-ink-muted">{new Date(log.created_at).toLocaleString()}</td>
                          <td className="p-2">{log.user?.name || 'System'}</td>
                          <td className="p-2"><Badge tone="champagne">{log.action}</Badge></td>
                          <td className="p-2 text-ink-secondary">{log.auditable_type.split('\\').pop()} — {log.reason || 'Recorded'}</td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </Card>

              <Card className="lg:col-span-4 p-5 space-y-3">
                <h2 className="font-serif text-xl font-medium text-ink">Database Backups &amp; Settings</h2>
                <div className="space-y-2 text-xs">
                  {data.backups.map((b) => (
                    <div key={b.name} className="rounded bg-surface-subtle px-3 py-2 flex justify-between">
                      <span className="font-mono truncate">{b.name}</span>
                      <span className="text-ink-muted">{b.size_bytes} B</span>
                    </div>
                  ))}
                </div>
                <div className="border-t border-border pt-3 space-y-1 text-xs">
                  {data.settings.slice(0, 6).map((s) => (
                    <div key={s.key} className="flex justify-between text-ink-muted">
                      <span className="font-mono">{s.key}</span>
                      <span className="text-ink">{JSON.stringify(s.value.value ?? s.value)}</span>
                    </div>
                  ))}
                </div>
              </Card>
            </div>
          </div>
        )}
      </div>
    </PortalLayout>
  );
}
