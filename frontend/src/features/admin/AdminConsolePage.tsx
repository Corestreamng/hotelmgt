import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Building2, Database, Globe, KeyRound, Percent, Plus, RefreshCw, ShieldCheck, Sliders, UserPlus, UtensilsCrossed } from 'lucide-react';
import { apiRequest } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { Currency, formatMoney, setFxRatesFromSettings } from '@/lib/i18n';
import { PortalLayout } from '@/layouts/PortalLayout';
import { Badge, Button, Card, Skeleton, StatusBanner } from '@/components/ui/Primitives';

interface AdminOverviewDto {
  users: Array<{ id: number; uuid: string; name: string; email: string; department: string | null; is_active: boolean; roles: Array<{ name: string }> }>;
  roles: Array<{ id: number; name: string; permissions: Array<{ name: string }> }>;
  all_permissions: string[];
  room_types: Array<{ id: number; uuid: string; name: string; base_rate: string; rooms_count: number }>;
  rate_plans: Array<{ id: number; uuid: string; code: string; name: string; discount_percent: string; min_nights: number; is_active: boolean }>;
  outlets: Array<{ id: number; name: string; menu_items: Array<{ uuid: string; name: string; category: string; price: string; is_available: boolean }> }>;
  settings: Array<{ key: string; group: string; value: Record<string, unknown> }>;
  masked_integrations: {
    default_gateway: string;
    sms_driver: string;
    monnify_api_key_masked: string;
    monnify_contract_masked: string;
    paystack_key_masked: string;
    flutterwave_key_masked: string;
    termii_sender_id: string;
    termii_api_key_masked: string;
    channel_manager_property_id: string;
  };
  audit_logs: Array<{ uuid: string; action: string; auditable_type: string; reason: string | null; created_at: string; user?: { id: number; name: string } }>;
  backups: Array<{ name: string; size_bytes: number; modified_at: string }>;
  properties?: Array<{ uuid: string; code: string; name: string; city: string; rooms_count: number; status: string; is_flagship: boolean }>;
}

