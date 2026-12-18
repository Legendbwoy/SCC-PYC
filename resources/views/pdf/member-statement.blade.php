<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Contribution Statement — {{ $member->member_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0F172A; margin: 28px; }
        .header { border-bottom: 2px solid #0F2D59; padding-bottom: 12px; margin-bottom: 18px; }
        .header-table { width: 100%; border-collapse: collapse; }
        .logo { width: 54px; height: 54px; border-radius: 50%; object-fit: contain; }
        .org { font-size: 15px; font-weight: 700; color: #0F2D59; margin: 0; }
        .sub { font-size: 10px; color: #475569; margin: 2px 0 0; }
        .meta { background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 8px; padding: 12px; margin-bottom: 16px; }
        .meta-table { width: 100%; border-collapse: collapse; }
        .meta-table td { padding: 3px 6px; font-size: 10.5px; }
        .kpi-table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .kpi-box { border: 1px solid #CBD5E1; background: #F8FAFC; padding: 10px; text-align: center; }
        .kpi-label { font-size: 9px; text-transform: uppercase; color: #64748B; font-weight: 700; }
        .kpi-val { font-size: 13px; font-weight: 700; color: #0F2D59; margin-top: 4px; }
        .ledger { width: 100%; border-collapse: collapse; }
        .ledger th { background: #0F2D59; color: #FFFFFF; padding: 7px 8px; text-align: left; font-size: 9.5px; text-transform: uppercase; }
        .ledger td { border-bottom: 1px solid #E2E8F0; padding: 7px 8px; font-size: 10px; }
        .right { text-align: right; }
        .footer { margin-top: 22px; font-size: 9px; color: #64748B; border-top: 1px solid #E2E8F0; padding-top: 8px; }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                <td style="width: 64px;">
                    @if(!empty($branding['logo_data_uri']))
                        <img src="{{ $branding['logo_data_uri'] }}" alt="Logo" class="logo">
                    @endif
                </td>
                <td>
                    <p class="org">{{ $branding['organization_name'] ?? 'St. Cecilia Catholic Church Youth Council' }}</p>
                    <p class="sub">Official Member Dues &amp; Contributions Statement &bull; Generated {{ now('Africa/Accra')->format('d M Y, H:i') }}</p>
                </td>
            </tr>
        </table>
    </div>

    <div class="meta">
        <table class="meta-table">
            <tr>
                <td><strong>Member Name:</strong> {{ $member->fullName() }}</td>
                <td><strong>Member Number:</strong> {{ $member->member_number }}</td>
            </tr>
            <tr>
                <td><strong>Email:</strong> {{ $member->email ?? 'N/A' }}</td>
                <td><strong>Phone:</strong> {{ $member->phone ?? 'N/A' }}</td>
            </tr>
        </table>
    </div>

    <table class="kpi-table">
        <tr>
            <td class="kpi-box">
                <div class="kpi-label">Total Billed</div>
                <div class="kpi-val">{{ $statement['total_billed']->format() }}</div>
            </td>
            <td class="kpi-box">
                <div class="kpi-label">Total Paid</div>
                <div class="kpi-val" style="color: #047857;">{{ $statement['total_paid']->format() }}</div>
            </td>
            <td class="kpi-box">
                <div class="kpi-label">Arrears Due</div>
                <div class="kpi-val" style="color: #B45309;">{{ $statement['arrears_due']->format() }}</div>
            </td>
            <td class="kpi-box">
                <div class="kpi-label">Net Outstanding</div>
                <div class="kpi-val">{{ $statement['total_outstanding']->format() }}</div>
            </td>
        </tr>
    </table>

    <table class="ledger">
        <thead>
            <tr>
                <th>Period / Campaign</th>
                <th>Due Date</th>
                <th class="right">Billed</th>
                <th class="right">Paid</th>
                <th class="right">Waived</th>
                <th class="right">Balance</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($statement['obligations'] as $ob)
                <tr>
                    <td>{{ $ob->campaign?->title ?? 'Monthly Dues' }} ({{ $ob->period_key ?? 'One-off' }})</td>
                    <td>{{ $ob->due_date?->format('d M Y') ?? '—' }}</td>
                    <td class="right">{{ $ob->amountMoney()->format() }}</td>
                    <td class="right">{{ $ob->paidMoney()->format() }}</td>
                    <td class="right">{{ $ob->waivedMoney()->format() }}</td>
                    <td class="right"><strong>{{ $ob->outstandingMoney()->format() }}</strong></td>
                    <td style="text-transform: capitalize;">{{ str_replace('_', ' ', (string) $ob->status->value) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align: center; color: #64748B; padding: 16px;">No contribution obligations recorded yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Issued electronically by {{ $branding['short_name'] ?? 'SCC-CYC' }} Portal &bull; {{ $branding['address'] ?? 'Fafraha, Accra' }}
    </div>
</body>
</html>
