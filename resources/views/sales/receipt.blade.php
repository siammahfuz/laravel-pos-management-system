<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt {{ $sale->invoice_no }}</title>
    <style>
        @php $width = $size === '58' ? '58mm' : '80mm'; @endphp
        * { box-sizing: border-box; }
        body { margin: 0; padding: 10px; background: #f1f5f9; font-family: 'Courier New', monospace; color: #111; }
        .receipt { width: {{ $width }}; max-width: 100%; margin: 0 auto; background: #fff; padding: 10px 8px; font-size: {{ $size === '58' ? '10px' : '12px' }}; line-height: 1.35; }
        .center { text-align: center; }
        .muted { color: #555; }
        h1 { font-size: 15px; margin: 0 0 4px; }
        h2 { font-size: 12px; margin: 0 0 8px; font-weight: normal; }
        .rule { border-top: 1px dashed #999; margin: 7px 0; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; font-size: 9px; text-transform: uppercase; border-bottom: 1px solid #999; padding: 3px 0; }
        td { padding: 3px 0; vertical-align: top; }
        .num { text-align: right; white-space: nowrap; }
        .totals td { padding: 2px 0; }
        .grand td { font-weight: bold; font-size: 1.15em; border-top: 1px solid #111; padding-top: 5px; }
        .toolbar { max-width: 80mm; margin: 0 auto 10px; display: flex; gap: 6px; justify-content: center; }
        .btn { border: 0; background: #4f46e5; color: #fff; padding: 8px 14px; border-radius: 6px; cursor: pointer; font-size: 12px; text-decoration: none; }
        .btn.light { background: #e2e8f0; color: #111; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .receipt { width: {{ $width }}; padding: 0; }
        }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <a href="{{ route('sales.show', $sale) }}" class="btn light">Back</a>
        <button class="btn" onclick="window.print()">Print</button>
    </div>

    <div class="receipt">
        <div class="center">
            @if (setting('company_logo') && setting('receipt_show_logo', '1') === '1')
                <img src="{{ asset('storage/'.setting('company_logo')) }}" alt="" style="max-height:40px;margin-bottom:4px;">
            @endif
            <h1>{{ setting('company_name', 'POS System') }}</h1>
            <h2>{{ setting('company_address', '') }}</h2>
            <div class="muted">Tel: {{ setting('company_phone', 'N/A') }}</div>
        </div>

        <div class="rule"></div>

        <table>
            <tr><td>Invoice</td><td class="num">{{ $sale->invoice_no }}</td></tr>
            <tr><td>Date</td><td class="num">{{ $sale->sale_date?->format('d/m/Y H:i') }}</td></tr>
            <tr><td>Cashier</td><td class="num">{{ $sale->user?->name }}</td></tr>
            <tr><td>Customer</td><td class="num">{{ $sale->customer?->name ?? 'Walk-in' }}</td></tr>
        </table>

        <div class="rule"></div>

        <table>
            <thead><tr><th>Item</th><th class="num">Qty</th><th class="num">Amount</th></tr></thead>
            <tbody>
                @foreach ($sale->items as $item)
                    <tr>
                        <td>
                            {{ \Illuminate\Support\Str::limit($item->product?->name, 24) }}
                            <div class="muted">{{ money((float) $item->unit_price) }} each</div>
                        </td>
                        <td class="num">{{ number_format((float) $item->quantity, 2) }}</td>
                        <td class="num">{{ money((float) $item->total) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="rule"></div>

        <table class="totals">
            <tr><td>Subtotal</td><td class="num">{{ money((float) $sale->subtotal) }}</td></tr>
            @if ((float) $sale->discount_amount > 0)
                <tr><td>Discount</td><td class="num">-{{ money((float) $sale->discount_amount) }}</td></tr>
            @endif
            @if ((float) $sale->tax_amount > 0)
                <tr><td>Tax</td><td class="num">{{ money((float) $sale->tax_amount) }}</td></tr>
            @endif
            @if ((float) $sale->shipping_amount > 0)
                <tr><td>Shipping</td><td class="num">{{ money((float) $sale->shipping_amount) }}</td></tr>
            @endif
            <tr class="grand"><td>Total</td><td class="num">{{ money((float) $sale->grand_total) }}</td></tr>
            <tr><td>Paid</td><td class="num">{{ money((float) $sale->paid_amount) }}</td></tr>
            @if ((float) $sale->change_amount > 0)
                <tr><td>Change</td><td class="num">{{ money((float) $sale->change_amount) }}</td></tr>
            @endif
            @if ((float) $sale->due_amount > 0)
                <tr><td class="muted">Due</td><td class="num">{{ money((float) $sale->due_amount) }}</td></tr>
            @endif
        </table>

        <div class="rule"></div>

        <div class="center muted">
            <div>Payment: {{ ucfirst($sale->payment_status) }}</div>
            <div style="margin-top:6px;">{{ setting('invoice_footer', 'Thank you for your business!') }}</div>
            <div style="margin-top:6px;">{{ setting('company_website', '') }}</div>
        </div>
    </div>
</body>
</html>
