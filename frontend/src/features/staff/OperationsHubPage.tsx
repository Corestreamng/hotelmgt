import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Package, Sparkles, Users } from 'lucide-react';
import { apiRequest } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { formatMoney } from '@/lib/i18n';
import { PortalLayout } from '@/layouts/PortalLayout';
import { Badge, Button, Card, StatusBanner } from '@/components/ui/Primitives';

interface InventoryDto {
  items: Array<{ uuid: string; sku: string; name: string; category: string; department: string; unit: string; current_stock: string; reorder_level: string; unit_cost: string; supplier_name: string }>;
  purchase_orders: Array<{ uuid: string; po_number: string; supplier_name: string; department: string; status: string; total_amount: string }>;
}

interface ServiceDto {
  uuid: string;
  reference: string;
  service_name: string;
  category: string;
  therapist_or_resource: string;
  scheduled_date: string;
  start_time: string;
  end_time: string;
  status: string;
  price: string;
}

interface ShiftDto {
  uuid: string;
  department: string;
  shift_date: string;
  start_time: string;
  end_time: string;
  status: string;
  handover_notes: string;
  performance_score: number;
  user?: { name: string };
}

export function OperationsHubPage() {
  const { currency, hasPermission } = useAuth();
  const qc = useQueryClient();
  const [banner, setBanner] = useState<string | null>(null);

  const { data: inventory } = useQuery({
    queryKey: ['ops-inventory'],
    queryFn: () => apiRequest<InventoryDto>('/operations/inventory'),
    enabled: hasPermission('inventory.view'),
  });

  const { data: services = [] } = useQuery({
    queryKey: ['ops-services'],
    queryFn: () => apiRequest<ServiceDto[]>('/operations/services'),
    enabled: hasPermission('spa_events.view'),
  });

  const { data: shifts = [] } = useQuery({
    queryKey: ['ops-shifts'],
    queryFn: () => apiRequest<ShiftDto[]>('/operations/shifts'),
    enabled: hasPermission('staff.view'),
  });

  const receivePo = useMutation({
    mutationFn: (uuid: string) => apiRequest(`/operations/purchase-orders/${uuid}/receive`, { method: 'POST' }),
    onSuccess: () => {
      setBanner('Purchase order received and stock levels replenished.');
      qc.invalidateQueries({ queryKey: ['ops-inventory'] });
    },
  });

  return (
    <PortalLayout portalTitle="Spa, Procurement & Roster" defaultDark>
      <div className="space-y-6">
        <div className="border-b border-border pb-4">
          <h1 className="font-serif text-3xl font-medium text-ink">Spa, Events, Inventory &amp; Staff Shifts</h1>
        </div>

        {banner && <StatusBanner tone="success" message={banner} />}

        <div className="grid gap-6 lg:grid-cols-2">
          <Card className="p-5 space-y-3">
            <h2 className="flex items-center gap-2 font-serif text-2xl font-medium text-ink">
              <Sparkles className="h-5 w-5 text-champagne" aria-hidden="true" />
              <span>Spa, Boardroom &amp; Event Slots</span>
            </h2>
            <div className="divide-y divide-border text-xs">
              {services.map((s) => (
                <div key={s.uuid} className="py-2.5 flex items-center justify-between gap-2">
                  <div>
                    <div className="font-semibold text-ink">{s.service_name}</div>
                    <div className="text-ink-muted">{s.scheduled_date.slice(0, 10)} {s.start_time}–{s.end_time} &middot; {s.therapist_or_resource}</div>
                  </div>
                  <div className="text-right">
                    <div className="font-mono tabular-nums">{formatMoney(s.price, currency)}</div>
                    <Badge tone="champagne">{s.category}</Badge>
                  </div>
                </div>
              ))}
            </div>
          </Card>

          <Card className="p-5 space-y-3">
            <h2 className="flex items-center gap-2 font-serif text-2xl font-medium text-ink">
              <Users className="h-5 w-5 text-champagne" aria-hidden="true" />
              <span>Today&apos;s Staff Roster &amp; Handover</span>
            </h2>
            <div className="divide-y divide-border text-xs">
              {shifts.map((sh) => (
                <div key={sh.uuid} className="py-2.5 space-y-1">
                  <div className="flex items-center justify-between">
                    <span className="font-semibold text-ink">{sh.user?.name} ({sh.department})</span>
                    <Badge tone="success">{sh.status} · {sh.performance_score}%</Badge>
                  </div>
                  <div className="text-ink-muted">{sh.start_time}–{sh.end_time} &middot; {sh.handover_notes}</div>
                </div>
              ))}
            </div>
          </Card>
        </div>

        {inventory && (
          <Card className="p-5 space-y-4">
            <h2 className="flex items-center gap-2 font-serif text-2xl font-medium text-ink">
              <Package className="h-5 w-5 text-champagne" aria-hidden="true" />
              <span>Inventory &amp; Purchase Orders</span>
            </h2>
            <div className="table-wrapper">
              <table className="data-table text-xs">
                <caption className="visually-hidden">Inventory stock levels</caption>
                <thead>
                  <tr className="text-left text-ink-muted">
                    <th scope="col" className="p-2">SKU</th>
                    <th scope="col" className="p-2">Item</th>
                    <th scope="col" className="p-2">Department</th>
                    <th scope="col" className="p-2 text-right">Stock</th>
                    <th scope="col" className="p-2 text-right">Reorder At</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-border">
                  {inventory.items.map((it) => {
                    const low = Number(it.current_stock) <= Number(it.reorder_level);
                    return (
                      <tr key={it.uuid}>
                        <td className="p-2 font-mono">{it.sku}</td>
                        <td className="p-2 font-medium text-ink">{it.name}</td>
                        <td className="p-2 text-ink-muted">{it.department}</td>
                        <td className="p-2 text-right font-mono tabular-nums">
                          <span className={low ? 'text-status-danger font-bold' : ''}>{it.current_stock} {it.unit}</span>
                        </td>
                        <td className="p-2 text-right font-mono tabular-nums">{it.reorder_level}</td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>

            <div className="border-t border-border pt-3 space-y-2">
              <div className="text-xs font-semibold uppercase tracking-label text-ink-muted">Purchase Orders</div>
              {inventory.purchase_orders.map((po) => (
                <div key={po.uuid} className="flex items-center justify-between rounded bg-surface-subtle px-3 py-2 text-xs">
                  <span>
                    <strong className="font-mono">{po.po_number}</strong> &middot; {po.supplier_name} ({formatMoney(po.total_amount, currency)})
                  </span>
                  <div className="flex items-center gap-2">
                    <Badge tone={po.status === 'received' ? 'success' : 'warning'}>{po.status}</Badge>
                    {po.status !== 'received' && hasPermission('inventory.approve_po') && (
                      <Button size="sm" onClick={() => receivePo.mutate(po.uuid)}>Receive Stock</Button>
                    )}
                  </div>
                </div>
              ))}
            </div>
          </Card>
        )}
      </div>
    </PortalLayout>
  );
}
