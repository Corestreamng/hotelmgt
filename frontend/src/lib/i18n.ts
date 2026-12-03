import en from '@/locales/en.json';
import fr from '@/locales/fr.json';
import ar from '@/locales/ar.json';

export type Locale = 'en' | 'fr' | 'ar';
export type Currency = 'NGN' | 'USD' | 'EUR' | 'GBP';

// Number of NGN per 1 unit of foreign display currency (updated live from Admin settings via /public/overview)
let FX_PER_UNIT_NGN: Record<Currency, number> = {
  NGN: 1,
  USD: 1580,
  EUR: 1710,
  GBP: 2010,
};

export function setFxRatesFromSettings(rates?: Partial<Record<Currency, number>> | null): void {
  if (!rates) return;
  FX_PER_UNIT_NGN = {
    NGN: 1,
    USD: Number(rates.USD) > 0 ? Number(rates.USD) : FX_PER_UNIT_NGN.USD,
    EUR: Number(rates.EUR) > 0 ? Number(rates.EUR) : FX_PER_UNIT_NGN.EUR,
    GBP: Number(rates.GBP) > 0 ? Number(rates.GBP) : FX_PER_UNIT_NGN.GBP,
  };
}

export function getFxRates(): Record<Currency, number> {
  return { ...FX_PER_UNIT_NGN };
}

export function formatMoney(amountInNgn: number | string, currency: Currency = 'NGN'): string {
  const numeric = typeof amountInNgn === 'string' ? parseFloat(amountInNgn) : amountInNgn;
  const safe = Number.isFinite(numeric) ? numeric : 0;
  const divisor = FX_PER_UNIT_NGN[currency] || 1;
  const converted = safe / divisor;

  return new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency,
    maximumFractionDigits: currency === 'NGN' ? 0 : 2,
  }).format(converted);
}

const DICTIONARY: Record<Locale, Record<string, string>> = { en, fr, ar };

export function t(locale: Locale, key: string): string {
  return DICTIONARY[locale]?.[key] ?? DICTIONARY.en[key] ?? key;
}
