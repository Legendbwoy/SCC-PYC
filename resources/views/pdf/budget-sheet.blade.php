<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $budget->title }} — Budget Sheet</title>
    <style>
        @page { margin: 28px 34px; }
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; font-size: 11px; line-height: 1.45; margin: 0; }
        .header-title { font-size: 18px; font-weight: bold; color: #0F2D59; text-transform: uppercase; margin: 0 0 6px 0; }
        .event-line { font-size: 12px; font-weight: bold; color: #0f172a; text-transform: uppercase; margin: 0 0 4px 0; }
        .theme-line { font-size: 11.5px; font-weight: bold; color: #0f172a; margin: 0 0 14px 0; }
        .section-heading { font-size: 13.5px; font-weight: bold; color: #0F2D59; text-transform: uppercase; margin: 16px 0 6px 0; page-break-after: avoid; }
        .budget-table { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        .budget-table th, .budget-table td { border: 1px solid #0f172a; padding: 6px 8px; text-align: left; font-size: 10.5px; vertical-align: top; }
        .budget-table th { background: #f8fafc; font-weight: bold; text-transform: uppercase; color: #0f172a; }
        .budget-table td.num, .budget-table th.num { text-align: right; }
        .subtotal-row td { background: #f1f5f9; font-weight: bold; color: #0F2D59; }
        .grand-box { margin-top: 18px; padding: 12px 14px; background: #f0f9ff; border: 1.5px solid #0F2D59; border-radius: 6px; page-break-inside: avoid; }
        .grand-formula { font-size: 11.5px; font-weight: bold; color: #0F2D59; margin: 0 0 4px 0; }
        .grand-amount { font-size: 15px; font-weight: bold; color: #0F2D59; margin: 0; }
        .footer { margin-top: 22px; padding-top: 8px; border-top: 1px solid #cbd5e1; font-size: 9px; color: #64748b; text-align: center; }
    </style>
</head>
<body>
    <h1 class="header-title">{{ $organizationName }}</h1>
    <p class="event-line">
        {{ $budget->title }}
        @if($budget->event?->starts_at)
            &ndash; {{ strtoupper($budget->event->starts_at->timezone('Africa/Accra')->format('jS F Y')) }}
        @elseif($budget->period_label)
            &ndash; {{ strtoupper($budget->period_label) }}
        @endif
    </p>
    @if($budget->theme)
        <p class="theme-line">Theme: {{ $budget->theme }}</p>
    @endif

    @php
        $sectionSummaries = [];
        $grandTotalPesewas = 0;
    @endphp

    @forelse($budget->sections as $idx => $section)
        @php
            $secSubtotal = $section->subtotalPesewas();
            $grandTotalPesewas += $secSubtotal;
            $sectionSummaries[] = $section->title . ' (' . number_format($secSubtotal / 100, 2) . ')';
        @endphp
        <h2 class="section-heading">{{ $idx + 1 }}. {{ $section->title }}</h2>
        <table class="budget-table">
            <thead>
                <tr>
                    <th style="width: 38%;">ITEM</th>
                    <th style="width: 18%;">QTY</th>
                    <th style="width: 22%;">UNIT PRICE</th>
                    <th class="num" style="width: 22%;">TOTAL</th>
                </tr>
            </thead>
            <tbody>
                @forelse($section->items as $item)
                    <tr>
                        <td>{{ $item->item_name }}</td>
                        <td>{{ $item->quantity_label ?: '—' }}</td>
                        <td>{{ $item->unit_price_label ?: ($item->unit_price_pesewas ? number_format($item->unit_price_pesewas / 100, 2) . ' cedis' : '-') }}</td>
                        <td class="num">{{ number_format($item->total_pesewas / 100, 2) }} cedis</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" style="text-align: center; color: #64748b;">No items in this section.</td>
                    </tr>
                @endforelse
                <tr class="subtotal-row">
                    <td colspan="3">Section {{ $idx + 1 }} Subtotal</td>
                    <td class="num">{{ number_format($secSubtotal / 100, 2) }} cedis</td>
                </tr>
            </tbody>
        </table>
    @empty
        <p>Total Allocated Budget: <strong>{{ $budget->allocatedMoney()->format() }}</strong></p>
        @if($budget->notes)
            <p>Notes: {{ $budget->notes }}</p>
        @endif
    @endforelse

    @if($budget->sections->isNotEmpty())
        <div class="grand-box">
            <p class="grand-formula">GRAND TOTAL = {{ implode(' + ', $sectionSummaries) }}</p>
            <p class="grand-amount">= {{ number_format($grandTotalPesewas / 100, 2) }} cedis ({{ $budget->allocatedMoney()->format() }})</p>
        </div>
    @endif

    <div class="footer">
        Generated from {{ $organizationName }} Financial Portal &bull; Status: {{ strtoupper($budget->status) }} &bull; {{ now('Africa/Accra')->format('d M Y H:i') }}
    </div>
</body>
</html>
