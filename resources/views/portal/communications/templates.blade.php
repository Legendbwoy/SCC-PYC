@component('layouts.app', [
    'title' => 'Notification Templates',
    'heading' => 'Notification Templates & Immutable Version History',
    'subheading' => 'Separate channel templates with strict placeholder validation and GSM-7 / UCS-2 segment estimation.',
])
    @include('portal.communications.partials.nav')

    @can('notifications.manage_templates')
        <details class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs">
            <summary class="cursor-pointer text-sm font-bold text-slate-900">
                + Create Template or Publish New Immutable Version
            </summary>
            <form method="POST" action="{{ route('communications.templates.store') }}" class="mt-4 space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Template Code</label>
                        <input type="text" name="code" required placeholder="monthly_dues_reminder"
                               class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Display Name</label>
                        <input type="text" name="name" required placeholder="Monthly Dues Reminder"
                               class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Category</label>
                        <select name="category" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                            <option value="membership">membership</option>
                            <option value="finance">finance</option>
                            <option value="events">events</option>
                            <option value="security">security</option>
                            <option value="announcements">announcements</option>
                            <option value="general">general</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Channel</label>
                        <select name="channel" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                            <option value="sms">sms</option>
                            <option value="email">email</option>
                            <option value="in_app">in_app</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Subject (Email / In-App)</label>
                        <input type="text" name="subject" placeholder="Official CYC Notice"
                               class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Required Variables (comma-separated)</label>
                        <input type="text" name="required_variables_csv" placeholder="member_name, amount, period"
                               class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700">Template Body (use &#123;&#123;variable&#125;&#125; placeholders)</label>
                    <textarea name="body" rows="3" required
                              class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono"></textarea>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                        <input type="checkbox" name="is_transactional" value="1" checked class="rounded border-slate-300 text-[#0F2D59]">
                        Essential transactional/security notice (not suppressed by optional marketing opt-out)
                    </label>
                    <button type="submit" class="btn-pyc-primary py-2 px-4 text-xs">
                        Save New Template Version
                    </button>
                </div>
            </form>
        </details>
    @endcan

    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3 text-left font-semibold">Code / Name</th>
                        <th class="px-5 py-3 text-left font-semibold">Channel</th>
                        <th class="px-5 py-3 text-left font-semibold">Version</th>
                        <th class="px-5 py-3 text-left font-semibold">Variables &amp; Preview</th>
                        @can('notifications.manage_templates')
                            <th class="px-5 py-3 text-right font-semibold">Actions</th>
                        @endcan
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($templates as $tpl)
                        @php
                            $ver = $tpl->currentVersion;
                            $gsm = ($tpl->channel === 'sms' && $ver) ? $gsmEstimator->estimate($ver->body) : null;
                        @endphp
                        <tr class="align-top">
                            <td class="px-5 py-3.5">
                                <p class="font-mono text-xs font-bold text-[#1E549F]">{{ $tpl->code }}</p>
                                <p class="text-xs text-slate-700 font-medium">{{ $tpl->name }}</p>
                                <span class="inline-block mt-1 px-2 py-0.5 rounded text-[10px] font-medium {{ $tpl->is_transactional ? 'bg-slate-100 text-slate-700' : 'bg-amber-50 text-amber-800' }}">
                                    {{ $tpl->is_transactional ? 'Transactional' : 'Optional / Consent' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold uppercase bg-slate-100 text-slate-700">
                                    {{ $tpl->channel }}
                                </span>
                                @if($gsm)
                                    <p class="mt-1 text-[11px] text-slate-500">{{ $gsm['encoding'] }} &bull; ~{{ $gsm['segments'] }} seg</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-xs">
                                <span class="font-mono font-semibold text-slate-900">v{{ $ver?->version_number ?? 1 }}</span>
                                <p class="text-[11px] text-slate-400">{{ $tpl->versions->count() }} total ver.</p>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-700 space-y-1">
                                @if($ver?->subject)
                                    <p class="font-semibold text-slate-900">Subject: {{ $ver->subject }}</p>
                                @endif
                                <p class="text-slate-600 font-mono text-[11px] leading-relaxed">{{ $ver?->body }}</p>
                                @if(!empty($ver?->required_variables))
                                    <div class="flex flex-wrap gap-1 pt-1">
                                        @foreach($ver->required_variables as $varName)
                                            <span class="px-1.5 py-0.5 rounded bg-sky-50 text-[#0F2D59] font-mono text-[10px]">&#123;&#123;{{ $varName }}&#125;&#125;</span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            @can('notifications.manage_templates')
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('communications.campaigns', ['template_id' => $tpl->id]) }}"
                                           class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-xs font-bold text-emerald-700 hover:bg-emerald-100">
                                            <span>Use</span>
                                        </a>
                                        <button type="button"
                                                onclick="pycOpenEditTemplate(@js(route('communications.templates.update', $tpl)), @js($tpl->code), @js($tpl->name), @js($tpl->category), @js($tpl->channel), @js($ver?->subject ?? ''), @js($ver?->body ?? ''), @js(implode(', ', (array) ($ver?->required_variables ?? []))), @js((bool) $tpl->is_transactional), @js((bool) $tpl->is_active))"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-sky-50 border border-sky-200 text-xs font-bold text-[#0F2D59] hover:bg-sky-100 cursor-pointer">
                                            <x-pyc-icon name="edit" class="h-3.5 w-3.5" />
                                            <span>Edit</span>
                                        </button>
                                        <form method="POST"
                                              action="{{ route('communications.templates.destroy', $tpl) }}"
                                              class="inline"
                                              data-swal-confirm="Permanently delete template [{{ $tpl->code }}] ({{ $tpl->channel }})?"
                                              data-swal-title="Delete Template"
                                              data-swal-confirm-text="Yes, Delete"
                                              data-swal-variant="danger">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-rose-50 border border-rose-200 text-xs font-bold text-rose-700 hover:bg-rose-100 cursor-pointer">
                                                <x-pyc-icon name="trash" class="h-3.5 w-3.5" />
                                                <span>Delete</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            @endcan
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @can('notifications.manage_templates')
        <!-- Edit Template Modal -->
        <div id="pycEditTemplateModal"
             onclick="if (event.target === this) this.classList.add('hidden');"
             class="hidden fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="w-full max-w-2xl rounded-2xl bg-white shadow-2xl border border-slate-200 overflow-hidden">
                <div class="bg-[#0B2545] text-white px-6 py-4 flex items-center justify-between border-b-2 border-[#F5C542]">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-[#F5C542]">Template Editor</p>
                        <h3 id="pycEditTplHeading" class="text-base font-extrabold">Edit Notification Template</h3>
                    </div>
                    <button type="button" onclick="document.getElementById('pycEditTemplateModal').classList.add('hidden');"
                            class="rounded-lg p-1 text-sky-200 hover:bg-white/10 hover:text-white cursor-pointer" aria-label="Close">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <form id="pycEditTplForm" method="POST" action="" class="p-6 space-y-4 max-h-[80vh] overflow-y-auto">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Display Name</label>
                            <input type="text" id="pycEditTplName" name="name" required class="pyc-input mt-1 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Category</label>
                            <select id="pycEditTplCategory" name="category" class="pyc-input mt-1 text-sm bg-white">
                                <option value="membership">membership</option>
                                <option value="finance">finance</option>
                                <option value="events">events</option>
                                <option value="security">security</option>
                                <option value="announcements">announcements</option>
                                <option value="general">general</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Change Note</label>
                            <input type="text" name="change_notes" placeholder="Updated wording..." class="pyc-input mt-1 text-sm">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Subject (Email / In-App)</label>
                            <input type="text" id="pycEditTplSubject" name="subject" class="pyc-input mt-1 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Required Variables (comma-separated)</label>
                            <input type="text" id="pycEditTplVars" name="required_variables_csv" class="pyc-input mt-1 text-sm font-mono">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Template Body</label>
                        <textarea id="pycEditTplBody" name="body" rows="4" required class="pyc-input mt-1 text-sm font-mono"></textarea>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100">
                        <div class="flex items-center gap-4 text-xs">
                            <label class="inline-flex items-center gap-2 text-slate-700">
                                <input type="checkbox" id="pycEditTplTransactional" name="is_transactional" value="1" class="rounded border-slate-300 text-[#0F2D59]">
                                <span>Transactional</span>
                            </label>
                            <label class="inline-flex items-center gap-2 text-slate-700">
                                <input type="checkbox" id="pycEditTplActive" name="is_active" value="1" class="rounded border-slate-300 text-[#0F2D59]">
                                <span>Active</span>
                            </label>
                        </div>
                        <button type="submit" class="btn-pyc-primary px-5 py-2 text-xs">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>

        <script>
            window.pycOpenEditTemplate = function (actionUrl, code, name, category, channel, subject, body, varsCsv, isTransactional, isActive) {
                document.getElementById('pycEditTplForm').action = actionUrl;
                document.getElementById('pycEditTplHeading').textContent = `Edit [${code}] (${channel.toUpperCase()})`;
                document.getElementById('pycEditTplName').value = name || '';
                document.getElementById('pycEditTplCategory').value = category || 'general';
                document.getElementById('pycEditTplSubject').value = subject || '';
                document.getElementById('pycEditTplVars').value = varsCsv || '';
                document.getElementById('pycEditTplBody').value = body || '';
                document.getElementById('pycEditTplTransactional').checked = !!isTransactional;
                document.getElementById('pycEditTplActive').checked = !!isActive;
                document.getElementById('pycEditTemplateModal').classList.remove('hidden');
            };
        </script>
    @endcan
@endcomponent
