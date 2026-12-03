import { useState } from 'react';
import { Download, KeyRound, ShieldAlert } from 'lucide-react';
import { apiRequest } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { PortalLayout } from '@/layouts/PortalLayout';
import { Button, Card, StatusBanner } from '@/components/ui/Primitives';

export function SecurityPage() {
  const { user, refreshMe, logout } = useAuth();
  const [setupData, setSetupData] = useState<{ secret: string; provisioning_uri: string } | null>(null);
  const [code, setCode] = useState('');
  const [msg, setMsg] = useState<string | null>(null);
  const [err, setErr] = useState<string | null>(null);

  const start2fa = async () => {
    setErr(null);
    const res = await apiRequest<{ secret: string; provisioning_uri: string }>('/auth/2fa/setup', { method: 'POST' });
    setSetupData(res);
  };

  const confirm2fa = async (e: React.FormEvent) => {
    e.preventDefault();
    setErr(null);
    try {
      await apiRequest('/auth/2fa/confirm', { method: 'POST', body: JSON.stringify({ code }) });
      setSetupData(null);
      setCode('');
      setMsg('Two-factor authentication is now active on your account.');
      await refreshMe();
    } catch (error) {
      setErr(error instanceof Error ? error.message : 'Invalid code');
    }
  };

  const disable2fa = async () => {
    await apiRequest('/auth/2fa', { method: 'DELETE' });
    setMsg('Two-factor authentication disabled.');
    await refreshMe();
  };

  const exportData = async () => {
    const bundle = await apiRequest<Record<string, unknown>>('/auth/gdpr/export');
    const blob = new Blob([JSON.stringify(bundle, null, 2)], { type: 'application/json' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `maison-aurelia-gdpr-export-${user?.uuid}.json`;
    a.click();
    URL.revokeObjectURL(url);
    setMsg('GDPR/NDPR personal data archive downloaded.');
  };

  const deleteAccount = async () => {
    if (!window.confirm('Anonymize your personal profile and revoke all active sessions?')) return;
    await apiRequest('/auth/gdpr/account', { method: 'DELETE' });
    await logout();
  };

  return (
    <PortalLayout portalTitle="Security & Privacy">
      <div className="mx-auto max-w-3xl space-y-6">
        <h1 className="font-serif text-3xl font-medium text-ink">Security, 2FA &amp; Data Privacy (GDPR / NDPR)</h1>

        {msg && <StatusBanner tone="success" message={msg} />}
        {err && <StatusBanner tone="error" message={err} />}

        <Card className="p-6 space-y-4">
          <div className="flex items-center justify-between">
            <div>
              <h2 className="flex items-center gap-2 font-serif text-2xl font-medium text-ink">
                <KeyRound className="h-5 w-5 text-champagne" aria-hidden="true" />
                <span>Two-Factor Authentication (TOTP)</span>
              </h2>
              <p className="text-xs text-ink-muted">Recommended for all staff, management, and admin accounts.</p>
            </div>
            {user?.two_factor_enabled ? (
              <Button variant="outline" onClick={disable2fa}>Disable 2FA</Button>
            ) : (
              <Button onClick={start2fa}>Enable 2FA</Button>
            )}
          </div>

          {setupData && (
            <form onSubmit={confirm2fa} className="rounded-control border border-border bg-surface-subtle p-4 space-y-3">
              <div className="text-xs text-ink-secondary">
                Secret key: <span className="font-mono font-bold text-ink">{setupData.secret}</span>
              </div>
              <div className="text-[11px] break-all font-mono text-ink-muted">{setupData.provisioning_uri}</div>
              <div className="flex gap-2">
                <input
                  value={code}
                  onChange={(e) => setCode(e.target.value)}
                  maxLength={6}
                  required
                  placeholder="Enter 6-digit code"
                  className="rounded-control border border-border-strong bg-surface px-3 py-2 font-mono text-sm"
                />
                <Button type="submit">Verify &amp; Activate</Button>
              </div>
            </form>
          )}
        </Card>

        <Card className="p-6 space-y-4">
          <h2 className="flex items-center gap-2 font-serif text-2xl font-medium text-ink">
            <ShieldAlert className="h-5 w-5 text-champagne" aria-hidden="true" />
            <span>Personal Data Portability &amp; Erasure</span>
          </h2>
          <p className="text-sm text-ink-secondary">
            Export a machine-readable JSON archive of your guest profile, stay history, and receipts, or request immediate PII anonymization under GDPR and NDPR guidelines.
          </p>
          <div className="flex flex-wrap gap-3">
            <Button variant="outline" onClick={exportData}>
              <Download className="h-4 w-4" aria-hidden="true" />
              <span>Export Personal Data (.json)</span>
            </Button>
            <Button variant="danger" onClick={deleteAccount}>
              Anonymize &amp; Delete Profile
            </Button>
          </div>
        </Card>
      </div>
    </PortalLayout>
  );
}
