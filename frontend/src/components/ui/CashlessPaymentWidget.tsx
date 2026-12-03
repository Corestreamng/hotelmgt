import { useEffect, useState } from 'react';
import { CreditCard, Landmark, Link2, ShieldCheck } from 'lucide-react';
import { apiRequest } from '@/lib/api';
import { formatMoney } from '@/lib/i18n';
import { useAuth } from '@/lib/auth';
import { Button, StatusBanner } from './Primitives';

interface PaymentResult {
  payment: {
    uuid: string;
    payment_reference: string;
    status: string;
    method: string;
    amount: string;
    virtual_account_number?: string;
    virtual_account_bank?: string;
    receipt?: {
      uuid: string;
      receipt_number: string;
    };
  };
  gateway_data?: Record<string, string>;
}

export function CashlessPaymentWidget({
  endpoint,
  amountDue,
  allowPos = false,
  onCompleted,
}: {
  endpoint: string;
  amountDue: number;
  allowPos?: boolean;
  onCompleted: (res: PaymentResult) => void;
}) {
  const { currency } = useAuth();
  const [method, setMethod] = useState<'card_online' | 'bank_transfer' | 'gateway_link' | 'card_pos'>('card_online');
  const [gateway, setGateway] = useState<'monnify' | 'paystack' | 'flutterwave'>('monnify');
  const [amount, setAmount] = useState<string>(String(Math.max(0, amountDue)));
  const [posRef, setPosRef] = useState('');
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [virtualAccount, setVirtualAccount] = useState<{ account_number: string; bank_name: string; reference: string } | null>(null);

  useEffect(() => {
    setAmount(String(Math.max(0, amountDue)));
    setVirtualAccount(null);
    setError(null);
  }, [amountDue, endpoint]);

  const handlePay = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(null);
    setLoading(true);
    try {
      const idempotencyKey = `AURELIA-${Date.now()}-${Math.random().toString(36).slice(2, 8)}`;
      const res = await apiRequest<PaymentResult>(endpoint, {
        method: 'POST',
        body: JSON.stringify({
          method,
          gateway: method === 'card_pos' ? 'pos_terminal' : gateway,
          amount: parseFloat(amount),
          idempotency_key: idempotencyKey,
          complete_immediately: method === 'card_online' || method === 'gateway_link',
          ...(method === 'card_pos' ? { pos_terminal_ref: posRef || `POS-${Date.now()}` } : {}),
        }),
      });

      if (method === 'bank_transfer' && res.gateway_data?.account_number) {
        setVirtualAccount({
          account_number: res.gateway_data.account_number,
          bank_name: res.gateway_data.bank_name,
          reference: res.gateway_data.reference,
        });
      }
      onCompleted(res);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Payment could not be completed.');
    } finally {
      setLoading(false);
    }
  };

  return (
    <form onSubmit={handlePay} className="space-y-4 rounded-card border border-border bg-surface-subtle/40 p-4">
      <div className="flex items-center justify-between">
        <div className="flex items-center gap-2 text-xs font-semibold uppercase tracking-label text-ink">
          <ShieldCheck className="h-4 w-4 text-champagne" strokeWidth={1.6} aria-hidden="true" />
          <span>Cashless Settlement</span>
        </div>
        <span className="text-xs text-ink-muted">No cash accepted</span>
      </div>

      {error && <StatusBanner tone="error" message={error} />}

      <fieldset>
        <legend className="mb-2 text-xs font-medium text-ink-secondary">Select cashless method</legend>
        <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
          <label className="flex cursor-pointer items-center gap-2 rounded-control border border-border bg-surface-elevated p-2.5 text-xs">
            <input type="radio" name="pay_method" value="card_online" checked={method === 'card_online'} onChange={() => setMethod('card_online')} />
            <CreditCard className="h-4 w-4 text-champagne" strokeWidth={1.6} aria-hidden="true" />
            <span>Online Card</span>
          </label>
          <label className="flex cursor-pointer items-center gap-2 rounded-control border border-border bg-surface-elevated p-2.5 text-xs">
            <input type="radio" name="pay_method" value="bank_transfer" checked={method === 'bank_transfer'} onChange={() => setMethod('bank_transfer')} />
            <Landmark className="h-4 w-4 text-champagne" strokeWidth={1.6} aria-hidden="true" />
            <span>Bank Transfer (Dynamic VA)</span>
          </label>
          <label className="flex cursor-pointer items-center gap-2 rounded-control border border-border bg-surface-elevated p-2.5 text-xs">
            <input type="radio" name="pay_method" value="gateway_link" checked={method === 'gateway_link'} onChange={() => setMethod('gateway_link')} />
            <Link2 className="h-4 w-4 text-champagne" strokeWidth={1.6} aria-hidden="true" />
            <span>Gateway Payment Link</span>
          </label>
          {allowPos && (
            <label className="flex cursor-pointer items-center gap-2 rounded-control border border-border bg-surface-elevated p-2.5 text-xs">
              <input type="radio" name="pay_method" value="card_pos" checked={method === 'card_pos'} onChange={() => setMethod('card_pos')} />
              <CreditCard className="h-4 w-4 text-champagne" strokeWidth={1.6} aria-hidden="true" />
              <span>Front Desk POS Terminal</span>
            </label>
          )}
        </div>
      </fieldset>

      {method !== 'card_pos' && (
        <div>
          <label htmlFor="gateway-select" className="block text-xs font-medium text-ink-secondary">
            Payment Gateway Driver
          </label>
          <select
            id="gateway-select"
            value={gateway}
            onChange={(e) => setGateway(e.target.value as 'monnify' | 'paystack' | 'flutterwave')}
            className="mt-1 w-full rounded-control border border-border-strong bg-surface-elevated px-3 py-2 text-sm text-ink"
          >
            <option value="monnify">Monnify (Default — Dynamic Virtual Accounts & Cards)</option>
            <option value="paystack">Paystack</option>
            <option value="flutterwave">Flutterwave</option>
          </select>
        </div>
      )}

      {method === 'card_pos' && (
        <div>
          <label htmlFor="pos-ref" className="block text-xs font-medium text-ink-secondary">
            POS Terminal RRN / Authorization Code
          </label>
          <input
            id="pos-ref"
            type="text"
            value={posRef}
            onChange={(e) => setPosRef(e.target.value)}
            placeholder="e.g. POS-RRN-902184"
            className="mt-1 w-full rounded-control border border-border-strong bg-surface-elevated px-3 py-2 text-sm text-ink"
          />
        </div>
      )}

      <div>
        <label htmlFor="pay-amount" className="block text-xs font-medium text-ink-secondary">
          Settlement Amount (NGN base)
        </label>
        <input
          id="pay-amount"
          type="number"
          min="1"
          step="0.01"
          required
          value={amount}
          onChange={(e) => setAmount(e.target.value)}
          className="mt-1 w-full rounded-control border border-border-strong bg-surface-elevated px-3 py-2 text-sm tabular-nums text-ink"
        />
      </div>

      {virtualAccount && (
        <div className="rounded-control border border-champagne bg-champagne/10 p-3 text-xs">
          <div className="font-semibold text-ink">Dynamic Virtual Account Generated</div>
          <div className="mt-1 font-mono text-sm font-bold text-ink">{virtualAccount.account_number}</div>
          <div className="text-ink-secondary">{virtualAccount.bank_name} · Ref: {virtualAccount.reference}</div>
          <p className="mt-1 text-ink-muted">Awaiting gateway webhook or finance verification to mark folio settled.</p>
        </div>
      )}

      <Button type="submit" loading={loading} className="w-full" size="lg">
        {method === 'bank_transfer'
          ? `Generate Transfer Account for ${formatMoney(amount || 0, currency)}`
          : `Authorize ${formatMoney(amount || 0, currency)}`}
      </Button>
    </form>
  );
}
