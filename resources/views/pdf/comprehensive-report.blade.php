<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Comprehensive CYC Report</title>
    <style>
        @page { margin: 22px 26px; }
        body { font-family: DejaVu Sans, sans-serif; color: #0F172A; font-size: 10px; margin: 0; }
        .header { background: #0F2D59; color: #FFFFFF; padding: 14px 18px; border-radius: 8px; border-bottom: 3px solid #F5C542; margin-bottom: 14px; }
        .header-table { width: 100%; border-collapse: collapse; }
        .header-table td { border: none; padding: 0; vertical-align: middle; }
        .logo-img { width: 48px; height: 48px; border-radius: 50%; background: #FFFFFF; padding: 2px; }
        .org { font-size: 14px; font-weight: bold; color: #FFFFFF; margin: 0; }
        .report-title { font-size: 11.5px; font-weight: bold; color: #F5C542; margin: 3px 0; }
        .meta { font-size: 9px; color: #E2E8F0; margin: 0; }
        .section-title { font-size: 11px; font-weight: bold; color: #0F2D59; text-transform: uppercase; letter-spacing: 0.05em; border-bottom: 1.5px solid #CBD5E1; padding-bottom: 4px; margin: 14px 0 8px; }
        table.kpi { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.kpi td { border: 1px solid #CBD5E1; background: #F8FAFC; padding: 8px; width: 25%; vertical-align: top; }
        .kpi-lbl { font-size: 8.5px; text-transform: uppercase; color: #64748B; font-weight: bold; }
        .kpi-val { font-size: 12.5px; font-weight: bold; color: #0F2D59; margin-top: 3px; }
        .kpi-sub { font-size: 8.5px; color: #047857; font-weight: bold; margin-top: 2px; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.data th, table.data td { border: 1px solid #CBD5E1; padding: 5px 7px; text-align: left; }
        table.data th { background: #F1F5F9; color: #0F2D59; font-size: 9px; text-transform: uppercase; }
        .right { text-align: right; }
        .footer { margin-top: 16px; font-size: 8.5px; color: #64748B; text-align: right; border-top: 1px solid #E2E8F0; padding-top: 6px; }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                <td style="width: 56px;">
                    @if(!empty($branding['logo_data_uri']))
                        <img src="{{ $branding['logo_data_uri'] }}" alt="CYC Crest" class="logo-img">
                    @endif
                </td>
                <td>
                    <p class="org">{{ $branding['organization_name'] ?? 'St. Cecilia Catholic Church — Church Youth Council' }}</p>
                    <p class="report-title">Comprehensive Operations, Membership &amp; Financial Report</p>
                    <p class="meta">
                        Period: {{ $snapshot['from_date'] }} to {{ $snapshot['to_date'] }} &bull; Currency: {{ $branding['currency'] ?? 'GHS' }} &bull; Generated: {{ $generatedAt }} &bull; By: {{ $generatedBy }}
                    </p>
                </td>
            </tr>
        </table>
    </div>

    <p class="section-title">1. Executive KPIs &amp; Growth Margins</p>
    <table class="kpi">
        <tr>
            <td>
                <div class="kpi-lbl">Active Membership</div>
                <div class="kpi-val">{{ number_format($snapshot['membership']['by_status']['active'] ?? 0) }}</div>
                <div class="kpi-sub">
                    +{{ $snapshot['growth']['new_members_current'] }} new ({{ $snapshot['growth']['membership_growth_pct'] >= 0 ? '+' : '' }}{{ $snapshot['growth']['membership_growth_pct'] }}% vs prior)
                </div>
            </td>
            <td>
                <div class="kpi-lbl">Recognized Income</div>
                <div class="kpi-val">{{ $snapshot['growth']['income_current']->format() }}</div>
                <div class="kpi-sub">
                    Growth: {{ $snapshot['growth']['income_growth_pct'] >= 0 ? '+' : '' }}{{ $snapshot['growth']['income_growth_pct'] }}% vs prior
                </div>
            </td>
            <td>
                <div class="kpi-lbl">Posted Expenses &amp; Surplus</div>
                <div class="kpi-val">{{ $snapshot['growth']['expenses_current']->format() }}</div>
                <div class="kpi-sub">
                    Net Surplus Margin: {{ $snapshot['growth']['surplus_margin_pct'] }}% ({{ $snapshot['growth']['surplus']->format() }})
                </div>
            </td>
            <td>
                <div class="kpi-lbl">Dues Collection Rate</div>
                <div class="kpi-val">{{ $snapshot['growth']['dues_collection_rate_pct'] }}%</div>
                <div class="kpi-sub">
                    Paid {{ $snapshot['finance']['dues_totals']['collected']->format() }} / {{ $snapshot['finance']['dues_totals']['expected']->format() }}
                </div>
            </td>
        </tr>
    </table>

    <p class="section-title">2. Financial &amp; Treasury Summary</p>
    <table class="data">
        <thead>
            <tr>
                <th>Ledger / Book</th>
                <th class="right">Amount / Net Balance</th>
                <th>Details</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Cash Book (1010 — Cash in Hand)</td>
                <td class="right"><strong>{{ $snapshot['finance']['cash_book']['net_formatted'] }}</strong></td>
                <td>{{ count($snapshot['finance']['cash_book']['lines']) }} posted journal line(s)</td>
            </tr>
            <tr>
                <td>Bank Book (1020 — CYC Bank Account)</td>
                <td class="right"><strong>{{ $snapshot['finance']['bank_book']['net_formatted'] }}</strong></td>
                <td>{{ count($snapshot['finance']['bank_book']['lines']) }} posted journal line(s)</td>
            </tr>
            <tr>
                <td>Operational Dues Arrears</td>
                <td class="right"><strong>{{ $snapshot['finance']['dues_totals']['outstanding']->format() }}</strong></td>
                <td>Across active member obligations</td>
            </tr>
        </tbody>
    </table>

    <p class="section-title">3. Active Membership by Society / Ministry</p>
    <table class="data">
        <thead>
            <tr>
                <th>Society / Ministry</th>
                <th class="right">Active Members</th>
            </tr>
        </thead>
        <tbody>
            @forelse($snapshot['membership']['by_group'] as $grp)
                <tr>
                    <td>{{ $grp->name }}</td>
                    <td class="right">{{ number_format($grp->members_count) }}</td>
                </tr>
            @empty
                <tr><td colspan="2" style="text-align: center;">No societies configured.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="section-title">4. Events, Liturgical Roster &amp; Communications</p>
    <table class="data">
        <thead>
            <tr>
                <th>Event</th>
                <th>Date</th>
                <th>Venue</th>
                <th class="right">Registered / Attended</th>
            </tr>
        </thead>
        <tbody>
            @forelse($snapshot['events'] as $ev)
                <tr>
                    <td>{{ $ev->title }}</td>
                    <td>{{ $ev->starts_at->timezone('Africa/Accra')->format('d M Y') }}</td>
                    <td>{{ $ev->venue }}</td>
                    <td class="right">{{ $ev->registered_count }} / {{ $ev->attended_count }}</td>
                </tr>
            @empty
                <tr><td colspan="4" style="text-align: center;">No events recorded.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        {{ $branding['parish_name'] ?? 'St. Cecilia Catholic Church, Fafraha' }} &bull; Roster Duties in Period: {{ number_format($snapshot['roster_count'] ?? 0) }} &bull; Reconciled CYC Report
    </div>
</body>
</html>
