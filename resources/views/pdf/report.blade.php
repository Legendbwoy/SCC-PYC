<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $dataset['title'] }}</title>
    <style>
        @page { margin: 24px 28px; }
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; font-size: 10.5px; margin: 0; }
        .header { background: #0F2D59; color: #ffffff; padding: 14px 18px; border-radius: 8px; border-bottom: 3px solid #F5C542; margin-bottom: 16px; }
        .header-table { width: 100%; border-collapse: collapse; }
        .header-table td { border: none; padding: 0; vertical-align: middle; }
        .logo-img { width: 46px; height: 46px; border-radius: 50%; background: #ffffff; padding: 2px; }
        .org { font-size: 14px; font-weight: bold; color: #ffffff; margin: 0; }
        .report-title { font-size: 12px; font-weight: bold; color: #F5C542; margin: 3px 0; }
        .meta { font-size: 9.5px; color: #e2e8f0; margin: 0; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.data th, table.data td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        table.data th { background: #f1f5f9; color: #0F2D59; font-size: 9.5px; text-transform: uppercase; }
        .footer { margin-top: 18px; font-size: 9px; color: #64748b; text-align: right; border-top: 1px solid #e2e8f0; padding-top: 8px; }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                <td style="width: 54px;">
                    @if(!empty($branding['logo_data_uri']))
                        <img src="{{ $branding['logo_data_uri'] }}" alt="CYC Crest" class="logo-img">
                    @endif
                </td>
                <td>
                    <p class="org">{{ $branding['organization_name'] ?? 'St. Cecilia Catholic Church — Church Youth Council' }}</p>
                    <p class="report-title">{{ $dataset['title'] }}</p>
                    <p class="meta">
                        Period: {{ $dataset['period_label'] }} &bull; Currency: GHS &bull; Generated: {{ $generatedAt }} &bull; By: {{ $generatedBy }}
                    </p>
                </td>
            </tr>
        </table>
    </div>

    <table class="data">
        <thead>
            <tr>
                @foreach($dataset['headers'] as $header)
                    <th>{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($dataset['rows'] as $row)
                <tr>
                    @foreach($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($dataset['headers']) }}" style="text-align: center;">No records for the selected period.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Derived from authoritative St. Cecilia CYC records &bull; Double-entry ledger reconciled
    </div>
</body>
</html>
