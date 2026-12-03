import { useEffect, useState } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import { CalendarPlus, CheckCircle2, Download, Search } from 'lucide-react';
import { apiDownload, apiRequest } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { formatMoney } from '@/lib/i18n';
import { PublicLayout } from '@/layouts/PublicLayout';
import { HotelImage } from '@/components/ui/HotelImage';
import { CashlessPaymentWidget } from '@/components/ui/CashlessPaymentWidget';
import { Badge, Button, Card, StatusBanner } from '@/components/ui/Primitives';

interface AvailabilityEntry {
  room_type: {
    id: number;
    uuid: string;
    slug: string;
    name: string;
    subtitle: string;
    size_sqm: number;
    bed_configuration: string;
    image_keys: string[];
  };
  available_count: number;
  nights: number;
  average_nightly_rate: number;
  room_subtotal: number;
  tax_amount: number;
  service_charge_amount: number;
  total_amount: number;
  rate_plan: { code: string; name: string; discount_percent: string };
}

interface BookingResponse {
  booking: {
    id: number;
    uuid: string;
    reference: string;
    status: string;
    total_amount: string;
    check_in_date: string;
    check_out_date: string;
    primary_folio?: {
      uuid: string;
      balance: string;
      receipts?: Array<{ uuid: string; receipt_number: string }>;
    };
  };
  calendar_ics_url: string;
}

