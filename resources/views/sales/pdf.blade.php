<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $sale->invoice_no }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #1e293b; }
        .header { border-bottom: 2px solid #4f46e5; padding-bottom: 12px; margin-bottom: 16px; }
        .header table { width: 100%; }
        .header td { vertical-align: top; }
        .brand { font-size: 20px; font-weight: bold; color: #4f46e5; }
        .right { text-align: right; }
        h2 { font-size: 16px; letter-spacing: 2px; margin: 0 0 4px; text-transform: uppercase; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 14px; }
        table.items th { background: #f1f5f9; padding: 6px; text-align: left; font-size: 9px; text-transform: uppercase; border-bottom: 1px solid #cbd5e1; }
        table.items td { padding: 6px; border-bottom: 1px solid #e2e8f0; }
        .num { text-align: right; }
        .totals { width: 45%; margin-left: 55%; margin-top: 10px; border-collapse: collapse; }
        .totals td { padding: 4px; }
        .totals td:last-child { text-align: right; }
        .grand td { border-top: 2px solid #cbd5e1; font-weight: bold; font-size: 13px; padding-top: 8px; }
        .footer { margin-top: 30px; border-top: 1px dashed #cbd5e1; padding-top: 10px; text-align: center; color: #64748b; font-size: 9px; }
        .muted { color: #64748b; }
    </style>
</head>
<body>
    <div class="header">
        <table>
            <tr>
                <td>
                    <div class="brand">{{ setting('company_name', 'POS System') }}</div>
                    <div class="muted">{{ setting('company_address', '') }}</div>
                    <div class="muted">{{ setting('company_phone', '') }} {{ setting('company_email') ? ' · '.setting('company_email') : '' }}</div>
                </td>
                <td class="right">
                    <h2>Invoice</h2>
                    <div><strong>{{ $sale->invoice_no }}</strong></div>
                    <div class="muted">{{ $sale->sale_date?->format('d M Y, H:i') }}</div>
                    <div class="muted">Status: {{ ucfirst($sale->payment_status) }}</div>
                </td>
            </tr>
        </table>
    </div>

    <table width="100%">
        <tr>
            <td width="55%">
                <strong>Billed To</strong><br>
                {{ $sale->customer?->name ?? 'Walk-in Customer' }}<br>
                <span class="muted">{{ $sale->customer?->phone }}</span><br>
                <span class="muted">{{ $sale->customer?->email }}</span><br>
                <span class="muted">{{ $sale->customer?->address }}</span>
            </td>
            <td width="45%" class="right">
                <strong>Warehouse:</strong> {{ $sale->warehouse?->name }}<br>
                <strong>Cashier:</strong> {{ $sale->user?->name }}<br>
                @if ($sale->customer)
                    <strong>Balance:</strong> {{ money((float) $sale->customer->balance) }}
                @endif
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>#</th>
                <th>Product</th>
                <th>SKU</th>
                <th class="num">Qty</th>
                <th class="num">Price</th>
                <th class="num">Discount</th>
                <th class="num">Tax</th>
                <th class="num">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sale->items as $item)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $item->product?->name }}</td>
                    <td class="muted">{{ $item->product?->sku }}</td>
                    <td class="num">{{ number_format((float) $item->quantity, 2) }}</td>
                    <td class="num">{{ money((float) $item->unit_price) }}</td>
                    <td class="num">{{ money((float) $item->discount_amount) }}</td>
                    <td class="num">{{ money((float) $item->tax_amount) }}</td>
                    <td class="num">{{ money((float) $item->total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Subtotal</td><td>{{ money((float) $sale->subtotal) }}</td></tr>
        <tr><td>Discount</td><td>-{{ money((float) $sale->discount_amount) }}</td></tr>
        <tr><td>Tax</td><td>{{ money((float) $sale->tax_amount) }}</td></tr>
        <tr><td>Shipping</td><td>{{ money((float) $sale->shipping_amount) }}</td></tr>
        <tr class="grand"><td>Grand Total</td><td>{{ money((float) $sale->grand_total) }}</td></tr>
        <tr><td>Paid</td><td>{{ money((float) $sale->paid_amount) }}</td></tr>
        <tr><td>Due</td><td>{{ money((float) $sale->due_amount) }}</td></tr>
    </table>

    <div class="footer">{{ setting('invoice_footer', 'Thank you for your business!') }}</div>
</body>
</html>
