@component('layouts.app', [
    'title' => 'Youth Talent Directory',
    'heading' => 'CYC Youth Talent & Skills Directory',
    'subheading' => 'Discover skills, creatives, tutors, professionals, and mentors within St. Cecilia Church Youth Council.',
])
    <!-- Search & Filter Bar -->
    <div class="pyc-card p-4 sm:p-5">
        <form method="GET" action="{{ route('talent-directory.index') }}" class="flex flex-wrap items-center gap-2.5 text-xs">
            <div class="relative flex-1 min-w-[210px]">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                    <x-pyc-icon name="search" class="h-3.5 w-3.5" />
                </span>
                <input type="text" name="q" value="{{ $filters['q'] }}"
                       placeholder="Search name, skill, occupation, school/workplace..."
                       class="pyc-input pl-8 py-2 text-xs bg-white">
            </div>
            <select name="skill" class="pyc-input w-auto py-2 text-xs bg-white">
                <option value="">All Skills &amp; Talents</option>
                @foreach($skillOptions as $opt)
                    <option value="{{ $opt }}" @selected($filters['skill'] === $opt)>{{ $opt }}</option>
                @endforeach
            </select>
            <select name="occupation" class="pyc-input w-auto py-2 text-xs bg-white">
                <option value="">All Occupations</option>
                @foreach($occupationOptions as $opt)
                    <option value="{{ $opt }}" @selected($filters['occupation'] === $opt)>{{ $opt }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-pyc-primary py-2 px-4 text-xs">Filter</button>
            @if($filters['q'] !== '' || $filters['skill'] !== '' || $filters['occupation'] !== '')
                <a href="{{ route('talent-directory.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800">Reset</a>
            @endif
        </form>
    </div>

    <!-- Talent Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        @forelse($members as $m)
            @php
                $skills = \App\Support\Membership\MemberFieldOptions::parseMulti($m->skills_talents);
                $waDigits = preg_replace('/\D/', '', (string) ($m->whatsapp_phone ?: $m->phone));
                $initials = strtoupper(substr((string) $m->first_name, 0, 1).substr((string) $m->last_name, 0, 1));
            @endphp
            <div class="pyc-card-interactive p-5 flex flex-col justify-between gap-4">
                <div class="space-y-3">
                    <div class="flex items-center gap-3">
                        @if($m->photoUrl())
                            <img src="{{ $m->photoUrl() }}" alt="{{ $m->fullName() }}" class="h-12 w-12 rounded-full object-cover ring-2 ring-[#F5C542]/60 shrink-0">
                        @else
                            <div class="h-12 w-12 rounded-full bg-[#0F2D59] text-[#F5C542] font-extrabold text-sm flex items-center justify-center shrink-0">
                                {{ $initials }}
                            </div>
                        @endif
                        <div class="min-w-0">
                            <h3 class="text-sm font-extrabold text-[#0B2545] truncate">{{ $m->fullName() }}</h3>
                            <p class="text-[11px] font-semibold text-[#1E549F] truncate">
                                {{ $m->occupation ?: 'CYC Member' }}
                                @if($m->institution_or_workplace)
                                    <span class="text-slate-400">&bull;</span> <span class="text-slate-500">{{ $m->institution_or_workplace }}</span>
                                @endif
                            </p>
                        </div>
                    </div>

                    @if($skills !== [])
                        <div class="flex flex-wrap gap-1.5">
                            @foreach(array_slice($skills, 0, 5) as $sk)
                                <span class="px-2.5 py-0.5 rounded-full bg-sky-50 border border-sky-200/80 text-[10px] font-bold text-[#0F2D59]">
                                    {{ $sk }}
                                </span>
                            @endforeach
                        </div>
                    @endif

                    @if($m->groups->isNotEmpty())
                        <p class="text-[11px] text-slate-500">
                            Society: <strong class="text-slate-700">{{ $m->groups->pluck('name')->implode(', ') }}</strong>
                        </p>
                    @endif
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2 text-xs">
                    <span class="font-mono text-[10px] font-bold text-slate-400">{{ $m->member_number }}</span>
                    <div class="flex items-center gap-2">
                        @if($waDigits)
                            <a href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener"
                               class="px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] font-bold hover:bg-emerald-100 transition">
                                WhatsApp
                            </a>
                        @endif
                        @if($m->email)
                            <a href="mailto:{{ $m->email }}"
                               class="px-3 py-1 rounded-full bg-slate-100 border border-slate-200 text-slate-700 text-[11px] font-bold hover:bg-slate-200 transition">
                                Email
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full pyc-card p-10 text-center text-xs text-slate-400">
                No matching skills or talents found yet. Encourage members to update their Skills &amp; Talents in Profile Settings!
            </div>
        @endforelse
    </div>

    @if($members->hasPages())
        <div>{{ $members->links() }}</div>
    @endif
@endcomponent
