@php
    $gwConfigured = (bool) ($onlineGateway['configured'] ?? false);
    $gwLabel = (string) ($onlineGateway['gateway_label'] ?? 'Online Payment');
@endphp
@component('layouts.app', [
    'title' => 'Payment & Dues',
    'heading' => 'Payment & Dues',
    'subheading' => $gwConfigured
        ? "Manage your contributions, pay securely via {$gwLabel}, and preview or download your official CYC receipts."
        : 'Manage your contributions, view payment status (cash payments active; online payments coming soon), and download official CYC receipts.',
])
    @if($member === null)
        <div class="pyc-card p-8 text-center text-sm text-slate-500">
            No CYC membership account is linked to your profile yet.
        </div>
    @else
        @php
            $hasOutstanding = $statement && $statement['total_outstanding']->isPositive();
            $defaultPayAmount = $hasOutstanding ? $statement['total_outstanding']->formattedAmount() : '10.00';
            $modeBadge = match ($onlineGateway['mode'] ?? 'unconfigured') {
                'live' => ['label' => "{$gwLabel} Live Secured", 'classes' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                'test' => ['label' => "{$gwLabel} Test Mode", 'classes' => 'bg-sky-50 text-[#1E549F] border-sky-200'],
                default => ['label' => 'Online Payment: Coming Soon...', 'classes' => 'bg-amber-50 text-amber-800 border-amber-200'],
            };
        @endphp

        <!-- Spotlight Row: Monthly Dues Checkout + Payment Methods -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Left: Monthly Dues & Paystack Checkout -->
            <div class="lg:col-span-7 pyc-card p-6 sm:p-7 flex flex-col justify-between space-y-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-bold text-slate-700">
                            {{ $hasOutstanding ? 'Outstanding Dues & Contributions' : 'Monthly Dues' }}
                        </p>
                        <p class="mt-2 text-4xl font-extrabold tracking-tight text-slate-900">
                            {{ $hasOutstanding ? $statement['total_outstanding']->format() : 'GHS 10.00' }}
                        </p>
                        <p class="mt-1.5 text-xs font-bold {{ $hasOutstanding ? 'text-amber-600' : 'text-emerald-600' }}">
                            {{ $hasOutstanding ? 'Due: ' . now()->endOfMonth()->format('M j, Y') : 'Status: Up to Date (Advance payment enabled)' }}
                        </p>
                    </div>

                    <span class="px-3 py-1 rounded-full border text-[11px] font-bold {{ $modeBadge['classes'] }}">
                        {{ $modeBadge['label'] }}
                    </span>
                </div>

                @if($gwConfigured)
                    <form method="POST" action="{{ route('member.payments.initialize') }}" class="space-y-4 pt-3 border-t border-slate-100">
                        @csrf
                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                                <label for="amount_ghs" class="block text-xs font-semibold text-slate-700">Amount to Pay (GHS)</label>
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach(['10.00' => 'GHS 10', '20.00' => 'GHS 20', '50.00' => 'GHS 50'] as $val => $lbl)
                                        <button type="button" onclick="document.getElementById('amount_ghs').value='{{ $val }}'"
                                                class="px-2.5 py-0.5 rounded-lg bg-slate-100 hover:bg-sky-100 text-[11px] font-mono font-bold text-[#0F2D59] cursor-pointer">
                                            {{ $lbl }}
                                        </button>
                                    @endforeach
                                    @if($hasOutstanding)
                                        <button type="button" onclick="document.getElementById('amount_ghs').value='{{ $statement['total_outstanding']->formattedAmount() }}'"
                                                class="px-2.5 py-0.5 rounded-lg bg-amber-100 hover:bg-amber-200 text-[11px] font-bold text-amber-900 cursor-pointer">
                                            Full Balance
                                        </button>
                                    @endif
                                </div>
                            </div>
                            <input id="amount_ghs" type="text" name="amount_ghs" required value="{{ old('amount_ghs', $defaultPayAmount) }}"
                                   inputmode="decimal" class="pyc-input font-mono text-base font-bold">
                            <p class="mt-1 text-[11px] text-slate-500">Supports partial arrears payments, specific campaign selections, and multi-month advance dues.</p>
                        </div>

                        @if(isset($unpaidObligations) && $unpaidObligations->isNotEmpty())
                            <details class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5">
                                <summary class="cursor-pointer text-xs font-bold text-[#0F2D59]">
                                    Optional: Choose specific unpaid obligations ({{ $unpaidObligations->count() }} open — defaults to oldest first)
                                </summary>
                                <div class="mt-3 space-y-2 max-h-44 overflow-y-auto pr-1">
                                    @foreach($unpaidObligations as $ob)
                                        <label class="flex items-center justify-between gap-3 p-2 rounded-lg bg-white border border-slate-200/80 text-xs cursor-pointer">
                                            <span class="inline-flex items-center gap-2">
                                                <input type="checkbox" name="obligation_ids[]" value="{{ $ob->id }}"
                                                       class="rounded border-slate-300 text-[#0F2D59]">
                                                <span class="font-semibold text-slate-800">{{ $ob->campaign?->title ?? 'Contribution' }}</span>
                                                <span class="font-mono text-[11px] text-slate-500">({{ $ob->period_key }})</span>
                                            </span>
                                            <span class="font-mono font-bold text-amber-700">{{ $ob->outstandingMoney()->format() }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </details>
                        @endif

                        <button type="submit" class="btn-pyc-primary w-full py-3 text-sm">
                            <svg class="h-4.5 w-4.5 text-sky-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z"/></svg>
                            <span>Pay Now with {{ $gwLabel }}</span>
                        </button>
                    </form>
                @else
                    <div class="pt-3 border-t border-slate-100">
                        <div class="rounded-2xl border border-amber-200 bg-amber-50/80 p-4 space-y-1.5">
                            <p class="text-sm font-extrabold text-amber-950">Online Payment &mdash; Coming Soon...</p>
                            <p class="text-xs text-amber-900 leading-relaxed">
                                No online payment API is active right now. Please make <strong>Cash Payments</strong> directly through the Financial Secretary or Treasurer. Once approved, your official CYC receipt will appear below.
                            </p>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Right: Payment Methods Info Card -->
            <div class="lg:col-span-5 pyc-card p-6 sm:p-7 space-y-4">
                <h2 class="text-base font-extrabold text-slate-900">Payment Channels</h2>

                <div class="space-y-3">
                    @if($gwConfigured)
                        <div class="p-4 rounded-2xl bg-sky-50/70 border border-sky-100 flex items-center gap-4">
                            <div class="h-11 w-11 rounded-xl bg-blue-600 text-white flex items-center justify-center shrink-0">
                                <svg class="h-5.5 w-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z"/></svg>
                            </div>
                            <div>
                                <p class="text-sm font-extrabold text-slate-900">{{ $gwLabel }} Online</p>
                                <p class="text-xs text-slate-600">MTN MoMo, Telecel Cash, AT Money, Visa &amp; Mastercard — Instant Receipt</p>
                            </div>
                        </div>
                    @else
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 flex items-center gap-4 opacity-80">
                            <div class="h-11 w-11 rounded-xl bg-slate-400 text-white flex items-center justify-center shrink-0">
                                <svg class="h-5.5 w-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z"/></svg>
                            </div>
                            <div>
                                <p class="text-sm font-extrabold text-slate-800">Online Payment <span class="ml-1 px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px]">Coming Soon...</span></p>
                                <p class="text-xs text-slate-500">Digital MoMo &amp; Card checkout is not yet active.</p>
                            </div>
                        </div>
                    @endif

                    <div class="p-4 rounded-2xl bg-amber-50/70 border border-amber-100 flex items-center gap-4">
                        <div class="h-11 w-11 rounded-xl bg-amber-500 text-white flex items-center justify-center shrink-0">
                            <svg class="h-5.5 w-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9"/></svg>
                        </div>
                        <div>
                            <p class="text-sm font-extrabold text-slate-900">Church Cash Collection <span class="ml-1 px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px]">Active</span></p>
                            <p class="text-xs text-slate-600">Recorded by Financial Secretary / Treasurer &bull; Independent Maker-Checker Approval</p>
                        </div>
                    </div>
                </div>

                <div class="pt-1">
                    <a href="{{ route('member.dues') }}" class="text-xs font-bold text-[#1E549F] hover:underline">
                        View itemized monthly dues statement &rarr;
                    </a>
                </div>
            </div>
        </div>

        <!-- Automatic Official Receipt Info Banner -->
        <div class="rounded-2xl bg-sky-50 border border-sky-200/80 px-5 py-3.5 flex items-center justify-center gap-2.5 text-xs sm:text-sm font-semibold text-[#0F2D59]">
            <span class="h-5 w-5 rounded-full bg-[#1E549F] text-white flex items-center justify-center text-xs font-bold shrink-0">i</span>
            <span>Every verified payment automatically generates a previewable &amp; downloadable official receipt.</span>
        </div>

        <!-- Payment & Official Receipt History -->
        <div class="pyc-card overflow-hidden">
            <div class="pyc-card-header">
                <h2 class="text-base font-extrabold text-slate-900">My Payment &amp; Official Receipt History</h2>
            </div>

            <!-- Mobile Card List -->
            <div class="md:hidden divide-y divide-slate-100">
                @forelse($payments as $pay)
                    <div class="p-4 space-y-2.5 text-xs">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-mono font-bold text-[#0F2D59] truncate">{{ $pay->reference }}</p>
                                <p class="text-[11px] text-slate-400">{{ $pay->created_at?->timezone('Africa/Accra')->format('d M Y, H:i') }} &bull; <span class="uppercase font-semibold">{{ $pay->method }}</span></p>
                            </div>
                            <span class="font-mono font-extrabold text-slate-900 shrink-0">{{ $pay->amountMoney()->format() }}</span>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                            <span class="px-2.5 py-0.5 rounded-full font-bold capitalize {{ $pay->payment_status === 'posted' ? 'bg-emerald-50 text-emerald-700' : ($pay->payment_status === 'failed' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-800') }}">
                                {{ $pay->payment_status }}
                            </span>
                            @if($pay->receipt)
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('payments.receipt.show', $pay) }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-sky-50 border border-sky-200 font-bold text-[#0F2D59]"><x-pyc-icon name="eye" /><span>Preview</span></a>
                                    <a href="{{ route('payments.receipt.pdf', $pay) }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#0F2D59] font-bold text-white"><x-pyc-icon name="download" /><span>PDF</span></a>
                                </div>
                            @elseif($pay->method === 'paystack' && $pay->payment_status === 'pending')
                                <form method="POST" action="{{ route('member.payments.verify', $pay) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-slate-300 font-semibold text-slate-700 cursor-pointer"><x-pyc-icon name="refresh" /><span>Verify</span></button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-sm text-slate-400">No payments recorded yet.</div>
                @endforelse
            </div>

            <!-- Desktop Table -->
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200/80 text-sm">
                    <thead class="pyc-thead">
                        <tr>
                            <th class="px-5 py-3 text-left font-semibold">Reference</th>
                            <th class="px-5 py-3 text-left font-semibold">Method</th>
                            <th class="px-5 py-3 text-right font-semibold">Amount</th>
                            <th class="px-5 py-3 text-left font-semibold">Status</th>
                            <th class="px-5 py-3 text-right font-semibold">Official Receipt / Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($payments as $pay)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-3.5 font-mono text-xs font-bold text-[#0F2D59]">
                                    {{ $pay->reference }}
                                    <p class="font-sans font-normal text-[11px] text-slate-400">{{ $pay->created_at?->timezone('Africa/Accra')->format('d M Y, H:i') }}</p>
                                </td>
                                <td class="px-5 py-3.5 uppercase text-xs font-semibold text-slate-700">{{ $pay->method }}</td>
                                <td class="px-5 py-3.5 text-right font-mono text-xs font-bold text-slate-900">{{ $pay->amountMoney()->format() }}</td>
                                <td class="px-5 py-3.5 text-xs">
                                    <span class="px-2.5 py-0.5 rounded-full font-bold capitalize {{ $pay->payment_status === 'posted' ? 'bg-emerald-50 text-emerald-700' : ($pay->payment_status === 'failed' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-800') }}">
                                        {{ $pay->payment_status }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right text-xs">
                                    @if($pay->receipt)
                                        <div class="inline-flex items-center justify-end gap-2">
                                            <a href="{{ route('payments.receipt.show', $pay) }}"
                                               class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-sky-50 border border-sky-200 font-bold text-[#0F2D59] hover:bg-sky-100">
                                                <x-pyc-icon name="eye" />
                                                <span>Preview {{ $pay->receipt->receipt_number }}</span>
                                            </a>
                                            <a href="{{ route('payments.receipt.pdf', $pay) }}"
                                               class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#0F2D59] font-bold text-white hover:bg-[#1E549F]">
                                                <x-pyc-icon name="download" />
                                                <span>PDF</span>
                                            </a>
                                        </div>
                                    @elseif($pay->method === 'paystack' && $pay->payment_status === 'pending')
                                        <div class="inline-flex items-center justify-end gap-2">
                                            @if($pay->provider_authorization_url && isset($paystackService) && $paystackService->isSafeCheckoutUrl($pay->provider_authorization_url))
                                                <a href="{{ $pay->provider_authorization_url }}" class="font-bold text-[#1E549F] hover:underline">
                                                    Resume
                                                </a>
                                            @endif
                                            <form method="POST" action="{{ route('member.payments.verify', $pay) }}" class="inline">
                                                @csrf
                                                <button type="submit" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-slate-300 font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                                                    <x-pyc-icon name="refresh" />
                                                    <span>Verify Status</span>
                                                </button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="text-slate-400">{{ $pay->payment_status === 'failed' ? 'Not Issued' : 'Awaiting Approval' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-sm text-slate-400">No payments recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endcomponent
