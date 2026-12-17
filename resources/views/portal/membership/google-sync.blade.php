@component('layouts.app', [
    'title' => 'Google Forms Sync',
    'heading' => 'Google Forms / Sheets Synchronization Console',
    'subheading' => 'Idempotent import of Google Form membership submissions into pending CYC applications.',
])
    @include('portal.membership.partials.nav')

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900">Linked Response Spreadsheet</h2>
                <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $credentialsConfigured ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">
                    {{ $credentialsConfigured ? 'Credentials Ready' : 'Public Link or Add Credentials Below' }}
                </span>
            </div>

            <form method="POST" action="{{ route('membership.google-sync.connection') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Google Spreadsheet ID</label>
                        <input type="text" name="spreadsheet_id" value="{{ old('spreadsheet_id', $connection->spreadsheet_id) }}" required
                               placeholder="1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlbs74OgvE2upms"
                               class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Sheet Tab &amp; Cell Range</label>
                        <input type="text" name="sheet_range" value="{{ old('sheet_range', $connection->sheet_range) }}" required
                               class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-mono">
                    </div>
                </div>

                @can('google_sync.run')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
                        <div>
                            <div class="flex items-center justify-between">
                                <label class="block text-xs font-semibold text-slate-700">Google Sheets API Key (optional, Encrypted)</label>
                                @if(!empty($hasGoogleApiKey))
                                    <label class="inline-flex items-center gap-1 text-[11px] text-rose-600 font-semibold">
                                        <input type="checkbox" name="clear_google_api_key" value="1" class="rounded border-slate-300">
                                        <span>Clear</span>
                                    </label>
                                @endif
                            </div>
                            <input type="password" name="google_api_key" autocomplete="new-password"
                                   placeholder="{{ !empty($hasGoogleApiKey) ? '•••••••• (saved — leave blank to keep)' : 'AIza... (for link-shared sheets)' }}"
                                   class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-mono">
                        </div>
                        <div>
                            <div class="flex items-center justify-between">
                                <label class="block text-xs font-semibold text-slate-700">Service Account JSON (for private sheets, Encrypted)</label>
                                @if(!empty($hasServiceAccountJson))
                                    <label class="inline-flex items-center gap-1 text-[11px] text-rose-600 font-semibold">
                                        <input type="checkbox" name="clear_google_service_account_json" value="1" class="rounded border-slate-300">
                                        <span>Clear</span>
                                    </label>
                                @endif
                            </div>
                            <textarea name="google_service_account_json" rows="2"
                                      placeholder="{{ !empty($hasServiceAccountJson) ? '•••••••• (Service Account JSON saved — paste new to replace)' : 'Paste full Service Account JSON ({ &quot;type&quot;: &quot;service_account&quot;, ... })' }}"
                                      class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-xs font-mono"></textarea>
                        </div>
                    </div>

                    <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800 cursor-pointer">
                        Save Spreadsheet Mapping &amp; Credentials
                    </button>
                @endcan
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs flex flex-col justify-between space-y-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Manual &amp; Scheduled Sync</h2>
                <p class="mt-1 text-xs text-slate-500">
                    Scheduled sync runs every 15 minutes via Laravel Scheduler. Re-running never creates duplicate member applications.
                </p>
                <p class="mt-3 text-xs text-slate-600">
                    Last Synced: <strong>{{ $connection->last_synced_at?->timezone('Africa/Accra')->format('d M Y H:i:s') ?? 'Never' }}</strong>
                </p>
            </div>

            @can('google_sync.run')
                <form method="POST" action="{{ route('membership.google-sync.run') }}">
                    @csrf
                    <button type="submit" class="btn-pyc-primary w-full text-xs">
                        Synchronize Google Form Responses Now
                    </button>
                </form>
            @endcan
        </div>
    </div>

    @can('google_sync.run')
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Direct CSV Upload (Google Form Export)</h2>
                    <p class="text-xs text-slate-500">
                        Upload a `.csv` export from the St. Cecilia Catholic Church Youth Registration Google Sheet (`28` member columns + optional embedded occasion broadcast rows). Idempotent by `YOUTH ID` (`SCCPYC-26-...` / `SCCCYC-26-...`).
                    </p>
                </div>
            </div>

            <form method="POST" action="{{ route('membership.google-sync.import-csv') }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-4">
                @csrf
                <input type="file" name="csv_file" required accept=".csv,.txt,text/csv"
                       class="block text-xs text-slate-600 file:mr-3 file:rounded-xl file:border-0 file:bg-[#0F2D59] file:px-4 file:py-2 file:text-xs file:font-semibold file:text-white cursor-pointer">

                <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                    <input type="checkbox" name="approve_with_youth_id" value="1" checked class="rounded border-slate-300 text-[#0F2D59]">
                    Auto-approve pre-verified rows with assigned <code class="font-mono text-[11px]">YOUTH ID</code>
                </label>

                <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800 cursor-pointer">
                    Import Google Form CSV
                </button>
            </form>
        </div>
    @endcan

    <!-- Sync Logs Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200">
            <h2 class="text-base font-bold text-slate-900">Synchronization Run History</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3 text-left font-semibold">Run / Time</th>
                        <th class="px-5 py-3 text-left font-semibold">Trigger</th>
                        <th class="px-5 py-3 text-left font-semibold">Status</th>
                        <th class="px-5 py-3 text-left font-semibold">Fetched / Imported / Duplicates / Skipped / Failed</th>
                        <th class="px-5 py-3 text-right font-semibold">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($syncLogs as $log)
                        <tr>
                            <td class="px-5 py-3.5 text-xs">
                                <p class="font-mono text-slate-500">#{{ $log->id }}</p>
                                <p class="text-slate-600">{{ $log->started_at?->timezone('Africa/Accra')->format('d M Y H:i:s') }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-xs capitalize">{{ $log->trigger_type }} ({{ $log->initiator?->name ?? 'Scheduler' }})</td>
                            <td class="px-5 py-3.5 text-xs">
                                <span class="px-2 py-0.5 rounded-full font-semibold {{ $log->status === 'completed' ? 'bg-emerald-50 text-emerald-700' : ($log->status === 'failed' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-800') }}">
                                    {{ $log->status }}
                                </span>
                                @if($log->error_summary)
                                    <p class="mt-1 text-[11px] text-rose-600">{{ $log->error_summary }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs text-slate-700">
                                {{ $log->fetched_count }} / {{ $log->imported_count }} / {{ $log->duplicate_flagged_count }} / {{ $log->skipped_count }} / {{ $log->failed_count }}
                            </td>
                            <td class="px-5 py-3.5 text-right text-xs">
                                @if($log->failed_count > 0 && auth()->user()->can('google_sync.run'))
                                    <form method="POST" action="{{ route('membership.google-sync.retry', $log) }}">
                                        @csrf
                                        <button type="submit" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white cursor-pointer">
                                            Retry Failed
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-sm text-slate-400">No synchronization runs recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endcomponent
