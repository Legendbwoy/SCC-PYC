@php
    $featuredEvent = $events->first();
@endphp

@component('layouts.app', [
    'title' => 'Events Management',
    'heading' => 'Events Management',
    'subheading' => 'Plan and manage CYC events, flyers, photo galleries, optional contributions, and attendance.',
])
    @slot('headerActions')
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('events.scanner') }}" class="btn-pyc-outline py-2 px-4 text-xs">
                QR Check-In Scanner
            </a>
            @if(auth()->user()->canAccessMediaLibrary())
                <a href="{{ route('admin.media.index') }}" class="btn-pyc-outline py-2 px-4 text-xs">
                    Event Gallery &amp; Media
                </a>
            @endif
            @can('notifications.send')
                <button type="button"
                        onclick="document.getElementById('pycCreateEventDrawer').classList.remove('hidden');"
                        class="btn-pyc-primary text-xs">
                    <span>+ Create Event</span>
                </button>
            @endcan
        </div>
    @endslot

    @can('notifications.send')
        <!-- Slide-Over Drawer: Create New Church Youth Event -->
        <div id="pycCreateEventDrawer"
             onclick="if (event.target === this) this.classList.add('hidden');"
             class="{{ $errors->any() ? '' : 'hidden' }} fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs flex justify-end">
            <div class="w-full max-w-lg bg-white h-full shadow-2xl flex flex-col">
                <div class="bg-[#0B2545] text-white px-6 py-4 flex items-center justify-between border-b-2 border-[#F5C542]">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#F5C542]">Events Calendar</p>
                        <h2 class="text-base font-extrabold">Create New Church Youth Event</h2>
                    </div>
                    <button type="button"
                            onclick="document.getElementById('pycCreateEventDrawer').classList.add('hidden');"
                            class="rounded-lg p-1.5 text-sky-200 hover:bg-white/10 hover:text-white cursor-pointer" aria-label="Close drawer">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('events.store') }}" enctype="multipart/form-data" class="flex-1 overflow-y-auto p-6 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Event Title *</label>
                        <input type="text" name="title" required placeholder="Youth Retreat 2026" class="pyc-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Calendar Category</label>
                        <select name="event_type" class="pyc-input">
                            <option value="activity">Youth Activity</option>
                            <option value="celebration">Church Celebration / Feast</option>
                            <option value="liturgy">Special Liturgy / Retreat</option>
                            <option value="sacrament">Sacramental Celebration</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Venue *</label>
                        <input type="text" name="venue" required placeholder="St. Cecilia Church Hall" class="pyc-input">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Start Date &amp; Time *</label>
                            <input type="datetime-local" name="starts_at" required class="pyc-input">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Capacity (Optional)</label>
                            <input type="number" name="capacity" min="1" placeholder="Unlimited" class="pyc-input">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Optional Event Contribution (GHS)</label>
                        <input type="text" name="contribution_ghs" placeholder="0.00 (Free) or e.g. 25.00" class="pyc-input font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Description</label>
                        <textarea name="description" rows="3" class="pyc-input"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Event Cover Flyer (Optional)</label>
                        <x-pyc-dropzone name="banner_image"
                                        label="Click or drag & drop event flyer"
                                        hint="JPG, PNG, or WEBP"
                                        :compact="true" />
                    </div>
                    <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                        <button type="button" onclick="document.getElementById('pycCreateEventDrawer').classList.add('hidden');" class="btn-pyc-outline py-2 px-4 text-xs">Cancel</button>
                        <button type="submit" class="btn-pyc-primary px-6 py-2 text-xs">Create &amp; Publish Event</button>
                    </div>
                </form>
            </div>
        </div>
    @endcan

    <!-- Spotlight Row: Featured Event + Upcoming Events Sidebar -->
    @if($featuredEvent)
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 pyc-card p-6 flex flex-col sm:flex-row gap-6 items-start sm:items-center">
                <x-pyc-event-banner :src="$featuredEvent->bannerUrl()" :alt="$featuredEvent->title" class="h-44 w-full sm:w-40" />
                <div class="flex-1 min-w-0 space-y-2.5">
                    <p class="font-mono text-xs font-bold text-[#1E549F]">{{ $featuredEvent->reference }}</p>
                    <h2 class="text-xl font-extrabold text-slate-900">{{ $featuredEvent->title }}</h2>
                    <div class="space-y-1 text-xs text-slate-600">
                        <p class="font-semibold text-slate-800">{{ $featuredEvent->starts_at->timezone('Africa/Accra')->format('D, M j, Y • g:i A') }}</p>
                        <p>{{ $featuredEvent->venue }}</p>
                    </div>
                    <div class="pt-1 flex flex-wrap items-center gap-2">
                        <span class="inline-block px-3.5 py-1 rounded-full text-xs font-bold {{ $featuredEvent->status === 'cancelled' ? 'bg-rose-100 text-rose-700' : 'bg-[#22C55E] text-white' }}">
                            {{ $featuredEvent->status === 'cancelled' ? 'Cancelled' : 'Open for Registration' }}
                        </span>
                        @if($featuredEvent->gallery_photos_count > 0)
                            <span class="inline-block px-2.5 py-1 rounded-full bg-sky-50 text-[#0F2D59] text-xs font-bold">
                                {{ $featuredEvent->gallery_photos_count }} Photo(s)
                            </span>
                        @endif
                    </div>
                    <div class="pt-2 flex flex-wrap gap-2.5">
                        <a href="{{ route('events.show', $featuredEvent) }}" class="btn-pyc-outline py-2 px-4 text-xs">
                            <x-pyc-icon name="eye" class="h-3.5 w-3.5" />
                            <span>View Details, Flyer &amp; Gallery</span>
                        </a>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-5 pyc-card p-6 space-y-4">
                <h3 class="text-base font-extrabold text-slate-900">Upcoming Events</h3>
                <div class="divide-y divide-slate-100">
                    @foreach($events->take(4) as $sideEv)
                        <a href="{{ route('events.show', $sideEv) }}" class="py-3 flex items-center justify-between gap-3 hover:bg-slate-50/80 rounded-xl px-2 -mx-2 transition">
                            <div class="flex items-center gap-3 min-w-0">
                                <x-pyc-event-banner :src="$sideEv->bannerUrl()" :alt="$sideEv->title" class="h-10 w-10 rounded-lg" />
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-slate-900 truncate">{{ $sideEv->title }}</p>
                                    <p class="text-xs text-slate-500 truncate">{{ $sideEv->venue }}</p>
                                </div>
                            </div>
                            <span class="text-xs font-bold text-[#1E549F] shrink-0">
                                {{ $sideEv->starts_at->timezone('Africa/Accra')->format('M j') }}
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <!-- Full Events Register Table -->
    <div class="pyc-card overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100">
            <h2 class="text-base font-extrabold text-slate-900">CYC Events Register</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200/80 text-sm">
                <thead class="bg-slate-50/80 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3 text-left font-semibold">Reference / Title</th>
                        <th class="px-5 py-3 text-left font-semibold">Date &amp; Venue</th>
                        <th class="px-5 py-3 text-left font-semibold">Contribution</th>
                        <th class="px-5 py-3 text-center font-semibold">Reg / Attended</th>
                        <th class="px-5 py-3 text-center font-semibold">Gallery</th>
                        <th class="px-5 py-3 text-right font-semibold">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($events as $ev)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3.5 text-xs">
                                <div class="flex items-center gap-3">
                                    <x-pyc-event-banner :src="$ev->bannerUrl()" :alt="$ev->title" class="h-10 w-10 rounded-lg" />
                                    <div>
                                        <p class="font-mono font-bold text-[#1E549F]">{{ $ev->reference }}</p>
                                        <p class="font-bold text-slate-900">{{ $ev->title }}</p>
                                        @php $evLifecycle = $ev->lifecycleStatus(); @endphp
                                        <div class="mt-0.5 flex flex-wrap items-center gap-1">
                                            <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold capitalize {{ $ev->status === 'published' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-700' }}">{{ $ev->status }}</span>
                                            <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $evLifecycle['badge_class'] }}">{{ $evLifecycle['label'] }}</span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-700">
                                <p class="font-semibold">{{ $ev->starts_at->timezone('Africa/Accra')->format('d M Y, H:i') }}</p>
                                <p class="text-slate-500">{{ $ev->venue }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-xs font-mono font-semibold">
                                {{ $ev->contributionCampaign ? $ev->contributionCampaign->amountMoney()->format() : 'Free' }}
                            </td>
                            <td class="px-5 py-3.5 text-center font-mono text-xs font-bold">
                                {{ $ev->registered_count }} / {{ $ev->attended_count }}
                            </td>
                            <td class="px-5 py-3.5 text-center text-xs">
                                <span class="px-2 py-0.5 rounded-full bg-sky-50 text-[#0F2D59] font-bold">
                                    {{ $ev->gallery_photos_count }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right text-xs">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <a href="{{ route('events.show', $ev) }}"
                                       title="Manage / Edit Event"
                                       aria-label="Manage / Edit Event"
                                       class="inline-flex items-center justify-center h-8 w-8 rounded-lg bg-sky-50 border border-sky-200 text-[#0F2D59] hover:bg-sky-100 transition">
                                        <x-pyc-icon name="edit" class="h-4 w-4" />
                                    </a>
                                    @can('notifications.send')
                                        <form method="POST"
                                              action="{{ route('events.destroy', $ev) }}"
                                              data-swal-title="Delete Event?"
                                              data-swal-confirm="This will permanently delete '{{ $ev->title }}'. Events with paid registrations cannot be deleted."
                                              data-swal-variant="danger"
                                              data-swal-confirm-text="Yes, Delete">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    title="Delete Event"
                                                    aria-label="Delete Event"
                                                    class="inline-flex items-center justify-center h-8 w-8 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 hover:bg-rose-100 transition cursor-pointer">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-slate-400">No events created yet. Click <strong>+ Create Event</strong> above to publish one.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endcomponent
