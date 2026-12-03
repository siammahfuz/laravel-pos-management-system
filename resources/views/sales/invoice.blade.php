<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice {{ $sale->invoice_no }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f1f5f9; margin: 0; padding: 24px; color: #1e293b; font-size: 13px; }
        .sheet { max-width: 820px; margin: 0 auto; background: #fff; border-radius: 10px; padding: 40px; box-shadow: 0 10px 30px rgba(15,23,42,.08); }
        .top { display: flex; justify-content: space-between; gap: 24px; border-bottom: 2px solid #4f46e5; padding-bottom: 20px; }
        .brand h1 { margin: 0 0 4px; font-size: 22px; color: #4f46e5; }
        .brand p, .meta p { margin: 2px 0; color: #64748b; }
        .meta { text-align: right; }
        .meta h2 { margin: 0 0 6px; font-size: 20px; letter-spacing: .06em; text-transform: uppercase; color: #0f172a; }
        .parties { display: flex; justify-content: space-between; gap: 24px; margin: 26px 0; }
        .parties h3 { margin: 0 0 6px; font-size: 11px; text-transform: uppercase; letter-spacing: .08em; color: #94a3b8; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.items th { text-align: left; background: #f8fafc; color: #475569; font-size: 11px; text-transform: uppercase; letter-spacing: .05em; padding: 10px 8px; border-bottom: 1px solid #e2e8f0; }
        table.items td { padding: 10px 8px; border-bottom: 1px solid #eef2f7; }
        table.items .num { text-align: right; }
        .totals { margin-left: auto; width: 320px; margin-top: 18px; }
        .totals table { width: 100%; border-collapse: collapse; }
        .totals td { padding: 6px 8px; }
        .totals td:last-child { text-align: right; }
        .totals tr.grand td { border-top: 2px solid #e2e8f0; font-size: 16px; font-weight: 700; padding-top: 12px; }
        .footer { margin-top: 40px; padding-top: 16px; border-top: 1px dashed #cbd5e1; color: #64748b; font-size: 11px; text-align: center; }
        .badge { display: inline-block; padding: 3px 9px; border-radius: 20px; font-size: 11px; font-weight: 600; }
        .paid { background: #d1fae5; color: #047857; }
        .partial { background: #fef3c7; color: #b45309; }
        .unpaid { background: #fee2e2; color: #b91c1c; }
        .toolbar { max-width: 820px; margin: 0 auto 14px; display: flex; justify-content: flex-end; gap: 8px; }
        .btn { border: 0; background: #4f46e5; color: #fff; padding: 9px 18px; border-radius: 8px; cursor: pointer; font-size: 13px; text-decoration: none; display: inline-block; }
        .btn.light { background: #e2e8f0; color: #0f172a; }
        @media print {
            body { background: #fff; padding: 0; }
            .sheet { box-shadow: none; border-radius: 0; padding: 0; max-width: 100%; }
            .toolbar, .no-print { display: none !important; }
            @page { margin: 16mm; }
        }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <a href="{{ route('sales.show', $sale) }}" class="btn light">Back</a>
        <button class="btn" onclick="window.print()">Print Invoice</button>
    </div>

    <div class="sheet">
        <div class="top">
            <div class="brand">
                @if (setting('company_logo') && setting('receipt_show_logo', '1') === '1')
                    <img src="{{ asset('storage/'.setting('company_logo')) }}" alt="" style="height:48px;margin-bottom:8px;">
                @endif
                <h1>{{ setting('company_name', 'POS System') }}</h1>
                <p>{{ setting('company_address', '') }}</p>
                <p>{{ setting('company_phone', '') }} @if(setting('company_email')) · {{ setting('company_email') }} @endif</p>
                @if(setting('company_website'))<p>{{ setting('company_website') }}</p>@endif
            </div>
            <div class="meta">
                <h2>Invoice</h2>
                <p><strong>{{ $sale->invoice_no }}</strong></p>
                <p>{{ $sale->sale_date?->format('d M Y, H:i') }}</p>
                <p class="badge {{ $sale->payment_status }}">{{ ucfirst($sale->payment_status) }}</p>
            </div>
        </div>

        <div class="parties">
            <div>
                <h3>Billed To</h3>
                @if ($sale->customer)
                    <strong>{{ $sale->customer->name }}</strong>
                    <p>{{ $sale->customer->phone ?? '' }}</p>
                    <p>{{ $sale->customer->email ?? '' }}</p>
                    <p>{{ $sale->customer->address ?? '' }}</p>
                @else
                    <strong>Walk-in Customer</strong>
                @endif
            </div>
            <div style="text-align:right;">
                <h3>Details</h3>
                <p>Warehouse: {{ $sale->warehouse?->name }}</p>
                <p>Cashier: {{ $sale->user?->name }}</p>
                @if($sale->customer)
                    <p>Balance: {{ money((float) $sale->customer->balance) }}</p>
                @endif
            </div>
        </div>

        <table class="items">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Description</th>
                    <th class="num">Qty</th>
                    <th class="num">Unit Price</th>
                    <th class="num">Discount</th>
                    <th class="num">Tax</th>
                    <th class="num">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($sale->items as $item)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>
                            <strong>{{ $item->product?->name }}</strong>
                            <div style="color:#94a3b8;font-size:11px;">{{ $item->product?->sku }}</div>
                        </td>
                        <td class="num">{{ number_format((float) $item->quantity, 2) }}</td>
                        <td class="num">{{ money((float) $item->unit_price) }}</td>
                        <td class="num">{{ money((float) $item->discount_amount) }}</td>
                        <td class="num">{{ money((float) $item->tax_amount) }}</td>
                        <td class="num">{{ money((float) $item->total) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totals">
            <table>
                <tr><td>Subtotal</td><td>{{ money((float) $sale->subtotal) }}</td></tr>
                <tr><td>Discount</td><td>-{{ money((float) $sale->discount_amount) }}</td></tr>
                <tr><td>Tax</td><td>{{ money((float) $sale->tax_amount) }}</td></tr>
                <tr><td>Shipping</td><td>{{ money((float) $sale->shipping_amount) }}</td></tr>
                <tr class="grand"><td>Grand Total</td><td>{{ money((float) $sale->grand_total) }}</td></tr>
                <tr><td>Paid</td><td>{{ money((float) $sale->paid_amount) }}</td></tr>
                <tr><td>Due</td><td>{{ money((float) $sale->due_amount) }}</td></tr>
            </table>
        </div>

        @if ($sale->note)
            <p style="margin-top:24px;color:#64748b;"><strong>Note:</strong> {{ $sale->note }}</p>
        @endif

        <div class="footer">
            {{ setting('invoice_footer', 'Thank you for your business!') }}
        </div>
    </div>
</body>
</html>
