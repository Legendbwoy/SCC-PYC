<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Official Receipt {{ $receipt->receipt_number }}</title>
    <style>
        @page { margin: 28px 32px; }
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; font-size: 11.5px; line-height: 1.5; margin: 0; }
        .banner { background-color: #0F2D59; color: #ffffff; padding: 20px 22px; border-radius: 10px; border-bottom: 4px solid #F5C542; }
        .banner-table { width: 100%; border-collapse: collapse; }
        .banner-table td { border: none; padding: 0; vertical-align: middle; }
        .logo-box { width: 68px; }
        .logo-img { width: 56px; height: 56px; border-radius: 50%; background: #ffffff; padding: 2px; }
        .org-title { font-size: 16px; font-weight: bold; color: #ffffff; margin: 0; letter-spacing: 0.2px; }
        .parish-sub { font-size: 11px; color: #bae6fd; margin: 3px 0 0 0; }
        .contact-sub { font-size: 9.5px; color: #e2e8f0; margin: 3px 0 0 0; }
        .receipt-pill { display: inline-block; background: #F5C542; color: #0F2D59; font-weight: bold; font-size: 11px; padding: 5px 12px; border-radius: 6px; letter-spacing: 0.4px; }
        .status-pill { display: inline-block; margin-top: 6px; background: #10b981; color: #ffffff; font-weight: bold; font-size: 9.5px; padding: 3px 9px; border-radius: 999px; text-transform: uppercase; }
        .section-heading { font-size: 10.5px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.8px; color: #1E549F; margin: 20px 0 8px 0; }
        .meta-table { width: 100%; border-collapse: collapse; border: 1px solid #cbd5e1; border-radius: 8px; }
        .meta-table th, .meta-table td { padding: 8px 11px; border: 1px solid #e2e8f0; text-align: left; font-size: 11px; }
        .meta-table th { background: #f8fafc; color: #475569; font-size: 9.5px; text-transform: uppercase; width: 22%; }
        .meta-table td { font-weight: bold; color: #0f172a; width: 28%; }
        .alloc-table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        .alloc-table th { background: #0F2D59; color: #ffffff; font-size: 10px; text-transform: uppercase; padding: 9px 12px; text-align: left; }
        .alloc-table td { padding: 9px 12px; border-bottom: 1px solid #e2e8f0; font-size: 11px; }
        .total-box { margin-top: 18px; padding: 14px 18px; background: #f0f9ff; border: 1.5px solid #0F2D59; border-radius: 8px; }
        .total-table { width: 100%; border-collapse: collapse; }
        .total-table td { border: none; padding: 0; vertical-align: middle; }
        .total-label { font-size: 11px; font-weight: bold; color: #0F2D59; text-transform: uppercase; }
        .total-amount { font-size: 19px; font-weight: bold; color: #0F2D59; text-align: right; }
        .stamp-row { margin-top: 24px; width: 100%; border-collapse: collapse; }
        .stamp-row td { border: none; vertical-align: bottom; padding: 0; }
        .official-seal { display: inline-block; border: 2px dashed #1E549F; color: #0F2D59; padding: 8px 14px; border-radius: 8px; text-align: center; font-size: 9.5px; font-weight: bold; }
        .footer { margin-top: 22px; padding-top: 10px; border-top: 1px solid #cbd5e1; font-size: 9.5px; color: #64748b; text-align: center; }
    </style>
</head>
<body>
    <div class="banner">
        <table class="banner-table">
            <tr>
                <td class="logo-box">
                    @if(!empty($branding['logo_data_uri']))
                        <img src="{{ $branding['logo_data_uri'] }}" alt="CYC Crest" class="logo-img">
                    @endif
                </td>
                <td>
                    <p class="org-title">{{ $branding['organization_name'] ?? 'St. Cecilia Catholic Church — Church Youth Council' }}</p>
                    <p class="parish-sub">{{ $branding['parish_name'] ?? 'St. Cecilia Catholic Church' }} &bull; {{ $branding['tagline'] ?? 'Faith · Service · Leadership' }}</p>
                    <p class="contact-sub">
                        {{ $branding['address'] ?? 'St. Cecilia Catholic Church, Fafraha, Accra' }}
                        @if(!empty($branding['contact_email'])) &bull; {{ $branding['contact_email'] }} @endif
                        @if(!empty($branding['contact_phone'])) &bull; {{ $branding['contact_phone'] }} @endif
                    </p>
                </td>
                <td style="text-align: right;">
                    <div class="receipt-pill">{{ $receipt->receipt_number }}</div><br>
                    <span class="status-pill">Official Posted Receipt</span>
                </td>
            </tr>
        </table>
    </div>

    <div class="section-heading">Member &amp; Payment Verification Details</div>
    <table class="meta-table">
        <tr>
            <th>Received From</th>
            <td>{{ $receipt->snapshot['member_name'] ?? $receipt->member?->fullName() }}</td>
            <th>Official Member No.</th>
            <td>{{ $receipt->snapshot['member_number'] ?? $receipt->member?->member_number ?? '—' }}</td>
        </tr>
        <tr>
            <th>Payment Reference</th>
            <td>{{ $receipt->snapshot['payment_reference'] ?? $receipt->payment?->reference }}</td>
            <th>Payment Method</th>
            <td>{{ $receipt->snapshot['payment_method'] ?? strtoupper((string) $receipt->payment?->method) }}</td>
        </tr>
        <tr>
            <th>Date &amp; Time Issued</th>
            <td>{{ $receipt->issued_at->timezone('Africa/Accra')->format('d M Y, H:i:s') }} GMT</td>
            <th>Ledger Journal Ref</th>
            <td>{{ $receipt->payment?->journalEntry?->journal_number ?? 'POSTED' }}</td>
        </tr>
        <tr>
            <th>Currency</th>
            <td>{{ $receipt->currency }} (Ghana Cedi)</td>
            <th>Verification Code</th>
            <td>{{ $verificationDigest ?? 'VERIFIED' }}</td>
        </tr>
    </table>

    <div class="section-heading">Itemized Contribution &amp; Obligation Allocation</div>
    <table class="alloc-table">
        <thead>
            <tr>
                <th style="width: 55%;">Contribution / Campaign</th>
                <th style="width: 20%;">Period</th>
                <th style="width: 25%; text-align: right;">Allocated Amount</th>
            </tr>
        </thead>
        <tbody>
            @forelse(($receipt->snapshot['allocations'] ?? []) as $alloc)
                <tr>
                    <td style="font-weight: bold; color: #0f172a;">{{ $alloc['campaign'] ?? 'Youth Council Contribution' }}</td>
                    <td style="color: #475569;">{{ !empty($alloc['period']) ? $alloc['period'] : 'General' }}</td>
                    <td style="text-align: right; font-weight: bold;">
                        {{ \App\Support\Shared\Money::fromPesewas((int) ($alloc['amount_pesewas'] ?? 0), $receipt->currency)->format() }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td style="font-weight: bold; color: #0f172a;">Church Youth Council Contribution</td>
                    <td style="color: #475569;">{{ $receipt->issued_at->format('Y-m') }}</td>
                    <td style="text-align: right; font-weight: bold;">{{ $receipt->amountMoney()->format() }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="total-box">
        <table class="total-table">
            <tr>
                <td class="total-label">Total Verified Amount Received</td>
                <td class="total-amount">{{ $receipt->amountMoney()->format() }}</td>
            </tr>
        </table>
    </div>

    <table class="stamp-row">
        <tr>
            <td style="font-size: 10px; color: #475569; width: 65%;">
                <strong>Stewardship Note:</strong> Thank you for your faithful contribution to the mission and ministry of {{ $branding['short_name'] ?? 'SCC-CYC' }}. This receipt was automatically issued upon server-side verification and double-entry ledger posting.
            </td>
            <td style="text-align: right; width: 35%;">
                <div class="official-seal">
                    {{ strtoupper($branding['short_name'] ?? 'SCC-CYC') }} FINANCE SEAL<br>
                    LEDGER POSTED &bull; {{ $receipt->issued_at->timezone('Africa/Accra')->format('Y-m-d') }}
                </div>
            </td>
        </tr>
    </table>

    <div class="footer">
        Official Electronic Receipt &bull; {{ $branding['organization_name'] ?? 'St. Cecilia Catholic Church — Church Youth Council' }} &bull; Verification Code: {{ $verificationDigest ?? 'VERIFIED' }}<br>
        Verify online: {{ route('receipts.verify', ['receiptNumber' => $receipt->receipt_number, 'code' => $verificationDigest ?? '']) }}
    </div>
</body>
</html>
