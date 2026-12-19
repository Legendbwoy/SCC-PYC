@component('layouts.app', [
    'title' => 'My Dues & Statement',
    'heading' => 'My Dues & Contributions Statement',
    'subheading' => 'Personal statement of monthly youth dues (GHS 10.00 / month), campaign obligations, allocations, and balances.',
])
    @if($member === null || $statement === null)
        <div class="pyc-card p-8 text-center text-sm text-slate-500">
            No CYC membership account is linked to your profile yet.
        </div>
    @else
        <!-- 4 Pastel KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="pyc-kpi-blue">
                <p class="text-xs font-medium text-slate-500">Total Billed</p>
                <p class="mt-1.5 text-2xl font-extrabold text-slate-900">{{ $statement['total_billed']->format() }}</p>
                <p class="mt-1 text-xs font-semibold text-blue-700">Member {{ $member->member_number }}</p>
            </div>
            <div class="pyc-kpi-green">
                <p class="text-xs font-medium text-slate-500">Total Paid</p>
                <p class="mt-1.5 text-2xl font-extrabold text-emerald-700">{{ $statement['total_paid']->format() }}</p>
                <p class="mt-1 text-xs font-semibold text-emerald-700">Allocated to obligations</p>
            </div>
            <div class="pyc-kpi-amber">
                <p class="text-xs font-medium text-slate-500">Arrears Currently Due</p>
                <p class="mt-1.5 text-2xl font-extrabold {{ $statement['arrears_due']->isPositive() ? 'text-amber-700' : 'text-slate-900' }}">
                    {{ $statement['arrears_due']->format() }}
                </p>
                <p class="mt-1 text-xs font-semibold text-amber-700">Monthly rate: GHS 10.00</p>
            </div>
            <div class="pyc-kpi-purple flex flex-col justify-between">
                <div>
                    <p class="text-xs font-medium text-slate-500">Net Outstanding</p>
                    <p class="mt-1.5 text-2xl font-extrabold {{ $statement['total_outstanding']->isPositive() ? 'text-rose-700' : 'text-emerald-700' }}">
                        {{ $statement['total_outstanding']->format() }}
                    </p>
                </div>
                @php
                    $gwConfigured = (bool) ($onlineGateway['configured'] ?? false);
                    $gwLabel = (string) ($onlineGateway['gateway_label'] ?? 'Online Payment');
                @endphp
                <a href="{{ route('member.payments') }}" class="mt-2 inline-block text-xs font-bold text-[#1E549F] hover:underline">
                    {{ $gwConfigured ? "Pay Now with {$gwLabel}" : 'Payment Channels (Cash Only)' }} &rarr;
                </a>
            </div>
        </div>

        <!-- Itemized Ledger -->
        <div class="pyc-card overflow-hidden">
            <div class="pyc-card-header flex flex-wrap items-center justify-between gap-2">
                <span>Itemized Obligations &amp; Balances</span>
                <a href="{{ route('member.dues.statement') }}" class="btn-pyc-outline py-1.5 px-3 text-xs">
                    <x-pyc-icon name="download" class="h-3.5 w-3.5" />
                    <span>Download Statement (PDF)</span>
                </a>
            </div>
                <h2 class="text-base font-extrabold text-slate-900">Itemized Obligation Ledger ({{ $member->member_number }})</h2>
                <a href="{{ route('member.payments') }}" class="btn-pyc-primary py-2 px-4 text-xs">
                    {{ $gwConfigured ? 'Pay Dues Online' : 'Payments & Receipts' }}
                </a>
            </div>

            <!-- Mobile Card List -->
            <div class="md:hidden divide-y divide-slate-100">
                @forelse($statement['obligations'] as $ob)
                    <div class="p-4 space-y-2 text-xs">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900 truncate">{{ $ob->campaign?->title }}</p>
                                <p class="font-mono text-[11px] text-[#0F2D59]">Period: {{ $ob->period_key }}</p>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full font-bold capitalize shrink-0 {{ $ob->status === 'paid' ? 'bg-emerald-50 text-emerald-700' : ($ob->status === 'unpaid' ? 'bg-amber-50 text-amber-800' : 'bg-slate-100 text-slate-700') }}">
                                {{ str_replace('_', ' ', $ob->status) }}
                            </span>
                        </div>
                        <div class="grid grid-cols-3 gap-2 pt-1 text-[11px] bg-slate-50 rounded-xl p-2.5">
                            <div><span class="text-slate-400 block">Due</span><strong class="font-mono text-slate-800">{{ $ob->dueMoney()->format() }}</strong></div>
                            <div><span class="text-slate-400 block">Paid</span><strong class="font-mono text-emerald-700">{{ $ob->allocatedMoney()->format() }}</strong></div>
                            <div><span class="text-slate-400 block">Balance</span><strong class="font-mono {{ $ob->outstandingPesewas() > 0 ? 'text-amber-700' : 'text-slate-700' }}">{{ $ob->outstandingMoney()->format() }}</strong></div>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-sm text-slate-400">No dues or campaign obligations generated for your account yet.</div>
                @endforelse
            </div>

            <!-- Desktop Table -->
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200/80 text-sm">
                    <thead class="pyc-thead">
                        <tr>
                            <th class="px-5 py-3 text-left font-semibold">Period</th>
                            <th class="px-5 py-3 text-left font-semibold">Contribution</th>
                            <th class="px-5 py-3 text-right font-semibold">Amount Due</th>
                            <th class="px-5 py-3 text-right font-semibold">Paid / Allocated</th>
                            <th class="px-5 py-3 text-right font-semibold">Balance</th>
                            <th class="px-5 py-3 text-left font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($statement['obligations'] as $ob)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-3.5 font-mono text-xs font-bold text-[#0F2D59]">{{ $ob->period_key }}</td>
                                <td class="px-5 py-3.5 text-xs font-semibold text-slate-900">{{ $ob->campaign?->title }}</td>
                                <td class="px-5 py-3.5 text-right font-mono text-xs">{{ $ob->dueMoney()->format() }}</td>
                                <td class="px-5 py-3.5 text-right font-mono text-xs font-semibold text-emerald-700">{{ $ob->allocatedMoney()->format() }}</td>
                                <td class="px-5 py-3.5 text-right font-mono text-xs font-bold {{ $ob->outstandingPesewas() > 0 ? 'text-amber-700' : 'text-slate-600' }}">
                                    {{ $ob->outstandingMoney()->format() }}
                                </td>
                                <td class="px-5 py-3.5 text-xs">
                                    <span class="px-2.5 py-0.5 rounded-full font-bold capitalize {{ $ob->status === 'paid' ? 'bg-emerald-50 text-emerald-700' : ($ob->status === 'unpaid' ? 'bg-amber-50 text-amber-800' : 'bg-slate-100 text-slate-700') }}">
                                        {{ str_replace('_', ' ', $ob->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-sm text-slate-400">No dues or campaign obligations generated for your account yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endcomponent
