<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CYC Receipt Verification</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 flex items-center justify-center p-4">
    <div class="w-full max-w-lg rounded-3xl bg-white shadow-xl border border-slate-200 overflow-hidden">
        <div class="bg-[#0F2D59] px-6 py-5 text-white border-b-4 border-[#F5C542]">
            <p class="text-[11px] font-bold uppercase tracking-widest text-[#F5C542]">St. Cecilia Catholic Church &bull; CYC</p>
            <h1 class="mt-1 text-lg font-extrabold">Official Receipt Verification</h1>
        </div>

        <div class="p-6 space-y-5">
            <form method="GET" action="{{ route('receipts.verify') }}" class="flex flex-col sm:flex-row gap-2">
                <input type="text"
                       name="receipt_number"
                       value="{{ $lookup }}"
                       placeholder="Enter Receipt No. (e.g. RCPT-2026-0001)"
                       required
                       class="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono">
                <input type="text"
                       name="code"
                       value="{{ $code }}"
                       placeholder="Verification Code (optional)"
                       class="sm:w-40 rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono uppercase">
                <button type="submit" class="rounded-xl bg-[#0F2D59] px-4 py-2 text-xs font-bold text-white cursor-pointer">
                    Verify
                </button>
            </form>

            @if($lookup !== '')
                @if($receipt && $codeMatches)
                    <div class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2.5 py-1 rounded-full bg-emerald-600 text-white text-[11px] font-extrabold uppercase">
                                Verified Authentic
                            </span>
                            <span class="font-mono text-xs font-bold text-slate-700">{{ $receipt->receipt_number }}</span>
                        </div>
                        <dl class="grid grid-cols-2 gap-3 text-xs pt-1">
                            <div>
                                <dt class="text-slate-500">Issued To</dt>
                                <dd class="font-bold text-slate-900">{{ $receipt->snapshot['member_name'] ?? $receipt->member?->fullName() ?? 'Anonymous Donor' }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Amount Received</dt>
                                <dd class="font-mono font-extrabold text-emerald-800">{{ $receipt->amountMoney()->format() }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Issued At</dt>
                                <dd class="font-semibold text-slate-800">{{ $receipt->issued_at->timezone('Africa/Accra')->format('d M Y, H:i') }} GMT</dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Verification Code</dt>
                                <dd class="font-mono font-bold text-[#0F2D59]">{{ $expectedCode }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Payment Method</dt>
                                <dd class="font-semibold text-slate-800">{{ $receipt->snapshot['payment_method'] ?? strtoupper((string) $receipt->payment?->method) }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Ledger Journal</dt>
                                <dd class="font-mono font-semibold text-slate-800">{{ $receipt->payment?->journalEntry?->journal_number ?? 'POSTED' }}</dd>
                            </div>
                        </dl>
                    </div>
                @elseif($receipt && ! $codeMatches)
                    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900">
                        <strong>Verification Code Mismatch:</strong> Receipt <span class="font-mono">{{ $receipt->receipt_number }}</span> exists, but the provided verification code does not match.
                    </div>
                @else
                    <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-800">
                        <strong>Not Found:</strong> No posted CYC receipt matches <span class="font-mono">{{ $lookup }}</span>.
                    </div>
                @endif
            @endif
        </div>
    </div>
</body>
</html>
