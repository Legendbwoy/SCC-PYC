@component('layouts.app', [
    'title' => 'Member Profile Update Approvals',
    'heading' => 'Member Profile Update Approvals',
    'subheading' => 'Review and approve or reject member-submitted updates to onboarding records before they take effect on the official register.',
])
    @include('portal.membership.partials.nav')

    @php
        $formatDiffVal = static function (string $field, mixed $value) use ($groupNameMap): string {
            if ($value === null || $value === '') {
                return '—';
            }
            if (is_bool($value)) {
                return $value ? 'Yes' : 'No';
            }
            if ($field === 'group_ids' && is_array($value)) {
                if ($value === []) {
                    return 'None';
                }
                return implode(', ', array_map(fn ($id) => $groupNameMap[(int) $id] ?? "Group #{$id}", $value));
            }
            if ($field === 'proposed_photo_path') {
                return 'New Portrait Photo Uploaded';
            }
            return is_array($value) ? json_encode($value) : (string) $value;
        };
    @endphp

    <!-- Pending Requests Queue -->
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-extrabold text-slate-900">
                Pending Approval Queue ({{ $pendingRequests->count() }})
            </h2>
        </div>

        @forelse($pendingRequests as $req)
            <div class="pyc-card p-6 space-y-4 border-l-4 border-amber-400">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-extrabold text-slate-900">
                            {{ $req->member?->fullName() }}
                            <span class="ml-1.5 font-mono text-xs text-[#1E549F]">({{ $req->member?->member_number }})</span>
                        </p>
                        <p class="text-xs text-slate-500">
                            Request #{{ $req->id }} &bull; Submitted {{ $req->created_at?->timezone('Africa/Accra')->format('d M Y, H:i') }}
                            @if($req->member_note)
                                &bull; <strong class="text-slate-700">Member Note:</strong> &ldquo;{{ $req->member_note }}&rdquo;
                            @endif
                        </p>
                    </div>
                    @if($req->member && auth()->user()?->can('view', $req->member))
                        <a href="{{ route('membership.show', $req->member) }}" class="text-xs font-bold text-[#1E549F] hover:underline">
                            Open Full Member Record &rarr;
                        </a>
                    @endif
                </div>

                @if($req->proposedPhotoUrl())
                    <div class="flex items-center gap-3 p-3 rounded-xl bg-sky-50/70 border border-sky-200/80 text-xs">
                        <img src="{{ $req->proposedPhotoUrl() }}" alt="Proposed Portrait" class="h-14 w-14 rounded-xl object-cover border border-white shadow-xs">
                        <span class="font-semibold text-[#0F2D59]">Proposed new member portrait photo ready for approval.</span>
                    </div>
                @endif

                <div class="rounded-xl border border-slate-200 overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50 text-slate-500 uppercase">
                            <tr>
                                <th class="px-4 py-2.5 text-left font-semibold w-1/4">Onboarding Field</th>
                                <th class="px-4 py-2.5 text-left font-semibold w-3/8">Current Official Value</th>
                                <th class="px-4 py-2.5 text-left font-semibold w-3/8">Proposed New Value</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach((array) $req->changed_fields as $fieldKey)
                                <tr>
                                    <td class="px-4 py-2.5 font-bold text-slate-800">{{ $fieldLabels[$fieldKey] ?? $fieldKey }}</td>
                                    <td class="px-4 py-2.5 text-slate-500">{{ $formatDiffVal($fieldKey, $req->current_snapshot[$fieldKey] ?? null) }}</td>
                                    <td class="px-4 py-2.5 font-semibold text-emerald-800 bg-emerald-50/40">{{ $formatDiffVal($fieldKey, $req->proposed_payload[$fieldKey] ?? null) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <form method="POST"
                          action="{{ route('membership.change-requests.approve', $req) }}"
                          class="flex flex-wrap items-center gap-2"
                          data-swal-confirm="Approve and apply {{ $req->member?->fullName() }}'s profile changes to the official register?"
                          data-swal-title="Approve Profile Update"
                          data-swal-confirm-text="Yes, Approve & Apply"
                          data-swal-variant="approve">
                        @csrf
                        <input type="text" name="notes" placeholder="Optional approval note..." class="pyc-input py-1.5 text-xs w-56">
                        <button type="submit" class="btn-pyc-green py-2 px-4 text-xs">
                            <x-pyc-icon name="check" />
                            <span>Approve &amp; Apply Changes</span>
                        </button>
                    </form>

                    <form method="POST"
                          action="{{ route('membership.change-requests.reject', $req) }}"
                          class="flex flex-wrap items-center gap-2"
                          data-swal-reject="true"
                          data-swal-title="Reject Profile Update"
                          data-swal-text="Provide a reason for rejecting {{ $req->member?->fullName() }}'s profile update request."
                          data-swal-confirm-text="Reject Request">
                        @csrf
                        <input type="text" name="reason" placeholder="Reason for rejection..." class="pyc-input py-1.5 text-xs w-56">
                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-rose-300 bg-rose-50 px-4 py-2 text-xs font-bold text-rose-700 hover:bg-rose-100 cursor-pointer">
                            <x-pyc-icon name="x" />
                            <span>Reject Request</span>
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="pyc-card p-8 text-center text-sm text-slate-400">
                No member profile update requests are awaiting approval right now.
            </div>
        @endforelse
    </div>

    <!-- Recent Reviewed History -->
    <div class="pyc-card overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100">
            <h2 class="text-base font-extrabold text-slate-900">Recently Reviewed Profile Updates</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase">
                    <tr>
                        <th class="px-5 py-3 text-left font-semibold">Request / Member</th>
                        <th class="px-5 py-3 text-left font-semibold">Fields Updated</th>
                        <th class="px-5 py-3 text-left font-semibold">Decision</th>
                        <th class="px-5 py-3 text-left font-semibold">Reviewed By</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($reviewedRequests as $rev)
                        <tr>
                            <td class="px-5 py-3">
                                <span class="font-bold text-slate-900">{{ $rev->member?->fullName() }}</span>
                                <span class="font-mono text-slate-500 ml-1">({{ $rev->member?->member_number }})</span>
                            </td>
                            <td class="px-5 py-3 text-slate-600">
                                {{ implode(', ', array_map(fn ($k) => $fieldLabels[$k] ?? $k, (array) $rev->changed_fields)) }}
                            </td>
                            <td class="px-5 py-3">
                                <span class="px-2 py-0.5 rounded-full font-bold uppercase {{ $rev->status === 'approved' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ $rev->status }}
                                </span>
                                @if($rev->review_notes)
                                    <p class="mt-0.5 text-[11px] text-slate-500">{{ $rev->review_notes }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-slate-500">
                                {{ $rev->reviewer?->name ?? '—' }}
                                <p class="text-[10px] text-slate-400">{{ $rev->reviewed_at?->timezone('Africa/Accra')->format('d M Y H:i') }}</p>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-8 text-center text-slate-400">No reviewed profile change requests yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endcomponent
