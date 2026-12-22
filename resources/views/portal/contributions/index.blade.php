@component('layouts.app', [
    'title' => 'Dues & Campaigns',
    'heading' => 'Dues, Contribution Campaigns & Operational Arrears',
    'subheading' => 'Confirmed GHS 10.00 (1,000 pesewas) monthly youth dues engine with operational receivable tracking.',
])
    @include('portal.contributions.partials.nav')

    <!-- Operational Totals (4 Pastel KPI Cards) -->
    <div class="pyc-snap-grid grid-cols-1 sm:grid sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="pyc-kpi-blue">
            <p class="text-xs font-medium text-slate-500">Total Billed (Expected)</p>
            <p class="mt-1.5 text-2xl font-extrabold text-slate-900">{{ $totals['expected']->format() }}</p>
            <p class="mt-1 text-xs font-semibold text-blue-700">Operational obligations generated</p>
        </div>

        <div class="pyc-kpi-green">
            <p class="text-xs font-medium text-slate-500">Allocated / Collected</p>
            <p class="mt-1.5 text-2xl font-extrabold text-emerald-700">{{ $totals['collected']->format() }}</p>
            <p class="mt-1 text-xs font-semibold text-emerald-700">Matched to member obligations</p>
        </div>

        <div class="pyc-kpi-purple">
            <p class="text-xs font-medium text-slate-500">Waivers &amp; Exemptions</p>
            <p class="mt-1.5 text-2xl font-extrabold text-slate-800">{{ $totals['adjusted']->format() }}</p>
            <p class="mt-1 text-xs font-semibold text-violet-700">Authorized adjustments</p>
        </div>

        <div class="pyc-kpi-amber">
            <p class="text-xs font-medium text-slate-500">Operational Arrears</p>
            <p class="mt-1.5 text-2xl font-extrabold {{ $totals['outstanding']->isPositive() ? 'text-amber-700' : 'text-slate-900' }}">
                {{ $totals['outstanding']->format() }}
            </p>
            <p class="mt-1 text-xs font-semibold text-amber-700">Recognized as income when paid</p>
        </div>
    </div>

    <!-- Monthly Dues Generator + Create Campaign -->
    @can('dues.generate')
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="pyc-card p-6 space-y-4 h-fit">
                <h2 class="text-base font-extrabold text-slate-900">Generate Monthly Youth Dues</h2>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Idempotently creates <strong>GHS 10.00 (1,000p)</strong> obligations for all eligible active members for the selected month.
                </p>
                <form method="POST" action="{{ route('contributions.dues.generate') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Monthly Period (YYYY-MM)</label>
                        <input type="month" name="period" value="{{ old('period', $currentPeriod) }}" required class="pyc-input font-mono py-2">
                    </div>
                    <button type="submit" class="btn-pyc-primary w-full text-xs">
                        Generate Monthly Obligations
                    </button>
                </form>
            </div>

            <div class="lg:col-span-2 pyc-card p-6">
                <h2 class="text-base font-extrabold text-slate-900 mb-1">Create Contribution Campaign</h2>
                <p class="text-xs text-slate-500 mb-4">Shared engine for special collections, harvest levies, event contributions, or effective-dated dues changes.</p>

                <form method="POST" action="{{ route('contributions.campaigns.store') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Type</label>
                        <select name="contribution_type_id" required class="pyc-input py-2 bg-white">
                            @foreach($types as $type)
                                <option value="{{ $type->id }}">{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Campaign Title</label>
                        <input type="text" name="title" required placeholder="Youth Week Harvest Levy 2026" class="pyc-input py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Minimum / Target Amount (GHS)</label>
                        <input type="text" name="amount_ghs" required placeholder="20.00" class="pyc-input py-2 font-mono">
                        <p class="mt-0.5 text-[10px] text-slate-400">Members pay at least this minimum and can contribute more.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Frequency</label>
                        <select name="frequency" class="pyc-input py-2 bg-white">
                            <option value="one_off">One-Off Campaign</option>
                            <option value="monthly">Monthly Recurring</option>
                            <option value="annual">Annual</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Effective From</label>
                        <input type="date" name="effective_from" value="{{ now()->toDateString() }}" required class="pyc-input py-2">
                    </div>
                    <div class="sm:col-span-2 flex items-center">
                        <label class="inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                            <input type="checkbox" name="generate_obligations_now" value="1" checked class="rounded border-slate-300 text-[#0F2D59]">
                            Generate one-off obligations immediately for all currently active members
                        </label>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="btn-pyc-primary py-2 px-5 text-xs">
                            Create Campaign
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endcan

    <!-- Campaigns & Arrears Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="pyc-card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100">
                <h2 class="text-base font-extrabold text-slate-900">Configured Contribution Campaigns</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200/80 text-xs">
                    <thead class="bg-slate-50/80 uppercase text-slate-500">
                        <tr>
                            <th class="px-5 py-3 text-left font-semibold">Campaign</th>
                            <th class="px-5 py-3 text-left font-semibold">Rate / Min</th>
                            <th class="px-5 py-3 text-left font-semibold">Effective</th>
                            <th class="px-5 py-3 text-right font-semibold">Obligations</th>
                            @can('dues.generate')
                                <th class="px-5 py-3 text-right font-semibold">Action</th>
                            @endcan
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($campaigns as $camp)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-3">
                                    <a href="{{ route('payments.index', ['campaign_id' => $camp->id]) }}" class="font-bold text-[#0F2D59] hover:text-[#1E549F] hover:underline">
                                        {{ $camp->title }}
                                    </a>
                                    <p class="text-slate-500 capitalize">
                                        {{ str_replace('_', ' ', $camp->frequency) }} &bull; {{ $camp->type?->name }}
                                        @if(($camp->paid_obligations_count ?? 0) > 0)
                                            <span class="ml-1 inline-block px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-bold">
                                                {{ $camp->paid_obligations_count }} paid
                                            </span>
                                        @endif
                                    </p>
                                </td>
                                <td class="px-5 py-3 font-mono font-bold text-[#0F2D59]">{{ $camp->amountMoney()->format() }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $camp->effective_from->format('d M Y') }}</td>
                                <td class="px-5 py-3 text-right font-mono font-semibold">
                                    <a href="{{ route('contributions.obligations', ['campaign_id' => $camp->id]) }}" class="text-[#1E549F] hover:underline" title="View obligations for this payment type">
                                        {{ number_format($camp->obligations_count) }}
                                    </a>
                                </td>
                                @can('dues.generate')
                                    <td class="px-5 py-3 text-right">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <a href="{{ route('payments.index', ['campaign_id' => $camp->id]) }}"
                                               title="Open & resolve payments for {{ $camp->title }}"
                                               aria-label="Open and resolve payments for {{ $camp->title }}"
                                               class="h-8 w-8 inline-flex items-center justify-center rounded-lg border border-sky-200 bg-sky-50 text-[#0F2D59] hover:bg-sky-100 transition">
                                                <x-pyc-icon name="banknotes" class="h-4 w-4" />
                                                <span class="sr-only">Open / Resolve</span>
                                            </a>
                                            <a href="{{ route('contributions.obligations', ['campaign_id' => $camp->id]) }}"
                                               title="View obligations for {{ $camp->title }}"
                                               aria-label="View obligations for {{ $camp->title }}"
                                               class="h-8 w-8 inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-[#1E549F] transition">
                                                <x-pyc-icon name="eye" class="h-4 w-4" />
                                                <span class="sr-only">View Obligations</span>
                                            </a>
                                            <button type="button"
                                                    onclick="pycOpenEditCampaign(@js([
                                                        'id' => $camp->id,
                                                        'title' => $camp->title,
                                                        'amount_ghs' => number_format($camp->amount_pesewas / 100, 2, '.', ''),
                                                        'effective_from' => $camp->effective_from?->toDateString(),
                                                        'effective_to' => $camp->effective_to?->toDateString(),
                                                        'status' => $camp->status ?? 'active',
                                                        'allow_partial_payments' => (bool) $camp->allow_partial_payments,
                                                        'allow_advance_payments' => (bool) $camp->allow_advance_payments,
                                                    ]))"
                                                    title="Edit {{ $camp->title }}"
                                                    aria-label="Edit {{ $camp->title }}"
                                                    class="h-8 w-8 inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white text-[#0F2D59] hover:bg-slate-50 transition cursor-pointer">
                                                <x-pyc-icon name="edit" class="h-4 w-4" />
                                                <span class="sr-only">Edit</span>
                                            </button>
                                            <form method="POST"
                                                  action="{{ route('contributions.campaigns.destroy', $camp) }}"
                                                  data-swal-confirm="Delete payment type '{{ $camp->title }}' and any unpaid obligations? (Blocked if payments have already been allocated.)"
                                                  data-swal-title="Delete Payment Type"
                                                  data-swal-confirm-text="Yes, Delete"
                                                  data-swal-variant="danger">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        title="Delete {{ $camp->title }}"
                                                        aria-label="Delete {{ $camp->title }}"
                                                        class="h-8 w-8 inline-flex items-center justify-center rounded-lg border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 transition cursor-pointer">
                                                    <x-pyc-icon name="trash" class="h-4 w-4" />
                                                    <span class="sr-only">Delete</span>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                @endcan
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="pyc-card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-base font-extrabold text-slate-900">Top Member Arrears (Operational)</h2>
                <a href="{{ route('contributions.obligations', ['status' => 'unpaid']) }}" class="inline-flex items-center gap-1 text-xs font-bold text-[#1E549F] hover:underline"><x-pyc-icon name="eye" class="h-3.5 w-3.5" /><span>View all</span></a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200/80 text-xs">
                    <thead class="bg-slate-50/80 uppercase text-slate-500">
                        <tr>
                            <th class="px-5 py-3 text-left font-semibold">Member</th>
                            <th class="px-5 py-3 text-center font-semibold">Open Items</th>
                            <th class="px-5 py-3 text-right font-semibold">Outstanding</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($arrearsSummary as $row)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-3">
                                    <p class="font-bold text-slate-900">{{ $row['member']->fullName() }}</p>
                                    <p class="font-mono text-[#1E549F]">{{ $row['member']->member_number }}</p>
                                </td>
                                <td class="px-5 py-3 text-center font-mono font-semibold">{{ $row['obligations_count'] }}</td>
                                <td class="px-5 py-3 text-right font-mono font-bold text-amber-700">{{ $row['outstanding_money']->format() }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-5 py-8 text-center text-slate-400">No unpaid member obligations recorded.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @can('dues.generate')
        <div id="pycEditCampaignModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4">
            <div class="w-full max-w-md rounded-3xl bg-white border border-slate-200 shadow-2xl overflow-hidden">
                <div class="px-5 py-4 bg-[#0F2D59] text-white border-b-2 border-[#F5C542] flex items-center justify-between">
                    <h3 class="text-sm font-extrabold">Edit Payment / Campaign</h3>
                    <button type="button" onclick="document.getElementById('pycEditCampaignModal').classList.add('hidden'); document.getElementById('pycEditCampaignModal').classList.remove('flex');"
                            class="text-sky-200 hover:text-white text-lg leading-none cursor-pointer">&times;</button>
                </div>
                <form id="pycEditCampaignForm" method="POST" action="" class="p-5 space-y-3 text-xs">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Campaign / Payment Name *</label>
                        <input type="text" id="pycEditCampTitle" name="title" required maxlength="160" class="pyc-input py-2 text-xs">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Minimum / Rate (GHS) *</label>
                            <input type="text" id="pycEditCampAmount" name="amount_ghs" required class="pyc-input py-2 text-xs font-mono">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Status *</label>
                            <select id="pycEditCampStatus" name="status" class="pyc-input py-2 text-xs bg-white">
                                <option value="active">Active</option>
                                <option value="paused">Paused</option>
                                <option value="closed">Closed</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Effective From *</label>
                            <input type="date" id="pycEditCampFrom" name="effective_from" required class="pyc-input py-2 text-xs">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Effective To</label>
                            <input type="date" id="pycEditCampTo" name="effective_to" class="pyc-input py-2 text-xs">
                        </div>
                    </div>
                    <div class="space-y-1.5 pt-1">
                        <label class="flex items-center gap-2 text-slate-700 cursor-pointer">
                            <input type="checkbox" id="pycEditCampPartial" name="allow_partial_payments" value="1" class="rounded border-slate-300 text-[#0F2D59]">
                            <span>Allow partial payments</span>
                        </label>
                        <label class="flex items-center gap-2 text-slate-700 cursor-pointer">
                            <input type="checkbox" id="pycEditCampAdvance" name="allow_advance_payments" value="1" class="rounded border-slate-300 text-[#0F2D59]">
                            <span>Allow advance payments (more than minimum)</span>
                        </label>
                    </div>
                    <div class="pt-2 flex justify-end gap-2">
                        <button type="button" onclick="document.getElementById('pycEditCampaignModal').classList.add('hidden'); document.getElementById('pycEditCampaignModal').classList.remove('flex');"
                                class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold cursor-pointer">Cancel</button>
                        <button type="submit" class="btn-pyc-primary py-2 px-5 text-xs">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
        <script>
            window.pycOpenEditCampaign = function (camp) {
                const modal = document.getElementById('pycEditCampaignModal');
                const form = document.getElementById('pycEditCampaignForm');
                if (!modal || !form || !camp) return;
                form.action = '/contributions/campaigns/' + camp.id;
                document.getElementById('pycEditCampTitle').value = camp.title || '';
                document.getElementById('pycEditCampAmount').value = camp.amount_ghs || '0.00';
                document.getElementById('pycEditCampStatus').value = camp.status || 'active';
                document.getElementById('pycEditCampFrom').value = camp.effective_from || '';
                document.getElementById('pycEditCampTo').value = camp.effective_to || '';
                document.getElementById('pycEditCampPartial').checked = !!camp.allow_partial_payments;
                document.getElementById('pycEditCampAdvance').checked = !!camp.allow_advance_payments;
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            };
        </script>
    @endcan
@endcomponent
