@php
    $pendingChangesBadge = \App\Modules\Membership\Models\MemberProfileChangeRequest::query()->where('status', 'pending')->count();
@endphp
<div class="flex flex-wrap items-center gap-2 border-b border-slate-200/80 pb-3">
    @can('members.view')
        <a href="{{ route('membership.index') }}"
           class="px-4 py-2 rounded-xl text-xs font-bold transition {{ request()->routeIs('membership.index') || request()->routeIs('membership.show') ? 'bg-[#0F2D59] text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-700 hover:bg-sky-50/60' }}">
            Membership Register &amp; Applications
        </a>
    @endcan
    @if(auth()->user()?->can('members.approve') || auth()->user()?->can('users.manage'))
        <a href="{{ route('membership.change-requests') }}"
           class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition {{ request()->routeIs('membership.change-requests*') ? 'bg-[#0F2D59] text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-700 hover:bg-sky-50/60' }}">
            <span>Profile Update Approvals</span>
            @if($pendingChangesBadge > 0)
                <span class="px-2 py-0.5 rounded-full bg-amber-400 text-slate-950 text-[10px] font-extrabold">{{ $pendingChangesBadge }}</span>
            @endif
        </a>
    @endif
    @can('google_sync.view')
        <a href="{{ route('membership.google-sync') }}"
           class="px-4 py-2 rounded-xl text-xs font-bold transition {{ request()->routeIs('membership.google-sync*') ? 'bg-[#0F2D59] text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-700 hover:bg-sky-50/60' }}">
            Google Forms Sync
        </a>
    @endcan
</div>
