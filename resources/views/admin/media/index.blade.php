@component('layouts.app', [
    'title' => 'Media & Event Gallery',
    'heading' => 'Event Gallery & Image Management',
    'subheading' => 'Upload and curate church youth event photo galleries, homepage featured moments, and official site branding images.',
])
    @slot('headerActions')
        <div class="flex flex-wrap items-center gap-2">
            @can('settings.manage')
                <a href="{{ route('admin.settings.index') }}" class="btn-pyc-outline py-2 px-4 text-xs">
                    Contacts &amp; Social Media &rarr;
                </a>
            @endcan
            <a href="{{ route('admin.executives.index') }}" class="btn-pyc-outline py-2 px-4 text-xs">
                Manage Know Your Executives (KYE) &rarr;
            </a>
        </div>
    @endslot
    <!-- 4 Pastel KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="pyc-kpi-blue">
            <div class="h-10 w-10 rounded-xl bg-sky-100 text-blue-600 flex items-center justify-center mb-3">
                <svg class="h-5.5 w-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z"/></svg>
            </div>
            <p class="text-xs font-medium text-slate-500">Total Gallery Photos</p>
            <p class="mt-1 text-2xl font-extrabold text-slate-900">{{ number_format($stats['total_photos']) }}</p>
            <p class="mt-1 text-xs font-semibold text-blue-700">Events &amp; church fellowship</p>
        </div>

        <div class="pyc-kpi-green">
            <div class="h-10 w-10 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center mb-3">
                <svg class="h-5.5 w-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z"/></svg>
            </div>
            <p class="text-xs font-medium text-slate-500">Featured on Homepage</p>
            <p class="mt-1 text-2xl font-extrabold text-slate-900">{{ number_format($stats['featured_photos']) }}</p>
            <p class="mt-1 text-xs font-semibold text-emerald-700">Highlighted on public site</p>
        </div>

        <div class="pyc-kpi-purple">
            <div class="h-10 w-10 rounded-xl bg-violet-100 text-violet-600 flex items-center justify-center mb-3">
                <svg class="h-5.5 w-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25"/></svg>
            </div>
            <p class="text-xs font-medium text-slate-500">Events with Galleries</p>
            <p class="mt-1 text-2xl font-extrabold text-slate-900">{{ number_format($stats['events_with_photos']) }}</p>
            <p class="mt-1 text-xs font-semibold text-violet-700">Linked to CYC events</p>
        </div>

        <div class="pyc-kpi-amber">
            <div class="h-10 w-10 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center mb-3">
                <svg class="h-5.5 w-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.53 16.122a3 3 0 0 0-5.78 1.128 2.25 2.25 0 0 1-2.4 2.245 4.5 4.5 0 0 0 8.4-2.245c0-.399-.078-.78-.22-1.128Zm0 0a15.998 15.998 0 0 0 3.388-1.62m-5.043-.025a15.994 15.994 0 0 1 1.622-3.395m3.42 3.42a15.995 15.995 0 0 0 4.764-4.648l3.876-5.814a1.151 1.151 0 0 0-1.597-1.597L14.146 6.32a15.996 15.996 0 0 0-4.649 4.763m3.42 3.42a6.776 6.776 0 0 0-3.42-3.42"/></svg>
            </div>
            <p class="text-xs font-medium text-slate-500">Custom Site Images</p>
            <p class="mt-1 text-2xl font-extrabold text-slate-900">{{ $stats['configured_branding'] }} / 5</p>
            <p class="mt-1 text-xs font-semibold text-amber-700">Logo, hero &amp; backdrops</p>
        </div>
    </div>

    <!-- Upload Event & Church Gallery Photos -->
    @if($canManageGallery)
        <div class="pyc-card p-6 sm:p-7 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-extrabold text-slate-900">Upload Church &amp; Event Photos or Videos</h2>
                    <p class="text-xs text-slate-500">Select up to 12 photos (JPG, PNG, WEBP) or videos (MP4, WEBM, MOV — max 25 MB each). Publish to the general church media gallery or link to a specific CYC event.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.media.gallery.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Select Photo(s) / Video(s)</label>
                    <x-pyc-dropzone name="images[]"
                                    :multiple="true"
                                    accept=".jpg,.jpeg,.png,.webp,.mp4,.webm,.mov,image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime"
                                    label="Click or drag & drop photos / videos"
                                    hint="Up to 12 files (JPG, PNG, WEBP, MP4, WEBM)"
                                    :compact="true" />
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Or YouTube / Vimeo Video URL</label>
                    <input type="url" name="external_url" value="{{ old('external_url') }}" placeholder="https://www.youtube.com/watch?v=..."
                           class="pyc-input">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Linked CYC Event (Optional)</label>
                    <select name="event_id" class="pyc-input py-2.5 bg-white">
                        <option value="">— General Church Youth Gallery —</option>
                        @foreach($events as $ev)
                            <option value="{{ $ev->id }}" @selected((string) old('event_id', $filters['event_id']) === (string) $ev->id)>
                                {{ $ev->title }} ({{ $ev->starts_at->format('M Y') }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Album Name / Title (Groups slides together)</label>
                    <input type="text" name="title" value="{{ old('title') }}" placeholder="e.g. Lenten Youth Retreat 2026"
                           class="pyc-input">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Caption / Description (Optional)</label>
                    <input type="text" name="caption" value="{{ old('caption') }}" placeholder="Brief description shown in the event & homepage gallery..."
                           class="pyc-input">
                </div>

                <div class="flex flex-col justify-center gap-2 pt-1">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_public" value="1" checked class="h-4 w-4 rounded border-slate-300 text-[#0F2D59]">
                        <span>Visible on Public Website &amp; Member Portal</span>
                    </label>
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_featured" value="1" class="h-4 w-4 rounded border-slate-300 text-[#0F2D59]">
                        <span>Feature on Public Homepage</span>
                    </label>
                </div>

                <div class="sm:col-span-3 flex justify-end">
                    <button type="submit" class="btn-pyc-primary px-6">
                        Upload Photo(s) to Gallery
                    </button>
                </div>
            </form>
        </div>
    @endif

    <!-- Gallery Filter Bar & Photo Grid -->
    <div class="pyc-card p-6 space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-4">
            <h2 class="text-lg font-extrabold text-slate-900">Event &amp; Fellowship Photo Library</h2>

            <form method="GET" action="{{ route('admin.media.index') }}" class="flex flex-wrap items-center gap-2.5">
                <select name="event_id" class="pyc-input w-auto py-2 text-xs bg-white">
                    <option value="">All Events &amp; Collections</option>
                    <option value="general" @selected($filters['event_id'] === 'general')>General Church Youth Gallery</option>
                    @foreach($events as $ev)
                        <option value="{{ $ev->id }}" @selected($filters['event_id'] === (string) $ev->id)>
                            {{ $ev->title }}
                        </option>
                    @endforeach
                </select>

                <select name="visibility" class="pyc-input w-auto py-2 text-xs bg-white">
                    <option value="">All Visibility</option>
                    <option value="featured" @selected($filters['visibility'] === 'featured')>Featured on Homepage</option>
                    <option value="public" @selected($filters['visibility'] === 'public')>Public</option>
                    <option value="private" @selected($filters['visibility'] === 'private')>Internal / Portal Only</option>
                </select>

                <button type="submit" class="btn-pyc-primary py-2 px-4 text-xs">Filter</button>
                @if($filters['event_id'] !== '' || $filters['visibility'] !== '')
                    <a href="{{ route('admin.media.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800">Reset</a>
                @endif
            </form>
        </div>

        @if($assets->isEmpty())
            <div class="py-12 text-center space-y-2">
                <p class="text-sm font-semibold text-slate-600">No gallery photos found for the selected filter.</p>
                <p class="text-xs text-slate-400">Upload event moments or church fellowship photos using the form above.</p>
            </div>
        @else
            <div class="flex flex-wrap items-center justify-between gap-3 py-2 border-y border-slate-100 mb-4">
                <div class="flex items-center gap-3 text-xs">
                    <label class="inline-flex items-center gap-2 font-bold text-slate-700 cursor-pointer">
                        <input type="checkbox" onchange="pycToggleAdminMediaAll(this.checked)" class="rounded border-slate-300 text-[#0F2D59]">
                        <span>Select All</span>
                    </label>
                    <span id="pycAdminMediaCount" class="text-slate-500">0 selected</span>
                </div>
                <form id="pycAdminBulkForm" method="POST" action="{{ route('admin.media.download-bulk') }}" data-no-loader>
                    @csrf
                    <div id="pycAdminBulkInputs"></div>
                    <button type="submit"
                            id="pycAdminBulkBtn"
                            disabled
                            class="btn-pyc-outline py-1.5 px-3.5 text-xs disabled:opacity-45 disabled:cursor-not-allowed">
                        <x-pyc-icon name="download" />
                        <span>Download Selected (ZIP)</span>
                    </button>
                </form>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                @foreach($assets as $asset)
                    <div class="rounded-2xl border border-slate-200/80 bg-white overflow-hidden shadow-2xs flex flex-col justify-between relative">
                        @if(! $asset->isExternalVideo())
                            <label class="absolute top-2.5 right-2.5 z-20 inline-flex items-center justify-center h-6 w-6 rounded-md bg-white/90 shadow cursor-pointer" title="Select for bulk download">
                                <input type="checkbox"
                                       value="{{ $asset->id }}"
                                       onchange="pycSyncAdminMediaSelection()"
                                       class="pyc-admin-media-cb rounded border-slate-300 text-[#0F2D59]">
                            </label>
                        @endif
                        <div>
                            <button type="button"
                                    onclick="pycOpenMediaLightbox(@js($asset->url()), @js($asset->embedUrl()), @js($asset->isVideo()), @js(($asset->title ?: ($asset->event?->title ?: 'CYC Gallery')) . ($asset->caption ? ' — ' . $asset->caption : '')))"
                                    class="relative block w-full aspect-[4/3] bg-slate-100 overflow-hidden group cursor-pointer">
                                @if($asset->isExternalVideo())
                                    @if($asset->thumbnailUrl())
                                        <img src="{{ $asset->thumbnailUrl() }}" alt="{{ $asset->title }}" class="h-full w-full object-cover group-hover:scale-105 transition duration-300">
                                    @else
                                        <div class="h-full w-full bg-gradient-to-br from-[#081F3F] to-[#1E549F] flex items-center justify-center text-xs font-bold text-sky-200">YouTube / Vimeo</div>
                                    @endif
                                    <span class="absolute inset-0 flex items-center justify-center bg-slate-950/25">
                                        <span class="h-10 w-10 rounded-full bg-[#F5C542] text-[#081F3F] flex items-center justify-center shadow-md">
                                            <svg class="h-5 w-5 ml-0.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                        </span>
                                    </span>
                                @elseif($asset->isVideo())
                                    <video src="{{ $asset->url() }}" muted playsinline preload="metadata" class="h-full w-full object-cover group-hover:scale-105 transition duration-300"></video>
                                    <span class="absolute inset-0 flex items-center justify-center bg-slate-950/25">
                                        <span class="h-10 w-10 rounded-full bg-white/90 text-[#0F2D59] flex items-center justify-center shadow-md">
                                            <svg class="h-5 w-5 ml-0.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                        </span>
                                    </span>
                                @else
                                    <img src="{{ $asset->url() }}"
                                         alt="{{ $asset->title ?? $asset->caption ?? 'CYC Gallery Photo' }}"
                                         class="h-full w-full object-cover group-hover:scale-105 transition duration-300">
                                @endif
                                <div class="absolute top-2.5 left-2.5 flex flex-wrap gap-1">
                                    @if($asset->isVideo())
                                        <span class="px-2 py-0.5 rounded-full bg-[#0F2D59] text-white text-[10px] font-extrabold shadow-xs">Video</span>
                                    @endif
                                    @if($asset->is_featured)
                                        <span class="px-2 py-0.5 rounded-full bg-[#F5C542] text-[#0B2545] text-[10px] font-extrabold shadow-xs">Featured</span>
                                    @endif
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold shadow-xs {{ $asset->is_public ? 'bg-emerald-600 text-white' : 'bg-slate-800/80 text-white' }}">
                                        {{ $asset->is_public ? 'Public' : 'Internal' }}
                                    </span>
                                </div>
                            </button>

                            <div class="p-3.5 space-y-1">
                                <p class="text-xs font-bold text-slate-900 truncate">
                                    {{ $asset->title ?: ($asset->event?->title ?: 'Church Youth Fellowship') }}
                                </p>
                                @if($asset->event)
                                    <a href="{{ route('events.show', $asset->event) }}" class="block text-[11px] font-semibold text-[#1E549F] hover:underline truncate">
                                        Event: {{ $asset->event->title }}
                                    </a>
                                @else
                                    <p class="text-[11px] text-slate-400">General Church Gallery</p>
                                @endif
                                @if($asset->caption)
                                    <p class="text-[11px] text-slate-600 line-clamp-2">{{ $asset->caption }}</p>
                                @endif
                            </div>
                        </div>

                        <div class="px-3.5 py-2.5 bg-slate-50/80 border-t border-slate-100 space-y-2 text-[11px]">
                            <div class="flex items-center justify-between text-slate-400">
                                <span>{{ $asset->formattedSize() }} &bull; {{ $asset->created_at?->format('d M Y') }}</span>
                                @if(! $asset->isExternalVideo())
                                    <a href="{{ route('admin.media.download', $asset) }}"
                                       data-no-loader
                                       class="inline-flex items-center gap-1 font-bold text-[#0F2D59] hover:underline">
                                        <x-pyc-icon name="download" class="h-3.5 w-3.5" />
                                        <span>Download</span>
                                    </a>
                                @endif
                            </div>

                            @if($canManageGallery)
                                <div class="flex items-center justify-between gap-2 pt-1 border-t border-slate-200/60">
                                    <details class="relative">
                                        <summary class="cursor-pointer font-bold text-[#1E549F] hover:underline">Edit Details</summary>
                                        <form method="POST" action="{{ route('admin.media.gallery.update', $asset) }}" class="mt-2 p-3 rounded-xl bg-white border border-slate-200 shadow-lg space-y-2 w-60 z-20">
                                            @csrf
                                            @method('PATCH')
                                            <input type="text" name="title" value="{{ $asset->title }}" placeholder="Title" class="pyc-input py-1.5 text-xs">
                                            <input type="text" name="caption" value="{{ $asset->caption }}" placeholder="Caption" class="pyc-input py-1.5 text-xs">
                                            <select name="event_id" class="pyc-input py-1.5 text-xs bg-white">
                                                <option value="">General Gallery</option>
                                                @foreach($events as $ev)
                                                    <option value="{{ $ev->id }}" @selected($asset->event_id === $ev->id)>{{ $ev->title }}</option>
                                                @endforeach
                                            </select>
                                            <label class="flex items-center gap-1.5 text-xs text-slate-700">
                                                <input type="checkbox" name="is_public" value="1" @checked($asset->is_public) class="rounded border-slate-300 text-[#0F2D59]">
                                                Public
                                            </label>
                                            <label class="flex items-center gap-1.5 text-xs text-slate-700">
                                                <input type="checkbox" name="is_featured" value="1" @checked($asset->is_featured) class="rounded border-slate-300 text-[#0F2D59]">
                                                Featured
                                            </label>
                                            <button type="submit" class="btn-pyc-primary w-full py-1.5 text-xs">Save</button>
                                        </form>
                                    </details>

                                    <form method="POST"
                                          action="{{ route('admin.media.gallery.destroy', $asset) }}"
                                          data-swal-confirm="Permanently delete this photo from the church gallery?"
                                          data-swal-title="Delete Gallery Photo"
                                          data-swal-confirm-text="Yes, Delete Photo"
                                          data-swal-variant="danger">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex items-center gap-1 font-bold text-rose-600 hover:underline cursor-pointer"><x-pyc-icon name="trash" class="h-3 w-3" /><span>Delete</span></button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="pt-2">
                {{ $assets->links() }}
            </div>
        @endif
    </div>

    <!-- Site, Hero & Branding Image Management Slots -->
    <div class="pyc-card p-6 sm:p-7 space-y-5">
        <div>
            <h2 class="text-lg font-extrabold text-slate-900">Site, Hero &amp; Branding Image Slots</h2>
            <p class="text-xs text-slate-500">
                Customize the official CYC logo crest, favicon, homepage hero banner, login backdrop, and default event cover image. Removing any custom image cleanly restores the built-in CYC vector artwork.
            </p>
        </div>

        @php
            $slotUrls = [
                'logo' => $branding['logo_url'] ?? null,
                'favicon' => $branding['favicon_url'] ?? null,
                'hero_image' => $branding['hero_image_url'] ?? null,
                'login_backdrop' => $branding['login_bg_url'] ?? null,
                'default_event_banner' => $branding['default_event_banner_url'] ?? null,
            ];
            $slotHints = [
                'logo' => 'Displayed in portal sidebar, public header, login card & receipts (PNG/WEBP with transparent background recommended).',
                'favicon' => 'Browser tab icon across public website & member/executive portals (square PNG/WEBP recommended).',
                'hero_image' => 'Featured Church Youth Council photo on the public homepage hero card (landscape 4:3 or 16:9 recommended).',
                'login_backdrop' => 'Atmospheric background image behind the Sign-In card on /login.',
                'default_event_banner' => 'Fallback cover image for CYC events that do not have an individual event flyer uploaded.',
            ];
        @endphp

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            @foreach($brandingSlots as $slotKey => $slotMeta)
                @php
                    $currentUrl = $slotUrls[$slotKey] ?? null;
                @endphp
                <div class="rounded-2xl border border-slate-200/80 bg-slate-50/60 p-4 flex flex-col justify-between space-y-4">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-sm font-extrabold text-slate-900">{{ $slotMeta['label'] }}</h3>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $currentUrl ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">
                                {{ $currentUrl ? 'Custom Uploaded' : 'Built-in Default' }}
                            </span>
                        </div>

                        <div class="h-32 rounded-xl border border-slate-200 bg-white flex items-center justify-center overflow-hidden p-2">
                            @if($currentUrl)
                                <img src="{{ $currentUrl }}" alt="{{ $slotMeta['label'] }}" class="max-h-full max-w-full object-contain rounded-lg">
                            @elseif($slotKey === 'logo' || $slotKey === 'favicon')
                                <x-pyc-logo variant="inline-light" size="sm" />
                            @else
                                <x-pyc-event-banner class="h-full w-full" />
                            @endif
                        </div>

                        <p class="text-[11px] text-slate-500 leading-relaxed">{{ $slotHints[$slotKey] ?? '' }}</p>
                    </div>

                    @if($canManageBranding)
                        <div class="space-y-2 pt-2 border-t border-slate-200/70">
                            @if($slotKey === 'hero_image')
                                @php
                                    $heroSlideUrls = $branding['hero_slide_urls'] ?? [];
                                @endphp
                                @if(count($heroSlideUrls) > 0)
                                    <div class="space-y-1.5">
                                        <p class="text-[11px] font-bold text-slate-600">Active Banner Slides ({{ count($heroSlideUrls) }})</p>
                                        <div class="grid grid-cols-3 gap-2">
                                            @foreach($heroSlideUrls as $slideIdx => $slideUrl)
                                                <div class="relative group rounded-lg overflow-hidden border border-slate-200 bg-white h-14">
                                                    <img src="{{ $slideUrl }}" alt="Hero slide {{ $slideIdx + 1 }}" class="h-full w-full object-cover">
                                                    <form method="POST"
                                                          action="{{ route('admin.media.branding.hero-slide.destroy', $slideIdx) }}"
                                                          data-swal-confirm="Remove banner slide #{{ $slideIdx + 1 }}?"
                                                          data-swal-title="Remove Banner Slide"
                                                          data-swal-confirm-text="Yes, Remove"
                                                          data-swal-variant="danger"
                                                          class="absolute top-1 right-1">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit"
                                                                title="Remove slide"
                                                                aria-label="Remove slide"
                                                                class="h-5 w-5 rounded-full bg-rose-600 text-white text-[10px] font-extrabold flex items-center justify-center shadow hover:bg-rose-700 cursor-pointer">
                                                            &times;
                                                        </button>
                                                    </form>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                <form method="POST" action="{{ route('admin.media.branding.update', $slotKey) }}" enctype="multipart/form-data" class="space-y-2">
                                    @csrf
                                    <x-pyc-dropzone name="images[]"
                                                    :multiple="true"
                                                    :required="true"
                                                    label="Click or drag & drop banner photos"
                                                    hint="Select 1 or multiple JPG, PNG, or WEBP slides"
                                                    :compact="true" />
                                    <button type="submit" class="btn-pyc-primary w-full py-2 text-xs">
                                        Add Banner Slide(s)
                                    </button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('admin.media.branding.update', $slotKey) }}" enctype="multipart/form-data" class="space-y-2">
                                    @csrf
                                    <x-pyc-dropzone name="image"
                                                    :required="true"
                                                    label="Click or drag & drop image"
                                                    hint="JPG, PNG, or WEBP"
                                                    :compact="true" />
                                    <button type="submit" class="btn-pyc-primary w-full py-2 text-xs">
                                        {{ $currentUrl ? 'Replace Image' : 'Upload Image' }}
                                    </button>
                                </form>
                            @endif

                            @if($currentUrl)
                                <form method="POST"
                                      action="{{ route('admin.media.branding.destroy', $slotKey) }}"
                                      data-swal-confirm="Reset this branding image slot to the default CYC graphic?"
                                      data-swal-title="Reset Branding Image"
                                      data-swal-confirm-text="Yes, Reset to Default"
                                      data-swal-variant="warning">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl border border-rose-200 bg-white py-1.5 text-xs font-bold text-rose-600 hover:bg-rose-50 cursor-pointer">
                                        <x-pyc-icon name="refresh" />
                                        <span>Reset to Default</span>
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <!-- Lightbox Preview Modal (Images, Videos & External Embeds) -->
    <script>
        function pycSyncAdminMediaSelection() {
            const selected = Array.from(document.querySelectorAll('.pyc-admin-media-cb'))
                .filter(cb => cb.checked)
                .map(cb => cb.value);
            const countEl = document.getElementById('pycAdminMediaCount');
            const btn = document.getElementById('pycAdminBulkBtn');
            const inputs = document.getElementById('pycAdminBulkInputs');
            if (countEl) countEl.textContent = `${selected.length} selected`;
            if (btn) btn.disabled = selected.length === 0;
            if (inputs) {
                inputs.innerHTML = selected.map(id => `<input type="hidden" name="asset_ids[]" value="${id}">`).join('');
            }
        }
        function pycToggleAdminMediaAll(checked) {
            document.querySelectorAll('.pyc-admin-media-cb').forEach(cb => { cb.checked = checked; });
            pycSyncAdminMediaSelection();
        }
    </script>
    <div id="pycLightboxModal"
         onclick="if (event.target === this) { this.classList.add('hidden'); const v = document.getElementById('pycLightboxVideo'); if (v) v.pause(); const f = document.getElementById('pycLightboxFrame'); if (f) f.src = ''; }"
         class="hidden fixed inset-0 z-50 bg-slate-950/85 backdrop-blur-xs p-4 flex items-center justify-center">
        <div class="max-w-4xl w-full bg-white rounded-3xl overflow-hidden shadow-2xl">
            <div class="bg-slate-950 flex items-center justify-center max-h-[75vh]">
                <img id="pycLightboxImg" src="" alt="" class="max-h-[75vh] w-auto object-contain hidden">
                <video id="pycLightboxVideo" src="" controls class="max-h-[75vh] w-full hidden"></video>
                <iframe id="pycLightboxFrame" src="" class="w-full aspect-video hidden" allowfullscreen allow="autoplay; encrypted-media"></iframe>
            </div>
            <div class="px-5 py-3.5 flex items-center justify-between gap-4">
                <p id="pycLightboxCaption" class="text-xs font-semibold text-slate-700 truncate"></p>
                <button type="button" onclick="document.getElementById('pycLightboxModal').classList.add('hidden'); const v = document.getElementById('pycLightboxVideo'); if (v) v.pause(); const f = document.getElementById('pycLightboxFrame'); if (f) f.src = '';" class="btn-pyc-primary py-1.5 px-4 text-xs">Close</button>
            </div>
        </div>
    </div>
    <script>
        function pycOpenMediaLightbox(url, embedUrl, isVideo, caption) {
            const modal = document.getElementById('pycLightboxModal');
            const img = document.getElementById('pycLightboxImg');
            const vid = document.getElementById('pycLightboxVideo');
            const frame = document.getElementById('pycLightboxFrame');
            document.getElementById('pycLightboxCaption').textContent = caption;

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
            modal.classList.remove('hidden');
        }
    </script>
@endcomponent
