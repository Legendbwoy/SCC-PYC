@component('layouts.app', [
    'title' => 'Secretariat — Minutes & Letters',
    'heading' => 'CYC Secretariat',
    'subheading' => 'Meeting minutes, official letters, and parish correspondence on the official CYC letterhead.',
])
    <div class="pyc-card p-5 flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <a href="{{ route('secretariat.index') }}"
               class="px-3 py-1.5 rounded-xl font-bold {{ $typeFilter === '' ? 'bg-[#0F2D59] text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                All Documents
            </a>
            <a href="{{ route('secretariat.index', ['type' => 'minutes']) }}"
               class="px-3 py-1.5 rounded-xl font-bold {{ $typeFilter === 'minutes' ? 'bg-[#0F2D59] text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                Meeting Minutes
            </a>
            <a href="{{ route('secretariat.index', ['type' => 'letter']) }}"
               class="px-3 py-1.5 rounded-xl font-bold {{ $typeFilter === 'letter' ? 'bg-[#0F2D59] text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                Official Letters
            </a>
        </div>

        @if($canManage)
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('secretariat.create', ['type' => 'minutes']) }}" class="btn-pyc-primary py-2 px-4 text-xs">
                    <x-pyc-icon name="plus" />
                    <span>Draft Minutes</span>
                </a>
                <a href="{{ route('secretariat.create', ['type' => 'letter']) }}" class="inline-flex items-center gap-1.5 rounded-xl border border-[#0F2D59] bg-white px-4 py-2 text-xs font-extrabold text-[#0F2D59] hover:bg-sky-50">
                    <x-pyc-icon name="send" />
                    <span>Draft Official Letter</span>
                </a>
            </div>
        @endif
    </div>

    <div class="pyc-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="pyc-thead">
                    <tr>
                        <th class="px-5 py-3 text-left font-semibold">Ref &amp; Type</th>
                        <th class="px-5 py-3 text-left font-semibold">Title &amp; Date</th>
                        <th class="px-5 py-3 text-left font-semibold">Target Audience</th>
                        <th class="px-5 py-3 text-left font-semibold">Status</th>
                        <th class="px-5 py-3 text-right font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($documents as $doc)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <p class="font-mono font-bold text-[#0F2D59]">{{ $doc->reference }}</p>
                                <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $doc->doc_type === 'letter' ? 'bg-indigo-50 text-indigo-800' : 'bg-sky-50 text-[#0F2D59]' }}">
                                    {{ $doc->typeLabel() }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <a href="{{ route('secretariat.show', $doc) }}" class="font-bold text-slate-900 hover:text-[#1E549F] hover:underline">
                                    {{ $doc->title }}
                                </a>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    {{ ($doc->document_date ?? $doc->created_at)?->format('d M Y') }}
                                    @if($doc->venue) &bull; {{ $doc->venue }} @endif
                                </p>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">
                                {{ $doc->audienceLabel() }}
                                @if($doc->status === 'published')
                                    <p class="text-[10px] text-emerald-700 font-semibold">{{ $doc->recipients_notified_count }} notified (In-App + Email)</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-0.5 rounded-full font-bold {{ $doc->status === 'published' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">
                                    {{ ucfirst($doc->status) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <a href="{{ route('secretariat.show', $doc) }}" title="View Document" class="h-8 w-8 inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white text-[#0F2D59] hover:bg-slate-50">
                                        <x-pyc-icon name="eye" class="h-4 w-4" />
                                    </a>
                                    <a href="{{ route('secretariat.pdf', $doc) }}" title="Download Official Letterhead PDF" class="h-8 w-8 inline-flex items-center justify-center rounded-lg bg-[#0F2D59] text-white hover:bg-[#1E549F]">
                                        <x-pyc-icon name="download" class="h-4 w-4" />
                                    </a>
                                    @if($canManage)
                                        <a href="{{ route('secretariat.edit', $doc) }}" title="Edit" class="h-8 w-8 inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white text-[#0F2D59] hover:bg-slate-50">
                                            <x-pyc-icon name="edit" class="h-4 w-4" />
                                        </a>
                                        @if($doc->status === 'draft')
                                            <form method="POST" action="{{ route('secretariat.destroy', $doc) }}"
                                                  data-swal-confirm="Delete draft {{ $doc->reference }}?"
                                                  data-swal-title="Delete Draft"
                                                  data-swal-confirm-text="Delete"
                                                  data-swal-variant="danger">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Delete Draft" class="h-8 w-8 inline-flex items-center justify-center rounded-lg border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 cursor-pointer">
                                                    <x-pyc-icon name="trash" class="h-4 w-4" />
                                                </button>
                                            </form>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-slate-400">
                                No minutes or official letters yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endcomponent
