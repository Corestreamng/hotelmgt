import React, { createContext, useCallback, useContext, useEffect, useState } from 'react';
import { apiRequest, getAuthToken, setAuthToken } from './api';
import { Currency, Locale, setFxRatesFromSettings } from './i18n';
import { applyPublicSettingsToBrand } from '@/config/property';

export interface AuthUser {
  id: number;
  uuid: string;
  name: string;
  email: string;
  phone: string | null;
  locale: Locale;
  currency: Currency;
  department: string | null;
  avatar_key: string | null;
  two_factor_enabled: boolean;
  roles: string[];
  permissions: string[];
  guest_profile?: {
    id: number;
    uuid: string;
    first_name: string;
    last_name: string;
    vip_tier: string;
    is_vip: boolean;
    loyalty_account?: {
      membership_number: string;
      tier: string;
      points_balance: number;
      lifetime_points: number;
    };
  } | null;
}

interface AuthContextValue {
  user: AuthUser | null;
  loading: boolean;
  locale: Locale;
  currency: Currency;
  setLocale: (l: Locale) => void;
  setCurrency: (c: Currency) => void;
  login: (email: string, password: string, totpCode?: string) => Promise<AuthUser>;
  register: (payload: { name: string; email: string; phone?: string; password: string; password_confirmation: string }) => Promise<AuthUser>;
  logout: () => Promise<void>;
  refreshMe: () => Promise<void>;
  hasRole: (role: string | string[]) => boolean;
  hasPermission: (perm: string) => boolean;
}

const AuthContext = createContext<AuthContextValue | null>(null);

export function AuthProvider({ children }: { children: React.ReactNode }) {
  const [user, setUser] = useState<AuthUser | null>(null);
  const [loading, setLoading] = useState(true);
  const [locale, setLocaleState] = useState<Locale>(() => (localStorage.getItem('aurelia_locale') as Locale) || 'en');
  const [currency, setCurrencyState] = useState<Currency>(() => (localStorage.getItem('aurelia_currency') as Currency) || 'NGN');

  useEffect(() => {
    document.documentElement.lang = locale;
    document.documentElement.dir = locale === 'ar' ? 'rtl' : 'ltr';
  }, [locale]);

  const refreshMe = useCallback(async () => {
    const token = getAuthToken();
    if (!token) {
      setUser(null);
      setLoading(false);
      return;
    }
    try {
      const me = await apiRequest<AuthUser>('/auth/me');
      setUser(me);
      if (me.locale) setLocaleState(me.locale);
      if (me.currency) setCurrencyState(me.currency);
    } catch {
      setAuthToken(null);
      setUser(null);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    refreshMe();
    apiRequest<{ settings?: Record<string, Record<string, unknown>> }>('/public/overview')
      .then((res) => {
        const fx = res.settings?.['hotel.fx_rates'] as Partial<Record<Currency, number>> | undefined;
        setFxRatesFromSettings(fx);
        applyPublicSettingsToBrand(res.settings);
      })
      .catch(() => {});
  }, [refreshMe]);

  const setLocale = (next: Locale) => {
    setLocaleState(next);
    localStorage.setItem('aurelia_locale', next);
    if (getAuthToken()) {
      apiRequest('/auth/preferences', { method: 'PATCH', body: JSON.stringify({ locale: next }) }).catch(() => {});
    }
  };

  const setCurrency = (next: Currency) => {
    setCurrencyState(next);
    localStorage.setItem('aurelia_currency', next);
    if (getAuthToken()) {
      apiRequest('/auth/preferences', { method: 'PATCH', body: JSON.stringify({ currency: next }) }).catch(() => {});
    }
  };

  const login = async (email: string, password: string, totpCode?: string) => {
    const res = await apiRequest<{ token: string; user: AuthUser }>('/auth/login', {
      method: 'POST',
      body: JSON.stringify({ email, password, ...(totpCode ? { totp_code: totpCode } : {}) }),
    });
    setAuthToken(res.token);
    setUser(res.user);
    return res.user;
  };

  const register = async (payload: { name: string; email: string; phone?: string; password: string; password_confirmation: string }) => {
    const res = await apiRequest<{ token: string; user: AuthUser }>('/auth/register', {
      method: 'POST',
      body: JSON.stringify({ ...payload, locale, currency }),
    });
    setAuthToken(res.token);
    setUser(res.user);
    return res.user;
  };

  const logout = async () => {
    try {
      await apiRequest('/auth/logout', { method: 'POST' });
    } catch {
      // ignore
    } finally {
      setAuthToken(null);
      setUser(null);
    }
  };

  const hasRole = (role: string | string[]) => {
    if (!user) return false;
    const targets = Array.isArray(role) ? role : [role];
    return targets.some((r) => user.roles.includes(r));
  };

  const hasPermission = (perm: string) => {
    if (!user) return false;
    return user.roles.includes('admin') || user.permissions.includes(perm);
  };

  return (
    <AuthContext.Provider
      value={{
        user,
        loading,
        locale,
        currency,
        setLocale,
        setCurrency,
        login,
        register,
        logout,
        refreshMe,
        hasRole,
        hasPermission,
      }}
    >
      {children}
    </AuthContext.Provider>
  );
}

export function useAuth() {
  const ctx = useContext(AuthContext);
  if (!ctx) throw new Error('useAuth must be used inside AuthProvider');
  return ctx;
}
