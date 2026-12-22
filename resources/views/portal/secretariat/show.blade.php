@component('layouts.app', [
    'title' => "{$document->reference} — {$document->title}",
    'heading' => $document->title,
    'subheading' => "{$document->typeLabel()} • Ref: {$document->reference}",
])
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('secretariat.index') }}" class="px-4 py-2 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-700 hover:bg-slate-50">
            &larr; All Secretariat Documents
        </a>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('secretariat.pdf', $document) }}" class="btn-pyc-primary py-2 px-4 text-xs">
                <x-pyc-icon name="download" />
                <span>Download Official PDF</span>
            </a>
            @if($canManage)
                <a href="{{ route('secretariat.edit', $document) }}" class="px-4 py-2 rounded-xl border border-slate-200 bg-white text-xs font-bold text-[#0F2D59] hover:bg-slate-50">
                    Edit
                </a>
                @if($document->status === 'draft')
                    <form method="POST" action="{{ route('secretariat.publish', $document) }}">
                        @csrf
                        <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold cursor-pointer">
                            Publish &amp; Notify Audience
                        </button>
                    </form>
                @endif
            @endif
        </div>
    </div>

    <div class="pyc-card overflow-hidden border border-slate-200 bg-white">
        @if(!empty($letterhead['header_image_data_uri']))
            <img src="{{ $letterhead['header_image_data_uri'] }}" alt="Official Letterhead" class="w-full h-auto block">
        @else
            <div class="bg-white px-6 pt-5 pb-3 flex items-center gap-4">
                @if(!empty($letterhead['logo_data_uri']))
                    <img src="{{ $letterhead['logo_data_uri'] }}" alt="CYC Crest" class="h-16 w-16 rounded-full object-contain shrink-0">
                @endif
                <div class="flex-1 text-center">
                    <h2 class="text-base sm:text-xl font-extrabold tracking-wide text-[#0F2D59]">{{ $letterhead['header_line1'] }}</h2>
                    <p class="text-base sm:text-xl font-extrabold tracking-wide text-[#0F2D59]">{{ $letterhead['header_line2'] }}</p>
                    <p class="text-xs sm:text-sm font-extrabold tracking-widest text-[#D99B16] mt-0.5">{{ $letterhead['location_tag'] }}</p>
                </div>
            </div>
            <div class="h-1.5 bg-[#0F2D59]"></div>
            <div class="h-1 bg-[#D99B16] mt-0.5"></div>
        @endif

        <div class="p-6 sm:p-8 bg-white space-y-6">
            <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4 grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs text-slate-700">
                <div><strong>Document Type:</strong> {{ $document->typeLabel() }}</div>
                <div><strong>Date:</strong> {{ ($document->document_date ?? $document->created_at)?->format('d F Y') }}</div>
                <div><strong>Audience:</strong> {{ $document->audienceLabel() }}</div>
                <div><strong>Status:</strong> <span class="font-bold uppercase {{ $document->status === 'published' ? 'text-emerald-700' : 'text-amber-700' }}">{{ $document->status }}</span></div>
                @if($document->venue)
                    <div><strong>Venue:</strong> {{ $document->venue }}</div>
                @endif
                @if($document->attendees_summary)
                    <div class="sm:col-span-2"><strong>Attendance / Quorum:</strong> {{ $document->attendees_summary }}</div>
                @endif
                @if($document->recipient_label)
                    <div class="sm:col-span-2"><strong>Addressed To:</strong> {{ $document->recipient_label }}</div>
                @endif
            </div>

            <div class="prose max-w-none text-sm text-slate-800 leading-relaxed">
                {!! $document->body_html !!}
            </div>

            <div class="pt-6 border-t border-slate-200">
                <p class="text-sm font-extrabold text-[#0F2D59]">{{ $document->publisher?->name ?? $document->creator?->name ?? 'General Secretary' }}</p>
                <p class="text-xs text-slate-500">{{ $letterhead['signatory'] }}</p>
            </div>

            @if(!empty($letterhead['footer_image_data_uri']))
                <img src="{{ $letterhead['footer_image_data_uri'] }}" alt="Letterhead Footer" class="w-full h-auto block pt-4">
            @else
                <div class="pt-4 border-t-2 border-[#D99B16] text-center text-xs space-y-0.5">
                    <p class="font-extrabold text-[#D99B16]">{{ $letterhead['motto'] }}</p>
                    @if(!empty($letterhead['email']))
                        <p class="font-semibold text-[#0F2D59]">Email: <span class="underline">{{ $letterhead['email'] }}</span></p>
                    @endif
                    @if(!empty($letterhead['location']))
                        <p class="font-semibold text-slate-800">Location: {{ $letterhead['location'] }}</p>
                    @endif
                </div>
            @endif
        </div>
    </div>
@endcomponent
