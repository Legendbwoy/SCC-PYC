@component('layouts.app', [
    'title' => 'Youth Talent Directory',
    'heading' => 'Youth Talent Directory',
    'subheading' => 'Skills & talents across CYC.',
])
    <!-- Search & Filter Bar -->
    <div class="pyc-card p-3.5 sm:p-5">
        <form method="GET" action="{{ route('talent-directory.index') }}" class="space-y-2.5 sm:space-y-0 sm:flex sm:flex-wrap sm:items-center sm:gap-2.5 text-xs">
            <div class="flex items-center gap-2 flex-1 min-w-[210px]">
                <div class="relative flex-1">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                        <x-pyc-icon name="search" class="h-3.5 w-3.5" />
                    </span>
                    <input type="text" name="q" value="{{ $filters['q'] }}"
                           placeholder="Search name, skill, occupation..."
                           class="pyc-input pl-8 py-2 text-xs bg-white">
                </div>
                <button type="button"
                        onclick="document.getElementById('pycTalentMobileFilters')?.classList.toggle('hidden')"
                        class="sm:hidden pyc-tap px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-bold text-[#0F2D59] shrink-0 cursor-pointer">
                    Filters
                </button>
            </div>
            <div id="pycTalentMobileFilters" class="hidden sm:flex flex-wrap items-center gap-2">
                <select name="skill" class="pyc-input w-full sm:w-auto py-2 text-xs bg-white">
                    <option value="">All Skills &amp; Talents</option>
                    @foreach($skillOptions as $opt)
                        <option value="{{ $opt }}" @selected($filters['skill'] === $opt)>{{ $opt }}</option>
                    @endforeach
                </select>
                <select name="occupation" class="pyc-input w-full sm:w-auto py-2 text-xs bg-white">
                    <option value="">All Occupations</option>
                    @foreach($occupationOptions as $opt)
                        <option value="{{ $opt }}" @selected($filters['occupation'] === $opt)>{{ $opt }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn-pyc-primary py-2 px-4 text-xs">Filter</button>
                @if($filters['q'] !== '' || $filters['skill'] !== '' || $filters['occupation'] !== '')
                    <a href="{{ route('talent-directory.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800">Reset</a>
                @endif
            </div>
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
                               title="Chat on WhatsApp" aria-label="Chat on WhatsApp"
                               class="inline-flex items-center justify-center h-8 w-8 rounded-full bg-[#25D366]/15 border border-[#25D366]/40 text-[#128C7E] hover:bg-[#25D366] hover:text-white transition">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path d="M12.031 2c-5.516 0-9.969 4.453-9.969 9.969 0 1.766.469 3.484 1.344 5l-1.406 5.156 5.281-1.375c1.469.797 3.109 1.219 4.75 1.219 5.516 0 9.969-4.453 9.969-9.969S17.547 2 12.031 2zm5.813 14.125c-.25.703-1.438 1.344-2 1.422-.516.078-1.172.109-1.891-.125-.438-.141-1-.328-1.719-.641-3.016-1.297-4.984-4.328-5.141-4.531-.141-.203-1.219-1.625-1.219-3.094s.766-2.188 1.047-2.484c.281-.297.609-.375.813-.375.203 0 .406 0 .578.016.188.016.438-.078.688.531.25.609.859 2.094.938 2.25.078.156.125.328.031.531-.094.203-.141.328-.297.5-.141.172-.313.391-.438.516-.141.141-.297.297-.125.594.172.297.766 1.266 1.641 2.047 1.125 1 2.078 1.313 2.375 1.453.297.141.469.125.641-.078.172-.203.75-.875.953-1.172.203-.297.406-.25.672-.156.266.094 1.719.813 2.016.953.297.141.484.219.563.344.078.125.078.719-.172 1.422z"/>
                                </svg>
                            </a>
                        @endif
                        @if($m->email)
                            <a href="mailto:{{ $m->email }}"
                               title="Send Email" aria-label="Send Email"
                               class="inline-flex items-center justify-center h-8 w-8 rounded-full bg-sky-50 border border-sky-200 text-[#0F2D59] hover:bg-[#0F2D59] hover:text-white transition">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75"/>
                                </svg>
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
