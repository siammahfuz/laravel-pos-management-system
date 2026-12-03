<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ ucfirst($type) }} Report</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10px; color: #1e293b; }
        .header { border-bottom: 2px solid #4f46e5; padding-bottom: 10px; margin-bottom: 14px; }
        .header table { width: 100%; }
        .brand { font-size: 18px; font-weight: bold; color: #4f46e5; }
        .right { text-align: right; }
        h2 { font-size: 15px; margin: 0 0 4px; text-transform: uppercase; letter-spacing: 1px; }
        .muted { color: #64748b; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.data th { background: #f1f5f9; padding: 6px; text-align: left; font-size: 8px; text-transform: uppercase; border-bottom: 1px solid #cbd5e1; }
        table.data td { padding: 5px 6px; border-bottom: 1px solid #e2e8f0; }
        .num { text-align: right; }
        .footer { margin-top: 20px; border-top: 1px dashed #cbd5e1; padding-top: 8px; text-align: center; color: #64748b; font-size: 8px; }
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
                    <h2>{{ ucfirst($type) }} Report</h2>
                    <div>{{ $from->format('d M Y') }} — {{ $to->format('d M Y') }}</div>
                    <div class="muted">Generated {{ now()->format('d M Y H:i') }}</div>
                </td>
            </tr>
        </table>
    </div>

    @if (! empty($summary))
        <table width="100%" style="margin-bottom:10px;">
            <tr>
                <td><strong>Gross Sales:</strong> {{ money((float) $summary['gross_sales']) }}</td>
                <td><strong>Collected:</strong> {{ money((float) $summary['paid']) }}</td>
                <td><strong>Due:</strong> {{ money((float) $summary['due']) }}</td>
                <td><strong>Profit:</strong> {{ money((float) $summary['profit']) }}</td>
            </tr>
        </table>
    @endif

    <table class="data">
        <thead>
            <tr>
                @foreach ($headers as $header)
                    <th class="{{ in_array($header, ['Quantity Sold', 'Revenue', 'Cost', 'Profit', 'Total', 'Subtotal', 'Tax', 'Quantity', 'Cost Value', 'Retail Value', 'Balance'], true) ? 'num' : '' }}">{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($row as $cell)
                        <td class="{{ is_numeric($cell) ? 'num' : '' }}">{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($headers) }}" style="text-align:center;padding:18px;" class="muted">No data for this period.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">{{ setting('company_name', 'POS System') }} · {{ setting('app_name', 'POS System') }}</div>
</body>
</html>