export function AdminConsolePage() {
  const { currency } = useAuth();
  const qc = useQueryClient();
  const [banner, setBanner] = useState<string | null>(null);
  const [adminTab, setAdminTab] = useState<'users' | 'rates' | 'menus' | 'integrations' | 'audit'>('users');

  // Staff provisioning
  const [newName, setNewName] = useState('');
  const [newEmail, setNewEmail] = useState('');
  const [newRole, setNewRole] = useState('front_desk');
  const [newPassword, setNewPassword] = useState('Password123!');

  // Role permissions editor
  const [selectedRoleId, setSelectedRoleId] = useState<number | ''>('');
  const [rolePermsDraft, setRolePermsDraft] = useState<string[] | null>(null);

  // Taxes & FX
  const [taxRate, setTaxRate] = useState('7.5');
  const [svcCharge, setSvcCharge] = useState('10');
  const [fxUsd, setFxUsd] = useState('1580');
  const [fxEur, setFxEur] = useState('1710');

  // New rate plan & menu item
  const [rpCode, setRpCode] = useState('');
  const [rpName, setRpName] = useState('');
  const [rpDisc, setRpDisc] = useState('10');
  const [menuOutletId, setMenuOutletId] = useState<number>(1);
  const [menuName, setMenuName] = useState('');
  const [menuCat, setMenuCat] = useState('Main Course');
  const [menuPrice, setMenuPrice] = useState('42000');

  // Integrations update
  const [intGateway, setIntGateway] = useState<'monnify' | 'paystack' | 'flutterwave'>('monnify');
  const [intSms, setIntSms] = useState<'log' | 'termii'>('log');
  const [intTermiiSender, setIntTermiiSender] = useState('Aurelia');
  const [intNewPublicKey, setIntNewPublicKey] = useState('');

  // Property creation
  const [propCode, setPropCode] = useState('');
  const [propName, setPropName] = useState('');
  const [propCity, setPropCity] = useState('');
  const [propRooms, setPropRooms] = useState('20');

  // Audit filters
  const [auditAction, setAuditAction] = useState('');
  const [auditUserId, setAuditUserId] = useState('');
  const [auditFrom, setAuditFrom] = useState('');

  const { data, isLoading } = useQuery({
    queryKey: ['admin-overview'],
    queryFn: () => apiRequest<AdminOverviewDto>('/admin/overview'),
  });

  const { data: filteredLogs } = useQuery({
    queryKey: ['admin-audit-logs', auditAction, auditUserId, auditFrom],
    queryFn: () =>
      apiRequest<AdminOverviewDto['audit_logs']>('/admin/audit-logs', {
        query: {
          action: auditAction || undefined,
          user_id: auditUserId || undefined,
          from: auditFrom || undefined,
        },
      }),
    enabled: adminTab === 'audit',
  });

  const refresh = (msg: string) => {
    setBanner(msg);
    qc.invalidateQueries({ queryKey: ['admin-overview'] });
    qc.invalidateQueries({ queryKey: ['admin-audit-logs'] });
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

  const saveRolePerms = useMutation({
    mutationFn: ({ roleId, permissions }: { roleId: number; permissions: string[] }) =>
      apiRequest(`/admin/roles/${roleId}/permissions`, { method: 'PATCH', body: JSON.stringify({ permissions }) }),
    onSuccess: () => {
      setRolePermsDraft(null);
      refresh('Role permission scope saved and audited.');
    },
  });

  const saveSetting = useMutation({
    mutationFn: ({ key, value }: { key: string; value: Record<string, unknown> }) =>
      apiRequest('/admin/settings', { method: 'PUT', body: JSON.stringify({ key, value }) }),
    onSuccess: (_, vars) => {
      if (vars.key === 'hotel.fx_rates') {
        setFxRatesFromSettings(vars.value as Partial<Record<Currency, number>>);
      }
      refresh(`Setting ${vars.key} updated.`);
    },
  });

  const toggleRatePlan = useMutation({
    mutationFn: ({ uuid, is_active }: { uuid: string; is_active: boolean }) =>
      apiRequest(`/admin/rate-plans/${uuid}`, { method: 'PATCH', body: JSON.stringify({ is_active }) }),
    onSuccess: () => refresh('Rate plan updated.'),
  });

  const createRatePlan = useMutation({
    mutationFn: () =>
      apiRequest('/admin/rate-plans', {
        method: 'POST',
        body: JSON.stringify({ code: rpCode, name: rpName, type: 'seasonal', discount_percent: Number(rpDisc), min_nights: 1 }),
      }),
    onSuccess: () => {
      setRpCode('');
      setRpName('');
      refresh('Rate plan created.');
    },
  });

  const updateBaseRate = useMutation({
    mutationFn: ({ uuid, base_rate }: { uuid: string; base_rate: number }) =>
      apiRequest(`/admin/room-types/${uuid}/rate`, { method: 'PATCH', body: JSON.stringify({ base_rate }) }),
    onSuccess: () => refresh('Room category base rate updated.'),
  });

  const updateMenuItem = useMutation({
    mutationFn: ({ uuid, is_available, price }: { uuid: string; is_available?: boolean; price?: number }) =>
      apiRequest(`/admin/menu-items/${uuid}`, {
        method: 'PATCH',
        body: JSON.stringify({ ...(is_available !== undefined ? { is_available } : {}), ...(price !== undefined ? { price } : {}) }),
      }),
    onSuccess: () => refresh('Outlet menu item updated.'),
  });

  const createMenuItem = useMutation({
    mutationFn: () =>
      apiRequest('/admin/menu-items', {
        method: 'POST',
        body: JSON.stringify({ outlet_id: menuOutletId, name: menuName, category: menuCat, price: Number(menuPrice) }),
      }),
    onSuccess: () => {
      setMenuName('');
      refresh('New culinary item added to outlet.');
    },
  });

  const saveIntegrations = useMutation({
    mutationFn: () =>
      apiRequest('/admin/integrations', {
        method: 'PUT',
        body: JSON.stringify({
          default_gateway: intGateway,
          sms_driver: intSms,
          termii_sender_id: intTermiiSender,
          ...(intNewPublicKey ? { paystack_public_key: intNewPublicKey } : {}),
        }),
      }),
    onSuccess: () => {
      setIntNewPublicKey('');
      refresh('Integration settings stored safely (keys masked in audit log).');
    },
  });

  const triggerBackup = useMutation({
    mutationFn: () => apiRequest('/admin/backups', { method: 'POST' }),
    onSuccess: () => refresh('Database snapshot saved to backup storage.'),
  });

  const syncChannels = useMutation({
    mutationFn: () => apiRequest<{ sync_id: string; channel: string }>('/admin/channel-manager/sync', { method: 'POST' }),
    onSuccess: (res) => refresh(`Channel manager synced (${res.channel} · ${res.sync_id}).`),
  });

  const createProperty = useMutation({
    mutationFn: () =>
      apiRequest('/admin/properties', {
        method: 'POST',
        body: JSON.stringify({
          code: propCode,
          name: propName,
          city: propCity,
          rooms_count: Number(propRooms),
          status: 'active',
        }),
      }),
    onSuccess: () => {
      setPropCode('');
      setPropName('');
      setPropCity('');
      refresh('Enterprise property registered in group portfolio.');
    },
  });

  const activeRole = data?.roles.find((r) => r.id === (selectedRoleId || data?.roles[1]?.id)) ?? data?.roles[0];
  const activeRolePerms = rolePermsDraft ?? (activeRole?.permissions.map((p) => p.name) ?? []);

  return (
    <PortalLayout portalTitle="Admin Governance Console" defaultDark>
      <div className="space-y-6">
        <div className="flex flex-wrap items-end justify-between gap-4 border-b border-border pb-4">
          <div>
            <h1 className="font-serif text-3xl font-medium text-ink">System Administration &amp; Audit</h1>
            <p className="text-xs text-ink-muted">Users, Spatie RBAC permissions, taxes &amp; FX, outlets, masked integrations, and audit logs.</p>
          </div>
          <div className="flex flex-wrap gap-2">
            {[
              ['users', 'Users & RBAC'],
              ['rates', 'Taxes, FX & Rates'],
              ['menus', 'Outlets & Menus'],
              ['integrations', 'Integrations & Backups'],
              ['audit', 'Audit Trail'],
            ].map(([id, label]) => (
              <Button key={id} size="sm" variant={adminTab === id ? 'primary' : 'outline'} onClick={() => setAdminTab(id as typeof adminTab)}>
                {label}
              </Button>
            ))}
          </div>
        </div>

        {banner && <StatusBanner tone="success" message={banner} />}

        {isLoading || !data ? (
          <Skeleton className="h-72 w-full" />
        ) : adminTab === 'users' ? (
          <div className="space-y-6">
            <div className="grid gap-6 lg:grid-cols-12">
              <Card className="min-w-0 lg:col-span-8 p-5 space-y-3">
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

            {activeRole && (
              <Card className="p-5 space-y-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                  <h2 className="flex items-center gap-2 font-serif text-xl font-medium text-ink">
                    <Sliders className="h-4 w-4 text-champagne" /> Roles &amp; Permissions Matrix Editor
                  </h2>
                  <div className="flex items-center gap-2 text-xs">
                    <select
                      aria-label="Select role to edit permissions"
                      value={activeRole.id}
                      onChange={(e) => {
                        setSelectedRoleId(Number(e.target.value));
                        setRolePermsDraft(null);
                      }}
                      className="rounded border border-border bg-surface px-2.5 py-1.5"
                    >
                      {data.roles.map((r) => <option key={r.id} value={r.id}>{r.name}</option>)}
                    </select>
                    <Button size="sm" onClick={() => saveRolePerms.mutate({ roleId: activeRole.id, permissions: activeRolePerms })} loading={saveRolePerms.isPending}>
                      Save Role Permissions
                    </Button>
                  </div>
                </div>
                <div className="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4 text-xs">
                  {data.all_permissions.map((perm) => {
                    const checked = activeRolePerms.includes(perm);
                    return (
                      <label key={perm} className="flex items-center gap-2 rounded border border-border bg-surface px-2.5 py-1.5 cursor-pointer">
                        <input
                          type="checkbox"
                          checked={checked}
                          onChange={() => {
                            const next = checked ? activeRolePerms.filter((p) => p !== perm) : [...activeRolePerms, perm];
                            setRolePermsDraft(next);
                          }}
                        />
                        <span className="font-mono text-[11px] truncate">{perm}</span>
                      </label>
                    );
                  })}
                </div>
              </Card>
            )}
          </div>
        ) : adminTab === 'rates' ? (
          <div className="space-y-6">
            <Card className="p-5 space-y-4">
              <h2 className="flex items-center gap-2 font-serif text-xl font-medium text-ink">
                <Percent className="h-4 w-4 text-champagne" /> Taxes, Service Charge &amp; Display FX Rates
              </h2>
              <div className="grid gap-4 sm:grid-cols-4 text-xs">
                <div>
                  <label className="block text-ink-muted">VAT Rate (%)</label>
                  <input type="number" step="0.1" value={taxRate} onChange={(e) => setTaxRate(e.target.value)} className="mt-1 w-full rounded border border-border bg-surface px-2.5 py-2 font-mono" />
                </div>
                <div>
                  <label className="block text-ink-muted">Service Charge (%)</label>
                  <input type="number" step="0.1" value={svcCharge} onChange={(e) => setSvcCharge(e.target.value)} className="mt-1 w-full rounded border border-border bg-surface px-2.5 py-2 font-mono" />
                </div>
                <div>
                  <label className="block text-ink-muted">1 USD = NGN</label>
                  <input type="number" value={fxUsd} onChange={(e) => setFxUsd(e.target.value)} className="mt-1 w-full rounded border border-border bg-surface px-2.5 py-2 font-mono" />
                </div>
                <div>
                  <label className="block text-ink-muted">1 EUR = NGN</label>
                  <input type="number" value={fxEur} onChange={(e) => setFxEur(e.target.value)} className="mt-1 w-full rounded border border-border bg-surface px-2.5 py-2 font-mono" />
                </div>
              </div>
              <div className="flex flex-wrap gap-2">
                <Button size="sm" onClick={() => saveSetting.mutate({ key: 'hotel.tax_rate', value: { value: Number(taxRate) } })}>Save VAT %</Button>
                <Button size="sm" variant="outline" onClick={() => saveSetting.mutate({ key: 'hotel.service_charge_rate', value: { value: Number(svcCharge) } })}>Save Service Charge %</Button>
                <Button size="sm" variant="secondary" onClick={() => saveSetting.mutate({ key: 'hotel.fx_rates', value: { NGN: 1, USD: Number(fxUsd), EUR: Number(fxEur), GBP: 2010 } })}>Update Display FX Rates</Button>
              </div>
            </Card>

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

              <Card className="p-5 space-y-4">
                <h2 className="font-serif text-xl font-medium text-ink">Rate Plans &amp; Promo Rules</h2>
                <form
                  onSubmit={(e) => {
                    e.preventDefault();
                    createRatePlan.mutate();
                  }}
                  className="grid gap-2 sm:grid-cols-4 text-xs"
                >
                  <input required value={rpCode} onChange={(e) => setRpCode(e.target.value)} placeholder="Code" className="rounded border border-border bg-surface px-2.5 py-1.5 font-mono" />
                  <input required value={rpName} onChange={(e) => setRpName(e.target.value)} placeholder="Plan Name" className="sm:col-span-2 rounded border border-border bg-surface px-2.5 py-1.5" />
                  <Button type="submit" size="sm" loading={createRatePlan.isPending}><Plus className="h-3.5 w-3.5" /> Add</Button>
                  <input type="number" min={0} max={75} value={rpDisc} onChange={(e) => setRpDisc(e.target.value)} placeholder="Discount %" className="rounded border border-border bg-surface px-2.5 py-1.5 font-mono" />
                </form>
                <div className="divide-y divide-border text-xs">
                  {data.rate_plans.map((rp) => (
                    <div key={rp.uuid} className="flex items-center justify-between py-2.5">
                      <div>
                        <div className="font-semibold text-ink">{rp.name} ({rp.code})</div>
                        <div className="text-ink-muted">Discount: {rp.discount_percent}% · Min nights: {rp.min_nights}</div>
                      </div>
                      <Button size="sm" variant={rp.is_active ? 'secondary' : 'outline'} onClick={() => toggleRatePlan.mutate({ uuid: rp.uuid, is_active: !rp.is_active })}>
                        {rp.is_active ? 'Active' : 'Disabled'}
                      </Button>
                    </div>
                  ))}
                </div>
              </Card>
            </div>
          </div>
        ) : adminTab === 'menus' ? (
          <Card className="p-5 space-y-4">
            <h2 className="flex items-center gap-2 font-serif text-2xl font-medium text-ink">
              <UtensilsCrossed className="h-5 w-5 text-champagne" /> Outlets &amp; Culinary Menus
            </h2>
            <form
              onSubmit={(e) => {
                e.preventDefault();
                createMenuItem.mutate();
              }}
              className="grid gap-2 sm:grid-cols-5 rounded border border-border bg-surface-subtle p-3 text-xs"
            >
              <select value={menuOutletId} onChange={(e) => setMenuOutletId(Number(e.target.value))} className="rounded border border-border bg-surface px-2.5 py-1.5">
                {data.outlets.map((o) => <option key={o.id} value={o.id}>{o.name}</option>)}
              </select>
              <input required value={menuName} onChange={(e) => setMenuName(e.target.value)} placeholder="Dish / Treatment name" className="rounded border border-border bg-surface px-2.5 py-1.5" />
              <input required value={menuCat} onChange={(e) => setMenuCat(e.target.value)} placeholder="Category" className="rounded border border-border bg-surface px-2.5 py-1.5" />
              <input required type="number" min={100} value={menuPrice} onChange={(e) => setMenuPrice(e.target.value)} placeholder="Price NGN" className="rounded border border-border bg-surface px-2.5 py-1.5 font-mono" />
              <Button type="submit" size="sm" loading={createMenuItem.isPending}>Add Menu Item</Button>
            </form>
            <div className="space-y-4">
              {data.outlets.map((outlet) => (
                <div key={outlet.id} className="space-y-2 border-t border-border pt-3">
                  <div className="font-serif text-lg font-medium text-ink">{outlet.name}</div>
                  <div className="grid gap-2 sm:grid-cols-2 text-xs">
                    {outlet.menu_items.map((item) => (
                      <div key={item.uuid} className="flex items-center justify-between rounded border border-border bg-surface p-2.5">
                        <div>
                          <div className="font-semibold text-ink">{item.name}</div>
                          <div className="text-ink-muted font-mono">{item.category} · {formatMoney(item.price, currency)}</div>
                        </div>
                        <Button size="sm" variant={item.is_available ? 'secondary' : 'outline'} onClick={() => updateMenuItem.mutate({ uuid: item.uuid, is_available: !item.is_available })}>
                          {item.is_available ? 'Listed' : 'Unavailable'}
                        </Button>
                      </div>
                    ))}
                  </div>
                </div>
              ))}
            </div>
          </Card>
        ) : adminTab === 'integrations' ? (
          <div className="grid gap-6 lg:grid-cols-2">
            <Card className="p-5 space-y-4">
              <h2 className="flex items-center gap-2 font-serif text-xl font-medium text-ink">
                <KeyRound className="h-4 w-4 text-champagne" /> Masked Integration Credentials &amp; Drivers
              </h2>
              <div className="space-y-2 text-xs rounded border border-border bg-surface-subtle p-3">
                <div className="flex justify-between"><span>Monnify API Key</span><span className="font-mono">{data.masked_integrations.monnify_api_key_masked}</span></div>
                <div className="flex justify-between"><span>Paystack Key</span><span className="font-mono">{data.masked_integrations.paystack_key_masked}</span></div>
                <div className="flex justify-between"><span>Flutterwave Key</span><span className="font-mono">{data.masked_integrations.flutterwave_key_masked}</span></div>
                <div className="flex justify-between"><span>Termii Nigerian SMS Key</span><span className="font-mono">{data.masked_integrations.termii_api_key_masked}</span></div>
                <div className="flex justify-between"><span>Active Gateway / SMS</span><span className="font-mono">{data.masked_integrations.default_gateway} / {data.masked_integrations.sms_driver}</span></div>
              </div>
              <form
                onSubmit={(e) => {
                  e.preventDefault();
                  saveIntegrations.mutate();
                }}
                className="space-y-3 text-xs"
              >
                <div className="grid gap-2 sm:grid-cols-2">
                  <select value={intGateway} onChange={(e) => setIntGateway(e.target.value as typeof intGateway)} className="rounded border border-border bg-surface px-2.5 py-2">
                    <option value="monnify">Default Gateway: Monnify</option>
                    <option value="paystack">Default Gateway: Paystack</option>
                    <option value="flutterwave">Default Gateway: Flutterwave</option>
                  </select>
                  <select value={intSms} onChange={(e) => setIntSms(e.target.value as typeof intSms)} className="rounded border border-border bg-surface px-2.5 py-2">
                    <option value="log">SMS Driver: Local Log</option>
                    <option value="termii">SMS Driver: Termii Nigeria</option>
                  </select>
                </div>
                <input value={intTermiiSender} onChange={(e) => setIntTermiiSender(e.target.value)} placeholder="Termii Sender ID" className="w-full rounded border border-border bg-surface px-2.5 py-2" />
                <input value={intNewPublicKey} onChange={(e) => setIntNewPublicKey(e.target.value)} placeholder="Rotate Paystack public key (optional)" className="w-full rounded border border-border bg-surface px-2.5 py-2 font-mono" />
                <Button type="submit" size="sm" loading={saveIntegrations.isPending}>Save Integration Settings</Button>
              </form>
            </Card>

            <Card className="p-5 space-y-4">
              <div className="flex items-center justify-between">
                <h2 className="font-serif text-xl font-medium text-ink">OTA Sync &amp; Backups</h2>
                <div className="flex gap-2">
                  <Button size="sm" variant="outline" onClick={() => syncChannels.mutate()} loading={syncChannels.isPending}>
                    <RefreshCw className="h-3.5 w-3.5" /> Sync OTA
                  </Button>
                  <Button size="sm" onClick={() => triggerBackup.mutate()} loading={triggerBackup.isPending}>
                    <Database className="h-3.5 w-3.5" /> Snapshot
                  </Button>
                </div>
              </div>
              <div className="space-y-2 text-xs">
                {data.backups.map((b) => (
                  <div key={b.name} className="rounded bg-surface-subtle px-3 py-2 flex justify-between">
                    <span className="font-mono truncate">{b.name}</span>
                    <span className="text-ink-muted">{b.size_bytes} B</span>
                  </div>
                ))}
              </div>

              <div className="border-t border-border pt-3 space-y-2 text-xs">
                <h3 className="flex items-center gap-1.5 font-semibold text-ink">
                  <Globe className="h-4 w-4 text-champagne" aria-hidden="true" /> Open API &amp; 24/7 Hospitality SLA
                </h3>
                <div className="rounded border border-border bg-surface-subtle p-2.5 font-mono text-[11px] space-y-1 text-ink-secondary">
                  <div>REST Base: /api/v1 &middot; OpenAPI Specs: /docs/api</div>
                  <div>Webhooks: /api/v1/webhooks/payments/{'{monnify|paystack|flutterwave}'}</div>
                  <div>Support SLA: 99.98% Uptime · P1 &lt;15m Response · v2.4.0-pms</div>
                </div>
              </div>
            </Card>

            <Card className="lg:col-span-2 p-5 space-y-4">
              <h2 className="flex items-center gap-2 font-serif text-xl font-medium text-ink">
                <Building2 className="h-4 w-4 text-champagne" aria-hidden="true" />
                <span>Multi-Property Portfolio &amp; Franchise Registry</span>
              </h2>
              <form
                onSubmit={(e) => {
                  e.preventDefault();
                  createProperty.mutate();
                }}
                className="grid gap-2 sm:grid-cols-5 text-xs"
              >
                <input required value={propCode} onChange={(e) => setPropCode(e.target.value)} placeholder="Code (e.g. AUR-ACC-04)" className="rounded border border-border bg-surface px-2.5 py-1.5 font-mono uppercase" />
                <input required value={propName} onChange={(e) => setPropName(e.target.value)} placeholder="Property Name" className="sm:col-span-2 rounded border border-border bg-surface px-2.5 py-1.5" />
                <input required value={propCity} onChange={(e) => setPropCity(e.target.value)} placeholder="City" className="rounded border border-border bg-surface px-2.5 py-1.5" />
                <div className="flex gap-1.5">
                  <input type="number" min={1} value={propRooms} onChange={(e) => setPropRooms(e.target.value)} className="w-16 rounded border border-border bg-surface px-2 py-1.5 font-mono" />
                  <Button type="submit" size="sm" loading={createProperty.isPending} className="flex-1">Add Property</Button>
                </div>
              </form>
              <div className="grid gap-2 sm:grid-cols-3 text-xs">
                {(data.properties ?? []).map((p) => (
                  <div key={p.uuid} className="rounded border border-border bg-surface p-3 flex items-center justify-between gap-2">
                    <div>
                      <div className="font-semibold text-ink"><span className="font-mono text-champagne mr-1.5">{p.code}</span>{p.name}</div>
                      <div className="text-ink-muted">{p.city} &middot; {p.rooms_count} suites</div>
                    </div>
                    <Badge tone={p.status === 'active' ? 'success' : 'champagne'}>{p.status}</Badge>
                  </div>
                ))}
              </div>
            </Card>
          </div>
        ) : (
          <Card className="p-5 space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-3">
              <h2 className="font-serif text-2xl font-medium text-ink">Immutable Audit Trail (Filtered)</h2>
              <div className="flex flex-wrap gap-2 text-xs">
                <select value={auditAction} onChange={(e) => setAuditAction(e.target.value)} className="rounded border border-border bg-surface px-2.5 py-1.5">
                  <option value="">All Actions</option>
                  <option value="create">create</option>
                  <option value="update">update</option>
                  <option value="override">override</option>
                  <option value="discount">discount</option>
                  <option value="void">void</option>
                  <option value="refund">refund</option>
                  <option value="reprint">reprint</option>
                  <option value="webhook_rejected">webhook_rejected</option>
                </select>
                <select value={auditUserId} onChange={(e) => setAuditUserId(e.target.value)} className="rounded border border-border bg-surface px-2.5 py-1.5">
                  <option value="">All Actors</option>
                  {data.users.map((u) => <option key={u.id} value={u.id}>{u.name}</option>)}
                </select>
                <input type="date" value={auditFrom} onChange={(e) => setAuditFrom(e.target.value)} className="rounded border border-border bg-surface px-2.5 py-1.5" />
              </div>
            </div>
            <div className="table-wrapper">
              <table className="data-table text-xs">
                <caption className="visually-hidden">Filtered immutable audit log</caption>
                <thead>
                  <tr className="text-left text-ink-muted">
                    <th scope="col" className="p-2">Timestamp</th>
                    <th scope="col" className="p-2">Actor</th>
                    <th scope="col" className="p-2">Action</th>
                    <th scope="col" className="p-2">Model / Reason</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-border">
                  {(filteredLogs ?? data.audit_logs).map((log) => (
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
        )}
      </div>
    </PortalLayout>
  );
}
