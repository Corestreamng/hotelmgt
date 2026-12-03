export interface PropertyBrandConfig {
  name: string;
  tagline: string;
  address: string;
  phone: string;
  email: string;
  defaultCurrency: 'NGN';
  taxRatePercent: number;
  serviceChargePercent: number;
  demoAccounts: Array<{ role: string; email: string; dest: string }>;
}

let liveBrand: PropertyBrandConfig = {
  name: 'Maison Aurelia',
  tagline: 'Quiet Sanctuary on Bourdillon Crescent',
  address: '14 Bourdillon Crescent, Ikoyi, Lagos',
  phone: '+234 800 287 3542',
  email: 'concierge@maisonaurelia.com',
  defaultCurrency: 'NGN',
  taxRatePercent: 7.5,
  serviceChargePercent: 10,
  demoAccounts: [
    { role: 'Guest (Nadia Vance)', email: 'guest@maisonaurelia.com', dest: '/guest' },
    { role: 'Front Desk', email: 'frontdesk@maisonaurelia.com', dest: '/staff/front-desk' },
    { role: 'Housekeeping', email: 'housekeeping@maisonaurelia.com', dest: '/staff/housekeeping' },
    { role: 'Restaurant & Kitchen', email: 'restaurant@maisonaurelia.com', dest: '/staff/restaurant' },
    { role: 'Maintenance', email: 'maintenance@maisonaurelia.com', dest: '/staff/maintenance' },
    { role: 'Accountant', email: 'accountant@maisonaurelia.com', dest: '/management' },
    { role: 'General Manager', email: 'manager@maisonaurelia.com', dest: '/management' },
    { role: 'System Admin', email: 'admin@maisonaurelia.com', dest: '/admin' },
  ],
};

export function applyPublicSettingsToBrand(settings?: Record<string, Record<string, unknown>>): void {
  if (!settings) return;
  const pick = (key: string) => {
    const val = settings[key]?.value;
    return typeof val === 'string' && val.trim() ? val : undefined;
  };
  const tax = settings['hotel.tax_rate']?.value;
  const svc = settings['hotel.service_charge_rate']?.value;

  liveBrand = {
    ...liveBrand,
    name: pick('hotel.name') ?? liveBrand.name,
    tagline: pick('hotel.tagline') ?? liveBrand.tagline,
    address: pick('hotel.address') ?? liveBrand.address,
    phone: pick('hotel.contact_phone') ?? liveBrand.phone,
    email: pick('hotel.contact_email') ?? liveBrand.email,
    taxRatePercent: typeof tax === 'number' ? tax : liveBrand.taxRatePercent,
    serviceChargePercent: typeof svc === 'number' ? svc : liveBrand.serviceChargePercent,
  };
}

export function getPropertyBrand(): PropertyBrandConfig {
  return liveBrand;
}
