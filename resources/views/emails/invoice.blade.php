<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        body    { font-family: Arial, sans-serif; color: #333; margin: 0; padding: 0; background: #f5f5f5; }
        .wrap   { max-width: 680px; margin: 0 auto; background: #fff; padding: 32px; }
        h1      { font-size: 24px; color: #111; margin: 0 0 4px; }
        .meta   { font-size: 13px; color: #666; margin-bottom: 28px; }
        table   { width: 100%; border-collapse: collapse; margin: 20px 0; font-size: 14px; }
        th      { background: #f0f0f0; text-align: left; padding: 8px 10px; font-weight: 600; }
        td      { padding: 8px 10px; border-bottom: 1px solid #eee; }
        td.num  { text-align: right; }
        .totals { width: 260px; margin-left: auto; font-size: 14px; }
        .totals tr td { border: none; padding: 4px 10px; }
        .totals .grand td { font-weight: bold; font-size: 16px; border-top: 2px solid #333; padding-top: 8px; }
        .badge  { display: inline-block; padding: 3px 10px; border-radius: 12px; font-size: 12px; font-weight: 600; }
        .paid   { background: #d1fae5; color: #065f46; }
        .unpaid { background: #fee2e2; color: #991b1b; }
        .partial{ background: #fef3c7; color: #92400e; }
        .overdue{ background: #fecaca; color: #7f1d1d; }
        .footer { margin-top: 32px; font-size: 12px; color: #999; border-top: 1px solid #eee; padding-top: 12px; }
    </style>
</head>
<body>
<div class="wrap">
    <h1>Invoice {{ $invoice->invoice_number }}</h1>
    <div class="meta">
        Issued: {{ $invoice->issue_date->format('M d, Y') }} &nbsp;|&nbsp;
        Due: {{ $invoice->due_date->format('M d, Y') }} &nbsp;|&nbsp;
        Status:
        <span class="badge {{ match($invoice->payment_status) {
            'paid'           => 'paid',
            'partially_paid' => 'partial',
            'overdue'        => 'overdue',
            default          => 'unpaid',
        } }}">{{ ucfirst(str_replace('_', ' ', $invoice->payment_status)) }}</span>
    </div>

    <p>Dear {{ $invoice->client->name ?? 'Valued Client' }},</p>
    <p>Please find your invoice details below. Payment is due by <strong>{{ $invoice->due_date->format('M d, Y') }}</strong>.</p>

    <table>
        <thead>
            <tr>
                <th>Description</th>
                <th class="num">Qty</th>
                <th class="num">Unit Price</th>
                <th class="num">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->line_items as $item)
            <tr>
                <td>{{ $item['description'] }}</td>
                <td class="num">{{ $item['quantity'] }}</td>
                <td class="num">${{ number_format($item['unit_price'], 2) }}</td>
                <td class="num">${{ number_format($item['total'], 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Subtotal</td><td class="num">${{ number_format($invoice->subtotal, 2) }}</td></tr>
        @if ($invoice->tax_amount > 0)
        <tr><td>Tax</td><td class="num">${{ number_format($invoice->tax_amount, 2) }}</td></tr>
        @endif
        <tr><td>Total</td><td class="num">${{ number_format($invoice->total_amount, 2) }}</td></tr>
        @if ($invoice->amount_paid > 0)
        <tr><td>Amount Paid</td><td class="num">-${{ number_format($invoice->amount_paid, 2) }}</td></tr>
        @endif
        <tr class="grand"><td>Balance Due</td><td class="num">${{ number_format($invoice->balance_due, 2) }}</td></tr>
    </table>

    @if ($invoice->notes)
    <p style="font-size:13px; color:#555;"><strong>Notes:</strong> {{ $invoice->notes }}</p>
    @endif

    <div class="footer">
        {{ config('app.name') }} &mdash; This is an automated invoice notification.
    </div>
</div>
</body>
</html>
