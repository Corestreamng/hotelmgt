import { useEffect, useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Building2, CheckCircle2, Download, FileSpreadsheet, Landmark, Leaf, MoonStar, Scale, SlidersHorizontal, TrendingUp } from 'lucide-react';
import { apiDownload, apiRequest } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { formatMoney } from '@/lib/i18n';
import { PortalLayout } from '@/layouts/PortalLayout';
import { Badge, Button, Card, Skeleton, StatTile, StatusBanner } from '@/components/ui/Primitives';

interface ManagementDto {
  kpis: {
    occupancy_rate: number;
    in_house_occupancy_rate?: number;
    occupied_rooms: number;
    total_rooms: number;
    sold_room_nights?: number;
    adr: number;
    revpar: number;
    trevpar?: number;
    room_revenue: number;
    fnb_revenue: number;
    spa_revenue: number;
    total_revenue: number;
    cancellations_count: number;
    guest_satisfaction: number;
    outstanding_balance_total: number;
    active_group_blocks?: number;
    open_concierge_dispatches?: number;
    open_lost_and_found?: number;
    assets_attention_required?: number;
  };
  forecast_14_days?: Array<{
    date: string;
    label: string;
    booked_rooms: number;
    available_rooms: number;
    occupancy_pct: number;
    projected_room_revenue: number;
  }>;
  night_audit_preview?: {
    audit_date: string;
    already_closed: boolean;
    expected_gateway: number;
    expected_pos: number;
    expected_transfer: number;
    recorded_total: number;
  };
  payments_by_method: Array<{ method: string; count: number; total: string }>;
  payments_by_cashier: Array<{ cashier: string; count: number; total: number }>;
  revenue_by_outlet: Array<{ source_type: string; total: string }>;
  outstanding_debtors: Array<{ uuid: string; folio_number: string; balance: string; guest?: { first_name: string; last_name: string; email: string } }>;
  voids_and_refunds: {
    approvals: Array<{ uuid: string; action: string; reason: string; created_at: string; user?: { name: string } }>;
  };
  staff_performance: Array<{ staff: string; department: string; shifts: number; avg_score: number }>;
  reviews?: Array<{
    uuid: string;
    overall_rating: number;
    comment: string | null;
    staff_response: string | null;
    is_published: boolean;
    guest?: { first_name: string; last_name: string; vip_tier: string };
    booking?: { reference: string };
  }>;
  night_audits: Array<{
    uuid: string;
    audit_date: string;
    occupancy_rate: string;
    adr: string;
    revpar: string;
    recorded_payments_total: string;
    variance_amount: string;
    status: string;
  }>;
  competitor_rates?: Array<{
    uuid: string;
    competitor_name: string;
    room_category_label: string;
    observed_date: string;
    our_rate: string;
    competitor_rate: string;
    source: string;
  }>;
  budgets_vs_actuals?: Array<{
    uuid: string;
    department: string;
    source_type_group: string;
    period_month: string;
    budgeted_revenue: number;
    actual_revenue: number;
    budgeted_expense: number;
    attainment_pct: number;
    net_gop: number;
  }>;
  properties?: Array<{ uuid: string; code: string; name: string; city: string; rooms_count: number; status: string; is_flagship: boolean }>;
  sustainability?: { solar_5d_kwh: number; grid_5d_kwh: number; carbon_5d_kg: number };
}

interface TransferDto {
  data: Array<{
    uuid: string;
    payment_reference: string;
    amount: string;
    status: string;
    gateway: string;
    virtual_account_number: string | null;
    virtual_account_bank: string | null;
    folio?: { folio_number: string; booking?: { reference: string; guest?: { first_name: string; last_name: string } } };
  }>;
}

