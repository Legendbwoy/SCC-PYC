<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Media Gallery — {{ $pycBranding['organization_name'] ?? 'St. Cecilia Catholic Church — Church Youth Council (CYC)' }}</title>
    @if(!empty($pycBranding['favicon_url']))
        <link rel="icon" href="{{ $pycBranding['favicon_url'] }}">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F3F6FB] font-sans antialiased text-slate-900 overflow-x-hidden">

    <!-- Top Royal Navy Header -->
    <header class="bg-gradient-to-r from-[#071B3A] via-[#0F3060] to-[#1A4B90] text-white border-b-2 border-[#F5C542]">
        <div class="mx-auto max-w-[1440px] px-3.5 sm:px-6 lg:px-8 py-3 sm:py-4 flex items-center justify-between gap-2 sm:gap-4">
            <a href="{{ route('home') }}" class="focus:outline-none min-w-0 shrink-0">
                <x-pyc-logo variant="dark" subtitle="Church Youth Council" size="sm" />
            </a>

            <div class="flex items-center gap-2 sm:gap-4 shrink-0">
                <a href="{{ route('home') }}" class="text-xs font-semibold text-sky-100 hover:text-[#F5C542] transition whitespace-nowrap">
                    &larr; Home
                </a>
                @auth
                    <a href="{{ route('dashboard') }}" class="btn-pyc-gold px-3.5 sm:px-5 py-1.5 sm:py-2 text-[11px] sm:text-xs whitespace-nowrap">Portal</a>
                @else
                    <a href="{{ route('login') }}" class="btn-pyc-gold px-3.5 sm:px-5 py-1.5 sm:py-2 text-[11px] sm:text-xs whitespace-nowrap">Sign In</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-[1440px] px-3.5 sm:px-6 lg:px-8 pt-5 pb-24 sm:py-8 space-y-5 sm:space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-[#1E549F]">St. Cecilia CYC Moments</span>
                <h1 class="mt-1 text-2xl sm:text-3xl font-extrabold text-[#0B2545]">Church &amp; Event Media Gallery</h1>
                <p class="mt-1 text-sm text-slate-600">Photos and videos from church youth fellowships, retreats, liturgies, and outreach.</p>
            </div>

            <!-- Filter Bar -->
            <form method="GET" action="{{ route('gallery') }}" class="flex flex-wrap items-center gap-2.5">
                <select name="type" class="pyc-input w-auto py-2 text-xs bg-white">
                    <option value="">All Media (Photos &amp; Videos)</option>
                    <option value="photos" @selected($filters['type'] === 'photos')>Photos Only</option>
                    <option value="videos" @selected($filters['type'] === 'videos')>Videos Only</option>
                </select>

                <select name="event_id" class="pyc-input w-auto py-2 text-xs bg-white">
                    <option value="">All Collections</option>
                    <option value="general" @selected($filters['event_id'] === 'general')>General Church Gallery</option>
                    @foreach($events as $ev)
                        <option value="{{ $ev->id }}" @selected($filters['event_id'] === (string) $ev->id)>
                            {{ $ev->title }} ({{ $ev->starts_at->format('M Y') }})
                        </option>
                    @endforeach
                </select>

                <button type="submit" class="btn-pyc-primary py-2 px-4 text-xs">Filter</button>
                @if($filters['type'] !== '' || $filters['event_id'] !== '')
                    <a href="{{ route('gallery') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800">Reset</a>
                @endif
            </form>
        </div>

        @if($assets->isEmpty())
            <div class="pyc-card p-12 text-center space-y-2">
                <p class="text-base font-bold text-slate-700">No media items found for this filter.</p>
                <p class="text-xs text-slate-500">Check back soon as the CYC Media &amp; Communications team publishes new photos and videos.</p>
            </div>
        @else
            @php
                $gallerySlides = $assets->map(fn ($asset) => [
                    'url' => $asset->url(),
                    'embedUrl' => $asset->embedUrl(),
                    'thumb' => $asset->thumbnailUrl(),
                    'isVideo' => $asset->isVideo(),
                    'downloadUrl' => $asset->isExternalVideo() ? null : route('gallery.download', $asset),
                    'title' => $asset->title ?: ($asset->event?->title ?: 'Church Youth Fellowship'),
                    'caption' => $asset->caption ?? '',
                ])->values();

                $albums = $assets->groupBy(fn ($asset) => $asset->title ?: ($asset->event?->title ?: 'Church Youth Fellowship'));
            @endphp

            <!-- Albums Quick Strip (When albums exist) -->
            <div class="pyc-card p-4 sm:p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-extrabold text-[#0B2545]">Albums &amp; Slide Collections ({{ $albums->count() }})</h2>
                    <span class="text-[11px] text-slate-500">Click any album to launch slide viewer</span>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3">
                    @foreach($albums as $albumName => $albumItems)
                        @php
                            $cover = $albumItems->first();
                            $albumPayload = $albumItems->map(fn ($item) => [
                                'url' => $item->url(),
                                'embedUrl' => $item->embedUrl(),
                                'thumb' => $item->thumbnailUrl(),
                                'isVideo' => $item->isVideo(),
                                'downloadUrl' => $item->isExternalVideo() ? null : route('gallery.download', $item),
                                'title' => $albumName,
                                'caption' => $item->caption ?? '',
                            ])->values();
                        @endphp
                        <button type="button"
                                onclick="pycOpenAlbumSlides(@js($albumPayload), 0)"
                                class="group rounded-xl border border-slate-200 bg-slate-50/70 overflow-hidden text-left hover:shadow-md hover:-translate-y-0.5 transition cursor-pointer">
                            <div class="relative aspect-[4/3] bg-slate-900 overflow-hidden">
                                @if($cover->thumbnailUrl())
                                    <img src="{{ $cover->thumbnailUrl() }}" alt="{{ $albumName }}" class="h-full w-full object-cover group-hover:scale-105 transition duration-300">
                                @else
                                    <div class="h-full w-full bg-[#0F2D59] flex items-center justify-center text-[11px] font-bold text-[#F5C542]">Album</div>
                                @endif
                                <span class="absolute bottom-1.5 right-1.5 px-2 py-0.5 rounded-full bg-slate-950/80 text-white text-[10px] font-bold">
                                    {{ $albumItems->count() }} {{ $albumItems->count() === 1 ? 'Slide' : 'Slides' }}
                                </span>
                            </div>
                            <p class="p-2 text-[11px] font-bold text-[#0B2545] truncate">{{ $albumName }}</p>
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Bulk Download Toolbar -->
            <div class="pyc-card px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3 text-xs">
                    <label class="inline-flex items-center gap-2 font-bold text-slate-700 cursor-pointer">
                        <input type="checkbox" id="pycGallerySelectAll" onchange="pycToggleSelectAllPublic(this.checked)" class="rounded border-slate-300 text-[#0F2D59]">
                        <span>Select All</span>
                    </label>
                    <span id="pycPublicSelectedCount" class="text-slate-500">0 selected</span>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <form id="pycPublicBulkForm" method="POST" action="{{ route('gallery.download-bulk') }}" data-no-loader>
                        @csrf
                        <div id="pycPublicBulkInputs"></div>
                        <button type="submit"
                                id="pycPublicBulkBtn"
                                disabled
                                class="btn-pyc-outline py-1.5 px-3.5 text-xs disabled:opacity-45 disabled:cursor-not-allowed">
                            <x-pyc-icon name="download" />
                            <span>Download Selected (ZIP)</span>
                        </button>
                    </form>
                    <form method="POST" action="{{ route('gallery.download-bulk') }}" data-no-loader>
                        @csrf
                        @if(ctype_digit((string) ($filters['event_id'] ?? '')))
                            <input type="hidden" name="event_id" value="{{ $filters['event_id'] }}">
                        @endif
                        <button type="submit" class="btn-pyc-primary py-1.5 px-3.5 text-xs">
                            <x-pyc-icon name="download" />
                            <span>Download All (ZIP)</span>
                        </button>
                    </form>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-5">
                @foreach($assets as $idx => $asset)
                    <div class="pyc-card-interactive overflow-hidden flex flex-col justify-between relative">
                        @if(! $asset->isExternalVideo())
                            <label class="absolute top-2.5 right-2.5 z-20 inline-flex items-center justify-center h-6 w-6 rounded-md bg-white/90 shadow cursor-pointer" title="Select for bulk download">
                                <input type="checkbox"
                                       value="{{ $asset->id }}"
                                       onchange="pycSyncPublicSelection()"
                                       class="pyc-public-media-cb rounded border-slate-300 text-[#0F2D59]">
                            </label>
                        @endif
                        <button type="button"
                                onclick="pycOpenAlbumSlides(@js($gallerySlides), {{ $idx }})"
                                class="relative block w-full aspect-[4/3] bg-slate-900 overflow-hidden group cursor-pointer text-left">
                            @if($asset->isExternalVideo())
                                @if($asset->thumbnailUrl())
                                    <img src="{{ $asset->thumbnailUrl() }}" alt="{{ $asset->title }}" class="h-full w-full object-cover group-hover:scale-105 transition duration-300">
                                @else
                                    <div class="h-full w-full bg-gradient-to-br from-[#081F3F] to-[#1E549F] flex items-center justify-center text-xs font-bold text-sky-200">
                                        External Video
                                    </div>
                                @endif
                                <span class="absolute inset-0 flex items-center justify-center bg-slate-950/30">
                                    <span class="h-11 w-11 rounded-full bg-[#F5C542] text-[#081F3F] flex items-center justify-center shadow-lg group-hover:scale-110 transition">
                                        <svg class="h-5 w-5 ml-0.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                    </span>
                                </span>
                            @elseif($asset->isVideo())
                                <video src="{{ $asset->url() }}" muted playsinline preload="metadata" class="h-full w-full object-cover group-hover:scale-105 transition duration-300"></video>
                                <span class="absolute inset-0 flex items-center justify-center bg-slate-950/25">
                                    <span class="h-11 w-11 rounded-full bg-white/95 text-[#0F2D59] flex items-center justify-center shadow-lg group-hover:scale-110 transition">
                                        <svg class="h-5 w-5 ml-0.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                    </span>
                                </span>
                            @else
                                <img src="{{ $asset->url() }}" alt="{{ $asset->title ?? $asset->caption ?? 'CYC Gallery' }}"
                                     class="h-full w-full object-cover group-hover:scale-105 transition duration-300">
                            @endif

                            <div class="absolute top-2.5 left-2.5 flex flex-wrap gap-1">
                                @if($asset->isVideo())
                                    <span class="px-2 py-0.5 rounded-full bg-[#0F2D59]/90 text-white text-[10px] font-bold">Video</span>
                                @endif
                                @if($asset->event)
                                    <span class="px-2 py-0.5 rounded-full bg-white/90 text-[#0B2545] text-[10px] font-bold truncate max-w-[140px]">{{ $asset->event->title }}</span>
                                @endif
                            </div>
                        </button>

                        <div class="p-4 flex items-start justify-between gap-2">
                            <div class="min-w-0 space-y-1">
                                <h2 class="text-sm font-extrabold text-slate-900 truncate">
                                    {{ $asset->title ?: ($asset->event?->title ?: 'Church Youth Fellowship') }}
                                </h2>
                                @if($asset->caption)
                                    <p class="text-xs text-slate-500 line-clamp-2">{{ $asset->caption }}</p>
                                @endif
                            </div>
                            @if(! $asset->isExternalVideo())
                                <a href="{{ route('gallery.download', $asset) }}"
                                   data-no-loader
                                   title="Download {{ $asset->isVideo() ? 'Video' : 'Photo' }}"
                                   aria-label="Download {{ $asset->isVideo() ? 'Video' : 'Photo' }}"
                                   class="inline-flex items-center justify-center h-8 w-8 rounded-lg bg-sky-50 border border-sky-200 text-[#0F2D59] hover:bg-sky-100 shrink-0 transition">
                                    <x-pyc-icon name="download" class="h-4 w-4" />
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="pt-4">
                {{ $assets->links() }}
            </div>
        @endif
    </main>

    <!-- Navigatable Album Slide Lightbox Modal -->
    <div id="pycPublicGalleryModal"
         onclick="if (event.target === this) pycClosePublicGallery();"
         class="hidden fixed inset-0 z-50 bg-slate-950/90 backdrop-blur-xs p-3 sm:p-6 flex items-center justify-center">
        <div class="max-w-5xl w-full bg-white rounded-3xl overflow-hidden shadow-2xl">
            <div class="relative bg-slate-950 flex items-center justify-center min-h-[300px] max-h-[72vh]">
                <img id="pycPubImg" src="" alt="" class="max-h-[72vh] w-auto object-contain hidden">
                <video id="pycPubVid" src="" controls class="max-h-[72vh] w-full hidden"></video>
                <iframe id="pycPubFrame" src="" class="w-full aspect-video hidden" allowfullscreen allow="autoplay; encrypted-media"></iframe>

                <button type="button" onclick="pycStepSlide(-1)" aria-label="Previous slide"
                        class="absolute left-3 top-1/2 -translate-y-1/2 h-10 w-10 rounded-full bg-white/90 hover:bg-[#F5C542] text-[#081F3F] shadow-lg flex items-center justify-center cursor-pointer transition">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
                </button>
                <button type="button" onclick="pycStepSlide(1)" aria-label="Next slide"
                        class="absolute right-3 top-1/2 -translate-y-1/2 h-10 w-10 rounded-full bg-white/90 hover:bg-[#F5C542] text-[#081F3F] shadow-lg flex items-center justify-center cursor-pointer transition">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
                </button>
                <span id="pycPubCounter" class="absolute top-3 right-3 px-3 py-1 rounded-full bg-slate-950/75 text-white text-[11px] font-bold"></span>
            </div>

            <div class="px-5 py-3.5 space-y-3">
                <div class="flex items-center justify-between gap-4">
                    <div class="min-w-0">
                        <h3 id="pycPubTitle" class="text-sm font-extrabold text-slate-900 truncate"></h3>
                        <p id="pycPubCaption" class="text-xs text-slate-500 truncate"></p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <a id="pycPubDownloadBtn"
                           href="#"
                           data-no-loader
                           class="hidden btn-pyc-outline py-1.5 px-3.5 text-xs">
                            <x-pyc-icon name="download" />
                            <span>Download</span>
                        </a>
                        <button type="button" onclick="pycClosePublicGallery();" class="btn-pyc-primary py-1.5 px-4 text-xs">Close</button>
                    </div>
                </div>
                <div id="pycPubThumbs" class="flex items-center gap-2 overflow-x-auto pb-1"></div>
            </div>
        </div>
    </div>

    <script>
        let pycSlides = [];
        let pycSlideIdx = 0;

        function pycRenderCurrentSlide() {
            const slide = pycSlides[pycSlideIdx];
            if (!slide) return;
            const img = document.getElementById('pycPubImg');
            const vid = document.getElementById('pycPubVid');
            const frame = document.getElementById('pycPubFrame');
            document.getElementById('pycPubTitle').textContent = slide.title || 'CYC Album';
            document.getElementById('pycPubCaption').textContent = slide.caption || '';
            document.getElementById('pycPubCounter').textContent = `Slide ${pycSlideIdx + 1} of ${pycSlides.length}`;

            const dlBtn = document.getElementById('pycPubDownloadBtn');
            if (dlBtn) {
                if (slide.downloadUrl) {
                    dlBtn.href = slide.downloadUrl;
                    dlBtn.classList.remove('hidden');
                } else {
                    dlBtn.href = '#';
                    dlBtn.classList.add('hidden');
                }
            }

            img.classList.add('hidden'); img.src = '';
            vid.pause(); vid.classList.add('hidden'); vid.src = '';
            frame.classList.add('hidden'); frame.src = '';

            if (slide.embedUrl) {
                frame.src = slide.embedUrl;
                frame.classList.remove('hidden');
            } else if (slide.isVideo) {
                vid.src = slide.url;
                vid.classList.remove('hidden');
            } else {
                img.src = slide.url;
                img.classList.remove('hidden');
            }

            const thumbs = document.getElementById('pycPubThumbs');
            thumbs.innerHTML = pycSlides.map((s, i) => `
                <button type="button" onclick="pycSlideIdx = ${i}; pycRenderCurrentSlide();"
                        class="h-11 w-16 rounded-lg overflow-hidden shrink-0 border-2 ${i === pycSlideIdx ? 'border-[#F5C542] ring-2 ring-[#0F2D59]' : 'border-transparent opacity-60 hover:opacity-100'} cursor-pointer bg-slate-900">
                    ${s.thumb ? `<img src="${s.thumb}" class="h-full w-full object-cover" alt="">` : `<span class="text-[9px] font-bold text-white flex items-center justify-center h-full">VID</span>`}
                </button>
            `).join('');
        }

        function pycSyncPublicSelection() {
            const cbs = Array.from(document.querySelectorAll('.pyc-public-media-cb'));
            const selected = cbs.filter(cb => cb.checked).map(cb => cb.value);
            const countEl = document.getElementById('pycPublicSelectedCount');
            const btn = document.getElementById('pycPublicBulkBtn');
            const inputs = document.getElementById('pycPublicBulkInputs');
            if (countEl) countEl.textContent = `${selected.length} selected`;
            if (btn) btn.disabled = selected.length === 0;
            if (inputs) {
                inputs.innerHTML = selected.map(id => `<input type="hidden" name="asset_ids[]" value="${id}">`).join('');
            }
        }

        function pycToggleSelectAllPublic(checked) {
            document.querySelectorAll('.pyc-public-media-cb').forEach(cb => { cb.checked = checked; });
            pycSyncPublicSelection();
        }

        function pycOpenAlbumSlides(slides, startIdx) {
            pycSlides = Array.isArray(slides) ? slides : [];
            pycSlideIdx = startIdx || 0;
            pycRenderCurrentSlide();
            document.getElementById('pycPublicGalleryModal').classList.remove('hidden');
        }

        function pycStepSlide(delta) {
            if (pycSlides.length <= 1) return;
            pycSlideIdx = (pycSlideIdx + delta + pycSlides.length) % pycSlides.length;
            pycRenderCurrentSlide();
        }

        function pycClosePublicGallery() {
            const vid = document.getElementById('pycPubVid');
            const frame = document.getElementById('pycPubFrame');
            if (vid) vid.pause();
            if (frame) frame.src = '';
            document.getElementById('pycPublicGalleryModal').classList.add('hidden');
        }

        document.addEventListener('keydown', (e) => {
            const modal = document.getElementById('pycPublicGalleryModal');
            if (!modal || modal.classList.contains('hidden')) return;
            if (e.key === 'Escape') pycClosePublicGallery();
            if (e.key === 'ArrowRight') pycStepSlide(1);
            if (e.key === 'ArrowLeft') pycStepSlide(-1);
        });
    </script>
    <x-pyc-faith-chatbot />
    <x-pyc-rosary-loader overlay />
</body>
</html>
