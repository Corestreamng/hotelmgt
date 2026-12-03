<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Receipt {{ $receipt->receipt_number }}</title>
<style>
  body { font-family: DejaVu Sans, sans-serif; color: #1c1917; font-size: 12px; line-height: 1.5; margin: 0; padding: 32px; }
  .header { border-bottom: 2px solid #1b342b; padding-bottom: 16px; margin-bottom: 24px; display: flex; justify-content: space-between; }
  .brand { font-size: 22px; letter-spacing: 3px; text-transform: uppercase; color: #1b342b; font-weight: bold; }
  .subtitle { font-size: 10px; letter-spacing: 2px; text-transform: uppercase; color: #8c7046; margin-top: 2px; }
  .duplicate-banner { background: #fef3c7; color: #92400e; border: 1px solid #d97706; padding: 6px 12px; font-size: 10px; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 16px; }
  .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
  .meta-table td { padding: 4px 0; vertical-align: top; }
  .items-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
  .items-table th { text-align: left; border-bottom: 1px solid #d6d3d1; padding: 8px 4px; font-size: 10px; text-transform: uppercase; letter-spacing: 1px; color: #57534e; }
  .items-table td { border-bottom: 1px solid #f5f5f4; padding: 8px 4px; }
  .num { text-align: right; font-variant-numeric: tabular-nums; }
  .totals { width: 45%; margin-left: auto; border-collapse: collapse; }
  .totals td { padding: 5px 4px; }
  .totals .grand { border-top: 2px solid #1b342b; font-weight: bold; font-size: 14px; color: #1b342b; }
  .footer { margin-top: 32px; border-top: 1px solid #e7e5e4; padding-top: 12px; font-size: 10px; color: #78716c; }
  .hash { font-family: DejaVu Sans Mono, monospace; font-size: 9px; word-break: break-all; color: #57534e; margin-top: 6px; }
</style>
</head>
<body>
  <div class="header">
    <div>
      <div class="brand">Maison Aurelia</div>
      <div class="subtitle">Official Cashless Payment Receipt</div>
      <div style="margin-top:6px; color:#57534e;">14 Bourdillon Crescent, Ikoyi, Lagos &middot; +234 1 271 8400</div>
    </div>
    <div style="text-align:right;">
      <div style="font-size:16px; font-weight:bold; color:#1b342b;">{{ $receipt->receipt_number }}</div>
      <div>Issued: {{ $receipt->issued_at->format('d M Y, H:i T') }}</div>
      <div>Folio: {{ $folio->folio_number }}</div>
      <div>Booking: {{ $booking->reference }}</div>
    </div>
  </div>

  @if($isDuplicate)
  <div class="duplicate-banner">
    Duplicate Copy &mdash; Reprint #{{ $receipt->print_count }} (Original issued {{ $receipt->issued_at->format('d M Y H:i') }})
  </div>
  @endif

  <table class="meta-table">
    <tr>
      <td style="width:50%;">
        <strong>Guest</strong><br>
        {{ $booking->guest->full_name }}<br>
        {{ $booking->guest->email }}<br>
        @if($booking->guest->corporate_account_name)
          Corporate: {{ $booking->guest->corporate_account_name }}
        @endif
      </td>
      <td style="width:50%; text-align:right;">
        <strong>Payment Details</strong><br>
        Method: {{ strtoupper(str_replace('_', ' ', $receipt->payment_method)) }}<br>
        Gateway: {{ strtoupper($payment->gateway) }}<br>
        Reference: {{ $receipt->payment_reference }}<br>
        Cashier: {{ $receipt->issuedBy?->name ?? 'Online Checkout' }}
      </td>
    </tr>
  </table>

  <table class="items-table">
    <thead>
      <tr>
        <th>Description</th>
        <th class="num">Qty</th>
        <th class="num">Unit</th>
        <th class="num">Total ({{ $receipt->currency }})</th>
      </tr>
    </thead>
    <tbody>
      @foreach($folio->items->where('is_voided', false) as $item)
      <tr>
        <td>{{ $item->description }}</td>
        <td class="num">{{ $item->quantity }}</td>
        <td class="num">{{ number_format((float)$item->unit_price, 2) }}</td>
        <td class="num">{{ number_format((float)$item->total_amount, 2) }}</td>
      </tr>
      @endforeach
    </tbody>
  </table>

  <table class="totals">
    <tr>
      <td>Folio Subtotal</td>
      <td class="num">{{ $receipt->currency }} {{ number_format((float)$receipt->subtotal, 2) }}</td>
    </tr>
    <tr>
      <td>VAT (7.5%)</td>
      <td class="num">{{ $receipt->currency }} {{ number_format((float)$receipt->tax_amount, 2) }}</td>
    </tr>
    <tr>
      <td>Service Charge (10%)</td>
      <td class="num">{{ $receipt->currency }} {{ number_format((float)$receipt->service_charge_amount, 2) }}</td>
    </tr>
    <tr class="grand">
      <td>Amount Paid</td>
      <td class="num">{{ $receipt->currency }} {{ number_format((float)$receipt->total_paid, 2) }}</td>
    </tr>
    <tr>
      <td>Remaining Folio Balance</td>
      <td class="num">{{ $receipt->currency }} {{ number_format((float)$folio->balance, 2) }}</td>
    </tr>
  </table>

  <div class="footer">
    <div>Maison Aurelia operates strictly cashless. All payments are reconciled digitally.</div>
    <div class="hash">Verification Digest (SHA-256): {{ $receipt->verification_hash }}</div>
  </div>
</body>
</html>