export function ManagementDashboardPage() {
  const { currency, hasPermission } = useAuth();
  const qc = useQueryClient();
  const [banner, setBanner] = useState<string | null>(null);
  const [auditDate, setAuditDate] = useState(new Date().toISOString().slice(0, 10));
  const [gwSettled, setGwSettled] = useState('0');
  const [posSettled, setPosSettled] = useState('0');
  const [txSettled, setTxSettled] = useState('0');
  const [manualReasons, setManualReasons] = useState<Record<string, string>>({});
  const [reportType, setReportType] = useState<'all' | 'occupancy' | 'outlets' | 'methods' | 'cashiers' | 'refunds_voids' | 'outstanding'>('all');
  const [reviewReplies, setReviewReplies] = useState<Record<string, string>>({});

  // Competitor rate shopping
  const [compName, setCompName] = useState('');
  const [compCat, setCompCat] = useState('Deluxe King');
  const [compOurRate, setCompOurRate] = useState('220000');
  const [compTheirRate, setCompTheirRate] = useState('205000');

  // Budget update
  const [bdgGroup, setBdgGroup] = useState<'room' | 'fnb' | 'spa'>('room');
  const [bdgDept, setBdgDept] = useState('Rooms Division');
  const [bdgRev, setBdgRev] = useState('28000000');
  const [bdgExp, setBdgExp] = useState('7400000');

  // Custom Report Builder
  const [crFrom, setCrFrom] = useState(new Date(Date.now() - 30 * 86400000).toISOString().slice(0, 10));
  const [crTo, setCrTo] = useState(new Date().toISOString().slice(0, 10));
  const [crSources, setCrSources] = useState('room_charge,restaurant,spa');
  const [crPreview, setCrPreview] = useState<{ count: number; total_sum: number; rows: Array<{ posted_at: string; folio_number: string; guest: string; department: string; description: string; total: number }> } | null>(null);
  const [erpSystem, setErpSystem] = useState<'xero' | 'quickbooks' | 'sap'>('xero');

  const { data, isLoading } = useQuery({
    queryKey: ['management-dashboard', auditDate],
    queryFn: () => apiRequest<ManagementDto>('/management/dashboard', { query: { audit_date: auditDate } }),
  });

  useEffect(() => {
    if (data?.night_audit_preview) {
      setGwSettled(String(data.night_audit_preview.expected_gateway));
      setPosSettled(String(data.night_audit_preview.expected_pos));
      setTxSettled(String(data.night_audit_preview.expected_transfer));
    }
  }, [data?.night_audit_preview]);

  const { data: transfers } = useQuery({
    queryKey: ['pending-transfers'],
    queryFn: () => apiRequest<TransferDto>('/billing/transfers'),
    enabled: hasPermission('payments.verify_transfer'),
  });

  const verifyTransfer = useMutation({
    mutationFn: ({ uuid, useGateway, reason }: { uuid: string; useGateway: boolean; reason?: string }) =>
      apiRequest(`/billing/payments/${uuid}/verify-transfer`, {
        method: 'POST',
        body: JSON.stringify({ use_gateway_check: useGateway, ...(reason ? { reason } : {}) }),
      }),
    onSuccess: () => {
      setBanner('Bank transfer verified, folio updated, and sequential PDF receipt issued.');
      qc.invalidateQueries({ queryKey: ['pending-transfers'] });
      qc.invalidateQueries({ queryKey: ['management-dashboard'] });
    },
  });

  const runNightAudit = useMutation({
    mutationFn: () =>
      apiRequest('/management/night-audits', {
        method: 'POST',
        body: JSON.stringify({
          audit_date: auditDate,
          gateway_settled_total: Number(gwSettled),
          pos_settled_total: Number(posSettled),
          transfer_settled_total: Number(txSettled),
        }),
      }),
    onSuccess: () => {
      setBanner('Night audit close recorded and reconciled.');
      qc.invalidateQueries({ queryKey: ['management-dashboard'] });
    },
  });

  const moderateReview = useMutation({
    mutationFn: ({ uuid, is_published, staff_response }: { uuid: string; is_published?: boolean; staff_response?: string }) =>
      apiRequest(`/management/reviews/${uuid}`, {
        method: 'PATCH',
        body: JSON.stringify({ ...(is_published !== undefined ? { is_published } : {}), ...(staff_response !== undefined ? { staff_response } : {}) }),
      }),
    onSuccess: () => {
      setBanner('Review moderation status updated.');
      qc.invalidateQueries({ queryKey: ['management-dashboard'] });
    },
  });

  const logCompetitorMut = useMutation({
    mutationFn: () =>
      apiRequest('/management/competitor-rates', {
        method: 'POST',
        body: JSON.stringify({
          competitor_name: compName,
          room_category_label: compCat,
          our_rate: Number(compOurRate),
          competitor_rate: Number(compTheirRate),
        }),
      }),
    onSuccess: () => {
      setCompName('');
      setBanner('Competitor rate benchmark logged.');
      qc.invalidateQueries({ queryKey: ['management-dashboard'] });
    },
  });

  const saveBudgetMut = useMutation({
    mutationFn: () =>
      apiRequest('/management/budgets', {
        method: 'POST',
        body: JSON.stringify({
          source_type_group: bdgGroup,
          department: bdgDept,
          budgeted_revenue: Number(bdgRev),
          budgeted_expense: Number(bdgExp),
        }),
      }),
    onSuccess: () => {
      setBanner('Departmental budget updated.');
      qc.invalidateQueries({ queryKey: ['management-dashboard'] });
    },
  });

  const runCustomReportMut = useMutation({
    mutationFn: () =>
      apiRequest<{ count: number; total_sum: number; rows: Array<{ posted_at: string; folio_number: string; guest: string; department: string; description: string; total: number }> }>(
        '/management/custom-report',
        { query: { from: crFrom, to: crTo, sources: crSources, format: 'json' } }
      ),
    onSuccess: (res) => setCrPreview(res),
  });

  return (
    <PortalLayout portalTitle="Management & Finance" defaultDark>
      <div className="space-y-6">
        <div className="flex flex-wrap items-end justify-between gap-4 border-b border-border pb-4">
          <div>
            <h1 className="font-serif text-3xl font-medium text-ink">Executive Performance &amp; Audit</h1>
            <p className="text-xs text-ink-muted">Occupancy, ADR, RevPAR, cashless settlement reconciliation, and night audit.</p>
          </div>
          {hasPermission('reports.export') && (
            <div className="flex flex-wrap items-center gap-2">
              <select
                aria-label="Select management report export scope"
                value={reportType}
                onChange={(e) => setReportType(e.target.value as typeof reportType)}
                className="rounded-control border border-border bg-surface px-2.5 py-1.5 text-xs"
              >
                <option value="all">Full Executive Pack (All 8 Reports)</option>
                <option value="occupancy">Occupancy, ADR &amp; RevPAR</option>
                <option value="outlets">Revenue by Outlet</option>
                <option value="methods">Payments by Method</option>
                <option value="cashiers">Cashier Summary</option>
                <option value="refunds_voids">Refunds &amp; Voids</option>
                <option value="outstanding">Outstanding Balances</option>
              </select>
              <Button size="sm" variant="outline" onClick={() => apiDownload(`/management/exports/excel?report_type=${reportType}`, `aurelia-${reportType}-report.xlsx`)}>
                <FileSpreadsheet className="h-4 w-4" aria-hidden="true" />
                <span>Export Excel (.xlsx)</span>
              </Button>
              <Button size="sm" variant="secondary" onClick={() => apiDownload(`/management/exports/pdf?report_type=${reportType}`, `aurelia-${reportType}-report.pdf`)}>
                <Download className="h-4 w-4" aria-hidden="true" />
                <span>Export PDF</span>
              </Button>
            </div>
          )}
        </div>

        {banner && <StatusBanner tone="success" message={banner} />}

        {isLoading || !data ? (
          <Skeleton className="h-72 w-full" />
        ) : (
          <>
            <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6">
              <StatTile
                label="In-House Tonight"
                value={`${data.kpis.in_house_occupancy_rate ?? data.kpis.occupancy_rate}%`}
                hint={`${data.kpis.occupied_rooms}/${data.kpis.total_rooms} suites · ${data.kpis.occupancy_rate}% 30d occ`}
                accent
              />
              <StatTile label="ADR" value={formatMoney(data.kpis.adr, currency)} hint={`${data.kpis.sold_room_nights ?? 0} sold nights`} />
              <StatTile label="RevPAR" value={formatMoney(data.kpis.revpar, currency)} />
              <StatTile label="TRevPAR" value={formatMoney(data.kpis.trevpar ?? data.kpis.revpar, currency)} hint="Rooms + F&B + Spa" />
              <StatTile label="30-Day Revenue" value={formatMoney(data.kpis.total_revenue, currency)} />
              <StatTile label="Satisfaction" value={`${data.kpis.guest_satisfaction} / 5`} hint={`${data.kpis.cancellations_count} cancellations`} />
            </div>

            {/* Operational Executive Pulse */}
            <div className="flex flex-wrap gap-2 text-xs">
              <Badge tone="champagne">Group Blocks Active: {data.kpis.active_group_blocks ?? 0}</Badge>
              <Badge tone="info">Open Chauffeur / Bell Dispatches: {data.kpis.open_concierge_dispatches ?? 0}</Badge>
              <Badge tone="neutral">Lost &amp; Found Vault Open: {data.kpis.open_lost_and_found ?? 0}</Badge>
              <Badge tone={(data.kpis.assets_attention_required ?? 0) > 0 ? 'warning' : 'success'}>
                Plant Assets Attention: {data.kpis.assets_attention_required ?? 0}
              </Badge>
            </div>

            {/* 14-Day Occupancy Pickup & Projected Room Revenue */}
            {(data.forecast_14_days?.length ?? 0) > 0 && (
              <Card className="p-5 space-y-4">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <h2 className="flex items-center gap-2 font-serif text-2xl font-medium text-ink">
                    <TrendingUp className="h-5 w-5 text-champagne" aria-hidden="true" />
                    <span>14-Day Occupancy Pickup &amp; Projected Room Revenue</span>
                  </h2>
                  <span className="font-mono text-xs text-ink-muted">
                    14-Day Projected Total:{' '}
                    {formatMoney(
                      (data.forecast_14_days ?? []).reduce((acc, d) => acc + d.projected_room_revenue, 0),
                      currency
                    )}
                  </span>
                </div>
                <div className="overflow-x-auto">
                  <svg
                    viewBox="0 0 720 180"
                    className="h-44 w-full min-w-[540px]"
                    role="img"
                    aria-label="14-day occupancy percentage and projected room revenue bar chart"
                  >
                    {(data.forecast_14_days ?? []).map((day, idx) => {
                      const barW = 36;
                      const gap = 14;
                      const x = 16 + idx * (barW + gap);
                      const maxH = 115;
                      const barH = Math.max(6, Math.round((Math.min(100, day.occupancy_pct) / 100) * maxH));
                      const y = 132 - barH;
                      return (
                        <g key={day.date}>
                          <rect x={x} y={17} width={barW} height={maxH} rx={4} fill="rgba(176, 141, 87, 0.12)" />
                          <rect x={x} y={y} width={barW} height={barH} rx={4} fill="#B08D57" />
                          <text x={x + barW / 2} y={Math.max(12, y - 4)} textAnchor="middle" fontSize="9" style={{ fill: 'var(--ink-primary)' }} className="font-mono">
                            {Math.round(day.occupancy_pct)}%
                          </text>
                          <text x={x + barW / 2} y={152} textAnchor="middle" fontSize="9" style={{ fill: 'var(--ink-muted)' }}>
                            {day.label}
                          </text>
                          <text x={x + barW / 2} y={165} textAnchor="middle" fontSize="8" fill="#B08D57" className="font-mono">
                            {day.booked_rooms}rm
                          </text>
                        </g>
                      );
                    })}
                  </svg>
                </div>
              </Card>
            )}

            <div className="grid gap-6 lg:grid-cols-3">
              {/* Payments by Method */}
              <Card className="p-4 space-y-3">
                <h2 className="font-serif text-xl font-medium text-ink">Cashless Payments by Method</h2>
                <div className="divide-y divide-border text-xs">
                  {data.payments_by_method.map((row) => (
                    <div key={row.method} className="flex justify-between py-2">
                      <span className="uppercase tracking-wider text-ink-secondary">{row.method.replace('_', ' ')} ({row.count})</span>
                      <span className="font-mono font-semibold tabular-nums text-ink">{formatMoney(row.total, currency)}</span>
                    </div>
                  ))}
                </div>
              </Card>

              {/* Payments by Cashier */}
              <Card className="p-4 space-y-3">
                <h2 className="font-serif text-xl font-medium text-ink">Settlements by Cashier</h2>
                <div className="divide-y divide-border text-xs">
                  {data.payments_by_cashier.map((row) => (
                    <div key={row.cashier} className="flex justify-between py-2">
                      <span className="text-ink-secondary">{row.cashier} ({row.count})</span>
                      <span className="font-mono font-semibold tabular-nums text-ink">{formatMoney(row.total, currency)}</span>
                    </div>
                  ))}
                </div>
              </Card>

              {/* Revenue by Outlet */}
              <Card className="p-4 space-y-3">
                <h2 className="font-serif text-xl font-medium text-ink">Revenue by Outlet</h2>
                <div className="divide-y divide-border text-xs">
                  {data.revenue_by_outlet.map((row) => (
                    <div key={row.source_type} className="flex justify-between py-2">
                      <span className="uppercase tracking-wider text-ink-secondary">{row.source_type.replace('_', ' ')}</span>
                      <span className="font-mono font-semibold tabular-nums text-ink">{formatMoney(row.total, currency)}</span>
                    </div>
                  ))}
                </div>
              </Card>
            </div>

            {/* Bank Transfer Reconciliation Queue */}
            {transfers && (
              <Card className="p-5 space-y-3">
                <h2 className="flex items-center gap-2 font-serif text-2xl font-medium text-ink">
                  <Landmark className="h-5 w-5 text-champagne" aria-hidden="true" />
                  <span>Bank Transfer Reconciliation Queue</span>
                </h2>
                <div className="space-y-2 text-xs">
                  {transfers.data.map((tx) => (
                    <div key={tx.uuid} className="flex flex-wrap items-center justify-between gap-3 rounded-control border border-border bg-surface p-3">
                      <div>
                        <div className="font-mono font-bold text-ink">
                          {tx.payment_reference} &middot; {formatMoney(tx.amount, currency)}
                        </div>
                        <div className="text-ink-muted">
                          {tx.virtual_account_bank} ({tx.virtual_account_number}) &middot;{' '}
                          {tx.folio?.booking?.guest?.first_name} {tx.folio?.booking?.guest?.last_name} ({tx.folio?.folio_number})
                        </div>
                      </div>
                      {tx.status === 'paid' ? (
                        <Badge tone="success">Verified &amp; Settled</Badge>
                      ) : (
                        <div className="flex flex-wrap items-center gap-2">
                          <Button size="sm" onClick={() => verifyTransfer.mutate({ uuid: tx.uuid, useGateway: true })}>
                            <CheckCircle2 className="h-3.5 w-3.5" /> Verify via Gateway
                          </Button>
                          <input
                            value={manualReasons[tx.uuid] ?? ''}
                            onChange={(e) => setManualReasons((p) => ({ ...p, [tx.uuid]: e.target.value }))}
                            placeholder="Bank-statement ref / reason"
                            className="rounded-control border border-border bg-surface-elevated px-2 py-1.5 text-xs"
                          />
                          <Button
                            size="sm"
                            variant="outline"
                            disabled={!manualReasons[tx.uuid]}
                            onClick={() => verifyTransfer.mutate({ uuid: tx.uuid, useGateway: false, reason: manualReasons[tx.uuid] })}
                          >
                            Manager Approve
                          </Button>
                        </div>
                      )}
                    </div>
                  ))}
                </div>
              </Card>
            )}

            {/* Night Audit & Reconciliation */}
            <div className="grid gap-6 lg:grid-cols-12">
              <Card className="lg:col-span-5 p-5 space-y-3">
                <h2 className="flex items-center gap-2 font-serif text-2xl font-medium text-ink">
                  <MoonStar className="h-5 w-5 text-champagne" aria-hidden="true" />
                  <span>Night Audit Close</span>
                </h2>
                {data.night_audit_preview && (
                  <div className="rounded-control border border-border bg-surface-subtle p-2.5 text-xs flex items-center justify-between">
                    <span className="text-ink-muted">Ledger Recorded ({data.night_audit_preview.audit_date}):</span>
                    <span className="font-mono font-bold text-ink">{formatMoney(data.night_audit_preview.recorded_total, currency)}</span>
                  </div>
                )}
                <form
                  onSubmit={(e) => {
                    e.preventDefault();
                    runNightAudit.mutate();
                  }}
                  className="space-y-3 text-xs"
                >
                  <div>
                    <label htmlFor="na-date" className="block text-ink-muted">Business Date</label>
                    <input id="na-date" type="date" value={auditDate} onChange={(e) => setAuditDate(e.target.value)} className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2" />
                  </div>
                  <div>
                    <label htmlFor="na-gw" className="block text-ink-muted">Gateway Settlement Total (NGN)</label>
                    <input id="na-gw" type="number" value={gwSettled} onChange={(e) => setGwSettled(e.target.value)} className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 font-mono" />
                  </div>
                  <div>
                    <label htmlFor="na-pos" className="block text-ink-muted">POS Terminal Batch Total (NGN)</label>
                    <input id="na-pos" type="number" value={posSettled} onChange={(e) => setPosSettled(e.target.value)} className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 font-mono" />
                  </div>
                  <div>
                    <label htmlFor="na-tx" className="block text-ink-muted">Bank Transfer Statement Total (NGN)</label>
                    <input id="na-tx" type="number" value={txSettled} onChange={(e) => setTxSettled(e.target.value)} className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 font-mono" />
                  </div>
                  <Button type="submit" loading={runNightAudit.isPending} className="w-full">Run End-of-Day Night Audit</Button>
                </form>
              </Card>

              <Card className="min-w-0 lg:col-span-7 p-5 space-y-3">
                <h2 className="font-serif text-2xl font-medium text-ink">Night Audit &amp; Variance Ledger</h2>
                <div className="table-wrapper">
                  <table className="data-table text-xs">
                    <caption className="visually-hidden">Night audit history</caption>
                    <thead>
                      <tr className="text-left text-ink-muted">
                        <th scope="col" className="p-2">Date</th>
                        <th scope="col" className="p-2">Occ %</th>
                        <th scope="col" className="p-2 text-right">Recorded</th>
                        <th scope="col" className="p-2 text-right">Variance</th>
                        <th scope="col" className="p-2">Status</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-border">
                      {data.night_audits.map((na) => (
                        <tr key={na.uuid}>
                          <td className="p-2 font-mono">{na.audit_date.slice(0, 10)}</td>
                          <td className="p-2 font-mono">{na.occupancy_rate}%</td>
                          <td className="p-2 text-right font-mono tabular-nums">{formatMoney(na.recorded_payments_total, currency)}</td>
                          <td className="p-2 text-right font-mono tabular-nums">{formatMoney(na.variance_amount, currency)}</td>
                          <td className="p-2"><Badge tone={na.status === 'balanced' ? 'success' : 'danger'}>{na.status}</Badge></td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </Card>
            </div>

            {/* Debtors & Approvals */}
            <div className="grid gap-6 lg:grid-cols-2">
              <Card className="p-4 space-y-3">
                <h2 className="font-serif text-xl font-medium text-ink">Outstanding Folio Debtors</h2>
                <div className="divide-y divide-border text-xs">
                  {data.outstanding_debtors.map((d) => (
                    <div key={d.uuid} className="flex justify-between py-2">
                      <span>{d.folio_number} &middot; {d.guest?.first_name} {d.guest?.last_name}</span>
                      <span className="font-mono font-semibold text-status-warning tabular-nums">{formatMoney(d.balance, currency)}</span>
                    </div>
                  ))}
                </div>
              </Card>

              <Card className="p-4 space-y-3">
                <h2 className="font-serif text-xl font-medium text-ink">Manager Approvals, Voids &amp; Overrides</h2>
                <div className="divide-y divide-border text-xs">
                  {data.voids_and_refunds.approvals.map((a) => (
                    <div key={a.uuid} className="py-2">
                      <div className="flex justify-between font-semibold">
                        <span className="uppercase">{a.action}</span>
                        <span className="text-ink-muted">{a.user?.name || 'System'}</span>
                      </div>
                      <p className="text-ink-secondary">{a.reason}</p>
                    </div>
                  ))}
                </div>
              </Card>
            </div>

            {/* Guest Review Moderation */}
            {(data.reviews ?? []).length > 0 && (
              <Card className="p-5 space-y-3">
                <h2 className="font-serif text-2xl font-medium text-ink">Guest Survey &amp; Review Moderation</h2>
                <div className="space-y-3 text-xs">
                  {(data.reviews ?? []).map((rv) => (
                    <div key={rv.uuid} className="rounded-control border border-border bg-surface p-3 space-y-2">
                      <div className="flex flex-wrap items-center justify-between gap-2">
                        <div>
                          <span className="font-semibold text-ink">{rv.guest?.first_name} {rv.guest?.last_name}</span>
                          <span className="ml-2 font-mono text-champagne">{rv.overall_rating}/5 ★ · {rv.booking?.reference}</span>
                        </div>
                        <Button size="sm" variant={rv.is_published ? 'secondary' : 'outline'} onClick={() => moderateReview.mutate({ uuid: rv.uuid, is_published: !rv.is_published })}>
                          {rv.is_published ? 'Published (Hide)' : 'Hidden (Publish)'}
                        </Button>
                      </div>
                      {rv.comment && <p className="text-ink-secondary">“{rv.comment}”</p>}
                      <div className="flex gap-2">
                        <input
                          value={reviewReplies[rv.uuid] ?? rv.staff_response ?? ''}
                          onChange={(e) => setReviewReplies((p) => ({ ...p, [rv.uuid]: e.target.value }))}
                          placeholder="Management public response..."
                          className="flex-1 rounded border border-border bg-surface-elevated px-2.5 py-1.5"
                        />
                        <Button size="sm" variant="outline" onClick={() => moderateReview.mutate({ uuid: rv.uuid, staff_response: reviewReplies[rv.uuid] ?? rv.staff_response ?? '' })}>
                          Publish Reply
                        </Button>
                      </div>
                    </div>
                  ))}
                </div>
              </Card>
            )}

            {/* Revenue Management: Competitor Rate Shopping & Budgets vs Actuals (P&L) */}
            <div className="grid gap-6 lg:grid-cols-12">
              <Card className="lg:col-span-6 p-5 space-y-4">
                <h2 className="flex items-center gap-2 font-serif text-xl font-medium text-ink">
                  <Scale className="h-4 w-4 text-champagne" aria-hidden="true" />
                  <span>Competitor Rate Shopping (Ikoyi CompSet)</span>
                </h2>
                <form
                  onSubmit={(e) => {
                    e.preventDefault();
                    logCompetitorMut.mutate();
                  }}
                  className="grid gap-2 sm:grid-cols-4 text-xs"
                >
                  <input required value={compName} onChange={(e) => setCompName(e.target.value)} placeholder="Competitor hotel" className="rounded border border-border bg-surface px-2.5 py-1.5" />
                  <input value={compCat} onChange={(e) => setCompCat(e.target.value)} placeholder="Suite tier" className="rounded border border-border bg-surface px-2.5 py-1.5" />
                  <input type="number" value={compOurRate} onChange={(e) => setCompOurRate(e.target.value)} placeholder="Our BAR" className="rounded border border-border bg-surface px-2 py-1.5 font-mono" />
                  <div className="flex gap-1.5">
                    <input type="number" value={compTheirRate} onChange={(e) => setCompTheirRate(e.target.value)} placeholder="Comp BAR" className="w-24 rounded border border-border bg-surface px-2 py-1.5 font-mono" />
                    <Button type="submit" size="sm" loading={logCompetitorMut.isPending}>Log</Button>
                  </div>
                </form>
                <div className="divide-y divide-border text-xs">
                  {(data.competitor_rates ?? []).map((cr) => {
                    const diff = Number(cr.our_rate) - Number(cr.competitor_rate);
                    return (
                      <div key={cr.uuid} className="py-2 flex items-center justify-between gap-2">
                        <div>
                          <div className="font-semibold text-ink">{cr.competitor_name}</div>
                          <div className="text-ink-muted">{cr.room_category_label} &middot; {cr.source}</div>
                        </div>
                        <div className="text-right font-mono tabular-nums">
                          <div>Us {formatMoney(cr.our_rate, currency)} vs {formatMoney(cr.competitor_rate, currency)}</div>
                          <div className={diff >= 0 ? 'text-champagne' : 'text-status-success'}>
                            {diff >= 0 ? `+${formatMoney(diff, currency)} index` : `${formatMoney(diff, currency)} advantage`}
                          </div>
                        </div>
                      </div>
                    );
                  })}
                </div>
              </Card>

              <Card className="lg:col-span-6 p-5 space-y-4">
                <h2 className="font-serif text-xl font-medium text-ink">Departmental Budgets vs. Actuals &amp; P&amp;L</h2>
                <form
                  onSubmit={(e) => {
                    e.preventDefault();
                    saveBudgetMut.mutate();
                  }}
                  className="grid gap-2 sm:grid-cols-4 text-xs"
                >
                  <select value={bdgGroup} onChange={(e) => { const g = e.target.value as 'room' | 'fnb' | 'spa'; setBdgGroup(g); setBdgDept(g === 'room' ? 'Rooms Division' : g === 'fnb' ? 'Culinary & Veranda Dining' : 'Aurelia Botanical Spa & Events'); }} className="rounded border border-border bg-surface px-2 py-1.5">
                    <option value="room">Rooms Division</option>
                    <option value="fnb">Culinary / F&amp;B</option>
                    <option value="spa">Spa &amp; Events</option>
                  </select>
                  <input type="number" value={bdgRev} onChange={(e) => setBdgRev(e.target.value)} placeholder="Budget Rev" className="rounded border border-border bg-surface px-2 py-1.5 font-mono" />
                  <input type="number" value={bdgExp} onChange={(e) => setBdgExp(e.target.value)} placeholder="Budget Exp" className="rounded border border-border bg-surface px-2 py-1.5 font-mono" />
                  <Button type="submit" size="sm" loading={saveBudgetMut.isPending}>Save Budget</Button>
                </form>
                <div className="space-y-3 text-xs">
                  {(data.budgets_vs_actuals ?? []).map((b) => (
                    <div key={b.uuid} className="rounded-control border border-border bg-surface p-3 space-y-1.5">
                      <div className="flex items-center justify-between font-semibold text-ink">
                        <span>{b.department} ({b.period_month})</span>
                        <span className="font-mono text-champagne">{b.attainment_pct}% of budget</span>
                      </div>
                      <div className="h-1.5 w-full rounded-full bg-surface-subtle overflow-hidden">
                        <div className="h-full bg-champagne" style={{ width: `${Math.min(100, b.attainment_pct)}%` }} />
                      </div>
                      <div className="flex justify-between font-mono text-[11px] text-ink-muted">
                        <span>Actual {formatMoney(b.actual_revenue, currency)} / Target {formatMoney(b.budgeted_revenue, currency)}</span>
                        <span>Est. GOP {formatMoney(b.net_gop, currency)}</span>
                      </div>
                    </div>
                  ))}
                </div>
              </Card>
            </div>

            {/* Custom Report Builder & Accounting Software Journal Exports */}
            <Card className="p-5 space-y-4">
              <div className="flex flex-wrap items-center justify-between gap-3">
                <h2 className="flex items-center gap-2 font-serif text-2xl font-medium text-ink">
                  <SlidersHorizontal className="h-5 w-5 text-champagne" aria-hidden="true" />
                  <span>Custom Report Builder &amp; ERP Accounting Export</span>
                </h2>
                {hasPermission('reports.export') && (
                  <div className="flex items-center gap-2 text-xs">
                    <select aria-label="Accounting ERP system" value={erpSystem} onChange={(e) => setErpSystem(e.target.value as typeof erpSystem)} className="rounded border border-border bg-surface px-2.5 py-1.5">
                      <option value="xero">Xero Accounting GL CSV</option>
                      <option value="quickbooks">QuickBooks Journal CSV</option>
                      <option value="sap">SAP S/4HANA Posting CSV</option>
                    </select>
                    <Button size="sm" variant="outline" onClick={() => apiDownload(`/management/exports/accounting?system=${erpSystem}&from=${crFrom}&to=${crTo}`, `aurelia-gl-${erpSystem}.csv`)}>
                      <Download className="h-3.5 w-3.5" aria-hidden="true" />
                      <span>Export ERP Journal</span>
                    </Button>
                  </div>
                )}
              </div>

              <div className="grid gap-2 sm:grid-cols-6 text-xs">
                <input type="date" value={crFrom} onChange={(e) => setCrFrom(e.target.value)} className="rounded border border-border bg-surface px-2.5 py-1.5" />
                <input type="date" value={crTo} onChange={(e) => setCrTo(e.target.value)} className="rounded border border-border bg-surface px-2.5 py-1.5" />
                <input value={crSources} onChange={(e) => setCrSources(e.target.value)} placeholder="Departments (e.g. room_charge,restaurant,spa)" className="sm:col-span-2 rounded border border-border bg-surface px-2.5 py-1.5 font-mono" />
                <Button size="sm" onClick={() => runCustomReportMut.mutate()} loading={runCustomReportMut.isPending}>Preview Query</Button>
                {hasPermission('reports.export') && (
                  <Button size="sm" variant="secondary" onClick={() => apiDownload(`/management/custom-report?from=${crFrom}&to=${crTo}&sources=${encodeURIComponent(crSources)}&format=xlsx`, 'aurelia-custom-report.xlsx')}>
                    <FileSpreadsheet className="h-3.5 w-3.5" /> Download .xlsx
                  </Button>
                )}
              </div>

              {crPreview && (
                <div className="space-y-2 text-xs">
                  <div className="font-mono text-ink-muted">Matched {crPreview.count} ledger lines · Sum: {formatMoney(crPreview.total_sum, currency)}</div>
                  <div className="max-h-48 overflow-y-auto divide-y divide-border rounded border border-border bg-surface p-2">
                    {crPreview.rows.slice(0, 15).map((r, i) => (
                      <div key={`${r.folio_number}-${i}`} className="py-1.5 flex justify-between gap-2">
                        <span className="truncate">{r.posted_at} · <strong>{r.folio_number}</strong> [{r.department}] {r.description}</span>
                        <span className="font-mono shrink-0">{formatMoney(r.total, currency)}</span>
                      </div>
                    ))}
                  </div>
                </div>
              )}
            </Card>

            {/* Multi-Property Consolidated Strip & 5-Day Solar Offset */}
            <div className="grid gap-6 lg:grid-cols-2">
              {(data.properties ?? []).length > 0 && (
                <Card className="p-4 space-y-2 text-xs">
                  <h2 className="flex items-center gap-2 font-serif text-lg font-medium text-ink">
                    <Building2 className="h-4 w-4 text-champagne" aria-hidden="true" /> Multi-Property Group Portfolio
                  </h2>
                  {data.properties?.map((p) => (
                    <div key={p.uuid} className="flex justify-between py-1 border-b border-border/50 last:border-0">
                      <span><strong className="font-mono text-champagne">{p.code}</strong> {p.name} ({p.city})</span>
                      <Badge tone={p.status === 'active' ? 'success' : 'champagne'}>{p.rooms_count} suites · {p.status}</Badge>
                    </div>
                  ))}
                </Card>
              )}
              {data.sustainability && (
                <Card className="p-4 space-y-2 text-xs">
                  <h2 className="flex items-center gap-2 font-serif text-lg font-medium text-ink">
                    <Leaf className="h-4 w-4 text-status-success" aria-hidden="true" /> 5-Day Energy &amp; Sustainability Summary
                  </h2>
                  <div className="grid grid-cols-3 gap-2 pt-1 font-mono">
                    <div className="rounded bg-surface-subtle p-2.5"><div className="text-ink-muted text-[10px]">SOLAR GEN</div><div className="font-bold text-status-success">{data.sustainability.solar_5d_kwh} kWh</div></div>
                    <div className="rounded bg-surface-subtle p-2.5"><div className="text-ink-muted text-[10px]">GRID DRAW</div><div className="font-bold text-ink">{data.sustainability.grid_5d_kwh} kWh</div></div>
                    <div className="rounded bg-surface-subtle p-2.5"><div className="text-ink-muted text-[10px]">CO2 OFFSET</div><div className="font-bold text-champagne">{data.sustainability.carbon_5d_kg} kg</div></div>
                  </div>
                </Card>
              )}
            </div>
          </>
        )}
      </div>
    </PortalLayout>
  );
}
