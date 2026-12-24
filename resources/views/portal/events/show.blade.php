@php
    $canManageEventFlyer = auth()->user()->canAccessEventsAdmin() || auth()->user()->can('settings.manage');
    $canManageEventGallery = auth()->user()->canAccessMediaLibrary();
@endphp

@component('layouts.app', [
    'title' => $event->title,
    'heading' => $event->title . " ({$event->reference})",
    'subheading' => $event->starts_at->timezone('Africa/Accra')->format('D, d M Y • H:i') . ' at ' . $event->venue,
])
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            @if(auth()->user()->canAccessEventsAdmin() && auth()->user()->can('notifications.send'))
                <details class="pyc-card p-6 group">
                    <summary class="cursor-pointer flex items-center justify-between text-base font-extrabold text-slate-900 list-none">
                        <span class="inline-flex items-center gap-2">
                            <x-pyc-icon name="edit" class="h-4 w-4 text-[#1E549F]" />
                            <span>Edit Event Details</span>
                        </span>
                        <span class="text-xs font-bold text-[#1E549F] group-open:hidden">Click to Edit &darr;</span>
                        <span class="text-xs font-bold text-slate-400 hidden group-open:inline">Hide &uarr;</span>
                    </summary>
                    <form method="POST" action="{{ route('events.update', $event) }}" enctype="multipart/form-data" class="mt-4 pt-4 border-t border-slate-100 space-y-4 text-xs">
                        @csrf
                        @method('PUT')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Event Title *</label>
                                <input type="text" name="title" value="{{ old('title', $event->title) }}" required class="pyc-input py-2 text-sm">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Calendar Category</label>
                                <select name="event_type" class="pyc-input py-2 text-sm bg-white">
                                    @foreach(['activity' => 'Church Youth Activity', 'celebration' => 'Feast / Celebration', 'liturgy' => 'Liturgical Service / Retreat', 'sacrament' => 'Sacramental Event'] as $tVal => $tLbl)
                                        <option value="{{ $tVal }}" @selected(old('event_type', $event->event_type ?? 'activity') === $tVal)>{{ $tLbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Venue *</label>
                                <input type="text" name="venue" value="{{ old('venue', $event->venue) }}" required class="pyc-input py-2 text-sm">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Starts At *</label>
                                <input type="datetime-local" name="starts_at" value="{{ old('starts_at', $event->starts_at->timezone('Africa/Accra')->format('Y-m-d\TH:i')) }}" required class="pyc-input py-2 text-sm">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Ends At (optional)</label>
                                <input type="datetime-local" name="ends_at" value="{{ old('ends_at', $event->ends_at?->timezone('Africa/Accra')->format('Y-m-d\TH:i')) }}" class="pyc-input py-2 text-sm">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Capacity (optional)</label>
                                <input type="number" name="capacity" min="1" value="{{ old('capacity', $event->capacity) }}" placeholder="Unlimited" class="pyc-input py-2 text-sm">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Status</label>
                                <select name="status" class="pyc-input py-2 text-sm bg-white">
                                    <option value="published" @selected(old('status', $event->status) === 'published')>Published</option>
                                    <option value="draft" @selected(old('status', $event->status) === 'draft')>Draft</option>
                                </select>
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Replace Flyer (optional)</label>
                                <input type="file" name="banner_image" accept="image/jpeg,image/png,image/webp" class="pyc-input py-1.5 text-xs bg-white">
                            </div>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Description</label>
                            <textarea name="description" rows="3" class="pyc-input py-2 text-sm">{{ old('description', $event->description) }}</textarea>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                            <button type="submit" class="btn-pyc-primary py-2 px-5 text-xs">
                                Save Event Changes
                            </button>
                        </div>
                    </form>
                    <form method="POST"
                          action="{{ route('events.destroy', $event) }}"
                          data-swal-title="Delete Event?"
                          data-swal-confirm="Delete this event permanently? Events with paid registrations cannot be deleted."
                          data-swal-variant="danger"
                          data-swal-confirm-text="Yes, Delete"
                          class="mt-4 pt-3 border-t border-slate-100 flex justify-end">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                title="Delete Event"
                                aria-label="Delete Event"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-rose-50 border border-rose-200 text-xs font-bold text-rose-700 hover:bg-rose-100 cursor-pointer">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
                            <span>Delete Event</span>
                        </button>
                    </form>
                </details>
            @endif

            <!-- Registrations & Attendance -->
            <div class="pyc-card overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-extrabold text-slate-900">Registrations &amp; Attendance ({{ $event->registrations->count() }})</h2>
                    <div class="flex items-center gap-3">
                        <a href="{{ route('events.attendance.export', $event) }}" class="btn-pyc-outline py-1.5 px-3 text-xs">
                            <x-pyc-icon name="download" class="h-3.5 w-3.5" />
                            <span>Export Attendance CSV</span>
                        </a>
                        <a href="{{ route('events.index') }}" class="text-xs font-bold text-[#1E549F] hover:underline">&larr; All Events</a>
                    </div>
                </div>
                @can('members.update')
                    <div class="px-6 py-3.5 bg-slate-50/90 border-b border-slate-100 space-y-2.5">
                        <form method="POST" action="{{ route('events.check-in', $event) }}" class="flex flex-wrap items-center gap-2.5">
                            @csrf
                            <input type="text" id="pycCheckInCode" name="code" required
                                   placeholder="Scan QR Pass or enter PASS-... / Member #"
                                   class="pyc-input py-2 text-xs flex-1 min-w-[220px] font-mono bg-white">
                            <button type="submit" class="btn-pyc-primary py-2 px-4 text-xs">Check In</button>
                            <button type="button" onclick="pycToggleQrScanner()" class="btn-pyc-outline py-2 px-3 text-xs">
                                Scan Camera QR
                            </button>
                        </form>
                        <div id="pycQrScannerWrap" class="hidden rounded-xl border border-slate-200 bg-slate-950 p-3 space-y-2">
                            <video id="pycQrVideo" autoplay playsinline class="w-full max-h-56 rounded-lg object-cover"></video>
                            <div class="flex items-center justify-between text-[11px] text-sky-100">
                                <span id="pycQrScanStatus">Point camera at member’s QR Pass...</span>
                                <button type="button" onclick="pycStopQrScanner()" class="font-bold text-rose-300 hover:underline cursor-pointer">Close Camera</button>
                            </div>
                        </div>
                    </div>
                    <script>
                        (function () {
                            let stream = null;
                            let scanning = false;

                            window.pycStopQrScanner = function () {
                                scanning = false;
                                if (stream) {
                                    stream.getTracks().forEach(t => t.stop());
                                    stream = null;
                                }
                                document.getElementById('pycQrScannerWrap').classList.add('hidden');
                            };

                            window.pycToggleQrScanner = async function () {
                                const wrap = document.getElementById('pycQrScannerWrap');
                                if (!wrap.classList.contains('hidden')) {
                                    pycStopQrScanner();
                                    return;
                                }
                                if (!navigator.mediaDevices?.getUserMedia || (!('BarcodeDetector' in window) && typeof window.jsQR !== 'function')) {
                                    window.Swal?.fire({
                                        icon: 'warning',
                                        title: 'Camera QR Unsupported',
                                        text: 'Camera access is unavailable in this browser. You can still type or USB-scan the Pass Code above.',
                                    });
                                    return;
                                }
                                try {
                                    stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
                                    const video = document.getElementById('pycQrVideo');
                                    video.srcObject = stream;
                                    wrap.classList.remove('hidden');
                                    scanning = true;

                                    const useNative = 'BarcodeDetector' in window;
                                    const detector = useNative ? new BarcodeDetector({ formats: ['qr_code'] }) : null;
                                    const canvas = !useNative ? document.createElement('canvas') : null;
                                    const ctx = canvas ? canvas.getContext('2d', { willReadFrequently: true }) : null;

                                    const tick = async () => {
                                        if (!scanning) return;
                                        try {
                                            let rawVal = '';
                                            if (detector) {
                                                const codes = await detector.detect(video);
                                                if (codes.length > 0 && codes[0].rawValue) {
                                                    rawVal = codes[0].rawValue.trim();
                                                }
                                            } else if (canvas && ctx && video.readyState === video.HAVE_ENOUGH_DATA) {
                                                canvas.width = video.videoWidth;
                                                canvas.height = video.videoHeight;
                                                ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                                                const imgData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                                                const decoded = window.jsQR(imgData.data, imgData.width, imgData.height, { inversionAttempts: 'dontInvert' });
                                                if (decoded && decoded.data) {
                                                    rawVal = decoded.data.trim();
                                                }
                                            }

                                            if (rawVal) {
                                                document.getElementById('pycCheckInCode').value = rawVal;
                                                pycStopQrScanner();
                                                document.getElementById('pycCheckInCode').form.submit();
                                                return;
                                            }
                                        } catch (_) {}
                                        requestAnimationFrame(tick);
                                    };
                                    requestAnimationFrame(tick);
                                } catch (_) {
                                    window.Swal?.fire({
                                        icon: 'error',
                                        title: 'Camera Access Blocked',
                                        text: 'Unable to access camera. Please allow camera permission or enter the Pass Code manually.',
                                    });
                                }
                            };
                        })();
                    </script>
                @endcan
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200/80 text-xs">
                        <thead class="bg-slate-50/80 uppercase text-slate-500">
                            <tr>
                                <th class="px-5 py-3 text-left font-semibold">Member</th>
                                <th class="px-5 py-3 text-left font-semibold">Status</th>
                                <th class="px-5 py-3 text-left font-semibold">Contribution Obligation</th>
                                <th class="px-5 py-3 text-right font-semibold">Mark Attendance</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($event->registrations as $reg)
                                <tr class="hover:bg-slate-50/60">
                                    <td class="px-5 py-3">
                                        <p class="font-bold text-slate-900">{{ $reg->member?->fullName() }}</p>
                                        <p class="font-mono text-[#1E549F]">{{ $reg->member?->member_number }}</p>
                                    </td>
                                    <td class="px-5 py-3">
                                        <span class="px-2.5 py-0.5 rounded-full font-bold capitalize {{ $reg->status === 'attended' ? 'bg-emerald-50 text-emerald-700' : 'bg-sky-50 text-[#0F2D59]' }}">
                                            {{ $reg->status }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3 font-mono">
                                        @if($reg->obligation)
                                            {{ $reg->obligation->status }} ({{ $reg->obligation->allocatedMoney()->format() }} / {{ $reg->obligation->dueMoney()->format() }})
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-right">
                                        @if($reg->status !== 'cancelled' && auth()->user()->can('members.update'))
                                            <form method="POST" action="{{ route('events.attendance', $reg) }}" class="inline-flex gap-1.5">
                                                @csrf
                                                <button type="submit" name="attended" value="1" class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-1 font-bold text-white hover:bg-emerald-700 cursor-pointer"><x-pyc-icon name="check" class="h-3 w-3" /><span>Present</span></button>
                                                <button type="submit" name="attended" value="0" class="inline-flex items-center gap-1 rounded-lg bg-slate-200 px-3 py-1 font-bold text-slate-700 hover:bg-slate-300 cursor-pointer"><x-pyc-icon name="x" class="h-3 w-3" /><span>Absent</span></button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-10 text-center text-slate-400">No registrations yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Event Photo Gallery Section -->
            <div class="pyc-card p-6 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">Event Photo Gallery ({{ $event->galleryPhotos->count() }})</h2>
                        <p class="text-xs text-slate-500">Photos uploaded here appear in this event's album and (when marked public) in the Member Portal &amp; Homepage gallery.</p>
                    </div>
                    @if($canManageEventGallery)
                        <a href="{{ route('admin.media.index', ['event_id' => $event->id]) }}" class="text-xs font-bold text-[#1E549F] hover:underline">
                            Open in Media Library &rarr;
                        </a>
                    @endif
                </div>

                @if($canManageEventGallery)
                    <form method="POST" action="{{ route('admin.media.gallery.store') }}" enctype="multipart/form-data" class="p-4 rounded-2xl bg-slate-50/80 border border-slate-100 grid grid-cols-1 sm:grid-cols-3 gap-3">
                        @csrf
                        <input type="hidden" name="event_id" value="{{ $event->id }}">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Select Event Photo(s) *</label>
                            <x-pyc-dropzone name="images[]"
                                            :multiple="true"
                                            :required="true"
                                            accept=".jpg,.jpeg,.png,.webp,.mp4,.webm,.mov,image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime"
                                            label="Click or drag & drop event photos/videos"
                                            hint="JPG, PNG, WEBP, MP4, WEBM"
                                            :compact="true" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Caption (Optional)</label>
                            <input type="text" name="caption" placeholder="e.g. Opening prayer & worship" class="pyc-input py-1.5 text-xs bg-white">
                        </div>
                        <div class="flex items-end justify-between gap-2">
                            <div class="space-y-1">
                                <label class="flex items-center gap-1.5 text-[11px] font-semibold text-slate-700">
                                    <input type="checkbox" name="is_public" value="1" checked class="rounded border-slate-300 text-[#0F2D59]">
                                    Public
                                </label>
                                <label class="flex items-center gap-1.5 text-[11px] font-semibold text-slate-700">
                                    <input type="checkbox" name="is_featured" value="1" class="rounded border-slate-300 text-[#0F2D59]">
                                    Feature
                                </label>
                            </div>
                            <button type="submit" class="btn-pyc-primary py-2 px-4 text-xs">Upload</button>
                        </div>
                    </form>
                @endif

                @if($event->galleryPhotos->isEmpty())
                    <p class="py-6 text-center text-xs text-slate-400">No photos uploaded to this event gallery yet.</p>
                @else
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                        @foreach($event->galleryPhotos as $photo)
                            <div class="rounded-2xl border border-slate-200/80 overflow-hidden bg-white shadow-2xs">
                                <a href="{{ $photo->url() }}" target="_blank" rel="noopener" class="block aspect-[4/3] bg-slate-100 overflow-hidden">
                                    <img src="{{ $photo->url() }}" alt="{{ $photo->caption ?? $event->title }}" class="h-full w-full object-cover hover:scale-105 transition">
                                </a>
                                <div class="p-2.5 flex items-center justify-between gap-2 text-[11px]">
                                    <span class="text-slate-600 truncate">{{ $photo->caption ?: ($photo->title ?: 'Event Photo') }}</span>
                                    @if($canManageEventGallery)
                                        <form method="POST"
                                              action="{{ route('admin.media.gallery.destroy', $photo) }}"
                                              data-swal-confirm="Permanently delete this event photo from the gallery?"
                                              data-swal-title="Delete Event Photo"
                                              data-swal-confirm-text="Yes, Delete Photo"
                                              data-swal-variant="danger">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="font-bold text-rose-600 hover:underline cursor-pointer">Delete</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="space-y-4">
            <!-- Event Cover Flyer Card -->
            <div class="pyc-card p-5 space-y-3.5">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-extrabold text-slate-900">Event Cover Flyer</h3>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold capitalize {{ $event->status === 'cancelled' ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700' }}">{{ $event->status }}</span>
                </div>

                <x-pyc-event-banner :src="$event->bannerUrl()" :alt="$event->title" class="h-44 w-full" />

                <p class="text-xs text-slate-500">
                    {{ $event->contributionCampaign ? 'Contribution: ' . $event->contributionCampaign->amountMoney()->format() : 'Free Church Event' }}
                </p>

                @if($canManageEventFlyer)
                    <form method="POST" action="{{ route('events.banner.update', $event) }}" enctype="multipart/form-data" class="space-y-2 pt-2 border-t border-slate-100">
                        @csrf
                        <label class="block text-[11px] font-semibold text-slate-700">Upload / Replace Event Flyer</label>
                        <x-pyc-dropzone name="banner_image"
                                        :required="true"
                                        label="Click or drag & drop flyer"
                                        hint="JPG, PNG, or WEBP"
                                        :compact="true" />
                        <button type="submit" class="btn-pyc-primary w-full py-2 text-xs">
                            Save Cover Flyer
                        </button>
                    </form>

                    @if($event->banner_image_path)
                        <form method="POST"
                              action="{{ route('events.banner.destroy', $event) }}"
                              data-swal-confirm="Remove the flyer image for {{ $event->title }}?"
                              data-swal-title="Remove Event Flyer"
                              data-swal-confirm-text="Yes, Remove Flyer"
                              data-swal-variant="danger">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full rounded-xl border border-rose-200 py-1.5 text-xs font-bold text-rose-600 hover:bg-rose-50 cursor-pointer">
                                Remove Custom Flyer
                            </button>
                        </form>
                    @endif
                @endif
            </div>

            @if($event->status !== 'cancelled')
                @can('notifications.send')
                    <div class="pyc-card p-5 space-y-3">
                        <h3 class="text-sm font-extrabold text-slate-900">Event Communications</h3>
                        <form method="POST"
                              action="{{ route('events.announce', $event) }}"
                              class="space-y-2.5"
                              data-swal-confirm="Broadcast an announcement for {{ $event->title }} to active members?"
                              data-swal-title="Broadcast Event Announcement"
                              data-swal-confirm-text="Yes, Broadcast"
                              data-swal-variant="primary">
                            @csrf
                            <label class="flex items-center gap-2 text-xs text-slate-700 font-semibold cursor-pointer select-none">
                                <input type="checkbox" name="send_sms" value="1" class="rounded border-slate-300 text-[#0F2D59]">
                                <span>Also send SMS <span class="text-[10px] font-normal text-slate-500">(In-App &amp; Email always sent)</span></span>
                            </label>
                            <button type="submit" class="btn-pyc-primary w-full text-xs">
                                <x-pyc-icon name="megaphone" />
                                <span>Broadcast Event Announcement</span>
                            </button>
                        </form>
                        <form method="POST"
                              action="{{ route('events.remind', $event) }}"
                              data-swal-confirm="Send event reminder to all registered members for {{ $event->title }}?"
                              data-swal-title="Send Event Reminder"
                              data-swal-confirm-text="Yes, Send Reminder"
                              data-swal-variant="primary">
                            @csrf
                            <button type="submit" class="btn-pyc-outline w-full text-xs">
                                <x-pyc-icon name="bell" />
                                <span>Send Reminder to Registered Members</span>
                            </button>
                        </form>
                    </div>

                    <div class="pyc-card p-5 space-y-2.5">
                        <h3 class="text-sm font-extrabold text-rose-800">Cancel Event</h3>
                        <form method="POST"
                              action="{{ route('events.cancel', $event) }}"
                              class="space-y-2.5"
                              data-swal-reject="true"
                              data-swal-title="Cancel Event"
                              data-swal-text="Provide a reason for cancelling {{ $event->title }}. Registered members will be notified."
                              data-swal-confirm-text="Yes, Cancel Event">
                            @csrf
                            <input type="text" name="reason" placeholder="Cancellation reason..." class="pyc-input text-xs py-2">
                            <button type="submit" class="w-full rounded-xl border border-rose-300 bg-rose-50 px-4 py-2 text-xs font-bold text-rose-700 hover:bg-rose-100 cursor-pointer">
                                Cancel Event &amp; Notify
                            </button>
                        </form>
                    </div>
                @endcan
            @endif
        </div>
    </div>
@endcomponent