export function BookingPage() {
  const { user, currency } = useAuth();
  const [searchParams] = useSearchParams();
  const today = new Date().toISOString().slice(0, 10);
  const twoDays = new Date(Date.now() + 2 * 86400000).toISOString().slice(0, 10);

  const [checkIn, setCheckIn] = useState(searchParams.get('check_in') || today);
  const [checkOut, setCheckOut] = useState(searchParams.get('check_out') || twoDays);
  const [adults, setAdults] = useState(Number(searchParams.get('adults') || 2));
  const [children, setChildren] = useState(0);
  const [promoCode, setPromoCode] = useState(searchParams.get('promo') || '');
  const preselectedSlug = searchParams.get('room_type');

  const [results, setResults] = useState<AvailabilityEntry[]>([]);
  const [searching, setSearching] = useState(false);
  const [selected, setSelected] = useState<AvailabilityEntry | null>(null);
  const [extras, setExtras] = useState<string[]>([]);
  const [firstName, setFirstName] = useState(user?.guest_profile?.first_name || '');
  const [lastName, setLastName] = useState(user?.guest_profile?.last_name || '');
  const [email, setEmail] = useState(user?.email || '');
  const [phone, setPhone] = useState(user?.phone || '');
  const [specialRequests, setSpecialRequests] = useState('');
  const [createdBooking, setCreatedBooking] = useState<BookingResponse | null>(null);
  const [receiptUuid, setReceiptUuid] = useState<string | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);

  // Lookup existing booking
  const [lookupRef, setLookupRef] = useState('');
  const [lookupEmail, setLookupEmail] = useState('');
  const [lookupResult, setLookupResult] = useState<BookingResponse['booking'] | null>(null);

  const runSearch = async () => {
    setError(null);
    setSearching(true);
    try {
      const data = await apiRequest<AvailabilityEntry[]>('/public/availability', {
        query: {
          check_in_date: checkIn,
          check_out_date: checkOut,
          adults,
          children,
          promo_code: promoCode || undefined,
        },
      });
      setResults(data);
      if (preselectedSlug) {
        const match = data.find((r) => r.room_type.slug === preselectedSlug);
        if (match) setSelected(match);
      }
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Unable to check availability.');
    } finally {
      setSearching(false);
    }
  };

  useEffect(() => {
    runSearch();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  const toggleExtra = (key: string) => {
    setExtras((prev) => (prev.includes(key) ? prev.filter((k) => k !== key) : [...prev, key]));
  };

  const handleCreateBooking = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!selected) return;
    setError(null);
    setSubmitting(true);
    try {
      const res = await apiRequest<BookingResponse>('/public/bookings', {
        method: 'POST',
        body: JSON.stringify({
          room_type_id: selected.room_type.id,
          check_in_date: checkIn,
          check_out_date: checkOut,
          adults,
          children,
          promo_code: promoCode || undefined,
          extras,
          special_requests: specialRequests || undefined,
          guest: {
            first_name: firstName,
            last_name: lastName,
            email,
            phone,
          },
        }),
      });
      setCreatedBooking(res);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Reservation failed.');
    } finally {
      setSubmitting(false);
    }
  };

  const handleLookup = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(null);
    try {
      const found = await apiRequest<BookingResponse['booking']>('/public/bookings/lookup', {
        method: 'POST',
        body: JSON.stringify({ reference: lookupRef, email: lookupEmail }),
      });
      setLookupResult(found);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Reservation not found.');
    }
  };

  return (
    <PublicLayout>
      <div className="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 space-y-10">
        <div className="flex flex-wrap items-end justify-between gap-4 border-b border-border pb-6">
          <div>
            <p className="text-xs font-semibold uppercase tracking-editorial text-champagne-deep">Direct Reservations</p>
            <h1 className="mt-2 font-serif text-4xl font-medium text-ink">Reserve Your Stay</h1>
          </div>
          <p className="text-xs text-ink-muted">Live inventory locking · Strictly cashless settlement</p>
        </div>

        {error && <StatusBanner tone="error" message={error} />}

        {/* Step 1: Search bar */}
        <form onSubmit={(e) => { e.preventDefault(); runSearch(); }} className="grid gap-3 rounded-card border border-border bg-surface-elevated p-4 sm:grid-cols-2 lg:grid-cols-6">
          <div>
            <label htmlFor="bk-in" className="block text-[11px] font-semibold uppercase tracking-label text-ink-muted">Check-In</label>
            <input id="bk-in" type="date" min={today} value={checkIn} onChange={(e) => setCheckIn(e.target.value)} className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm" />
          </div>
          <div>
            <label htmlFor="bk-out" className="block text-[11px] font-semibold uppercase tracking-label text-ink-muted">Check-Out</label>
            <input id="bk-out" type="date" min={checkIn} value={checkOut} onChange={(e) => setCheckOut(e.target.value)} className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm" />
          </div>
          <div>
            <label htmlFor="bk-adults" className="block text-[11px] font-semibold uppercase tracking-label text-ink-muted">Adults</label>
            <select id="bk-adults" value={adults} onChange={(e) => setAdults(Number(e.target.value))} className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm">
              {[1, 2, 3, 4].map((n) => <option key={n} value={n}>{n}</option>)}
            </select>
          </div>
          <div>
            <label htmlFor="bk-children" className="block text-[11px] font-semibold uppercase tracking-label text-ink-muted">Children</label>
            <select id="bk-children" value={children} onChange={(e) => setChildren(Number(e.target.value))} className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm">
              {[0, 1, 2, 3].map((n) => <option key={n} value={n}>{n}</option>)}
            </select>
          </div>
          <div>
            <label htmlFor="bk-promo" className="block text-[11px] font-semibold uppercase tracking-label text-ink-muted">Promo Code</label>
            <input id="bk-promo" type="text" value={promoCode} onChange={(e) => setPromoCode(e.target.value)} placeholder="AURELIA15" className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm uppercase" />
          </div>
          <div className="flex items-end">
            <Button type="submit" loading={searching} className="w-full">
              <Search className="h-4 w-4" aria-hidden="true" />
              <span>Update Rates</span>
            </Button>
          </div>
        </form>

        {/* Booking flow vs confirmation */}
        {!createdBooking ? (
          <div className="grid gap-8 lg:grid-cols-12">
            <div className="lg:col-span-7 space-y-4">
              <h2 className="font-serif text-2xl font-medium text-ink">Available Suites ({results.length})</h2>
              {results.map((entry) => {
                const isSelected = selected?.room_type.id === entry.room_type.id;
                return (
                  <Card key={entry.room_type.uuid} className={`p-4 transition-colors ${isSelected ? 'border-champagne ring-1 ring-champagne' : ''}`}>
                    <div className="grid gap-4 sm:grid-cols-12">
                      <div className="sm:col-span-5">
                        <HotelImage imageKey={entry.room_type.image_keys[0]} className="h-40 w-full rounded-control" />
                      </div>
                      <div className="sm:col-span-7 flex flex-col justify-between">
                        <div>
                          <div className="flex items-center justify-between gap-2">
                            <h3 className="font-serif text-2xl font-medium text-ink">{entry.room_type.name}</h3>
                            <Badge tone="champagne">{entry.available_count} left</Badge>
                          </div>
                          <p className="mt-1 text-xs text-ink-muted">
                            {entry.room_type.size_sqm} m² &middot; {entry.room_type.bed_configuration} &middot; {entry.rate_plan.name}
                          </p>
                          <p className="mt-2 text-sm text-ink-secondary">{entry.room_type.subtitle}</p>
                        </div>
                        <div className="mt-4 flex items-end justify-between border-t border-border pt-3">
                          <div>
                            <div className="text-xs text-ink-muted">{entry.nights} nights incl. VAT &amp; service</div>
                            <div className="font-serif text-2xl font-medium tabular-nums text-ink">
                              {formatMoney(entry.total_amount, currency)}
                            </div>
                          </div>
                          <Button variant={isSelected ? 'secondary' : 'primary'} onClick={() => setSelected(entry)}>
                            {isSelected ? 'Selected' : 'Select Suite'}
                          </Button>
                        </div>
                      </div>
                    </div>
                  </Card>
                );
              })}
            </div>

            <div className="lg:col-span-5">
              <Card className="p-6 space-y-5 sticky top-24">
                <h2 className="font-serif text-2xl font-medium text-ink">Guest &amp; Stay Details</h2>
                {!selected ? (
                  <p className="text-sm text-ink-muted">Select an available room or suite on the left to add stay enhancements and proceed to cashless payment.</p>
                ) : (
                  <form onSubmit={handleCreateBooking} className="space-y-4">
                    <div className="rounded-control bg-surface-subtle p-3 text-xs">
                      <div className="font-semibold text-ink">{selected.room_type.name}</div>
                      <div className="text-ink-muted">
                        {checkIn} to {checkOut} ({selected.nights} nights) &middot; {formatMoney(selected.total_amount, currency)}
                      </div>
                    </div>

                    <fieldset className="space-y-2">
                      <legend className="text-xs font-semibold uppercase tracking-label text-ink-muted">Optional Enhancements</legend>
                      {[
                        ['breakfast', 'Artisanal Morning Breakfast (35,000 NGN / night)'],
                        ['airport_pickup', 'Chauffeured Airport Transfer (85,000 NGN)'],
                        ['spa_credit', 'Botanical Spa Ritual Credit (120,000 NGN)'],
                        ['late_checkout_guarantee', 'Guaranteed 16:00 Late Departure (75,000 NGN)'],
                      ].map(([key, label]) => (
                        <label key={key} className="flex items-center gap-2 text-xs text-ink-secondary">
                          <input type="checkbox" checked={extras.includes(key)} onChange={() => toggleExtra(key)} />
                          <span>{label}</span>
                        </label>
                      ))}
                    </fieldset>

                    <div className="grid grid-cols-2 gap-3">
                      <div>
                        <label htmlFor="bk-fn" className="block text-xs font-medium text-ink-secondary">First name</label>
                        <input id="bk-fn" required autoComplete="given-name" value={firstName} onChange={(e) => setFirstName(e.target.value)} className="mt-1 w-full rounded-control border border-border-strong bg-surface px-3 py-2 text-sm" />
                      </div>
                      <div>
                        <label htmlFor="bk-ln" className="block text-xs font-medium text-ink-secondary">Last name</label>
                        <input id="bk-ln" required autoComplete="family-name" value={lastName} onChange={(e) => setLastName(e.target.value)} className="mt-1 w-full rounded-control border border-border-strong bg-surface px-3 py-2 text-sm" />
                      </div>
                    </div>

                    <div>
                      <label htmlFor="bk-email" className="block text-xs font-medium text-ink-secondary">Email address</label>
                      <input id="bk-email" type="email" required autoComplete="email" value={email} onChange={(e) => setEmail(e.target.value)} className="mt-1 w-full rounded-control border border-border-strong bg-surface px-3 py-2 text-sm" />
                    </div>

                    <div>
                      <label htmlFor="bk-phone" className="block text-xs font-medium text-ink-secondary">Mobile number (for SMS confirmation)</label>
                      <input id="bk-phone" type="tel" autoComplete="tel" value={phone} onChange={(e) => setPhone(e.target.value)} className="mt-1 w-full rounded-control border border-border-strong bg-surface px-3 py-2 text-sm" />
                    </div>

                    <div>
                      <label htmlFor="bk-req" className="block text-xs font-medium text-ink-secondary">Special requests</label>
                      <textarea id="bk-req" rows={2} value={specialRequests} onChange={(e) => setSpecialRequests(e.target.value)} className="mt-1 w-full rounded-control border border-border-strong bg-surface px-3 py-2 text-sm" />
                    </div>

                    <Button type="submit" loading={submitting} size="lg" className="w-full">
                      Lock Suite &amp; Continue to Cashless Payment
                    </Button>
                  </form>
                )}
              </Card>
            </div>
          </div>
        ) : (
          <div className="grid gap-8 lg:grid-cols-12">
            <Card className="lg:col-span-6 p-6 space-y-4">
              <div className="flex items-center gap-2 text-status-success">
                <CheckCircle2 className="h-5 w-5" aria-hidden="true" />
                <span className="text-xs font-semibold uppercase tracking-label">
                  {receiptUuid ? 'Reservation Confirmed & Paid' : 'Suite Locked — Complete Settlement'}
                </span>
              </div>
              <h2 className="font-serif text-3xl font-medium text-ink">
                Reference <span className="font-mono">{createdBooking.booking.reference}</span>
              </h2>
              <p className="text-sm text-ink-secondary">
                Stay dates: {createdBooking.booking.check_in_date.slice(0, 10)} to {createdBooking.booking.check_out_date.slice(0, 10)}. Total due:{' '}
                <strong className="tabular-nums">{formatMoney(createdBooking.booking.total_amount, currency)}</strong>.
              </p>

              <div className="flex flex-wrap gap-3 pt-2">
                <a
                  href={`/api/v1/public/bookings/${createdBooking.booking.uuid}/calendar.ics`}
                  className="inline-flex items-center gap-2 rounded-control border border-border-strong px-4 py-2 text-xs font-medium hover:bg-surface-subtle"
                >
                  <CalendarPlus className="h-4 w-4 text-champagne" aria-hidden="true" />
                  <span>Download Calendar (.ics)</span>
                </a>

                {receiptUuid && (
                  <Button
                    variant="secondary"
                    onClick={async () => {
                      try {
                        await apiDownload(
                          `/public/bookings/${createdBooking.booking.uuid}/receipts/${receiptUuid}/pdf`,
                          `receipt-${createdBooking.booking.reference}.pdf`
                        );
                      } catch (err) {
                        setError(err instanceof Error ? err.message : 'Unable to download PDF receipt.');
                      }
                    }}
                  >
                    <Download className="h-4 w-4" aria-hidden="true" />
                    <span>Download PDF Receipt</span>
                  </Button>
                )}

                <Link
                  to="/guest"
                  className="inline-flex items-center gap-2 rounded-control bg-forest px-4 py-2 text-xs font-semibold uppercase tracking-label text-ink-inverse"
                >
                  <span>Open Guest Portal</span>
                </Link>
              </div>
            </Card>

            <div className="lg:col-span-6">
              {!receiptUuid && (
                <CashlessPaymentWidget
                  endpoint={`/public/bookings/${createdBooking.booking.uuid}/pay`}
                  amountDue={Number(createdBooking.booking.total_amount)}
                  onCompleted={(res) => {
                    if (res.payment.receipt?.uuid) {
                      setReceiptUuid(res.payment.receipt.uuid);
                    }
                  }}
                />
              )}
            </div>
          </div>
        )}

        {/* Booking lookup */}
        <Card className="p-6">
          <h2 className="font-serif text-2xl font-medium text-ink">Retrieve an Existing Reservation</h2>
          <form onSubmit={handleLookup} className="mt-4 grid gap-3 sm:grid-cols-3">
            <div>
              <label htmlFor="lk-ref" className="block text-xs text-ink-muted">Booking Reference</label>
              <input id="lk-ref" required value={lookupRef} onChange={(e) => setLookupRef(e.target.value)} placeholder="AUR-2026-0101" className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm" />
            </div>
            <div>
              <label htmlFor="lk-email" className="block text-xs text-ink-muted">Guest Email</label>
              <input id="lk-email" type="email" required value={lookupEmail} onChange={(e) => setLookupEmail(e.target.value)} placeholder="guest@maisonaurelia.com" className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 text-sm" />
            </div>
            <div className="flex items-end">
              <Button type="submit" variant="outline" className="w-full">Look Up Stay</Button>
            </div>
          </form>
          {lookupResult && (
            <div className="mt-4 rounded-control border border-border bg-surface-subtle p-4 text-sm flex flex-wrap items-center justify-between gap-4">
              <div>
                <span className="font-mono font-semibold">{lookupResult.reference}</span> &middot; Status:{' '}
                <Badge tone="champagne">{lookupResult.status}</Badge>
              </div>
              <a href={`/api/v1/public/bookings/${lookupResult.uuid}/calendar.ics`} className="text-xs font-semibold text-forest underline">
                Download .ics Calendar
              </a>
            </div>
          )}
        </Card>
      </div>
    </PublicLayout>
  );
}
