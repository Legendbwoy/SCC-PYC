@component('layouts.app', [
    'title' => 'Organization & Branding',
    'heading' => 'Organization & Configurable Branding Settings',
    'subheading' => 'Manage non-secret identity and church branding settings (Spec Section 18.1 & 18.3).',
])
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 pyc-card p-6">
            <h2 class="text-base font-extrabold text-slate-900 mb-4">Church &amp; Youth Council Identity</h2>

            <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700">Official Organization Name</label>
                        <input type="text" name="organization_name" value="{{ old('organization_name', $branding['organization_name']) }}" required
                               class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Short Name / Acronym</label>
                        <input type="text" name="short_name" value="{{ old('short_name', $branding['short_name']) }}" required
                               class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Church Name</label>
                        <input type="text" name="parish_name" value="{{ old('parish_name', $branding['parish_name']) }}" required
                               class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700">Motto / Tagline</label>
                        <input type="text" name="tagline" value="{{ old('tagline', $branding['tagline']) }}"
                               class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Official Contact Email</label>
                        <input type="email" name="contact_email" value="{{ old('contact_email', $branding['contact_email']) }}"
                               class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                    </div>

                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <label class="block text-xs font-semibold text-slate-700">Official Contact Phone Numbers</label>
                            <button type="button" onclick="pycAddContactPhone()"
                                    class="inline-flex items-center gap-1 text-[11px] font-bold text-[#1E549F] hover:underline cursor-pointer">
                                <x-pyc-icon name="plus" class="h-3 w-3" />
                                <span>Add Number</span>
                            </button>
                        </div>
                        @php
                            $contactPhones = old('contact_phones');
                            if (!is_array($contactPhones)) {
                                $contactPhones = array_values(array_filter(array_map('trim', preg_split('/[,;\r\n]+/', (string) ($branding['contact_phone'] ?? '')) ?: [])));
                            }
                            if ($contactPhones === []) {
                                $contactPhones = [''];
                            }
                        @endphp
                        <div id="pycContactPhonesWrap" class="space-y-2">
                            @foreach($contactPhones as $phoneVal)
                                <div class="pyc-phone-row flex items-center gap-2">
                                    <input type="text" name="contact_phones[]" value="{{ $phoneVal }}" placeholder="+233 24 000 0000"
                                           class="block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-mono">
                                    <button type="button" onclick="if (document.querySelectorAll('.pyc-phone-row').length > 1) this.closest('.pyc-phone-row').remove();"
                                            class="px-2.5 py-2 rounded-xl border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 cursor-pointer shrink-0" title="Remove number">
                                        <x-pyc-icon name="trash" class="h-4 w-4" />
                                    </button>
                                </div>
                            @endforeach
                        </div>
                        <script>
                            window.pycAddContactPhone = function () {
                                const wrap = document.getElementById('pycContactPhonesWrap');
                                if (!wrap) return;
                                const row = document.createElement('div');
                                row.className = 'pyc-phone-row flex items-center gap-2';
                                row.innerHTML =
                                    '<input type="text" name="contact_phones[]" placeholder="+233 24 000 0000" class="block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-mono">' +
                                    '<button type="button" onclick="if (document.querySelectorAll(\'.pyc-phone-row\').length > 1) this.closest(\'.pyc-phone-row\').remove();" class="px-2.5 py-2 rounded-xl border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 cursor-pointer shrink-0 text-xs font-bold">Remove</button>';
                                wrap.appendChild(row);
                            };
                        </script>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Church Address</label>
                        <input type="text" name="address" value="{{ old('address', $branding['address']) }}"
                               class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Mass &amp; Youth Meeting Time</label>
                        <input type="text" name="meeting_time" value="{{ old('meeting_time', $branding['meeting_time'] ?? '') }}" placeholder="Sundays • 1:15 PM"
                               class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                    </div>

                    <div class="sm:col-span-2 pt-2 border-t border-slate-100">
                        <p class="text-xs font-extrabold text-[#0F2D59] uppercase tracking-wider mb-3">Social Media Pages (Shown in Public Footer)</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700">Facebook URL</label>
                                <input type="url" name="facebook_url" value="{{ old('facebook_url', $branding['facebook_url'] ?? '') }}" placeholder="https://facebook.com/..."
                                       class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700">Instagram URL</label>
                                <input type="url" name="instagram_url" value="{{ old('instagram_url', $branding['instagram_url'] ?? '') }}" placeholder="https://instagram.com/..."
                                       class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700">YouTube URL</label>
                                <input type="url" name="youtube_url" value="{{ old('youtube_url', $branding['youtube_url'] ?? '') }}" placeholder="https://youtube.com/@..."
                                       class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700">TikTok URL</label>
                                <input type="url" name="tiktok_url" value="{{ old('tiktok_url', $branding['tiktok_url'] ?? '') }}" placeholder="https://tiktok.com/@..."
                                       class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700">X (Twitter) URL</label>
                                <input type="url" name="x_url" value="{{ old('x_url', $branding['x_url'] ?? '') }}" placeholder="https://x.com/..."
                                       class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                            </div>
                        </div>
                    </div>

                    @php
                        $settingsReader = app(\App\Support\Shared\SystemSettingService::class);
                        $lhPreview = app(\App\Modules\Secretariat\Services\SecretariatService::class)->letterhead();
                    @endphp
                    <div class="sm:col-span-2 pt-3 border-t border-slate-100 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-xs font-extrabold text-[#0F2D59] uppercase tracking-wider">Official Secretariat Letterhead Studio (Minutes &amp; Letters)</p>
                                <p class="text-[11px] text-slate-500">Maintained by Admin. Page 1 displays the Header &amp; Watermark, middle pages stay clean, and the Last Page displays the Footer.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700">Header Line 1 (Navy Bold)</label>
                                <input type="text" name="letterhead_header_line1" value="{{ old('letterhead_header_line1', $lhPreview['header_line1']) }}"
                                       class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700">Header Line 2 (Navy Bold)</label>
                                <input type="text" name="letterhead_header_line2" value="{{ old('letterhead_header_line2', $lhPreview['header_line2']) }}"
                                       class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700">Location / Parish Tag (Gold)</label>
                                <input type="text" name="letterhead_location_tag" value="{{ old('letterhead_location_tag', $lhPreview['location_tag']) }}"
                                       class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700">Footer Motto (Gold)</label>
                                <input type="text" name="letterhead_motto" value="{{ old('letterhead_motto', $lhPreview['motto']) }}"
                                       class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700">Footer Email</label>
                                <input type="text" name="letterhead_email" value="{{ old('letterhead_email', $lhPreview['email']) }}"
                                       class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700">Footer Location</label>
                                <input type="text" name="letterhead_location" value="{{ old('letterhead_location', $lhPreview['location']) }}"
                                       class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700">Default Signatory Title</label>
                                <input type="text" name="letterhead_signatory" value="{{ old('letterhead_signatory', $lhPreview['signatory']) }}"
                                       class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700">Multi-Page Layout Rule</label>
                                <select name="letterhead_layout_mode" class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white">
                                    <option value="first_last" @selected(old('letterhead_layout_mode', $lhPreview['layout_mode']) === 'first_last')>Page 1 Header Only • Middle Clean • Last Page Footer Only</option>
                                    <option value="every_page" @selected(old('letterhead_layout_mode', $lhPreview['layout_mode']) === 'every_page')>Standard Single-Flow</option>
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                                    <input type="checkbox" name="letterhead_watermark_enabled" value="1" @checked(old('letterhead_watermark_enabled', $lhPreview['watermark_enabled'])) class="rounded border-slate-300 text-[#0F2D59]">
                                    <span>Display centered crest watermark on Page 1</span>
                                </label>
                            </div>

                            <!-- Optional Custom Uploaded Letterhead Graphics -->
                            <div class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-slate-100">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Custom Header Banner (optional)</label>
                                    <input type="file" name="letterhead_header_image" accept="image/*" class="block w-full text-[11px] text-slate-600">
                                    @if(!empty($lhPreview['header_image_data_uri']))
                                        <label class="inline-flex items-center gap-1 text-[10px] text-rose-600 font-semibold mt-1">
                                            <input type="checkbox" name="clear_letterhead_header_image" value="1">
                                            <span>Remove custom header</span>
                                        </label>
                                    @endif
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Custom Watermark Crest (optional)</label>
                                    <input type="file" name="letterhead_watermark_image" accept="image/*" class="block w-full text-[11px] text-slate-600">
                                    @if($settingsReader->get('letterhead.watermark_image_path'))
                                        <label class="inline-flex items-center gap-1 text-[10px] text-rose-600 font-semibold mt-1">
                                            <input type="checkbox" name="clear_letterhead_watermark_image" value="1">
                                            <span>Reset to CYC crest</span>
                                        </label>
                                    @endif
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Custom Footer Graphic (optional)</label>
                                    <input type="file" name="letterhead_footer_image" accept="image/*" class="block w-full text-[11px] text-slate-600">
                                    @if(!empty($lhPreview['footer_image_data_uri']))
                                        <label class="inline-flex items-center gap-1 text-[10px] text-rose-600 font-semibold mt-1">
                                            <input type="checkbox" name="clear_letterhead_footer_image" value="1">
                                            <span>Remove custom footer</span>
                                        </label>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Live Letterhead Preview Card -->
                        <div class="rounded-2xl border border-slate-300 bg-white overflow-hidden shadow-xs">
                            @if(!empty($lhPreview['header_image_data_uri']))
                                <img src="{{ $lhPreview['header_image_data_uri'] }}" alt="Custom Letterhead Header" class="w-full h-auto block">
                            @else
                                <div class="px-5 pt-4 pb-3 flex items-center gap-4">
                                    @if(!empty($lhPreview['logo_data_uri']))
                                        <img src="{{ $lhPreview['logo_data_uri'] }}" alt="CYC Crest" class="h-14 w-14 rounded-full object-contain shrink-0">
                                    @endif
                                    <div class="flex-1 text-center">
                                        <p class="text-sm sm:text-base font-extrabold tracking-wide text-[#0F2D59]">{{ $lhPreview['header_line1'] }}</p>
                                        <p class="text-sm sm:text-base font-extrabold tracking-wide text-[#0F2D59]">{{ $lhPreview['header_line2'] }}</p>
                                        <p class="text-xs font-extrabold tracking-widest text-[#D99B16] mt-0.5">{{ $lhPreview['location_tag'] }}</p>
                                    </div>
                                </div>
                                <div class="h-1.5 bg-[#0F2D59]"></div>
                                <div class="h-1 bg-[#D99B16] mt-0.5"></div>
                            @endif
                            <div class="relative px-6 py-8 text-center text-[11px] text-slate-400">
                                @if($lhPreview['watermark_enabled'] && !empty($lhPreview['watermark_image_data_uri']))
                                    <img src="{{ $lhPreview['watermark_image_data_uri'] }}" alt="" class="mx-auto h-24 w-24 opacity-10 pointer-events-none select-none">
                                @endif
                                <p class="mt-2">Document body &amp; minutes appear here (Page 1 Header &amp; Watermark &rarr; Middle Pages Clean &rarr; Last Page Footer)</p>
                            </div>
                            @if(!empty($lhPreview['footer_image_data_uri']))
                                <img src="{{ $lhPreview['footer_image_data_uri'] }}" alt="Custom Letterhead Footer" class="w-full h-auto block">
                            @else
                                <div class="border-t-2 border-[#D99B16] mx-5 py-3 text-center text-[11px]">
                                    <p class="font-extrabold text-[#D99B16]">{{ $lhPreview['motto'] }}</p>
                                    <p class="text-[#0F2D59] font-semibold">Email: <span class="underline">{{ $lhPreview['email'] }}</span></p>
                                    <p class="text-slate-700 font-semibold">Location: {{ $lhPreview['location'] }}</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Primary Brand Colour (Hex)</label>
                        <input type="text" name="primary_color" value="{{ old('primary_color', $branding['primary_color']) }}" required
                               class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-mono">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Accent Brand Colour (Hex)</label>
                        <input type="text" name="accent_color" value="{{ old('accent_color', $branding['accent_color']) }}" required
                               class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-mono">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700">Pre-Event QR Check-In Window (Minutes)</label>
                    <input type="number" name="pre_event_checkin_minutes" min="0" max="1440"
                           value="{{ old('pre_event_checkin_minutes', $preEventCheckinMinutes ?? 60) }}"
                           class="mt-1 block w-full sm:max-w-xs rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                    <p class="mt-1 text-[11px] text-slate-500">
                        How many minutes before an event’s start time officers can scan and log attendee QR codes (default: 60 minutes / 1 hour).
                    </p>
                </div>

                <!-- Operational, Finance, Security & Liturgical Rules -->
                <div class="pt-4 border-t border-slate-100 space-y-4">
                    <div>
                        <p class="text-xs font-extrabold text-[#0F2D59] uppercase tracking-wider">Operational, Finance, Security &amp; Liturgical Rules</p>
                        <p class="text-[11px] text-slate-500">Configure system-wide policies directly here without modifying code or environment files.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Monthly Dues Amount (GHS)</label>
                            <input type="number" step="0.01" min="0" max="10000" name="monthly_dues_ghs"
                                   value="{{ old('monthly_dues_ghs', $operational['monthly_dues_ghs'] ?? 10) }}"
                                   class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Minimum Payment / Contribution (GHS)</label>
                            <input type="number" step="0.01" min="0" max="10000" name="minimum_payment_ghs"
                                   value="{{ old('minimum_payment_ghs', $operational['minimum_payment_ghs'] ?? 1) }}"
                                   class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-mono">
                            <p class="mt-0.5 text-[10px] text-slate-400">Members must pay at least this minimum and can pay more.</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Max Single Cash Receipt (GHS)</label>
                            <input type="number" step="0.01" min="1" max="100000" name="max_single_cash_ghs"
                                   value="{{ old('max_single_cash_ghs', $operational['max_single_cash_ghs'] ?? 1000) }}"
                                   class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Max Online Payment (GHS)</label>
                            <input type="number" step="0.01" min="1" max="500000" name="max_online_payment_ghs"
                                   value="{{ old('max_online_payment_ghs', $operational['max_online_payment_ghs'] ?? 50000) }}"
                                   class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Member Reference Prefix</label>
                            <input type="text" name="reference_prefix" maxlength="12"
                                   value="{{ old('reference_prefix', $operational['reference_prefix'] ?? 'CYC') }}"
                                   class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-mono uppercase">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Invitation Expiry (Hours)</label>
                            <input type="number" min="1" max="720" name="invitation_ttl_hours"
                                   value="{{ old('invitation_ttl_hours', $operational['invitation_ttl_hours'] ?? 72) }}"
                                   class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Executive Idle Timeout (Minutes)</label>
                            <input type="number" min="1" max="240" name="idle_timeout_minutes"
                                   value="{{ old('idle_timeout_minutes', $operational['idle_timeout_minutes'] ?? 14) }}"
                                   class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Idle Countdown Warning (Seconds)</label>
                            <input type="number" min="15" max="300" name="idle_countdown_seconds"
                                   value="{{ old('idle_countdown_seconds', $operational['idle_countdown_seconds'] ?? 60) }}"
                                   class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                        </div>
                        <div class="sm:col-span-2 lg:col-span-3">
                            <label class="block text-xs font-semibold text-slate-700">Default Bible Version (Catholic Books Library)</label>
                            <select name="default_bible_translation" class="mt-1 block w-full sm:max-w-md rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white">
                                @foreach($bibleVersions ?? [] as $code => $label)
                                    <option value="{{ $code }}" @selected(old('default_bible_translation', $operational['default_bible_translation'] ?? 'dra') === $code)>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Age & Working Class Payment Limits -->
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-xs font-extrabold text-[#0B2545]">Payment Limits by Age &amp; Working Class</p>
                                <p class="text-[11px] text-slate-500">First matching rule overrides the global Minimum, Max Cash, and Max Online limits for a member.</p>
                            </div>
                            <button type="button" onclick="pycAddPaymentTierRow()"
                                    class="px-3 py-1.5 rounded-xl bg-[#0F2D59] text-[#F5C542] text-[11px] font-extrabold hover:bg-[#1E549F] cursor-pointer">
                                + Add Tier Rule
                            </button>
                        </div>

                        <div id="pycPaymentTiersList" class="space-y-2">
                            @forelse(($paymentTierRules ?? []) as $tIdx => $tier)
                                <div class="pyc-tier-row grid grid-cols-2 sm:grid-cols-7 gap-2 items-end bg-white p-2.5 rounded-xl border border-slate-200 text-[11px]">
                                    <div class="col-span-2 sm:col-span-2">
                                        <label class="block font-semibold text-slate-600 mb-0.5">Tier Label</label>
                                        <input type="text" name="payment_tiers[{{ $tIdx }}][label]" value="{{ $tier['label'] }}" placeholder="e.g. Working Class" class="pyc-input py-1.5 text-xs">
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-slate-600 mb-0.5">Class</label>
                                        <select name="payment_tiers[{{ $tIdx }}][employment_match]" class="pyc-input py-1.5 text-xs bg-white">
                                            <option value="any" @selected($tier['employment_match'] === 'any')>Any</option>
                                            <option value="working" @selected($tier['employment_match'] === 'working')>Working</option>
                                            <option value="student" @selected($tier['employment_match'] === 'student')>Student</option>
                                            <option value="unemployed" @selected($tier['employment_match'] === 'unemployed')>Unemployed</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-slate-600 mb-0.5">Age (Min-Max)</label>
                                        <div class="flex gap-1">
                                            <input type="number" min="0" max="120" name="payment_tiers[{{ $tIdx }}][min_age]" value="{{ $tier['min_age'] }}" placeholder="Min" class="pyc-input py-1.5 text-xs w-1/2">
                                            <input type="number" min="0" max="120" name="payment_tiers[{{ $tIdx }}][max_age]" value="{{ $tier['max_age'] }}" placeholder="Max" class="pyc-input py-1.5 text-xs w-1/2">
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-slate-600 mb-0.5">Min (GHS)</label>
                                        <input type="number" step="0.01" min="0" name="payment_tiers[{{ $tIdx }}][min_payment_ghs]" value="{{ $tier['min_payment_ghs'] }}" class="pyc-input py-1.5 text-xs font-mono">
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-slate-600 mb-0.5">Max Cash</label>
                                        <input type="number" step="0.01" min="1" name="payment_tiers[{{ $tIdx }}][max_cash_ghs]" value="{{ $tier['max_cash_ghs'] }}" class="pyc-input py-1.5 text-xs font-mono">
                                    </div>
                                    <div class="flex items-end gap-1">
                                        <div class="flex-1">
                                            <label class="block font-semibold text-slate-600 mb-0.5">Max Online</label>
                                            <input type="number" step="0.01" min="1" name="payment_tiers[{{ $tIdx }}][max_online_ghs]" value="{{ $tier['max_online_ghs'] }}" class="pyc-input py-1.5 text-xs font-mono">
                                        </div>
                                        <button type="button" onclick="this.closest('.pyc-tier-row').remove()" class="px-2 py-1.5 rounded-lg bg-rose-50 text-rose-700 font-bold hover:bg-rose-100 cursor-pointer">&times;</button>
                                    </div>
                                </div>
                            @empty
                                <p id="pycNoTiersHint" class="text-[11px] text-slate-400">No age/working-class overrides configured yet. Click <strong>+ Add Tier Rule</strong> to add one.</p>
                            @endforelse
                        </div>
                    </div>

                    <script>
                        window.pycAddPaymentTierRow = function () {
                            document.getElementById('pycNoTiersHint')?.remove();
                            const list = document.getElementById('pycPaymentTiersList');
                            const idx = list.querySelectorAll('.pyc-tier-row').length + Date.now();
                            const row = document.createElement('div');
                            row.className = 'pyc-tier-row grid grid-cols-2 sm:grid-cols-7 gap-2 items-end bg-white p-2.5 rounded-xl border border-slate-200 text-[11px]';
                            row.innerHTML = `
                                <div class="col-span-2 sm:col-span-2">
                                    <label class="block font-semibold text-slate-600 mb-0.5">Tier Label</label>
                                    <input type="text" name="payment_tiers[${idx}][label]" placeholder="e.g. Working Class (25+)" class="pyc-input py-1.5 text-xs">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-600 mb-0.5">Class</label>
                                    <select name="payment_tiers[${idx}][employment_match]" class="pyc-input py-1.5 text-xs bg-white">
                                        <option value="any">Any</option>
                                        <option value="working">Working</option>
                                        <option value="student">Student</option>
                                        <option value="unemployed">Unemployed</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-600 mb-0.5">Age (Min-Max)</label>
                                    <div class="flex gap-1">
                                        <input type="number" min="0" max="120" name="payment_tiers[${idx}][min_age]" placeholder="Min" class="pyc-input py-1.5 text-xs w-1/2">
                                        <input type="number" min="0" max="120" name="payment_tiers[${idx}][max_age]" placeholder="Max" class="pyc-input py-1.5 text-xs w-1/2">
                                    </div>
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-600 mb-0.5">Min (GHS)</label>
                                    <input type="number" step="0.01" min="0" name="payment_tiers[${idx}][min_payment_ghs]" value="10.00" class="pyc-input py-1.5 text-xs font-mono">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-600 mb-0.5">Max Cash</label>
                                    <input type="number" step="0.01" min="1" name="payment_tiers[${idx}][max_cash_ghs]" value="1000.00" class="pyc-input py-1.5 text-xs font-mono">
                                </div>
                                <div class="flex items-end gap-1">
                                    <div class="flex-1">
                                        <label class="block font-semibold text-slate-600 mb-0.5">Max Online</label>
                                        <input type="number" step="0.01" min="1" name="payment_tiers[${idx}][max_online_ghs]" value="50000.00" class="pyc-input py-1.5 text-xs font-mono">
                                    </div>
                                    <button type="button" onclick="this.closest('.pyc-tier-row').remove()" class="px-2 py-1.5 rounded-lg bg-rose-50 text-rose-700 font-bold hover:bg-rose-100 cursor-pointer">&times;</button>
                                </div>
                            `;
                            list.appendChild(row);
                        };
                    </script>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1 text-xs">
                        <label class="flex items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 cursor-pointer">
                            <input type="checkbox" name="allow_partial_payments" value="1"
                                   @checked(old('allow_partial_payments', $operational['allow_partial_payments'] ?? true))
                                   class="rounded border-slate-300 text-[#0F2D59]">
                            <span class="font-semibold text-slate-700">Allow Partial Dues Payments</span>
                        </label>
                        <label class="flex items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 cursor-pointer">
                            <input type="checkbox" name="allow_advance_payments" value="1"
                                   @checked(old('allow_advance_payments', $operational['allow_advance_payments'] ?? true))
                                   class="rounded border-slate-300 text-[#0F2D59]">
                            <span class="font-semibold text-slate-700">Allow Advance Dues Payments</span>
                        </label>
                        <label class="flex items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 cursor-pointer">
                            <input type="checkbox" name="require_member_approval" value="1"
                                   @checked(old('require_member_approval', $operational['require_member_approval'] ?? true))
                                   class="rounded border-slate-300 text-[#0F2D59]">
                            <span class="font-semibold text-slate-700">Require Admin/Secretary Member Approval</span>
                        </label>
                        <label class="flex items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 cursor-pointer">
                            <input type="checkbox" name="enforce_admin_2fa" value="1"
                                   @checked(old('enforce_admin_2fa', $operational['enforce_admin_2fa'] ?? true))
                                   class="rounded border-slate-300 text-[#0F2D59]">
                            <span class="font-semibold text-slate-700">Enforce 2FA for Executive Officers</span>
                        </label>
                        <label class="flex items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 cursor-pointer sm:col-span-2">
                            <input type="checkbox" name="birthday_celebration_enabled" value="1"
                                   @checked(old('birthday_celebration_enabled', $operational['birthday_celebration_enabled'] ?? true))
                                   class="rounded border-slate-300 text-[#0F2D59]">
                            <span class="font-semibold text-slate-700">Show Birthday Celebration Banner &amp; Confetti</span>
                        </label>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-extrabold text-[#0F2D59] uppercase tracking-wider">Rosary Studio HD Voice (Optional Cloud Synthesis)</p>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ !empty($hasRosaryOpenAiKey) ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                            {{ !empty($hasRosaryOpenAiKey) ? 'Studio HD Active' : 'Not Configured' }}
                        </span>
                    </div>
                    <input type="password" name="rosary_openai_api_key" autocomplete="new-password"
                           placeholder="{{ !empty($hasRosaryOpenAiKey) ? '•••••••••••••••• (leave blank to keep existing key)' : 'sk-... (optional for Studio HD Voices)' }}"
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-mono">
                    @if(!empty($hasRosaryOpenAiKey))
                        <label class="inline-flex items-center gap-2 text-xs text-rose-700 font-semibold cursor-pointer">
                            <input type="checkbox" name="clear_rosary_openai_api_key" value="1" class="rounded border-slate-300">
                            <span>Clear stored Voice Synthesis key</span>
                        </label>
                    @endif
                </div>

                <div class="pt-4 border-t border-slate-100 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-extrabold text-[#0F2D59] uppercase tracking-wider">Google Sheets Sync (Service Account JSON)</p>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ !empty($hasGoogleSheetsServiceAccount) ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                            {{ !empty($hasGoogleSheetsServiceAccount) ? 'Service Account Configured' : 'Not Configured' }}
                        </span>
                    </div>
                    <textarea name="google_sheets_service_account_json" rows="3"
                              placeholder="{{ !empty($hasGoogleSheetsServiceAccount) ? '•••••••••••• (leave blank to keep existing Service Account JSON)' : 'Paste your Google Service Account JSON here...' }}"
                              class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-xs font-mono"></textarea>
                    @if(!empty($hasGoogleSheetsServiceAccount))
                        <label class="inline-flex items-center gap-2 text-xs text-rose-700 font-semibold cursor-pointer">
                            <input type="checkbox" name="clear_google_sheets_service_account_json" value="1" class="rounded border-slate-300">
                            <span>Clear stored Google Service Account JSON</span>
                        </label>
                    @endif
                </div>

                <div class="pt-2">
                    <button type="submit" class="btn-pyc-primary px-6">
                        Save Organization Settings
                    </button>
                </div>
            </form>
        </div>

        <div class="space-y-6">
            <div class="pyc-card p-6 space-y-4">
                <h2 class="text-base font-extrabold text-slate-900">Logo, Hero &amp; Event Gallery</h2>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Upload or replace your custom Church Youth Council crest/logo, favicon, public homepage hero photo, login backdrop, and event photo galleries.
                </p>
                <a href="{{ route('admin.media.index') }}" class="btn-pyc-primary w-full text-xs">
                    Manage Images &amp; Event Gallery &rarr;
                </a>
                <a href="{{ route('reports.executive-summary') }}" class="btn-pyc-outline w-full text-xs">
                    Download Project Executive Summary (PDF)
                </a>
            </div>

            <div class="pyc-card p-6 space-y-4 h-fit">
                <h2 class="text-base font-extrabold text-slate-900">Protected Core Parameters</h2>
            <p class="text-xs text-slate-500 leading-relaxed">
                Financial governance parameters and provider secrets are isolated in environment configuration and cannot be weakened via UI settings.
            </p>
            <dl class="space-y-2.5 text-xs">
                <div class="flex justify-between py-1.5 border-b border-slate-100">
                    <dt class="text-slate-500">Currency / Timezone</dt>
                    <dd class="font-semibold text-slate-800">{{ config('pyc.organization.currency') }} / {{ config('pyc.organization.timezone') }}</dd>
                </div>
                <div class="flex justify-between py-1.5 border-b border-slate-100">
                    <dt class="text-slate-500">Reference Prefix</dt>
                    <dd class="font-mono font-semibold text-slate-800">{{ config('CYC.organization.reference_prefix') }}-*</dd>
                </div>
                <div class="flex justify-between py-1.5 border-b border-slate-100">
                    <dt class="text-slate-500">Monthly Youth Dues</dt>
                    <dd class="font-semibold text-slate-800">{{ $monthlyDues->format() }} ({{ $monthlyDues->pesewas }}p)</dd>
                </div>
                <div class="flex justify-between py-1.5 border-b border-slate-100">
                    <dt class="text-slate-500">Cash Approval Required</dt>
                    <dd class="font-semibold text-emerald-700">{{ config('CYC.finance.cash_payment_requires_approval') ? 'Mandatory' : 'No' }}</dd>
                </div>
                <div class="flex justify-between py-1.5 border-b border-slate-100">
                    <dt class="text-slate-500">Financial Deletion</dt>
                    <dd class="font-semibold text-rose-700">Prohibited (Reversals Only)</dd>
                </div>
                <div class="flex justify-between py-1.5 border-b border-slate-100">
                    <dt class="text-slate-500">Paystack Gateway</dt>
                    <dd class="font-semibold {{ trim((string) config('CYC.payments.paystack.secret_key')) !== '' ? 'text-emerald-700' : 'text-amber-700' }}">
                        {{ trim((string) config('CYC.payments.paystack.secret_key')) !== '' ? 'API Keys Configured' : 'Sandbox / Pending Key' }}
                    </dd>
                </div>
                <div class="flex justify-between py-1.5">
                    <dt class="text-slate-500">Paystack Webhook Path</dt>
                    <dd class="font-mono text-[11px] font-semibold text-[#0F2D59]">/api/v1/webhooks/paystack</dd>
                </div>
            </dl>
            </div>
        </div>
    </div>

    <!-- Church Rosary Human Voice Recordings -->
    <div class="pyc-card p-6 space-y-5 mt-6">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Church Rosary Voice Recordings (Real Human Audio)</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Upload MP3/WAV/M4A recordings by church priests, choir members, or youth leaders. Uploaded prayers play automatically on the Interactive Rosary with zero external API needed.
                </p>
            </div>
            <a href="{{ route('prayers') }}" target="_blank" class="btn-pyc-outline py-2 px-4 text-xs">
                Preview Prayers &amp; Rosary &rarr;
            </a>
        </div>

        <form method="POST" action="{{ route('admin.settings.rosary-audio.store') }}" enctype="multipart/form-data"
              class="grid grid-cols-1 md:grid-cols-12 gap-3.5 items-end bg-slate-50 border border-slate-200/80 rounded-2xl p-4">
            @csrf
            <div class="md:col-span-3">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Voice Role</label>
                <select name="profile" class="pyc-input py-2 text-xs bg-white">
                    <option value="leader">Church Leader Voice</option>
                    <option value="response">Church Response Voice</option>
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Language</label>
                <select name="lang" class="pyc-input py-2 text-xs bg-white">
                    <option value="en">English</option>
                    <option value="la">Latin</option>
                </select>
            </div>
            <div class="md:col-span-3">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Rosary Prayer</label>
                <select name="prayer_key" class="pyc-input py-2 text-xs bg-white">
                    @foreach(($rosaryCorePrayers ?? []) as $pKey => $pMeta)
                        <option value="{{ $pKey }}">{{ $pMeta['title'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-3">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Audio File (MP3/WAV/M4A, max 10MB)</label>
                <input type="file" name="audio_file" accept=".mp3,.wav,.m4a,.ogg,audio/*" required
                       class="block w-full text-xs text-slate-600 file:mr-2.5 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#0F2D59] file:text-white hover:file:bg-[#16407B]">
            </div>
            <div class="md:col-span-1">
                <button type="submit" class="btn-pyc-primary w-full py-2 text-xs">Upload</button>
            </div>
        </form>

        @if(!empty($parishRecordings))
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($parishRecordings as $slotKey => $rec)
                    @php
                        $pTitle = $rosaryCorePrayers[$rec['prayer_key']]['title'] ?? $rec['prayer_key'];
                    @endphp
                    <div class="rounded-xl border border-slate-200 bg-white p-3.5 space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="text-xs font-extrabold text-[#0B2545]">{{ $pTitle }}</p>
                                <p class="text-[10px] font-semibold text-[#1E549F] uppercase">
                                    {{ $rec['profile'] === 'response' ? 'Church Response' : 'Church Leader' }} &bull; {{ strtoupper($rec['lang']) }}
                                </p>
                            </div>
                            <form method="POST" action="{{ route('admin.settings.rosary-audio.destroy') }}">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="slot_key" value="{{ $slotKey }}">
                                <button type="submit" class="text-[11px] font-bold text-rose-600 hover:underline cursor-pointer">Delete</button>
                            </form>
                        </div>
                        <audio controls preload="none" src="{{ \App\Support\Shared\PublicStorage::url($rec['path']) }}" class="w-full h-8"></audio>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-xs text-slate-400">No church voice recordings uploaded yet. Upload your first MP3 above to enable authentic church voices on the Rosary.</p>
        @endif
    </div>
@endcomponent
