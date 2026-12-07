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
        <div class="mx-auto max-w-[1440px] px-4 sm:px-6 lg:px-8 py-4 flex flex-wrap items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="focus:outline-none">
                <x-pyc-logo variant="dark" subtitle="Church Youth Council" size="sm" />
            </a>

            <div class="flex items-center gap-3">
                <a href="{{ route('home') }}" class="text-xs font-semibold text-sky-100 hover:text-[#F5C542] transition">
                    &larr; Back to Home
                </a>
                @auth
                    <a href="{{ route('dashboard') }}" class="btn-pyc-gold px-5 py-2 text-xs">Portal Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="btn-pyc-gold px-5 py-2 text-xs">Member Sign In</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-[1440px] px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-[#1E549F]">St. Cecilia CYC Moments</span>
                <h1 class="mt-1 text-2xl sm:text-3xl font-extrabold text-[#0B2545]">Parish &amp; Event Media Gallery</h1>
                <p class="mt-1 text-sm text-slate-600">Photos and videos from parish youth fellowships, retreats, liturgies, and outreach.</p>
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
                    <option value="general" @selected($filters['event_id'] === 'general')>General Parish Gallery</option>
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
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-5">
                @foreach($assets as $asset)
                    <div class="pyc-card-interactive overflow-hidden flex flex-col justify-between">
                        <button type="button"
                                onclick="pycOpenPublicGallery(@js($asset->url()), @js($asset->embedUrl()), @js($asset->isVideo()), @js($asset->title ?: ($asset->event?->title ?: 'St. Cecilia CYC Gallery')), @js($asset->caption ?? ''))"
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

                        <div class="p-4 space-y-1">
                            <h2 class="text-sm font-extrabold text-slate-900 truncate">
                                {{ $asset->title ?: ($asset->event?->title ?: 'Parish Youth Fellowship') }}
                            </h2>
                            @if($asset->caption)
                                <p class="text-xs text-slate-500 line-clamp-2">{{ $asset->caption }}</p>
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

    <!-- Lightbox Modal -->
    <div id="pycPublicGalleryModal"
         onclick="if (event.target === this) pycClosePublicGallery();"
         class="hidden fixed inset-0 z-50 bg-slate-950/85 backdrop-blur-xs p-4 flex items-center justify-center">
        <div class="max-w-4xl w-full bg-white rounded-3xl overflow-hidden shadow-2xl">
            <div class="bg-slate-950 flex items-center justify-center max-h-[75vh]">
                <img id="pycPubImg" src="" alt="" class="max-h-[75vh] w-auto object-contain hidden">
                <video id="pycPubVid" src="" controls class="max-h-[75vh] w-full hidden"></video>
                <iframe id="pycPubFrame" src="" class="w-full aspect-video hidden" allowfullscreen allow="autoplay; encrypted-media"></iframe>
            </div>
            <div class="px-5 py-4 flex items-center justify-between gap-4">
                <div class="min-w-0">
                    <h3 id="pycPubTitle" class="text-sm font-extrabold text-slate-900 truncate"></h3>
                    <p id="pycPubCaption" class="text-xs text-slate-500 truncate"></p>
                </div>
                <button type="button" onclick="pycClosePublicGallery();" class="btn-pyc-primary py-1.5 px-4 text-xs shrink-0">Close</button>
            </div>
        </div>
    </div>

    <script>
        function pycOpenPublicGallery(url, embedUrl, isVideo, title, caption) {
            const img = document.getElementById('pycPubImg');
            const vid = document.getElementById('pycPubVid');
            const frame = document.getElementById('pycPubFrame');
            document.getElementById('pycPubTitle').textContent = title;
            document.getElementById('pycPubCaption').textContent = caption;

            img.classList.add('hidden'); img.src = '';
            vid.pause(); vid.classList.add('hidden'); vid.src = '';
            frame.classList.add('hidden'); frame.src = '';

            if (embedUrl) {
                frame.src = embedUrl;
                frame.classList.remove('hidden');
            } else if (isVideo) {
                vid.src = url;
                vid.classList.remove('hidden');
            } else {
                img.src = url;
                img.classList.remove('hidden');
            }
            document.getElementById('pycPublicGalleryModal').classList.remove('hidden');
        }

        function pycClosePublicGallery() {
            const vid = document.getElementById('pycPubVid');
            const frame = document.getElementById('pycPubFrame');
            if (vid) vid.pause();
            if (frame) frame.src = '';
            document.getElementById('pycPublicGalleryModal').classList.add('hidden');
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') pycClosePublicGallery();
        });
    </script>
</body>
</html>
