@component('layouts.app', [
    'title' => 'Official Receipt ' . $receipt->receipt_number,
    'heading' => 'Official Payment Receipt',
    'subheading' => 'Verified Parish Youth Council contribution receipt — preview, print, or download official PDF.',
])
    <!-- Action Toolbar (Hidden when printing) -->
    <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
        <a href="{{ auth()->user()?->can('payments.view') ? route('payments.index') : route('member.payments') }}"
           class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-600 hover:text-[#0F2D59]">
            <span>&larr;</span>
            <span>Back to Payments</span>
        </a>

        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" onclick="window.print()"
                    class="btn-pyc-outline py-2 px-4 text-xs">
                <svg class="h-4 w-4 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z"/></svg>
                <span>Print Receipt</span>
            </button>

            <a href="{{ route('payments.receipt.pdf', [$payment, 'inline' => 1]) }}" target="_blank" rel="noopener"
               class="btn-pyc-outline py-2 px-4 text-xs">
                <span>Open PDF Preview</span>
            </a>

            <a href="{{ route('payments.receipt.pdf', $payment) }}"
               class="btn-pyc-primary py-2 px-4 text-xs">
                <svg class="h-4 w-4 text-sky-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                <span>Download Official PDF</span>
            </a>
        </div>
    </div>

    <!-- Official Branded Receipt Document -->
    <div class="max-w-4xl mx-auto bg-white rounded-3xl border border-slate-200 shadow-md overflow-hidden print:shadow-none print:border-slate-300">
        <!-- Royal Navy Branded Header with Maintained PYC Logo -->
        <div class="bg-gradient-to-r from-[#081F3F] via-[#0F2D59] to-[#1E549F] text-white px-6 sm:px-9 py-7 border-b-4 border-[#F5C542]">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                <div class="flex items-start sm:items-center gap-4">
                    <x-pyc-logo variant="dark" size="lg" :subtitle="$branding['parish_name'] ?? 'St. Cecilia Catholic Church'" />
                </div>

                <div class="sm:text-right space-y-1.5">
                    <span class="inline-block px-3.5 py-1.5 rounded-xl bg-[#F5C542] text-[#081F3F] font-mono text-xs sm:text-sm font-extrabold tracking-wide shadow-xs">
                        {{ $receipt->receipt_number }}
                    </span>
                    <div class="flex sm:justify-end items-center gap-1.5 text-[11px] font-bold text-emerald-300 uppercase tracking-wider">
                        <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                        <span>Verified &amp; Ledger Posted</span>
                    </div>
                </div>
            </div>

            <div class="mt-4 pt-4 border-t border-white/15 flex flex-wrap items-center justify-between gap-2 text-xs text-sky-100/90">
                <span>{{ $branding['organization_name'] ?? 'St. Cecilia Catholic Church — Parish Youth Council' }}</span>
                <span>
                    {{ $branding['address'] ?? 'Fafraha, Accra, Ghana' }}
                    @if(!empty($branding['contact_email'])) &bull; {{ $branding['contact_email'] }} @endif
                </span>
            </div>
        </div>

        <!-- Receipt Body -->
        <div class="p-6 sm:p-9 space-y-7">
            <!-- Member & Transaction Grid -->
            <div>
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-[#1E549F] mb-3">
                    Member &amp; Transaction Verification
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 p-4 sm:p-5 rounded-2xl bg-slate-50/90 border border-slate-200/80 text-xs">
                    <div>
                        <p class="text-slate-500 font-medium">Received From</p>
                        <p class="mt-0.5 text-sm font-extrabold text-slate-900">
                            {{ $receipt->snapshot['member_name'] ?? $receipt->member?->fullName() }}
                        </p>
                    </div>
                    <div>
                        <p class="text-slate-500 font-medium">Official Member No.</p>
                        <p class="mt-0.5 text-sm font-mono font-bold text-[#0F2D59]">
                            {{ $receipt->snapshot['member_number'] ?? $receipt->member?->member_number ?? '—' }}
                        </p>
                    </div>
                    <div>
                        <p class="text-slate-500 font-medium">Payment Reference</p>
                        <p class="mt-0.5 text-sm font-mono font-bold text-slate-900">
                            {{ $receipt->snapshot['payment_reference'] ?? $payment->reference }}
                        </p>
                    </div>
                    <div>
                        <p class="text-slate-500 font-medium">Payment Channel</p>
                        <p class="mt-0.5 text-sm font-extrabold uppercase text-slate-900">
                            {{ $receipt->snapshot['payment_method'] ?? $payment->method }}
                        </p>
                    </div>
                    <div>
                        <p class="text-slate-500 font-medium">Issued Date &amp; Time</p>
                        <p class="mt-0.5 font-semibold text-slate-800">
                            {{ $receipt->issued_at->timezone('Africa/Accra')->format('d M Y, H:i:s') }} GMT
                        </p>
                    </div>
                    <div>
                        <p class="text-slate-500 font-medium">Double-Entry Journal</p>
                        <p class="mt-0.5 font-mono font-semibold text-emerald-700">
                            {{ $payment->journalEntry?->journal_number ?? 'POSTED' }}
                        </p>
                    </div>
                    <div class="sm:col-span-2">
                        <p class="text-slate-500 font-medium">Receipt Verification Code</p>
                        <p class="mt-0.5 font-mono font-bold text-[#0F2D59] tracking-wider">
                            {{ $verificationDigest }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Itemized Allocations -->
            <div>
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-[#1E549F] mb-3">
                    Allocated Contribution Breakdown
                </h2>
                <div class="rounded-2xl border border-slate-200 overflow-hidden">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-[#0F2D59] text-white text-xs uppercase">
                            <tr>
                                <th class="px-5 py-3 text-left font-semibold">Contribution / Campaign</th>
                                <th class="px-5 py-3 text-left font-semibold">Period</th>
                                <th class="px-5 py-3 text-right font-semibold">Allocated Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse(($receipt->snapshot['allocations'] ?? []) as $alloc)
                                <tr>
                                    <td class="px-5 py-3.5 font-bold text-slate-900">{{ $alloc['campaign'] ?? 'Youth Council Contribution' }}</td>
                                    <td class="px-5 py-3.5 font-mono text-xs text-slate-600">{{ !empty($alloc['period']) ? $alloc['period'] : 'General' }}</td>
                                    <td class="px-5 py-3.5 text-right font-mono font-bold text-slate-900">
                                        {{ \App\Support\Shared\Money::fromPesewas((int) ($alloc['amount_pesewas'] ?? 0), $receipt->currency)->format() }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="px-5 py-3.5 font-bold text-slate-900">Parish Youth Council Contribution</td>
                                    <td class="px-5 py-3.5 font-mono text-xs text-slate-600">{{ $receipt->issued_at->format('Y-m') }}</td>
                                    <td class="px-5 py-3.5 text-right font-mono font-bold text-slate-900">{{ $receipt->amountMoney()->format() }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Total Paid Highlight Banner -->
            <div class="rounded-2xl bg-sky-50/90 border-2 border-[#0F2D59] px-6 py-4 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-xs font-extrabold uppercase tracking-wider text-[#0F2D59]">Total Verified Amount Received</p>
                    <p class="text-[11px] text-slate-600">Posted to official St. Cecilia PYC ledger in Ghana Cedis ({{ $receipt->currency }})</p>
                </div>
                <p class="text-2xl sm:text-3xl font-mono font-extrabold text-[#0F2D59]">
                    {{ $receipt->amountMoney()->format() }}
                </p>
            </div>

            <!-- Seal & Footer -->
            <div class="pt-4 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4 text-xs text-slate-500">
                <p class="max-w-xl leading-relaxed">
                    Computer-generated official receipt issued after verified payment settlement/approval and balanced double-entry accounting posting. Valid without physical signature.
                </p>
                <div class="px-4 py-2.5 rounded-xl border-2 border-dashed border-[#1E549F]/50 bg-sky-50/50 text-center shrink-0">
                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-[#0F2D59]">{{ $branding['short_name'] ?? 'SCC-PYC' }} Official Digital Seal</p>
                    <p class="font-mono text-[11px] font-semibold text-[#1E549F]">{{ $receipt->issued_at->timezone('Africa/Accra')->format('Y-m-d') }}</p>
                </div>
            </div>
        </div>
    </div>
@endcomponent
