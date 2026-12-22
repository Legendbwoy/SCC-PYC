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
                <a href="{{ route('secretariat.edit', $document) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-slate-200 bg-white text-xs font-bold text-[#0F2D59] hover:bg-slate-50">
                    <x-pyc-icon name="edit" />
                    <span>Edit</span>
                </a>
                @if($document->status === 'draft')
                    <form method="POST" action="{{ route('secretariat.publish', $document) }}">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold cursor-pointer">
                            <x-pyc-icon name="send" />
                            <span>Publish &amp; Notify Audience</span>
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

            <style>
                .pyc-doc-body h1 { font-size: 1.5rem; font-weight: 800; color: #0F2D59; margin: 0.75rem 0 0.4rem; }
                .pyc-doc-body h2 { font-size: 1.25rem; font-weight: 800; color: #0F2D59; margin: 0.7rem 0 0.35rem; }
                .pyc-doc-body h3 { font-size: 1.05rem; font-weight: 700; color: #1E549F; margin: 0.6rem 0 0.3rem; }
                .pyc-doc-body p { margin: 0.4rem 0; }
                .pyc-doc-body b, .pyc-doc-body strong { font-weight: 800; }
                .pyc-doc-body i, .pyc-doc-body em { font-style: italic; }
                .pyc-doc-body u { text-decoration: underline; }
                .pyc-doc-body s, .pyc-doc-body strike { text-decoration: line-through; }
                .pyc-doc-body ul { list-style-type: disc; padding-left: 1.5rem; margin: 0.5rem 0; }
                .pyc-doc-body ol { list-style-type: decimal; padding-left: 1.5rem; margin: 0.5rem 0; }
                .pyc-doc-body blockquote { border-left: 4px solid #D99B16; padding-left: 0.9rem; margin: 0.6rem 0; color: #475569; font-style: italic; }
                .pyc-doc-body table { width: 100%; border-collapse: collapse; margin: 0.75rem 0; font-size: 0.85rem; }
                .pyc-doc-body th, .pyc-doc-body td { border: 1px solid #cbd5e1; padding: 0.45rem 0.65rem; text-align: left; }
                .pyc-doc-body th { background: #f1f5f9; font-weight: 700; color: #0F2D59; }
            </style>
            <div class="pyc-doc-body max-w-none text-sm text-slate-800 leading-relaxed">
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
