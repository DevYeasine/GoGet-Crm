<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
  body { font-family: DejaVu Sans, sans-serif; font-size: 13px; color: #1a1a2e; margin: 0; padding: 0; }
  .page { padding: 40px; }
  .header { display: flex; justify-content: space-between; margin-bottom: 32px; border-bottom: 3px solid #16a34a; padding-bottom: 20px; }
  .firm-name { font-size: 22px; font-weight: bold; color: #16a34a; }
  .invoice-title { font-size: 28px; font-weight: bold; color: #1a1a2e; text-align: right; }
  .invoice-number { font-size: 14px; color: #6b7280; text-align: right; }
  .section { margin-bottom: 24px; }
  .section-title { font-size: 11px; font-weight: bold; text-transform: uppercase; color: #6b7280; margin-bottom: 6px; letter-spacing: 0.05em; }
  .client-name { font-size: 16px; font-weight: bold; }
  .meta-grid { display: flex; gap: 40px; margin-bottom: 24px; }
  .meta-item label { font-size: 11px; color: #6b7280; text-transform: uppercase; display: block; margin-bottom: 2px; }
  .meta-item span { font-size: 13px; font-weight: 600; }
  table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
  thead tr { background: #f3f4f6; }
  th { padding: 10px 12px; text-align: left; font-size: 11px; font-weight: bold; text-transform: uppercase; color: #6b7280; }
  td { padding: 10px 12px; border-bottom: 1px solid #e5e7eb; }
  .text-right { text-align: right; }
  .totals { width: 260px; margin-left: auto; }
  .totals tr td { border: none; padding: 4px 8px; }
  .totals .total-row td { font-size: 15px; font-weight: bold; border-top: 2px solid #16a34a; padding-top: 8px; }
  .status-badge { display: inline-block; padding: 3px 10px; border-radius: 4px; font-size: 11px; font-weight: bold; }
  .status-Pending { background: #fef9c3; color: #854d0e; }
  .status-Paid { background: #dcfce7; color: #166534; }
  .status-Partial { background: #dbeafe; color: #1e40af; }
  .status-Overdue { background: #fee2e2; color: #991b1b; }
  .footer { margin-top: 40px; padding-top: 16px; border-top: 1px solid #e5e7eb; font-size: 11px; color: #9ca3af; text-align: center; }
  .notes-box { background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 12px; font-size: 12px; color: #374151; }
</style>
</head>
<body>
<div class="page">

  <!-- Header -->
  <div class="header">
    <div>
      <div class="firm-name">{{ config('app.name', 'Your Firm') }}</div>
      <div style="color:#6b7280; margin-top:4px; font-size:12px;">Tax &amp; Accounting Services</div>
    </div>
    <div>
      <div class="invoice-title">INVOICE</div>
      <div class="invoice-number">{{ $invoice->invoice_number }}</div>
      <div style="margin-top:8px;">
        <span class="status-badge status-{{ $invoice->payment_status }}">{{ $invoice->payment_status }}</span>
      </div>
    </div>
  </div>

  <!-- Bill To + Dates -->
  <div style="display:flex; justify-content:space-between; margin-bottom:28px;">
    <div>
      <div class="section-title">Bill To</div>
      @if($invoice->client)
        <div class="client-name">{{ $invoice->client->legal_name }}</div>
        @if($invoice->client->primary_email)
          <div style="color:#6b7280; margin-top:2px;">{{ $invoice->client->primary_email }}</div>
        @endif
        @if($invoice->client->primary_phone)
          <div style="color:#6b7280;">{{ $invoice->client->primary_phone }}</div>
        @endif
        @if($invoice->client->city)
          <div style="color:#6b7280;">{{ $invoice->client->city }}@if($invoice->client->province), {{ $invoice->client->province }}@endif</div>
        @endif
      @endif
    </div>
    <div style="text-align:right;">
      <table style="width:auto; margin-left:auto;">
        <tr>
          <td style="color:#6b7280; font-size:11px; padding:3px 8px; border:none;">Invoice Date</td>
          <td style="font-weight:600; padding:3px 8px; border:none;">{{ $invoice->invoice_date?->format('M j, Y') ?? '—' }}</td>
        </tr>
        <tr>
          <td style="color:#6b7280; font-size:11px; padding:3px 8px; border:none;">Due Date</td>
          <td style="font-weight:600; padding:3px 8px; border:none;">{{ $invoice->due_date?->format('M j, Y') ?? '—' }}</td>
        </tr>
        @if($invoice->filed_date)
        <tr>
          <td style="color:#6b7280; font-size:11px; padding:3px 8px; border:none;">Payment Date</td>
          <td style="font-weight:600; padding:3px 8px; border:none;">{{ $invoice->filed_date?->format('M j, Y') }}</td>
        </tr>
        @endif
      </table>
    </div>
  </div>

  <!-- Line Items -->
  <table>
    <thead>
      <tr>
        <th>Description</th>
        <th class="text-right" style="width:80px;">Qty</th>
        <th class="text-right" style="width:100px;">Rate</th>
        <th class="text-right" style="width:110px;">Amount</th>
      </tr>
    </thead>
    <tbody>
      @foreach($invoice->line_items ?? [] as $item)
      <tr>
        <td>{{ $item['description'] ?? '' }}</td>
        <td class="text-right">{{ $item['quantity'] ?? 1 }}</td>
        <td class="text-right">${{ number_format($item['unit_price'] ?? $item['rate'] ?? 0, 2) }}</td>
        <td class="text-right">${{ number_format(($item['quantity'] ?? 1) * ($item['unit_price'] ?? $item['rate'] ?? 0), 2) }}</td>
      </tr>
      @endforeach
    </tbody>
  </table>

  <!-- Totals -->
  <table class="totals">
    <tr>
      <td style="color:#6b7280;">Subtotal</td>
      <td class="text-right">${{ number_format($invoice->subtotal ?? 0, 2) }}</td>
    </tr>
    @if(($invoice->tax_rate ?? 0) > 0)
    <tr>
      <td style="color:#6b7280;">Tax ({{ round(($invoice->tax_rate ?? 0) * 100, 1) }}%)</td>
      <td class="text-right">${{ number_format($invoice->tax_amount ?? 0, 2) }}</td>
    </tr>
    @endif
    <tr class="total-row">
      <td>Total</td>
      <td class="text-right">${{ number_format($invoice->total_amount ?? 0, 2) }}</td>
    </tr>
    @if(($invoice->amount_paid ?? 0) > 0)
    <tr>
      <td style="color:#6b7280;">Amount Paid</td>
      <td class="text-right" style="color:#16a34a;">-${{ number_format($invoice->amount_paid, 2) }}</td>
    </tr>
    <tr>
      <td style="font-weight:bold;">Balance Due</td>
      <td class="text-right" style="font-weight:bold;">${{ number_format($invoice->balance_due ?? 0, 2) }}</td>
    </tr>
    @endif
  </table>

  <!-- Notes / Terms -->
  @if($invoice->notes || $invoice->terms)
  <div class="section" style="margin-top:24px;">
    @if($invoice->notes)
    <div class="section-title">Notes</div>
    <div class="notes-box" style="margin-bottom:12px;">{{ $invoice->notes }}</div>
    @endif
    @if($invoice->terms)
    <div class="section-title">Terms</div>
    <div class="notes-box">{{ $invoice->terms }}</div>
    @endif
  </div>
  @endif

  <div class="footer">
    Thank you for your business. Questions? Contact us at {{ config('mail.from.address', 'info@yourfirm.com') }}
  </div>

</div>
</body>
</html>
