import { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { Eye, EyeOff, KeyRound } from 'lucide-react';
import { useAuth } from '@/lib/auth';
import { ApiError } from '@/lib/api';
import { HotelImage } from '@/components/ui/HotelImage';
import { Button, StatusBanner } from '@/components/ui/Primitives';

const DEMO_ACCOUNTS = [
  { role: 'Guest (Nadia Vance)', email: 'guest@maisonaurelia.com', dest: '/guest' },
  { role: 'Front Desk', email: 'frontdesk@maisonaurelia.com', dest: '/staff/front-desk' },
  { role: 'Housekeeping', email: 'housekeeping@maisonaurelia.com', dest: '/staff/housekeeping' },
  { role: 'Restaurant & Kitchen', email: 'restaurant@maisonaurelia.com', dest: '/staff/restaurant' },
  { role: 'Maintenance', email: 'maintenance@maisonaurelia.com', dest: '/staff/maintenance' },
  { role: 'Accountant', email: 'accountant@maisonaurelia.com', dest: '/management' },
  { role: 'General Manager', email: 'manager@maisonaurelia.com', dest: '/management' },
  { role: 'System Admin', email: 'admin@maisonaurelia.com', dest: '/admin' },
];

export function AuthPage() {
  const { login, register } = useAuth();
  const navigate = useNavigate();
  const [mode, setMode] = useState<'login' | 'register'>('login');
  const [name, setName] = useState('');
  const [email, setEmail] = useState('guest@maisonaurelia.com');
  const [phone, setPhone] = useState('');
  const [password, setPassword] = useState('Password123!');
  const [passwordConfirmation, setPasswordConfirmation] = useState('Password123!');
  const [totpCode, setTotpCode] = useState('');
  const [needs2FA, setNeeds2FA] = useState(false);
  const [showPwd, setShowPwd] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(false);

  const routeAfterAuth = (roles: string[]) => {
    if (roles.includes('admin')) return navigate('/admin');
    if (roles.includes('manager') || roles.includes('accountant')) return navigate('/management');
    if (roles.includes('housekeeping')) return navigate('/staff/housekeeping');
    if (roles.includes('restaurant')) return navigate('/staff/restaurant');
    if (roles.includes('maintenance')) return navigate('/staff/maintenance');
    if (roles.includes('front_desk')) return navigate('/staff/front-desk');
    return navigate('/guest');
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(null);
    setLoading(true);
    try {
      if (mode === 'login') {
        const user = await login(email, password, needs2FA ? totpCode : undefined);
        routeAfterAuth(user.roles);
      } else {
        const user = await register({
          name,
          email,
          phone,
          password,
          password_confirmation: passwordConfirmation,
        });
        routeAfterAuth(user.roles);
      }
    } catch (err) {
      if (err instanceof ApiError && err.code === 'TWO_FACTOR_REQUIRED') {
        setNeeds2FA(true);
        setError('Enter the 6-digit authenticator code for this account.');
      } else {
        setError(err instanceof Error ? err.message : 'Authentication failed.');
      }
    } finally {
      setLoading(false);
    }
  };

  const quickDemoLogin = async (demoEmail: string, dest: string) => {
    setError(null);
    setLoading(true);
    try {
      await login(demoEmail, 'Password123!');
      navigate(dest);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Demo login failed.');
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="min-h-screen bg-surface text-ink grid lg:grid-cols-2">
      <div className="relative hidden lg:block">
        <HotelImage imageKey="auth_side" className="h-full w-full" priority />
        <div className="absolute inset-0 bg-forest/55 p-12 flex flex-col justify-between text-ivory">
          <Link to="/">
            <HotelImage imageKey="logo_light" className="h-8 w-auto" />
          </Link>
          <div className="max-w-md">
            <p className="text-xs uppercase tracking-editorial text-champagne-soft">Maison Aurelia Portals</p>
            <h1 className="mt-3 font-serif text-4xl font-medium">Quiet Hospitality, Unified Operations</h1>
            <p className="mt-3 text-sm text-stone-200">
              One cashless platform connecting our guest sanctuary, front office, housekeeping, culinary brigade, engineering, and executive audit.
            </p>
          </div>
        </div>
      </div>

      <div className="flex flex-col justify-center px-6 py-12 sm:px-12 lg:px-16">
        <div className="mx-auto w-full max-w-md">
          <Link to="/" className="mb-8 inline-block lg:hidden">
            <HotelImage imageKey="logo_primary" className="h-7 w-auto" />
          </Link>

          <div className="flex gap-4 border-b border-border pb-3">
            <button
              type="button"
              onClick={() => { setMode('login'); setError(null); }}
              className={`text-sm font-semibold ${mode === 'login' ? 'text-forest border-b-2 border-champagne pb-3 -mb-[13px]' : 'text-ink-muted'}`}
            >
              Sign In
            </button>
            <button
              type="button"
              onClick={() => { setMode('register'); setError(null); }}
              className={`text-sm font-semibold ${mode === 'register' ? 'text-forest border-b-2 border-champagne pb-3 -mb-[13px]' : 'text-ink-muted'}`}
            >
              Create Guest Account
            </button>
          </div>

          <h1 className="mt-6 font-serif text-3xl font-medium text-ink">
            {mode === 'login' ? 'Welcome back' : 'Register your guest profile'}
          </h1>

          {error && <div className="mt-4"><StatusBanner tone="error" message={error} /></div>}

          <form onSubmit={handleSubmit} className="mt-6 space-y-4">
            {mode === 'register' && (
              <>
                <div>
                  <label htmlFor="auth-name" className="block text-xs font-medium text-ink-secondary">
                    Full name
                  </label>
                  <input
                    id="auth-name"
                    type="text"
                    required
                    autoComplete="name"
                    value={name}
                    onChange={(e) => setName(e.target.value)}
                    className="mt-1 w-full rounded-control border border-border-strong bg-surface-elevated px-3.5 py-2.5 text-sm"
                  />
                </div>
                <div>
                  <label htmlFor="auth-phone" className="block text-xs font-medium text-ink-secondary">
                    Mobile number
                  </label>
                  <input
                    id="auth-phone"
                    type="tel"
                    autoComplete="tel"
                    value={phone}
                    onChange={(e) => setPhone(e.target.value)}
                    className="mt-1 w-full rounded-control border border-border-strong bg-surface-elevated px-3.5 py-2.5 text-sm"
                  />
                </div>
              </>
            )}

            <div>
              <label htmlFor="auth-email" className="block text-xs font-medium text-ink-secondary">
                Email address
              </label>
              <input
                id="auth-email"
                type="email"
                required
                autoComplete="email"
                autoCapitalize="none"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                className="mt-1 w-full rounded-control border border-border-strong bg-surface-elevated px-3.5 py-2.5 text-sm"
              />
            </div>

            <div>
              <div className="flex items-center justify-between">
                <label htmlFor="auth-password" className="block text-xs font-medium text-ink-secondary">
                  Password
                </label>
                <button
                  type="button"
                  aria-pressed={showPwd}
                  onClick={() => setShowPwd((p) => !p)}
                  className="inline-flex items-center gap-1 text-xs text-ink-muted hover:text-ink"
                >
                  {showPwd ? <EyeOff className="h-3.5 w-3.5" /> : <Eye className="h-3.5 w-3.5" />}
                  <span>{showPwd ? 'Hide' : 'Show'}</span>
                </button>
              </div>
              <input
                id="auth-password"
                type={showPwd ? 'text' : 'password'}
                required
                minLength={8}
                autoComplete={mode === 'login' ? 'current-password' : 'new-password'}
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                className="mt-1 w-full rounded-control border border-border-strong bg-surface-elevated px-3.5 py-2.5 text-sm"
              />
            </div>

            {mode === 'register' && (
              <div>
                <label htmlFor="auth-password-confirm" className="block text-xs font-medium text-ink-secondary">
                  Confirm password
                </label>
                <input
                  id="auth-password-confirm"
                  type={showPwd ? 'text' : 'password'}
                  required
                  minLength={8}
                  autoComplete="new-password"
                  value={passwordConfirmation}
                  onChange={(e) => setPasswordConfirmation(e.target.value)}
                  className="mt-1 w-full rounded-control border border-border-strong bg-surface-elevated px-3.5 py-2.5 text-sm"
                />
              </div>
            )}

            {needs2FA && (
              <div>
                <label htmlFor="auth-totp" className="flex items-center gap-1 text-xs font-medium text-ink-secondary">
                  <KeyRound className="h-3.5 w-3.5 text-champagne" />
                  <span>6-Digit 2FA Code</span>
                </label>
                <input
                  id="auth-totp"
                  type="text"
                  inputMode="numeric"
                  autoComplete="one-time-code"
                  maxLength={6}
                  required
                  value={totpCode}
                  onChange={(e) => setTotpCode(e.target.value)}
                  className="mt-1 w-full rounded-control border border-border-strong bg-surface-elevated px-3.5 py-2.5 font-mono text-sm tracking-widest"
                />
              </div>
            )}

            <Button type="submit" loading={loading} size="lg" className="w-full">
              {mode === 'login' ? 'Sign In' : 'Create Account'}
            </Button>
          </form>

          <div className="mt-8 border-t border-border pt-6">
            <div className="text-[11px] font-semibold uppercase tracking-label text-ink-muted">
              Role-Based Demo Access (Password: Password123!)
            </div>
            <div className="mt-3 grid grid-cols-2 gap-2">
              {DEMO_ACCOUNTS.map((acc) => (
                <button
                  key={acc.email}
                  type="button"
                  onClick={() => quickDemoLogin(acc.email, acc.dest)}
                  className="rounded-control border border-border bg-surface-elevated px-3 py-2 text-left text-xs hover:border-champagne hover:bg-surface-subtle"
                >
                  <div className="font-semibold text-ink">{acc.role}</div>
                  <div className="truncate text-[11px] text-ink-muted">{acc.email}</div>
                </button>
              ))}
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}
