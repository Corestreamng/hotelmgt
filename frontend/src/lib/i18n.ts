export type Locale = 'en' | 'fr' | 'ar';
export type Currency = 'NGN' | 'USD' | 'EUR' | 'GBP';

const RATES_FROM_NGN: Record<Currency, number> = {
  NGN: 1,
  USD: 1 / 1580,
  EUR: 1 / 1710,
  GBP: 1 / 2010,
};

export function formatMoney(amountInNgn: number | string, currency: Currency = 'NGN'): string {
  const numeric = typeof amountInNgn === 'string' ? parseFloat(amountInNgn) : amountInNgn;
  const safe = Number.isFinite(numeric) ? numeric : 0;
  const converted = safe * (RATES_FROM_NGN[currency] ?? 1);

  return new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency,
    maximumFractionDigits: currency === 'NGN' ? 0 : 2,
  }).format(converted);
}

const DICTIONARY: Record<Locale, Record<string, string>> = {
  en: {
    brand: 'Maison Aurelia',
    tagline: 'Quiet Sanctuary on Bourdillon Crescent',
    roomsSuites: 'Rooms & Suites',
    dining: 'Dining',
    spa: 'Spa & Wellness',
    events: 'Events',
    offers: 'Offers',
    gallery: 'Gallery',
    about: 'Our Story',
    reserve: 'Reserve Stay',
    guestPortal: 'Guest Portal',
    staffPortal: 'Staff Desk',
    signIn: 'Sign In',
    checkIn: 'Check-In',
    checkOut: 'Check-Out',
    guests: 'Guests',
    searchAvailability: 'Check Availability',
    cashlessNotice: 'Strictly cashless property · Cards, Verified Bank Transfer & Digital Links',
  },
  fr: {
    brand: 'Maison Aurelia',
    tagline: 'Sanctuaire Discret sur Bourdillon Crescent',
    roomsSuites: 'Chambres & Suites',
    dining: 'Gastronomie',
    spa: 'Spa & Bien-être',
    events: 'Événements',
    offers: 'Offres',
    gallery: 'Galerie',
    about: 'Histoire',
    reserve: 'Réserver',
    guestPortal: 'Portail Client',
    staffPortal: 'Équipe',
    signIn: 'Connexion',
    checkIn: 'Arrivée',
    checkOut: 'Départ',
    guests: 'Hôtes',
    searchAvailability: 'Vérifier la disponibilité',
    cashlessNotice: 'Établissement sans espèces · Cartes, Virements Vérifiés & Liens Sécurisés',
  },
  ar: {
    brand: 'ميزون أوريليا',
    tagline: 'ملاذ هادئ في إيكويي، لاغوس',
    roomsSuites: 'الغرف والأجنحة',
    dining: 'المطاعم',
    spa: 'السبا والعافية',
    events: 'الفعاليات',
    offers: 'العروض',
    gallery: 'المعرض',
    about: 'قصتنا',
    reserve: 'احجز إقامتك',
    guestPortal: 'بوابة الضيف',
    staffPortal: 'مكتب الفريق',
    signIn: 'تسجيل الدخول',
    checkIn: 'تسجيل الوصول',
    checkOut: 'تسجيل المغادرة',
    guests: 'الضيوف',
    searchAvailability: 'تحقق من التوفر',
    cashlessNotice: 'فندق لا يقبل النقد إطلاقاً · البطاقات والتحويلات البنكية الموثقة فقط',
  },
};

export function t(locale: Locale, key: string): string {
  return DICTIONARY[locale]?.[key] ?? DICTIONARY.en[key] ?? key;
}
