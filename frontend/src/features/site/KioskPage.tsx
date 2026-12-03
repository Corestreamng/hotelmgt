import { useState } from 'react';
import { useMutation } from '@tanstack/react-query';
import { CheckCircle2, KeyRound, QrCode, Search, Sparkles } from 'lucide-react';
import { apiRequest } from '@/lib/api';
import { useAuth } from '@/lib/auth';
import { formatMoney } from '@/lib/i18n';
import { PublicLayout } from '@/layouts/PublicLayout';
import { CashlessPaymentWidget } from '@/components/ui/CashlessPaymentWidget';
import { Badge, Button, Card, StatusBanner } from '@/components/ui/Primitives';

interface KioskBookingDto {
  uuid: string;
  reference: string;
  status: string;
  check_in_date: string;
  check_out_date: string;
  digital_key_code: string | null;
  digital_check_in_completed_at: string | null;
  guest: { first_name: string; last_name: string };
  booking_rooms: Array<{ room?: { number: string; floor: number } | null; room_type?: { name: string } | null }>;
  primary_folio?: { uuid: string; folio_number: string; balance: string } | null;
}

export function KioskPage() {
  const { currency } = useAuth();
  const [reference, setReference] = useState('');
  const [lastName, setLastName] = useState('');
  const [idType, setIdType] = useState<'passport' | 'national_id' | 'drivers_license'>('passport');
  const [idNumber, setIdNumber] = useState('');
  const [booking, setBooking] = useState<KioskBookingDto | null>(null);
  const [banner, setBanner] = useState<{ tone: 'success' | 'error'; msg: string } | null>(null);

  const lookupMut = useMutation({
    mutationFn: () =>
      apiRequest<KioskBookingDto>('/public/kiosk/lookup', {
        method: 'POST',
        body: JSON.stringify({ reference, last_name: lastName }),
      }),
    onSuccess: (found) => {
      setBooking(found);
      setBanner({ tone: 'success', msg: `Reservation ${found.reference} located for ${found.guest.first_name} ${found.guest.last_name}.` });
    },
    onError: (err) => setBanner({ tone: 'error', msg: err instanceof Error ? err.message : 'Reservation not found.' }),
  });

  const checkInMut = useMutation({
    mutationFn: () =>
      apiRequest<{ checked_in: boolean; requires_payment: boolean; booking: KioskBookingDto }>('/public/kiosk/check-in', {
        method: 'POST',
        body: JSON.stringify({
          reference,
          last_name: lastName,
          id_type: idType,
          ...(idNumber ? { id_number: idNumber } : {}),
        }),
      }),
    onSuccess: (res) => {
      setBooking(res.booking);
      setBanner({
        tone: 'success',
        msg: res.checked_in
          ? `Key dispensed! Proceed directly to Suite ${res.booking.booking_rooms[0]?.room?.number ?? 'Assigned'}.`
          : res.requires_payment
          ? 'Please clear your cashless folio balance below to dispense your suite key.'
          : 'Pre-arrival ID verified cleanly.',
      });
    },
    onError: (err) => setBanner({ tone: 'error', msg: err instanceof Error ? err.message : 'Self check-in could not complete.' }),
  });

  return (
    <PublicLayout>
      <div className="mx-auto max-w-3xl px-4 py-12 space-y-6 sm:px-6">
        <div className="text-center space-y-2">
          <div className="inline-flex items-center gap-2 rounded-pill border border-champagne/40 bg-champagne/10 px-3 py-1 text-xs font-semibold uppercase tracking-label text-champagne-deep">
            <QrCode className="h-3.5 w-3.5" aria-hidden="true" />
            <span>Contactless Lobby Terminal</span>
          </div>
          <h1 className="font-serif text-4xl font-medium text-ink">Express Self Check-In &amp; Key Dispenser</h1>
          <p className="text-sm text-ink-muted">Retrieve your reservation, verify government ID, settle cashlessly, and activate your mobile suite key.</p>
        </div>

        {banner && <StatusBanner tone={banner.tone} message={banner.msg} />}

        <Card className="p-6 space-y-4">
          <form
            onSubmit={(e) => {
              e.preventDefault();
              lookupMut.mutate();
            }}
            className="grid gap-3 sm:grid-cols-3 text-xs"
          >
            <div>
              <label htmlFor="kiosk-ref" className="block font-medium text-ink-muted">Booking Reference</label>
              <input id="kiosk-ref" required value={reference} onChange={(e) => setReference(e.target.value)} placeholder="AUR-2026-0104" className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2 font-mono uppercase" />
            </div>
            <div>
              <label htmlFor="kiosk-ln" className="block font-medium text-ink-muted">Guest Surname</label>
              <input id="kiosk-ln" required value={lastName} onChange={(e) => setLastName(e.target.value)} placeholder="Beaumont" className="mt-1 w-full rounded-control border border-border bg-surface px-3 py-2" />
            </div>
            <div className="flex items-end">
              <Button type="submit" loading={lookupMut.isPending} className="w-full">
                <Search className="h-4 w-4" aria-hidden="true" />
                <span>Find Stay</span>
              </Button>
            </div>
          </form>
        </Card>

        {booking && (
          <Card className="p-6 space-y-5">
            <div className="flex flex-wrap items-center justify-between gap-2 border-b border-border pb-4">
              <div>
                <div className="font-mono text-xs text-ink-muted">{booking.reference}</div>
                <h2 className="font-serif text-2xl font-medium text-ink">
                  {booking.guest.first_name} {booking.guest.last_name} · {booking.booking_rooms[0]?.room_type?.name}
                </h2>
                <div className="text-xs text-ink-muted">
                  Suite {booking.booking_rooms[0]?.room?.number ?? 'Allocating'} &middot; {booking.check_in_date.slice(0, 10)} → {booking.check_out_date.slice(0, 10)}
                </div>
              </div>
              <Badge tone={booking.status === 'checked_in' ? 'success' : 'champagne'}>{booking.status.replace('_', ' ')}</Badge>
            </div>

            {booking.digital_key_code && (
              <div className="flex items-center justify-between rounded-control border border-champagne/40 bg-champagne/10 p-4">
                <div className="flex items-center gap-3">
                  <KeyRound className="h-6 w-6 text-champagne-deep" aria-hidden="true" />
                  <div>
                    <div className="text-xs uppercase tracking-label text-ink-muted">Active Suite Key &amp; Lock Code</div>
                    <div className="font-mono text-2xl font-bold tracking-widest text-ink">{booking.digital_key_code}</div>
                  </div>
                </div>
                <span className="inline-flex items-center gap-1 text-xs font-semibold text-status-success">
                  <CheckCircle2 className="h-4 w-4" /> Suite Ready
                </span>
              </div>
            )}

            {!booking.digital_check_in_completed_at && (
              <div className="grid gap-3 sm:grid-cols-2 text-xs">
                <div>
                  <label htmlFor="kiosk-idtype" className="block text-ink-muted">Government ID Document</label>
                  <select id="kiosk-idtype" value={idType} onChange={(e) => setIdType(e.target.value as typeof idType)} className="mt-1 w-full rounded border border-border bg-surface px-3 py-2">
                    <option value="passport">International Passport</option>
                    <option value="national_id">National ID</option>
                    <option value="drivers_license">Driver&apos;s License</option>
                  </select>
                </div>
                <div>
                  <label htmlFor="kiosk-idnum" className="block text-ink-muted">ID / Passport Number</label>
                  <input id="kiosk-idnum" value={idNumber} onChange={(e) => setIdNumber(e.target.value)} placeholder="Passport or ID number" className="mt-1 w-full rounded border border-border bg-surface px-3 py-2 font-mono" />
                </div>
              </div>
            )}

            {booking.primary_folio && Number(booking.primary_folio.balance) > 0 && (
              <div className="rounded-control border border-border bg-surface-subtle p-4 space-y-3">
                <div className="flex items-center justify-between text-xs font-semibold">
                  <span>Folio Balance Required Prior to Key Issue</span>
                  <span className="font-mono text-sm text-ink">{formatMoney(booking.primary_folio.balance, currency)}</span>
                </div>
                <CashlessPaymentWidget
                  endpoint={`/public/bookings/${booking.uuid}/pay`}
                  amountDue={Number(booking.primary_folio.balance)}
                  onCompleted={() => lookupMut.mutate()}
                />
              </div>
            )}

            {booking.status !== 'checked_in' && (
              <Button onClick={() => checkInMut.mutate()} loading={checkInMut.isPending} className="w-full">
                <Sparkles className="h-4 w-4" aria-hidden="true" />
                <span>Complete Contactless Check-In &amp; Dispense Digital Key</span>
              </Button>
            )}
          </Card>
        )}
      </div>
    </PublicLayout>
  );
}
